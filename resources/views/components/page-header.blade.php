@props(['title', 'subtitle' => null, 'breadcrumbs' => []])

<div {{ $attributes->merge(['class' => 'dv-page-head']) }}>
    <div>
        @if (count($breadcrumbs))
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="{{ route('admin.home') }}">Dashboard</a></li>
                @foreach ($breadcrumbs as $label => $url)
                    @if ($loop->last)
                        <li class="breadcrumb-item active">{{ is_int($label) ? $url : $label }}</li>
                    @else
                        <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                    @endif
                @endforeach
            </ol>
        @endif
        <h1>{{ $title }}</h1>
        @if ($subtitle)<p>{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)
        <div class="dv-page-head__actions">{{ $actions }}</div>
    @endisset
</div>
