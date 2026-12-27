@extends('layouts.public')

@section('head')
@include('partials.seo', [
    'title' => $post->metaTitle().' · '.$profile->name,
    'description' => $post->metaDescription(),
    'canonicalRoute' => 'blog.show',
    'canonicalParams' => ['slug' => $post->slug],
    'ogType' => 'article',
])
@php
$blogPostingSchema = array_filter([
    '@context'      => 'https://schema.org',
    '@type'         => 'BlogPosting',
    'headline'      => $post->localizedTitle(),
    'description'   => $post->metaDescription(),
    'url'           => localized_route('blog.show', ['slug' => $post->slug]),
    'inLanguage'    => app()->getLocale(),
    'datePublished' => $post->published_at?->toAtomString(),
    'dateModified'  => $post->updated_at?->toAtomString(),
    'author'        => ['@type' => 'Person', 'name' => $profile->name],
]);
@endphp
<script type="application/ld+json">{!! json_encode($blogPostingSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_HEX_TAG) !!}</script>
@include('partials.schema.breadcrumbs', ['items' => [
    ['name' => __('site.breadcrumb_home'), 'url' => localized_route('home')],
    ['name' => __('site.breadcrumb_blog'), 'url' => localized_route('blog.index')],
    ['name' => $post->localizedTitle(), 'url' => localized_route('blog.show', ['slug' => $post->slug])],
]])
@endsection

@push('styles')
<style>
  .post{max-width:760px;margin:0 auto;padding:0 28px;}
  .post-hero{padding:44px 0 4px;}
  .breadcrumb{font-family:var(--mono);font-size:12px;color:var(--muted);margin-bottom:18px;}
  .breadcrumb a:hover{color:var(--cyan);}
  .post-hero .eyebrow{display:block;margin-bottom:14px;}
  .post-hero h1{font-size:clamp(2rem,4.6vw,3rem);line-height:1.06;}
  .post-meta{margin-top:22px;padding:14px 0;border-top:1px solid var(--line);border-bottom:1px solid var(--line);font-family:var(--mono);font-size:12px;color:var(--muted);}
  .post-meta time{color:var(--ink);}
  .post-lead{margin-top:26px;font-size:19px;line-height:1.55;color:var(--ink);}
  .body-content{padding:22px 0 20px;font-size:17px;color:#d9d6ec;line-height:1.7;text-shadow:0 0 12px var(--bg);}
  .body-content p{margin-bottom:1.2em;}
  .body-content h2{font-family:var(--geo);font-weight:700;font-size:1.4rem;letter-spacing:-.01em;margin:1.6em 0 .5em;color:var(--ink);}
  .body-content h3{font-family:var(--geo);font-weight:700;font-size:1.12rem;margin:1.5em 0 .4em;color:var(--ink);}
  .body-content ul,.body-content ol{padding-left:1.4em;margin-bottom:1.2em;}
  .body-content li{margin-bottom:.5em;}
  .body-content a{color:var(--primary);text-decoration:underline;text-underline-offset:3px;}
  .body-content code{font-family:var(--mono);font-size:.88em;background:rgba(75,63,208,.3);color:#e1ddff;padding:2px 6px;border-radius:4px;}
  .body-content pre{background:rgba(10,8,30,.8);border:1px solid var(--line);border-radius:var(--r);padding:16px 18px;overflow-x:auto;margin-bottom:1.2em;}
  .body-content pre code{background:none;padding:0;}
  .body-content strong{font-weight:600;color:var(--ink);}
  .post-foot{padding:28px 0 72px;border-top:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;}
  .post-foot .back{font-size:14px;color:var(--primary);}
  .post-foot .back:hover{color:var(--cyan);}
</style>
@endpush

@section('content')
<article class="post">
  <header class="post-hero">
    <div class="breadcrumb"><a href="{{ localized_route('blog.index') }}">{{ __('site.breadcrumb_blog') }}</a> / {{ $post->localizedTitle() }}</div>
    <span class="eyebrow">{{ __('site.blog_eyebrow') }}</span>
    <h1>{{ $post->localizedTitle() }}</h1>
    <div class="post-meta">
      {{ __('site.blog_published_label') }}
      <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('j F Y') }}</time>
    </div>
    @if ($post->localizedExcerpt())<p class="post-lead">{{ $post->localizedExcerpt() }}</p>@endif
  </header>

  <div class="body-content">
    {!! $post->localizedBody() !!}
  </div>

  <div class="post-foot">
    <a class="back" href="{{ localized_route('blog.index') }}">{{ __('site.blog_back_link') }}</a>
    <a data-cta="get_in_touch" class="btn pri" href="{{ localized_route('home') }}#contact">{{ __('site.nav_cta') }} →</a>
  </div>
</article>
@endsection
