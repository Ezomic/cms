@extends('layouts.public')

@section('head')
@include('partials.seo', [
    'title' => __('site.blog_meta_title').' · '.$profile->name,
    'description' => __('site.blog_meta_description', ['name' => $profile->name]),
    'canonicalRoute' => 'blog.index',
    'noindexFollow' => $posts->isEmpty(),
])
@include('partials.schema.breadcrumbs', ['items' => [
    ['name' => __('site.breadcrumb_home'), 'url' => localized_route('home')],
    ['name' => __('site.breadcrumb_blog'), 'url' => localized_route('blog.index')],
]])
@endsection

@push('styles')
<style>
  .page-header{padding:56px 0 34px;}
  .page-header .eyebrow{display:block;margin-bottom:12px;}
  .page-header h1{font-size:clamp(2rem,4.4vw,3rem);line-height:1.05;max-width:18ch;}
  .page-header .intro{margin-top:16px;font-size:17px;color:var(--muted);max-width:56ch;}
  .post-list{border-top:1px solid var(--line);margin-bottom:72px;max-width:820px;}
  .post-row{display:grid;grid-template-columns:150px 1fr;gap:8px 28px;padding:26px 0;border-bottom:1px solid var(--line);}
  .post-row time{font-family:var(--mono);font-size:12px;color:var(--cyan);letter-spacing:.04em;padding-top:5px;}
  .post-row h2{font-size:clamp(1.2rem,2.2vw,1.45rem);line-height:1.2;}
  .post-row p{margin-top:8px;color:var(--muted);font-size:15.5px;max-width:60ch;}
  .post-row:hover h2{color:var(--cyan);}
  .no-posts{padding:8px 0 96px;color:var(--muted);}
  @media (max-width:640px){.post-row{grid-template-columns:1fr;}}
</style>
@endpush

@section('content')
<div class="wrap">
  <div class="page-header">
    <span class="eyebrow">{{ __('site.blog_page_label') }}</span>
    <h1>{{ __('site.blog_page_headline') }}</h1>
    <p class="intro">{{ __('site.blog_page_intro') }}</p>
  </div>

  @if ($posts->isEmpty())
    <p class="no-posts">{{ __('site.blog_no_posts') }}</p>
  @else
    <div class="post-list">
      @foreach ($posts as $post)
        <a class="post-row" href="{{ localized_route('blog.show', ['slug' => $post->slug]) }}">
          <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('j F Y') }}</time>
          <div>
            <h2>{{ $post->localizedTitle() }}</h2>
            @if ($post->localizedExcerpt())<p>{{ $post->localizedExcerpt() }}</p>@endif
          </div>
        </a>
      @endforeach
    </div>
  @endif
</div>
@endsection
