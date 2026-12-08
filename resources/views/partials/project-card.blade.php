@php
    $clickable = (bool) $project->body;
    $element = $clickable ? 'a' : 'div';
@endphp
<{{ $element }} class="pcard" @if($clickable) href="{{ localized_route('project.show', $project->slug) }}" @endif>
  @if ($project->image_url)
    <img class="thumb" src="{{ $project->image_url }}" alt="{{ $project->image_alt ?? $project->name }}" @if($project->image_size) width="{{ $project->image_size['width'] }}" height="{{ $project->image_size['height'] }}" @endif loading="lazy" decoding="async">
  @else
    <div class="thumb ph"><span class="k">{{ $project->year }}</span></div>
  @endif
  <div class="in">
    <h3>{{ $project->name }}</h3>
    <div class="meta">{{ $project->year }}{{ $project->year && $project->client_label ? ' · ' : '' }}{{ $project->client_label }}</div>
    <p>{{ $project->description }}</p>
    @if ($project->outcome)<div class="outcome">{{ $project->outcome }}</div>@endif
    @if (count($project->tag_list))
      <div class="tags">@foreach ($project->tag_list as $t)<span class="tag">{{ $t }}</span>@endforeach</div>
    @endif
  </div>
</{{ $element }}>
