<footer class="site">
  <div class="wrap">
    <span>&copy; {{ date('Y') }} {{ $profile->name }}. {{ __('site.footer_built') }}</span>
    <span>
      <a href="{{ localized_route('landing.enschede') }}">{{ __('landing.footer_link') }}</a> &middot;
      <a href="{{ localized_route('landing.remote') }}">{{ __('remote.footer_link') }}</a> &middot;
      @if ($profile->github_url)<a href="{{ $profile->github_url }}" target="_blank" rel="noopener noreferrer">GitHub</a> &middot; @endif
      @if ($profile->linkedin_url)<a href="{{ $profile->linkedin_url }}" target="_blank" rel="noopener noreferrer">LinkedIn</a> &middot; @endif
      <a data-cta="cv" href="{{ localized_route('cv') }}">CV</a>
      @if ($profile->kvk_number) &middot; KVK {{ $profile->kvk_number }}@endif
    </span>
    <span class="landing-links">
      @foreach (\App\Support\LandingPages::keys() as $landingKey)
        <a href="{{ localized_route('landing.'.$landingKey) }}">{{ __('pages/'.$landingKey.'.footer_link') }}</a>@if (! $loop->last) &middot; @endif
      @endforeach
    </span>
  </div>
</footer>
