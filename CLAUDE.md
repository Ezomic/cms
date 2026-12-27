# CMS: Project context for Claude

## What this is

A freelancer portfolio CMS for Robbin Thijssen (Dutch developer/designer). The public site has a
portfolio home page (`/`), a work archive (`/work`), project case-study pages (`/work/{slug}`), a
client-facing docs page (`/docs`), a blog (`/blog`), and a CV download (`/cv.pdf`). Everything behind `/admin` is the
CMS.

The two halves are built differently on purpose:

- **Public site: Blade, server-rendered.** SEO is the point here: schema.org markup, a sitemap,
  per-page OG images, hreflang alternates. No JavaScript framework, no build-time hydration.
- **Admin: Inertia + Vue 3 + Tailwind v4.** Every `Admin\*` controller returns `Inertia::render`.

The blog was removed in CMS-105 and came back in CMS-169, at `/blog`, starting empty: the five posts
from July 2026 were unpublished by a migration and their addresses redirect to the list. While no
post is published the blog has no menu item and is not in the sitemap; `/blog` itself still answers,
with `noindex`.

## Stack

- **PHP 8.4, Laravel 13**
- **SQLite locally**, single file at `database/database.sqlite`. **Production moves to
  PostgreSQL 18** (CMS-166, runbook in `docs/postgres-migration.md`); until the copy it still runs
  MySQL, which keeps working but is no longer tested. Do not assume SQLite when writing anything
  that touches the database directly rather than going through Eloquent. String comparison is
  case-sensitive on SQLite and PostgreSQL: search with `whereLike` (ilike on PostgreSQL), and
  normalise values that must match in any case (`User::findByEmail`, `Booking::findByUuid`).
- **Inertia 3 + Vue 3 + TypeScript** for the admin (`inertiajs/inertia-laravel`, `@inertiajs/vue3`)
- **Tailwind CSS v4** (`@tailwindcss/vite`) for the admin; the public Blade views use inline
  `<style>` blocks with CSS custom properties instead
- **shadcn-vue style primitives** in `resources/js/components/ui/`, built on **reka-ui**, with
  **lucide-vue-next** icons. Compose these, do not hand-edit them.
- **Vite 8** with `laravel-vite-plugin`; entry point is `resources/js/app.ts`
- `barryvdh/laravel-dompdf ^3.1`: CV PDF generation
- `intervention/image ^3.0` (GD driver): project image processing
- `laravel/passkeys ^0.2`: passwordless admin login
- `thijssensoftware/id-client ^0.1`: "Sign in with Thijssensoftware" SSO

## Running locally

Site runs under **Herd** at `cms.test` (https). No `php artisan serve` needed.

```bash
php artisan migrate          # run pending migrations
php artisan db:seed          # seed initial user + profile
php artisan storage:link     # once after fresh install
php artisan test             # Pest/PHPUnit suite
php artisan backup:database  # manual DB backup; scheduled daily via console.php
npm run dev                  # Vite dev server for the admin
npm run build                # production assets
```

### Quality gates

CI (`.github/workflows/tests.yml`, pull requests only) runs all of these. Run them before pushing:

```bash
vendor/bin/pint --test        # PHP formatting
vendor/bin/phpstan analyse    # static analysis, level 10
php artisan test              # Pest suite
npm run typecheck             # vue-tsc over resources/js
npm run lint                  # ESLint 9, --max-warnings=0
npm run format:check          # Prettier
```

`typescript` is pinned to `^5.9` on purpose: `vue-tsc` resolves `typescript/lib/tsc`, an entry point
the TypeScript 7 native port no longer exports, so TS 7 breaks the typecheck (CMS-109).

Deploys are **manual** (CMS-97). The GitHub Actions deploy workflow is `workflow_dispatch` only and
never fires on merge to `main`.

## Routes

### Public

