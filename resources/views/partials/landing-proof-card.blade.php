@php($copyKey = 'pages/agencies.proof_items.'.\App\Http\Controllers\LandingController::PROOF_COPY_KEYS[$project->slug])
<a class="pcard" href="{{ localized_route('project.show', $project->slug) }}">
  <div class="in">
    <h3>{{ __($copyKey.'.title') }}</h3>
    <div class="meta">{{ $project->year }}{{ $project->year && $project->clientLabel() ? ' · ' : '' }}{{ $project->clientLabel() }}</div>
    <p>{{ __($copyKey.'.body') }}</p>
    @if (count($project->tagList()))
      <div class="tags">@foreach ($project->tagList() as $t)<span class="tag">{{ $t }}</span>@endforeach</div>
    @endif
  </div>
</a>
