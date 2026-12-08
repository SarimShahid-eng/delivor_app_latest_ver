{{-- Top (header) navigation, shown instead of the sidebar when the user picks the
     "top menu" layout. Same menu and permission checks as the sidebar (App\Helpers\AdminMenu).
     The first section (Overview) is shown as direct links; every other section is a dropdown. --}}
@php
    $sections = $navSections ?? \App\Helpers\AdminMenu::sections();
@endphp

<nav class="dv-topnav" aria-label="Main navigation">
    <div class="dv-topnav__inner">
        @foreach ($sections as $index => $section)
            @if ($index === 0)
                @foreach ($section['items'] as $item)
                    @if ($item['url'])
                        <a href="{{ $item['url'] }}" class="dv-topnav__link {{ $item['is_active'] ? 'is-active' : '' }}"
                            @if ($item['is_active']) aria-current="page" @endif>
                            <i class="{{ $item['icon'] }}" aria-hidden="true"></i><span>{{ $item['label'] }}</span>
                        </a>
                    @endif
                @endforeach
                @continue
            @endif

            @php
                $groups = collect($section['items'])->filter(fn($i) => $i['children'] !== []);
                $singles = collect($section['items'])->filter(fn($i) => $i['children'] === []);
                $columns = min(3, $groups->count() + ($singles->isNotEmpty() ? 1 : 0));
            @endphp

            <div class="dv-topnav__item" x-data="{ open: false }"
                @mouseenter="if (window.matchMedia('(hover: hover)').matches) open = true"
                @mouseleave="if (window.matchMedia('(hover: hover)').matches) open = false"
                @click.outside="open = false" @keydown.escape="open = false">
                <button type="button" class="dv-topnav__link {{ $section['is_active'] ? 'is-active' : '' }}"
                    @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true">
                    <i class="{{ $section['icon'] }}" aria-hidden="true"></i>
                    <span>{{ $section['title'] }}</span>
                    <i class="fe-chevron-down dv-topnav__caret" aria-hidden="true"></i>
                </button>

                <div class="dv-topnav__menu" style="--dv-cols: {{ max(1, $columns) }}" x-show="open"
                    x-transition.origin.top.left x-cloak role="menu">
                    @if ($singles->isNotEmpty())
                        <div class="dv-topnav__group">
                            @foreach ($singles as $item)
                                <a href="{{ $item['url'] }}"
                                    class="dv-topnav__entry {{ $item['is_active'] ? 'is-active' : '' }}" role="menuitem"
                                    @if ($item['is_active']) aria-current="page" @endif>
                                    <i class="{{ $item['icon'] }}" aria-hidden="true"></i>{{ $item['label'] }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                    @foreach ($groups as $item)
                        <div class="dv-topnav__group">
                            <div class="dv-topnav__heading {{ $item['is_active'] ? 'is-active' : '' }}">
                                <i class="{{ $item['icon'] }}" aria-hidden="true"></i>{{ $item['label'] }}
                            </div>
                            @foreach ($item['children'] as $child)
                                <a href="{{ $child['url'] }}"
                                    class="dv-topnav__entry is-child {{ $child['is_active'] ? 'is-active' : '' }}"
                                    role="menuitem"
                                    @if ($child['is_active']) aria-current="page" @endif>{{ $child['label'] }}</a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</nav>
