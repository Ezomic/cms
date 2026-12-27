<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

/**
 * CMS-167: the first draft of the school registration app case study. Every
 * statement comes from that app's repository (its code, commit history,
 * decision document and changelog) as read on 2026-12-27. The school is not
 * named, here or anywhere on the site. The draft is unpublished: the owner
 * corrects it, adds the outcome and publishes it from the admin.
 */
class SchoolRegistrationAppProjectSeeder extends Seeder
{
    public const SLUG = 'school-registration-app';

    /**
     * Creates the draft once. A row with this slug is never overwritten, also
     * not a trashed one, so edits made in the admin survive a second run.
     */
    public function run(): void
    {
        if (Project::withTrashed()->where('slug', self::SLUG)->exists()) {
            return;
        }

        Project::create([
            'slug' => self::SLUG,
            'client_name' => 'Dutch primary school',
            'year' => '2026',
            'tags' => 'Laravel, PHP, Blade, Alpine.js, Tailwind CSS, Passkeys',
            'published' => false,
            'featured' => false,
            'sort_order' => (int) Project::withTrashed()->max('sort_order') + 1,
            ...$this->copy(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function copy(): array
    {
        return [
            'name' => 'School registration app',
            'meta_title' => 'School registration app: weekly goals per child in Laravel',
            'meta_description' => 'A Laravel web app that replaced a teacher\'s weekly Word form for goals per child, with privacy rules for pupil data built in from the first day.',
            'description' => 'A web app in which a kindergarten teacher at a Dutch primary school records the weekly goals per child. It replaced a Word form she filled in by hand. Built with Laravel, Blade and Alpine.js, with the privacy rules for pupil data built in from the first day.',
            'outcome' => 'The core was built in the first days, from 18 to 20 July 2026: registering per day, the week overview, roles, the audit log, exports and sign-in. One class has used it in place of the Word form since August 2026.',
            'body' => $this->bodyEn(),
            'meta_title_nl' => 'Registratie-app voor een school: weekdoelen per kind in Laravel',
            'meta_description_nl' => 'Een Laravel-webapp die het wekelijkse Word-formulier van een leerkracht voor doelen per kind verving, met de privacyregels voor leerlinggegevens vanaf dag één ingebouwd.',
            'description_nl' => 'Een webapp waarin een kleuterleerkracht van een Nederlandse basisschool de weekdoelen per kind bijhoudt. De app verving een Word-formulier dat ze met de hand invulde. Gebouwd met Laravel, Blade en Alpine.js, met de privacyregels voor leerlinggegevens vanaf de eerste dag ingebouwd.',
            'outcome_nl' => 'De kern is in de eerste dagen gebouwd, van 18 tot en met 20 juli 2026: registreren per dag, het weekoverzicht, rollen, het auditlog, exports en inloggen. Eén klas gebruikt de app sinds augustus 2026 in plaats van het Word-formulier.',
            'body_nl' => $this->bodyNl(),
        ];
    }

    private function bodyEn(): string
    {
        return <<<'HTML'
        <h2>The challenge</h2>
        <p>A kindergarten teacher kept a weekly form with the goals each child was working on. It was a Word document that she filled in by hand. She wanted to do that in an app, on the iPad and the phone she has with her in class.</p>
        <p>The records are about young children, and a note about how a child is doing can be sensitive. So the privacy rules (GDPR) shaped the design as much as the screens did: what is stored, who can see it, how long it is kept and how a parent's request is answered.</p>
        <h2>My role</h2>
        <p>I designed and built the whole app, and I host and maintain it.</p>
        <h2>How it was built</h2>
        <p>I built it with an AI coding assistant, ticket by ticket. Changes go through pull requests that have to pass code style, static analysis and the tests before they are merged.</p>
        <p>The first commit is from 18 July 2026. That same day the data model, the roles, registering per day, the week overview, the audit log and the export of a child's file were in place. A day later sign-in with a passkey, an emailed link and two-factor authentication had been added.</p>
        <h2>What I built</h2>
        <ul>
            <li>Registering per day: one or more entries per child with the goal, a status (achieved, waiting or action), whether the lesson was given, how far the child got and a note. An entry is edited in a side panel, so the class list stays in view.</li>
            <li>A week overview of the whole class, a week form that saves each cell as it is filled in, absence and lateness per day, and a list of open actions per child and for the class.</li>
            <li>Exports: a period for the group as a PDF, and a child's complete file as PDF and JSON, so the school can answer a parent's request to see the data.</li>
            <li>Two roles, administrator and teacher. A teacher only reaches the children of her own group. That is enforced in the queries, in policies and in the routes, and a child outside her group answers "not found".</li>
            <li>As little data as possible: a first name and the first letter of the surname. No citizen service number, address, date of birth, photos or details of parents.</li>
            <li>Retention: groups and children are archived at the end of the school year, and a scheduled job deletes them for good after the period the school has set.</li>
            <li>Audit logs for pupil data, administration and access: who created, changed, exported or deleted what, and when.</li>
            <li>Sign-in with a password, an emailed link or a passkey, and two-factor authentication with recovery codes.</li>
            <li>A page in plain language that tells the teacher what changed in each release.</li>
            <li>Hosting on a server in Germany that runs only this app, with an encrypted daily database backup and a tested restore.</li>
            <li>The same checks as the rest of my work: 456 Pest tests, PHPStan at its strictest level and Pint, run on every pull request.</li>
        </ul>
        HTML;
    }

    private function bodyNl(): string
    {
        return <<<'HTML'
        <h2>De uitdaging</h2>
        <p>Een kleuterleerkracht hield per week een formulier bij met de doelen waar elk kind aan werkte. Dat was een Word-document dat ze met de hand invulde. Ze wilde dat in een app doen, op de iPad en de telefoon die ze in de klas bij zich heeft.</p>
        <p>De gegevens gaan over jonge kinderen, en een notitie over hoe het met een kind gaat kan gevoelig zijn. De privacyregels (AVG) bepaalden het ontwerp daarom net zo sterk als de schermen: wat er wordt opgeslagen, wie het kan zien, hoe lang het bewaard blijft en hoe een verzoek van een ouder wordt beantwoord.</p>
        <h2>Mijn rol</h2>
        <p>Ik heb de hele app ontworpen en gebouwd, en ik host en onderhoud hem.</p>
        <h2>Hoe het is gebouwd</h2>
        <p>Ik heb de app gebouwd met een AI-codeerassistent, ticket voor ticket. Wijzigingen gaan via pull requests die eerst door de controle op codestijl, de statische analyse en de tests moeten voordat ze worden samengevoegd.</p>
        <p>De eerste commit is van 18 juli 2026. Diezelfde dag stonden het datamodel, de rollen, het registreren per dag, het weekoverzicht, het auditlog en de export van een kinddossier er. Een dag later waren inloggen met een passkey, een inloglink per e-mail en tweestapsverificatie toegevoegd.</p>
        <h2>Wat ik heb gebouwd</h2>
        <ul>
            <li>Registreren per dag: een of meer registraties per kind met het doel, een status (behaald, wachten of actie), of het lesje is gegeven, hoe ver het kind is gekomen en een notitie. Een registratie bewerk je in een zijpaneel, zodat de klassenlijst in beeld blijft.</li>
            <li>Een weekoverzicht van de hele klas, een weekformulier dat elk vakje opslaat zodra het is ingevuld, afwezig en te laat per dag, en een lijst met openstaande acties per kind en voor de klas.</li>
            <li>Exports: een periode voor de groep als pdf, en het volledige dossier van een kind als pdf en JSON, zodat de school een inzageverzoek van een ouder kan beantwoorden.</li>
            <li>Twee rollen, beheerder en leerkracht. Een leerkracht komt alleen bij de kinderen van haar eigen groep. Dat wordt afgedwongen in de query's, in policies en in de routes, en een kind buiten haar groep geeft "niet gevonden".</li>
            <li>Zo weinig mogelijk gegevens: een voornaam en de eerste letter van de achternaam. Geen BSN, adres, geboortedatum, foto's of gegevens van ouders.</li>
            <li>Bewaartermijn: groepen en kinderen worden aan het eind van het schooljaar gearchiveerd, en een geplande taak verwijdert ze definitief na de termijn die de school heeft vastgesteld.</li>
            <li>Auditlogs voor leerlinggegevens, beheer en toegang: wie wat heeft aangemaakt, gewijzigd, geëxporteerd of verwijderd, en wanneer.</li>
            <li>Inloggen met een wachtwoord, een inloglink per e-mail of een passkey, en tweestapsverificatie met herstelcodes.</li>
            <li>Een pagina in gewone taal die de leerkracht vertelt wat er per release is veranderd.</li>
            <li>Hosting op een server in Duitsland waarop alleen deze app draait, met een dagelijkse versleutelde back-up van de database en een geteste hersteltest.</li>
            <li>Dezelfde controles als bij de rest van mijn werk: 456 Pest-tests, PHPStan op het strengste niveau en Pint, bij elke pull request.</li>
        </ul>
        HTML;
    }
}
