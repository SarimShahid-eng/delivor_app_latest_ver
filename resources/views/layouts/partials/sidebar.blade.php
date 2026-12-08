{{-- Sidebar navigation. The menu (items + permission checks) lives in App\Helpers\AdminMenu,
     shared with the top-menu layout (layouts/partials/topnav.blade.php). --}}
@php
    $sections = $navSections ?? \App\Helpers\AdminMenu::sections();
@endphp

<nav class="dv-sidebar__nav dv-scroll" aria-label="Main navigation">
    @foreach ($sections as $section)
        <div class="dv-nav-section">{{ $section['title'] }}</div>

        @foreach ($section['items'] as $item)
            @if ($item['children'] === [])
                <a href="{{ $item['url'] }}" class="dv-nav-link {{ $item['is_active'] ? 'is-active' : '' }}"
                    @if ($item['is_active']) aria-current="page" @endif
                    :title="collapsed ? @js($item['label']) : null">
                    <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
                    <span class="dv-nav-label">{{ $item['label'] }}</span>
                </a>
            @else
                <div x-data="{ open: {{ $item['is_active'] ? 'true' : 'false' }} }">
                    <button type="button" class="dv-nav-link {{ $item['is_active'] ? 'is-active' : '' }}"
                        @click="if (collapsed) { toggleSidebar(); open = true } else { open = !open }"
                        :aria-expanded="open.toString()" :title="collapsed ? @js($item['label']) : null">
                        <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
                        <span class="dv-nav-label">{{ $item['label'] }}</span>
                        <i class="fe-chevron-down dv-nav-caret" aria-hidden="true"></i>
                    </button>
                    <div class="dv-nav-sub" x-show="open" x-collapse @if (!$item['is_active']) x-cloak @endif>
                        @foreach ($item['children'] as $child)
                            <a href="{{ $child['url'] }}" class="{{ $child['is_active'] ? 'is-active' : '' }}"
                                @if ($child['is_active']) aria-current="page" @endif>{{ $child['label'] }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    @endforeach
</nav>
