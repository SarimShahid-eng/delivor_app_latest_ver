@props(['title' => null, 'subtitle' => null, 'flush' => false])

<section {{ $attributes->merge(['class' => 'dv-panel']) }}>
    @if ($title || isset($actions))
        <header class="dv-panel__head">
            <div>
                @if ($title)<h2>{{ $title }}</h2>@endif
                @if ($subtitle)<p>{{ $subtitle }}</p>@endif
            </div>
            @isset($actions)
                <div class="d-flex align-items-center flex-wrap" style="gap:8px">{{ $actions }}</div>
            @endisset
        </header>
    @endif
    <div class="dv-panel__body {{ $flush ? 'dv-panel__body--flush' : '' }}">
        {{ $slot }}
    </div>
</section>