| Route | Name | Controller method | Notes |
|-------|------|-------------------|-------|
| `GET /` | `home` | `HomeController@index` | Data cached forever, per locale, under `home.page.v2.{en,nl}` |
| `GET /work` | `work.index` | `HomeController@work` | Every published project, in three groups: client work, own products, side projects (CMS-173). An empty group has no heading |
| `GET /work/tag/{tag}` | `work.tag` | `HomeController@workTag` | Server-rendered tag filter page for SEO; 404 if tag doesn't exist |
| `GET /work/{project:slug}` | `project.show` | `HomeController@project` | 404 if not published |
| `GET /work/{project:slug}/preview` | `project.preview` | `HomeController@projectPreview` | Signed URL only; renders unpublished drafts (CMS-106) |
| `GET /docs` | `docs` | `HomeController@docs` | Client-facing "Working with me" page |
| `GET /blog` | `blog.index` | `BlogController@index` | Published posts, newest first (CMS-169). `noindex, follow` while empty |
| `GET /blog/{slug}` | `blog.show` | `BlogController@show` | 404 if not published. A slug in `Post::RETIRED_SLUGS` that is not published redirects permanently to the list |
| `GET /laravel-developer-enschede` | `landing.enschede` | `LandingController@enschede` | SEO landing page (CMS-135). Dutch twin is `GET /nl/laravel-ontwikkelaar-enschede` (`nl.landing.enschede`): different slug per language, so registered by hand outside `$publicRoutes` |
| `GET /freelance-go-python-csharp-developer`, `/custom-software-for-small-business` | `landing.languages`, `landing.smallbusiness` | `LandingController@page` | The two template landing pages that are left (CMS-171), one data-driven action. Slugs, proof links and copy date live in `App\Support\LandingPages`, one route pair per entry, looped in `routes/web.php`. Dutch twins have their own slugs (`/nl/freelance-go-python-csharp-ontwikkelaar`, `/nl/maatwerksoftware-voor-mkb`) |
| The removed landing addresses (Go, Python, C# / .NET, agencies, startups, Linux; English and Dutch) | (none) | `Route::permanentRedirect` | 301 to the page that replaces each one, from `LandingPages::retired()` (CMS-171). Keep them: search engines and old links still use these addresses |
| `GET /cv.pdf` | `cv` | `HomeController@cv` | dompdf, cached per locale (CMS-157); `throttle:cv` (10/min per IP) |
| `GET /og/home.png` | `og.home` | `OgImageController@home` | PHP GD 1200×630 OG image |
| `GET /og/work/{project:slug}.png` | `og.project` | `OgImageController@project` | Per-project OG image |
| `GET /sitemap.xml` | `sitemap` | `SitemapController` | Projects and tags, both locales, with hreflang alternates |
| `GET /robots.txt` | `robots` | closure | Disallows `/admin` |
| `POST /contact` | `contact.store` | `ContactController@store` | Throttled via `throttle:contact`; **inside** the locale group, so `/nl/contact` exists too (CMS-116) |
| `POST /seen` | `page-views.store` | `PageViewController` | The script in the public layout reports a page view here (CMS-175). Registered once, without session, cookies or CSRF; `throttle:page-views` (30/min per IP). The counted path comes from the signed token the page was served with, never from the request |
| `POST /seen/click` | `cta-clicks.store` | `CtaClickController` | A click on one of the five contact buttons, reported by the same script with the same token (CMS-176). Same middleware as `/seen`; `throttle:cta-clicks` |
| `POST /webhooks/chronos/bookings` | `webhooks.chronos.bookings` | `ChronosBookingWebhookController` | Chronos pushes bookings and cancellations here (CMS-153). Registered once, with the `web` group removed (no session, cookies or CSRF), behind `VerifyChronosSignature` and then `throttle:chronos-webhook`, in that order: only signed requests count against the limit |

Every route in the `$publicRoutes` closure is registered **twice**: unprefixed (English default) and
under a `/nl` prefix (`nl.` name prefix). The OG images, sitemap and robots sit outside that closure
and exist once. There is no locale-switch route; locale comes from the URL prefix.

`/cv.pdf` and `POST /contact` are both **inside** the closure. The contact endpoint has to be:
`SetLocale` reads the first URL segment, so a Dutch form posting to an unprefixed `/contact` would
run the request in English and return an English confirmation and acknowledgement (CMS-116). The
form uses `localized_route('contact.store')` for the same reason.

### Admin (behind `auth`, prefix `/admin`, name prefix `admin.`)

The admin group also carries `HandleInertiaRequests`; it is **not** in the global `web` group
(CMS-110). Every screen below is an Inertia page component under `resources/js/pages/`.

- `GET /admin` → `admin.dashboard`
- Projects: full CRUD + trash/restore/force-delete + `POST /admin/projects/reorder`
- Posts: full CRUD + trash/restore/force-delete. Publishing is the `published` switch on the form
- Testimonials: full CRUD + trash/restore/force-delete
- Skills: full CRUD + trash/restore/force-delete + `POST /admin/skills/reorder`
- `GET|PUT /admin/profile`: profile edit
- Users: full CRUD
- Contact submissions: `index` (filterable by unread/read/replied), mark read/unread, mark
  replied/unreplied, save an internal note, destroy (CMS-123)
- Bookings: `index` (filterable by upcoming/past/cancelled), mark read/unread. **Read only**: no
  edit, cancel or delete, because Chronos owns the data (CMS-153)
- `GET /admin/content-gaps`: content completeness report (`content-gaps.index`, CMS-120)
- `GET /admin/security`: passkey management (`security.show`)

### Auth (not behind `auth`)

- `GET /admin/login`: email entry (`admin.login`); `POST /admin/logout`
- Email login code (rate-limited `throttle:login`): `POST /admin/login/code` (`admin.login.code.send`),
  `GET /admin/login/code` (`.challenge`), `POST /admin/login/code/verify` (`.verify`)
- Passkey routes are registered by **laravel/passkeys** (`passkey.login`, `passkey.store`,
  `passkey.destroy`, `passkey.confirm`, and their `*-options` endpoints)
- SSO routes come from `thijssensoftware/id-client` (`sso.redirect`, `sso.callback`)

## Architecture

### Models

| Model | Traits | Notes |
|-------|--------|-------|
| `Profile` | `BustsHomeCache`, `HasLocalizedContent`, `LogsActivity` | Always access via `Profile::current()`, never `find(1)` |
| `Project` | `BustsHomeCache`, `HasLocalizedContent`, `LogsActivity`, `SoftDeletes` | Slug auto-generated on save; `published()`, `featured()` and `ordered()` scopes; `own_product` and `side_project` decide the group on /work and `isOwnWork()` covers both (CMS-173); `tagList()`, `imageUrl()`, `imageAlt()`, `relatedProjects()` helpers; `images()` hasMany |
| `ProjectImage` | `HasLocalizedContent` | Gallery images, ordered by `sort_order`; `caption`/`caption_nl` double as alt text via `altText()`, falling back to the project name (CMS-124) |
| `Skill` | `BustsHomeCache`, `LogsActivity`, `SoftDeletes` | `ordered()` scope; grouped by `category` in views |
| `Testimonial` | `BustsHomeCache`, `HasLocalizedContent`, `LogsActivity`, `SoftDeletes` | `featured=true` + latest shown on home |
| `Post` | `BustsHomeCache`, `HasLocalizedContent`, `LogsActivity`, `SoftDeletes` | Blog posts (CMS-169). Slug auto-generated; `published_at` set the first time it is published and kept after. `published()` scope; `Post::hasPublished()` is the cached answer the public menu asks on every page (`posts.has_published`, forgotten whenever a post is saved, deleted or restored) |
| `User` | (none) | Passkey login + emailed login code (`login_code_hash`, `login_code_expires_at`); uses `#[Fillable]`/`#[Hidden]` attributes, no password |
| `ActivityLog` | (none) | Append-only; written by `LogsActivity` |
| `PageView` | (none) | Append-only path + timestamp + `referrer_host`; written by `PageViewController` when a visitor's browser reports the view (CMS-175). Referrer is the **host only**, never a full URL, and own-domain referrals are stored as `direct` (CMS-115) |
| `PageViewTotal` | (none) | Per-path lifetime totals rolled up from pruned `page_views` |
| `CtaClick` | (none) | Append-only button + page path + timestamp for clicks on the contact buttons; `CtaClick::BUTTONS` is the list of counted buttons and their admin labels (CMS-176) |
| `Setting` | (none) | One row per name for facts about the site's own data; not editable in the admin. Holds `page_views.people_only_since`, written by its migration (CMS-175); read with `Setting::moment()` |
| `ContactSubmission` | (none) | Saved on every valid contact form submit; `read_at`, `replied_at` and an admin-only `note` (CMS-123) |
| `Booking` | (none) | A copy of a Chronos booking, upserted by `uuid` from the webhook. `booked_at` is Chronos's `created_at`; `created_at` is when the CMS received it. `read_at` is the only CMS-owned column (CMS-153) |

### Traits

**Model concerns** (`app/Concerns/`)

- **`BustsHomeCache`**: `saved`/`deleted` hooks forget both `home.page.v2.en` and `home.page.v2.nl`
- **`LogsActivity`**: `created`/`updated`/`deleted` hooks write to `activity_logs`
- **`HasLocalizedContent`**: `localized($field)` returns the `_nl` column when locale is `nl` and it's filled, else the base column

**Controller concerns** (`app/Http/Controllers/Concerns/`)

- **`HandlesSoftDeleteActions`**: shared `restore`/`forceDelete`, with a `beforeForceDelete()` hook for file cleanup
- **`HandlesReordering`**: shared `reorder` endpoint for `sort_order` columns

### Controllers

**Public** (`app/Http/Controllers/`)

| Controller | Methods |
|------------|---------|
| `HomeController` | `index`, `docs`, `work`, `workTag`, `project`, `projectPreview`, `cv` |
| `OgImageController` | `home`, `project` (plus private `generate()`, `wrapText()`, `textWidth()` helpers) |
| `BlogController` | `index`, `show` |
| `LandingController` | `enschede`, `remote`, and `page` (every page registered in `LandingPages`, view `landing/page.blade.php`, copy in `lang/{en,nl}/pages/{key}.php`) |
| `SitemapController` | `__invoke` (XML sitemap) |
| `PageViewController` | `__invoke`: checks the page's token, drops reports from declared crawlers, stores path and referrer host, returns 204 (422 for a token that is not ours) |
| `CtaClickController` | `__invoke`: same token and crawler rules as `PageViewController`; stores the button and the page, 422 for an unknown button |
| `ContactController` | `store`: validates, runs the bot checks, saves `ContactSubmission`, sends `ContactFormSubmitted` synchronously and queues `ContactAcknowledgement` to the sender |
| `ChronosBookingWebhookController` | `__invoke`: validates with `StoreChronosBookingRequest` (422 as JSON, never a redirect), hands off to the `Bookings\RecordChronosBooking` action, returns 204 |

**Admin** (`app/Http/Controllers/Admin/`): all return `Inertia::render`

`BookingController`, `ContactSubmissionController`, `ContentGapController`, `DashboardController`, `PostController`,
`ProfileController`, `ProjectController`, `SecurityController`, `SkillController`, `TestimonialController`,
`UserController`

### Services (`app/Services/`)

- **`ContentCompleteness`** (+ the `ContentGap` value object): finds gaps that the fallbacks hide,
  missing Dutch translations, SEO fields, alt text, cover images and gallery captions. Published
  records only, read-only, no writes (CMS-120).
- **`ContentLastModified`**: the sitemap's `<lastmod>`, derived from the latest `updated_at` of
  whatever each page renders (profile, skills, shown projects, featured testimonials) instead of a
  fixed value (CMS-135). The landing page's copy lives in lang files, so
  `LandingController::COPY_UPDATED_AT` must be bumped whenever that copy or its view changes. The data-driven pages use `LandingPages::COPY_UPDATED_AT` instead, bumped the same way.
- **`Portal\IdPortalClient`**: the admin app switcher, with short connect and request timeouts.

### Support (`app/Support/`)

- **`helpers.php`**: `localized_route()` and `alternate_locale_url()`.
- **`ServiceArea`**: the places (Enschede, Hengelo, Almelo, Twente, Netherlands) used as
  schema.org `areaServed` on the home Person offers and the landing page's ProfessionalService.
- **`PageViewToken`**: signs a page's own path and the time into the token its report script posts back. Valid for a day; the endpoint counts the path in the token, so only pages this site served can be counted (CMS-175).
- **`AutomatedTraffic`**: the user agent list of declared crawlers, HTTP clients, headless browsers and link-preview bots (CMS-107), shared by the page view and click endpoints.
- **`ContactFormToken`**: signs a timestamp into the contact form and validates it on submit. The
  token must be at least a few seconds old and at most two hours old, so a script that fetches the
  page and posts straight back is rejected (CMS-125). **Any test that posts the contact form has to
  issue its token in the past**, or the submission is silently dropped as scripted.

`Project`, `Skill` and `Testimonial` share `HandlesSoftDeleteActions`; `Project` and `Skill` also
use `HandlesReordering`.

**Auth** (`app/Http/Controllers/Auth/`)

`AdminLoginController` (login page + logout), `LoginCodeController` (send/challenge/verify)

### Middleware

- **`SetLocale`**: sets the locale from the **first URL segment**: `/nl/*` → `nl`, otherwise
  `config('app.locale')`. Appended to the `web` group.
- **`SecurityHeaders`**: X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, HSTS on
  secure requests. Appended to the `web` group.
- **`HandleInertiaRequests`**: applied to the **admin route group only**, not the `web` group.
  Shares `auth`, `counts.unread` (contact inbox), `counts.unreadBookings`, `flash.status` and the
  portal app switcher data.
- **`VerifyChronosSignature`**: on the Chronos webhook route only. Requires `X-Chronos-Timestamp`
  (unix seconds, within 300 seconds of now) and `X-Chronos-Signature`, the lowercase hex
  HMAC-SHA256 of `{timestamp}.{raw body}` keyed with `config('services.chronos.webhook_secret')`
  (env `CHRONOS_WEBHOOK_SECRET`). Anything else is a 401, including an unset secret.

### Frontend layout

```
resources/js/
├── app.ts                  Inertia entry point; resolves ./pages/**/*.vue eagerly
├── layouts/AdminLayout.vue Sidebar, header, portal switcher, flash messages
├── pages/                  One directory per resource: Index / Form / Trash
├── components/
│   ├── ui/                 shadcn-vue style primitives (do not hand-edit; compose)
│   ├── AppIcon.vue, PortalSwitcher.vue, TrashTable.vue
└── lib/
    ├── utils.ts            cn() class merge helper
    └── pagination.ts       decodes Laravel's paginator entity labels
```

**Public** Blade views (`resources/views/`)

| View | Route | Data received |
|------|-------|--------------|
| `home.blade.php` | `/` | `$profile` (stdClass), `$skills`, `$projects`, `$testimonials`, all from the cached array |
| `work.blade.php` | `/work`, `/work/tag/{tag}` | `$profile`, `$projects` (stdClass with `tag_list`, `image_url`), `$tags`, `$activeTag` |
| `project.blade.php` | `/work/{slug}`, `.../preview` | `$profile`, `$project` (live Eloquent model), optional `$preview` |
| `landing/enschede.blade.php` | `/laravel-developer-enschede`, `/nl/laravel-ontwikkelaar-enschede` | `$profile`, `$proof` (live Eloquent projects bluevi, data-exchange-portal, bioscape; unpublished ones are skipped) |
| `docs.blade.php` | `/docs` | `$profile`, `$skills` (grouped), `$projects` (live Eloquent) |
| `blog.blade.php` | `/blog` | `$profile`, `$posts` (live Eloquent, published, newest first) |
| `blog-post.blade.php` | `/blog/{slug}` | `$profile`, `$post` (live Eloquent). The body is printed as HTML; `Admin\PostController` passes it through `HtmlSanitizer` on save |
| `cv.blade.php` | `/cv.pdf` | `$profile`, `$skills`, `$projects` |

Shared partials live in `resources/views/partials/` (`seo`, `fonts`, `public-nav`, `public-footer`,
`schema/*`). The only layout is `layouts/public.blade.php`; the Inertia root view is
`admin-app.blade.php`.

### Caching

The home page data is cached forever, **keyed per locale**, under `home.page.v2.en` /
`home.page.v2.nl` (translatable fields are resolved to the locale before caching).

**Bump the version in the key whenever the cached array gains or loses a field the views read.**
`app-deploy` runs migrations before it switches `current`, so the old release keeps serving and
re-warming its own key during a deploy; a new key is the only way the new views never read the
old shape (CMS-165 moved `data` to `v2` for `client_label` and `image_size`). Change it in
`HomeController::index`, `BustsHomeCache` and `HandlesReordering` together.

**Critical**: the cache stores **plain arrays** (`->toArray()`), not Eloquent model instances.
Storing models directly causes `__PHP_Incomplete_Class` errors on deserialization in this
environment (PHP-FPM + SQLite-backed cache). Pre-compute derived values (`tag_list`, `image_url`)
before storing. `BustsHomeCache` invalidates the key whenever content changes. Tests flush
the cache in `Tests\TestCase::setUp()`.

OG images are cached forever under `og.v2.home.{updated_at_ts}` and `og.v2.project.{id}.{updated_at_ts}`
(`v2` retired the cream PNGs when the public site went dark in CMS-165; the timestamp must stay the
last dot segment, `og:prune-cache` parses it).
Stale keys are orphaned rather than evicted, do not flush the entire cache table to clear them in
production; use `og:prune-cache`.

The CV PDF is cached under `cv.pdf.{en,nl}` as `{fingerprint, pdf}` (base64). The fingerprint hashes
the profile, skills, published projects and the mtimes of `cv.blade.php` and `lang/{locale}/cv.php`,
so any content or template change re-renders on the next request and overwrites the same key.

### i18n

**URL-prefix locale** (`en` default, `nl` under `/nl`). Language files:

| File | Used by |
|------|---------|
| `lang/en/site.php` + `lang/nl/site.php` | `home`, `work`, `project` views |
| `lang/en/docs.php` + `lang/nl/docs.php` | `docs` view |
| `lang/en/landing.php` + `lang/nl/landing.php` | `landing.enschede` view, footer and home links, and `case_cards`: the case card copy shared by the Enschede and remote pages |
| `lang/en/pages/{key}.php` + `lang/nl/pages/{key}.php` | One file per `LandingPages` entry. Proof items are keyed (`proof_items.{key}`) and matched to the registry; an item with a `url` links to a public repo, one with a `project` links to the case study (and is dropped while that project is unpublished), one with neither is private work and renders with a "no names or link" note |

Views use `__('*.key')` and carry `<html lang="{{ app()->getLocale() }}">`. The `localized_route()`
and `alternate_locale_url()` helpers (`app/Support/helpers.php`) build locale-aware URLs and the
language-toggle link. Per-model translatable fields use `_nl` columns via `HasLocalizedContent`.
`cv.blade.php` is English-only (PDF output has no language toggle).

### Auth (passkey + email login code)

No passwords. Login at `/admin/login` (enter email). Two paths:

- **Email login code**: `SendLoginCode` generates a 6-digit code, stores its **hash** with a
  10-minute expiry and emails it (`LoginCodeMail`). `VerifyLoginCode` checks expiry + `Hash::check`,
  clears the code (single-use) and logs in. `LoginCodeController` returns a **generic** message
  whether or not the email matches an account (no enumeration). Both send/verify are rate-limited
  via `throttle:login`.
- **Passkeys**: via **laravel/passkeys** (`User implements PasskeyUser`), managed from
  `/admin/security`.

There is no TOTP/2FA, recovery codes, or password column. Guest redirect is `/admin/login`
(set in `bootstrap/app.php`).

SSO: `thijssensoftware/id-client` provides "Sign in with Thijssensoftware"; on a successful
callback it logs the user into the `web` guard and (if `provision` is on) auto-creates the local
account.

### Queue

Driver: `database`. The contact notification (`ContactFormSubmitted`) is a plain Mailable sent
**synchronously** in the request, so the queue worker is **not** required for contact emails. The
send is wrapped in try/catch: the submission is saved to the admin inbox first, so an SMTP failure
is logged without breaking the visitor's success response.

The weekly digest (CMS-122) is queued. `digest:weekly` runs Mondays at 07:00 (UTC) and queues one
email to the profile address for the Monday-to-Sunday week that just ended. It leads with leads:
enquiries received and calls booked (not cancelled) against the week before, plus unread
enquiries. Then visits from search engines against the week before (`App\Support\SearchEngines`
classifies the stored referrer host), the top 5 pages they landed on, and the top 5 other referring
sites. A week that lies wholly after `page_views.people_only_since` gets a "Page views by people"
section with the total and the top 5 pages; a week that started before it keeps the raw total as a
footnote, because that total is mostly bots posing as browsers (CMS-175). A "Contact buttons"
section after the leads shows clicks per button against the week before and the five busiest
button and page pairs, when there were any (CMS-176). A week with no views, no
enquiries, no bookings and no unread enquiries sends nothing. A failure to queue is reported and the
command still exits 0.

### Images

`intervention/image ^3.0` (GD driver): scaled to max 1600px width at quality 82, stored in
`storage/app/public/projects/`. A project has one hero `image` plus up to 8 gallery `images`.

**File lifecycle** (CMS-102): soft-deleting a project keeps every file on disk, so a restore is
lossless. Files are removed in `beforeForceDelete()` (hero + gallery), when an image is replaced on
update, and when a gallery image is explicitly removed.

### CV export

`HomeController::cv()` renders `resources/views/cv.blade.php` via dompdf, A4, with the TrueType
fonts registered from `resources/fonts/`, and streams it as `{name}-cv.pdf`.

**Important**: `cv.blade.php` must use only inline styles and `<table>` layouts, dompdf does not
support CSS Grid or Flexbox.

### OG images

`OgImageController` uses PHP GD to produce 1200×630 PNGs with the site design tokens. Text is drawn
with **`imagettftext()`** using the shipped TrueType fonts in `resources/fonts/` (not GD bitmap
fonts), so accented characters render correctly. Served with `Cache-Control: public, max-age=604800`.
Requires GD compiled with FreeType. The renderer used is surfaced in an `X-OG-Renderer` header so a
failure on a server you cannot SSH into is diagnosable with curl.

### Dashboard analytics

`DashboardController::index()` provides content counts, a 30-day `PageView` sparkline (zero-filled),
the all-time total (live `page_views` rows plus the `page_view_totals` rollup), and top-5 paths and
referrers over the last 30 days. Those two rankings never reach back past
`page_views.people_only_since`, and the dashboard names that date (CMS-175). A "Contact button
clicks" card lists the five buttons with their clicks over the last 30 days and the pages they were
clicked on most (CMS-176).

**Retention**: `page-views:prune` (scheduled daily) rolls `page_view` rows older than `--days`
(default 90, floored at 30 to protect the sparkline) into per-path `page_view_totals`, then deletes
them, inside a transaction. Indexed on `created_at` and `path`. The same run deletes `cta_clicks`
rows older than the cutoff; they are not rolled up.

**Counting people, not requests** (CMS-175): a page request records nothing. Each counted page is
rendered with `'pageViewToken' => PageViewToken::forRequest(request())`, and the script in
`layouts/public.blade.php` posts that token and `document.referrer` to `POST /seen` once the page is
visible (never under `navigator.webdriver`). Programs that only fetch HTML therefore drop out,
whatever user agent they send. Crawlers that run scripts still declare themselves, so
`PageViewController` keeps the user agent list from CMS-107 (known crawlers, HTTP clients, headless
browsers, link-preview bots, no agent at all). Rows from before the change were left alone, and they
are mostly automated traffic.

### Database backups

`php artisan backup:database` writes a timestamped backup to `storage/app/backups/` and prunes to
the 14 most recent (`--keep`). Since CMS-111 it handles both drivers: on SQLite it copies the
database file to `backup-<timestamp>.sqlite`, and on MySQL it runs
`mysqldump --single-transaction --no-tablespaces` and gzips the result to
`backup-<timestamp>.sql.gz`. On PostgreSQL it logs "Skipped" and exits 0: the server's
nightly `app-backup` dumps the database (CMS-166). Scheduled daily in `routes/console.php`, alongside `og:prune-cache`
(weekly) and `page-views:prune` (daily). Each scheduled task appends output to
`storage/logs/schedule.log`, because `cms-schedule.service` sets `StandardOutput=null`: "no
scheduled commands are ready to run" every minute is noise, so only the journal's errors survive.

**On production it stopped producing backups at the move to the new server**: the last one is
`backup-2026-09-23_000033.sql.gz`. The defaults file it hands to mysqldump ignored `DB_SOCKET` and
set `host=` from `DB_HOST` (default `127.0.0.1`), so mysqldump connected over TCP, and the `cms`
MySQL user authenticates with auth_socket, which only accepts the Unix socket. Fixed by CMS-132,
which writes `socket=` instead when the connection has one. Meanwhile the server's nightly
`app-backup` (02:20) covers cms: it dumps the database and archives `shared/storage/app`, encrypted
with age to the operator's key, into `/var/backups/apps`. As root, `app-backup pre-deploy` takes an
extra copy before risky work.

The scheduler runs, with one exception. cms has `schedule: timer` in the infra playbook, so
`cms-schedule.timer` starts the oneshot `cms-schedule.service` (`schedule:run`) every minute as the
`cms` user, and the three tasks above run in the foreground. flare-client's `flare:flush` is
registered with `runInBackground()`, and systemd kills whatever a oneshot leaves behind when
`schedule:run` exits, so spooled flare events are not reliably sent from cms (FLARE-50). On the old
droplet cms had no cron entry at all until CMS-112 fixed the setup script's guard (2026-08-07).

## Testing

```bash
php artisan test
php artisan test --filter ProjectTest
```

- `RefreshDatabase` + `Cache::flush()` in `TestCase::setUp()`
- Tests run against **in-memory SQLite** (`phpunit.xml` sets `DB_DATABASE=:memory:`), not the dev
  database file
- The same suite runs on **PostgreSQL** with `phpunit.pgsql.xml` (CI has a job for it). Locally:
  `docker run -d --rm --name cms-pg-test -e POSTGRES_PASSWORD=test -e POSTGRES_DB=cms_test -p 55443:5432 postgres:18`,
  then `vendor/bin/phpunit --configuration=phpunit.pgsql.xml` (not `php artisan test
  --configuration=...`, which passes the flag twice). Ids come from sequences that do not roll
  back between tests, so never assume a fresh row gets id 1
- Soft-deleted records: use `assertSoftDeleted`, not `assertDatabaseMissing`
- No database mocking, use factories or direct model creation
- Admin screens: `Admin/ScreensRenderTest` asserts every route renders its expected Inertia page
  component. Add new screens there.
- The test client does not run the page's script, so a GET never records a page view. Tests that
  need one use `Tests\Concerns\ReportsPageViews` (`visitAsPerson()` loads the page and posts its
  token with a browser user agent; see `PageViewRecordingTest`).

## Key gotchas

1. **`Profile::current()`**: always use this, never `Profile::find(1)`. It calls `->refresh()`
   after `firstOrCreate` because Eloquent only hydrates the search key in memory after insert.
   Without refresh, `->toArray()` returns `['id' => 1]` with all other columns missing.

2. **Cache + CSRF**: never cache rendered HTML. A cached page bakes one visitor's CSRF token
   into every subsequent visitor's response. Cache data arrays only.

3. **Soft deletes and unique slugs**: `projects.slug` and `posts.slug` are uniquely indexed, and
   that index does not honour the soft-delete scope. Slug generation uses `withTrashed()` for this
   reason (CMS-101). Any new uniqueness check on a soft-deleted model needs the same treatment.

4. **Sort order**: `Project` and `Skill` have `sort_order` columns managed by drag-and-drop via
   `/admin/projects/reorder` and `/admin/skills/reorder`.

5. **OG cache orphaning**: stale OG image cache keys accumulate in the SQLite cache table. Prune
   them with `og:prune-cache` (scheduled weekly), not `Cache::flush()`, which would also clear
   `home.page.v2.{en,nl}` and break the home page until the next request warms it.

6. **i18n files**: adding a new string requires adding the key to both the `en` and `nl` files,
   otherwise Blade silently renders the raw `site.key` string.

7. **dompdf layout**: use `<table>` and inline styles only inside `cv.blade.php`. CSS Grid and
   Flexbox are not supported.

8. **The public site is not Inertia**: do not reach for `Inertia::render` in a public controller.
   The middleware is not even applied there, and the SEO surface depends on server-rendered HTML.

9. **Contact form tests need an aged token**: `ContactFormToken` enforces a minimum dwell time, so
   a token issued in the same instant is rejected as scripted and the submission is dropped
   silently, with a success response. Issue it in the past:
   `$this->travelTo(now()->subSeconds(10), fn () => ContactFormToken::issue())`.

10. **The contact acknowledgement must stay behind every bot check**: it emails an address the
    submitter chose, so anything the checks reject has to stay silent, and the submitted message is
    never quoted back. Otherwise the form becomes a way to mail strangers (CMS-116).

11. **Traffic counts live in two tables**: `page-views:prune` moves rows older than 90 days into
    `page_view_totals`, so anything counting views must sum both, and a project is reachable at
    `/work/{slug}` *and* `/nl/work/{slug}`. Missing either makes numbers quietly wrong (CMS-121).

12. **Fallbacks hide gaps**: `HasLocalizedContent` falls back to English, `meta_description` falls
    back to the description, and `image_alt` falls back to the project name, so half-translated
    content looks fine on the site. `/admin/content-gaps` is what surfaces it (CMS-120).

13. **The home title, meta description, eyebrow and lead are database content**: `profile.meta_title`,
    `meta_description`, `tagline` and `hero_subtext` (plus `_nl`), edited at `/admin/profile`. Code
    cannot change them except through a data migration (CMS-135 ships a compare-and-set one that
    only overwrites a value still equal to what was live on 2026-10-13). The landing page's own
    title and description are in `lang/*/landing.php`, not the database.

14. **`Application::setLocale()` writes `app.locale`**, which `SetLocale` falls back to for unprefixed
    URLs. Within one test, an English request after a Dutch one renders Dutch. Request English
    first, Dutch last.

15. **The "book an intro call" button reads one config value**: `config('site.booking_url')`
    (env `BOOKING_URL`, default null), rendered by `partials/book-call.blade.php` in the home hero,
    beside the contact form and in both landing heroes. Set, it links out (new tab); null, it
    scrolls to `#contact`. It stays unset until Chronos has a public booking page (CHRON-75). Below
    the services grid, `#start` ("Zo begin je") holds the two first-step cards (idea session and
    stuck-project rescue), kept out of the four-card grid on purpose (CMS-148).

16. **Bookings are a copy, and Chronos is the sender** (CMS-153): the webhook contract (events,
    field names, time format `Y-m-d\TH:i:s\Z`, signature scheme) is shared with the Chronos repo
    (CHRON-81), so changing it here breaks delivery. Deliveries can repeat or arrive out of order:
    `RecordChronosBooking` upserts by `uuid`, and once a booking is cancelled no later event
    un-cancels it. A cancellation clears `read_at` so the owner notices. A page prop named `counts`
    replaces the shared sidebar counts (Inertia does not deep-merge), which is why the Bookings
    screen calls its filter counts `totals`.

17. **A new public page is only counted if it passes a token to its view**: add
    `'pageViewToken' => PageViewToken::forRequest(request())` to the view data and the path to
    `PageViewRecordingTest::publicPaths()`. Pages that should not be counted (draft previews, error
    pages) simply leave it out, and the layout then renders no report script (CMS-175).

18. **A contact button is counted through its `data-cta` attribute**, whose value must be a key of
    `CtaClick::BUTTONS` (`CtaClickTest` checks every marker in the views). The script only listens:
    it never prevents the click or waits for the report. Buttons on pages without a page view token
    (previews, error pages) are not counted (CMS-176).

19. **Which projects the home page shows is the `featured` flag**: with at least one published
    project featured, only those show; with none, every published project does. `side_project`
    takes precedence over `own_product` for the group on /work and for the label a card shows. The
    CMS-173 migration featured BlueVi, the Data-Exchange Portal, Bioscape, Tracker and ID, so a new
    case study has to be featured in the admin before it shows on the home page.

20. **The blog's menu item depends on a cached answer** (`Post::hasPublished()`). Change a post's
    `published` flag through the model, never with a query builder update, or the menu keeps the
    old answer. A post page has no share image of its own; it uses the home one (CMS-169).

## Tracker

File tickets under the **CMS** ("Portfolio CMS") project via the `create-linear-ticket` skill
(`--project CMS`), producing `CMS-###` identifiers, **not** the THI umbrella project.

Branch format: `feature/CMS-{number}-{description}` or `fix/CMS-{number}-{description}`.

Follow the full workflow in `~/.claude/CLAUDE.md`. See parent context in `~/Projects/cms/CLAUDE.md`.
