@props(['title' => 'Nothing here yet', 'icon' => 'fe-inbox'])

<div {{ $attributes->merge(['class' => 'dv-empty']) }}>
    <div class="dv-empty__icon"><i class="{{ $icon }}" aria-hidden="true"></i></div>
    <strong>{{ $title }}</strong>
    @if (trim($slot) !== '')<div>{{ $slot }}</div>@endif
</div>
