@php($profile = \App\Models\Profile::current())

@extends('layouts.public')

@section('head')
<title>{{ __('site.not_found_title') }} · Thijssen Software</title>
<meta name="robots" content="noindex">
@endsection

@push('styles')
<style>
  .nf{padding:84px 0 96px;max-width:560px;}
  .nf .big{font-family:var(--geo);font-weight:700;font-size:clamp(4rem,14vw,7rem);line-height:1;letter-spacing:-.03em;color:var(--primary);}
  .nf h1{font-size:clamp(1.6rem,4vw,2.2rem);line-height:1.1;margin:14px 0 12px;}
  .nf p{color:var(--muted);margin-bottom:28px;max-width:42ch;}
  .nf .actions{display:flex;gap:12px;flex-wrap:wrap;align-items:center;}
</style>
@endpush

@section('content')
<div class="wrap">
  <div class="nf">
    <div class="big">404</div>
    <h1>{{ __('site.not_found_headline') }}</h1>
    <p>{{ __('site.not_found_body') }}</p>
    <div class="actions">
      <a class="btn pri" href="{{ localized_route('home') }}">{{ __('site.not_found_home') }}</a>
      <a class="btn sec" href="{{ localized_route('work.index') }}">{{ __('site.not_found_work') }}</a>
    </div>
  </div>
</div>
@endsection
