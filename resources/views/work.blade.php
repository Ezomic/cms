@extends('layouts.public')

@section('head')
@include('partials.seo', [
    'title' => ($activeTag ? __('site.work_meta_title_tag', ['tag' => $activeTag]) : __('site.work_meta_title')).' · '.$profile->name,
    'description' => $activeTag
        ? __('site.work_meta_description_tag', ['tag' => $activeTag, 'name' => $profile->name])
        : __('site.work_meta_description', ['name' => $profile->name]),
    'canonicalRoute' => $activeTag ? 'work.tag' : 'work.index',
    'canonicalParams' => $activeTag ? ['slug' => $tagSlugs->slug($activeTag)] : [],
    'noindexFollow' => $thinTag ?? false,
])
@if($activeTag)
@include('partials.schema.breadcrumbs', ['items' => [
    ['name' => __('site.breadcrumb_home'), 'url' => localized_route('home')],
    ['name' => __('site.breadcrumb_work'), 'url' => localized_route('work.index')],
    ['name' => $activeTag, 'url' => localized_route('work.tag', $tagSlugs->slug($activeTag))],
]])
@endif
@endsection

@push('styles')
<style>
  .page-header{padding:56px 0 34px;}
  .page-header .eyebrow{display:block;margin-bottom:12px;}
  .page-header h1{font-size:clamp(2rem,4.4vw,3rem);line-height:1.05;max-width:18ch;}
  .page-header .intro{margin-top:16px;font-size:17px;color:var(--muted);max-width:56ch;}
  .page-header .all-link{display:inline-block;margin-top:14px;font-size:14px;color:var(--primary);}
  .work-group{padding-bottom:48px;}
  .work-group h2{font-size:clamp(1.3rem,2.4vw,1.6rem);margin-bottom:18px;}
  .work-cta{padding:44px 0 64px;border-top:1px solid var(--line);}
  .work-cta h2{font-size:clamp(1.4rem,2.8vw,1.9rem);margin-bottom:18px;}
</style>
@endpush

@section('content')
@php
    $groups = [
        'client' => $projects->filter(fn ($project) => ! $project->own_product && ! $project->side_project)->values(),
        'own' => $projects->filter(fn ($project) => $project->own_product && ! $project->side_project)->values(),
        'side' => $projects->filter(fn ($project) => $project->side_project)->values(),
    ];
@endphp
<div class="wrap">
  <div class="page-header">
    <span class="eyebrow">{{ __('site.work_page_label') }}</span>
    <h1>{{ $activeTag ? __('site.work_tag_headline', ['tag' => $activeTag]) : __('site.work_page_headline') }}</h1>
    <p class="intro">{{ __('site.work_page_intro') }}</p>
    @if ($activeTag)
      <a class="all-link" href="{{ localized_route('work.index') }}">{{ __('site.landing_all_cases') }}</a>
    @endif
  </div>

  @forelse (array_filter($groups, fn ($group) => $group->isNotEmpty()) as $key => $group)
    <section class="work-group" aria-labelledby="work-{{ $key }}">
      <h2 id="work-{{ $key }}">{{ __('site.work_'.$key.'_heading') }}</h2>
      <div class="card-grid">
        @foreach ($group as $project)
          @include('partials.project-card')
        @endforeach
      </div>
    </section>
  @empty
    <p style="padding:48px 0;color:var(--muted);">{{ __('site.work_no_projects') }}</p>
  @endforelse

  <div class="work-cta">
    <h2>{{ __('site.work_cta_headline') }}</h2>
    @include('partials.book-call', ['contactHref' => localized_route('home').'#contact'])
  </div>
</div>
@endsection
