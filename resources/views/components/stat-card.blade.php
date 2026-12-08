@props([
    'label',
    'value' => 0,
    'icon' => 'fe-activity',
    'tone' => 'brand',      // brand | green | amber | red | blue
    'href' => null,
    'percent' => null,      // optional 0-100 progress bar
    'hint' => null,
])

@php $tag = $href ? 'a' : 'div'; @endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'dv-stat dv-tone-'.$tone]) }}>
    <div class="dv-stat__top">
        <span class="dv-stat__icon"><i class="{{ $icon }}" aria-hidden="true"></i></span>
        @if ($href)<i class="fe-arrow-right dv-stat__arrow" aria-hidden="true"></i>@endif
    </div>
    <div>
        <div class="dv-stat__label">{{ $label }}</div>
        <div class="dv-stat__value">{{ is_numeric($value) ? number_format($value) : $value }}</div>
    </div>
    @if (! is_null($percent))
        <div>
            <div class="dv-stat__bar" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                <span style="width: {{ max(0, min(100, $percent)) }}%"></span>
            </div>
            <div class="dv-stat__foot mt-2"><span>{{ $hint }}</span><span>{{ $percent }}%</span></div>
        </div>
    @elseif ($hint)
        <div class="dv-stat__foot"><span>{{ $hint }}</span></div>
    @endif
</{{ $tag }}>
