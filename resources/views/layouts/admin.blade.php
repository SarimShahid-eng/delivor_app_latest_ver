<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8" />
    <title>{{ $title ?? 'Dashboard' }} · {{ config('app.name', 'Pharmex Distribution System') }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pharmex Distribution System — orders, routes, customers, stock and expiry returns management.">
    {{-- Private admin panel: keep it out of search engines --}}
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0f172a">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    {{-- custom.js historically read this (underscore) name for its AJAX header --}}
    <meta name="csrf_token" content="{{ csrf_token() }}" />

    @yield('before-css')

    <link rel="shortcut icon" href="{{ asset('admin_assets/images/favicon.png') }}">
    <link rel="preload" href="{{ asset('admin_assets/ui/fonts/inter-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>

    <!-- Theme + plugin styles (Bootstrap 4, DataTables, Select2, SweetAlert2 ...) -->
    <link href="{{ asset('admin_assets/libs/select2/select2.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin_assets/css/bundled.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin_assets/css/dianujStyles.css') }}" rel="stylesheet" type="text/css" />
    <!-- Design system -->
    <link href="{{ asset('admin_assets/ui/delivor-ui.css') }}?v={{ filemtime(public_path('admin_assets/ui/delivor-ui.css')) }}" rel="stylesheet" type="text/css" />

    <script>
        // Restore the sidebar state and the menu layout (sidebar / top menu) before first paint (no layout jump).
        try {
            if (localStorage.getItem('dv.sidebar') === '1') document.documentElement.classList.add('dv-sidebar-collapsed');
            if (localStorage.getItem('dv.layout') === 'top') document.documentElement.classList.add('dv-layout-top');
        } catch (e) {}
    </script>
    <script defer src="{{ asset('admin_assets/ui/vendor/alpine-collapse.min.js') }}"></script>
    <script defer src="{{ asset('admin_assets/ui/vendor/alpine.min.js') }}"></script>
</head>

@php
    $authUser = auth()->user();
    $initials = collect(explode(' ', trim($authUser->full_name)))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
    $hasAvatar = $authUser->image && file_exists($authUser->image);
    // One menu for both layouts (sidebar and top menu).
    $navSections = \App\Helpers\AdminMenu::sections();
@endphp

<body class="dv-body"
      x-data="{
          collapsed: document.documentElement.classList.contains('dv-sidebar-collapsed'),
          layout: document.documentElement.classList.contains('dv-layout-top') ? 'top' : 'side',
          mobileOpen: false,
          userMenu: false,
          toggleSidebar() {
              if (window.matchMedia('(max-width: 991.98px)').matches) { this.mobileOpen = !this.mobileOpen; return; }
              if (this.layout === 'top') { return; }
              this.collapsed = !this.collapsed;
              document.documentElement.classList.toggle('dv-sidebar-collapsed', this.collapsed);
              try { localStorage.setItem('dv.sidebar', this.collapsed ? '1' : '0'); } catch (e) {}
              setTimeout(() => window.dispatchEvent(new Event('resize')), 260);
          },
          // Switch the main menu between the left sidebar and a top (header) menu. Remembered in this browser.
          toggleLayout() {
              this.layout = this.layout === 'top' ? 'side' : 'top';
              this.userMenu = false;
              document.documentElement.classList.toggle('dv-layout-top', this.layout === 'top');
              try { localStorage.setItem('dv.layout', this.layout); } catch (e) {}
              setTimeout(() => window.dispatchEvent(new Event('resize')), 60);
          }
      }"
      :class="{ 'dv-sidebar-open': mobileOpen }"
      @keydown.escape.window="mobileOpen = false; userMenu = false">

    <div id="preloader" class="preloader">
        <div id="status">
            <div class="spinner">Loading...</div>
        </div>
    </div>

    <div class="dv-app" id="wrapper">

        <!-- Sidebar -->
        <aside class="dv-sidebar" aria-label="Sidebar">
            <div class="dv-sidebar__brand">
                <a href="{{ route('admin.home') }}" aria-label="{{ config('app.name') }} home">
                    <span class="dv-brand-mark">PX</span>
                    <span class="dv-brand-text">
                        <strong>Pharmex</strong>
                        <small>Distribution System</small>
                    </span>
                </a>
            </div>

            @include('layouts.partials.sidebar')

            <div class="dv-sidebar__footer">
                v{{ app()->version() }} · Laravel
            </div>
        </aside>

        <div class="dv-overlay" x-show="mobileOpen" x-transition.opacity x-cloak @click="mobileOpen = false"></div>

        <!-- Main -->
        <div class="dv-main">
            <header class="dv-topbar">
                <button type="button" class="dv-icon-btn dv-topbar__menu-btn" @click="toggleSidebar()" aria-label="Toggle navigation">
                    <i class="fe-menu" aria-hidden="true"></i>
                </button>

                {{-- Brand: only visible in the top-menu layout (the sidebar, which normally carries it, is hidden) --}}
                <a href="{{ route('admin.home') }}" class="dv-topbar__brand" aria-label="{{ config('app.name') }} home">
                    <span class="dv-brand-mark">PX</span>
                    <span class="dv-brand-text">
                        <strong>Pharmex</strong>
                        <small>Distribution System</small>
                    </span>
                </a>

                <div class="dv-topbar__title">
                    <strong>{{ $title ?? 'Dashboard' }}</strong>
                    <small>{{ now()->format('l, d M Y') }}</small>
                </div>

                <div class="dv-topbar__actions">
                    <button type="button" class="dv-icon-btn dv-layout-toggle" @click="toggleLayout()"
                            :title="layout === 'top' ? 'Show the menu as a sidebar' : 'Show the menu as a top header'"
                            :aria-label="layout === 'top' ? 'Show the menu as a sidebar' : 'Show the menu as a top header'"
                            title="Switch menu layout" aria-label="Switch menu layout">
                        <i class="fe-layout dv-when-side" aria-hidden="true"></i>
                        <i class="fe-sidebar dv-when-top" aria-hidden="true"></i>
                    </button>

                    <a href="{{ route('admin.policies.index') }}" class="dv-pill-link" title="Policies">
                        <i class="fe-file-text" aria-hidden="true"></i><span>Policies</span>
                    </a>

                    <a href="{{ route('admin.notification.all_notifications') }}" class="dv-icon-btn" title="Expiry return notifications" aria-label="Notifications">
                        <i class="fe-bell" aria-hidden="true"></i>
                        <span class="dv-dot"></span>
                    </a>

                    <div class="position-relative" @click.outside="userMenu = false">
                        <button type="button" class="dv-user" @click="userMenu = !userMenu" :aria-expanded="userMenu.toString()" aria-haspopup="true">
                            @if ($hasAvatar)
                                <img src="{{ asset($authUser->image) }}" alt="{{ $authUser->full_name }}">
                            @else
                                <span class="dv-avatar" aria-hidden="true">{{ $initials ?: 'U' }}</span>
                            @endif
                            <span class="dv-user__meta">
                                <strong>{{ $authUser->full_name }}</strong>
                                <small>{{ $authUser->user_role }}</small>
                            </span>
                            <i class="fe-chevron-down text-muted d-none d-md-inline" aria-hidden="true"></i>
                        </button>

                        <div class="dv-menu" x-show="userMenu" x-transition.origin.top.right x-cloak role="menu">
                            <div class="dv-menu__head">
                                <strong>{{ $authUser->full_name }}</strong>
                                <small>{{ $authUser->email }}</small>
                            </div>
                            <a href="{{ route('admin.change_password') }}" role="menuitem"><i class="fe-user"></i> Profile &amp; password</a>
                            <a href="#" class="d-none d-lg-flex" role="menuitem" @click.prevent="toggleLayout()">
                                <i class="fe-layout dv-when-side"></i><i class="fe-sidebar dv-when-top"></i>
                                <span x-text="layout === 'top' ? 'Menu as sidebar' : 'Menu as top header'">Switch menu layout</span>
                            </a>
                            <a href="{{ route('admin.notification.all_notifications') }}" role="menuitem"><i class="fe-bell"></i> Notifications</a>
                            <a href="{{ route('logout') }}" onclick="logout(event)" class="is-danger" role="menuitem"><i class="fe-log-out"></i> Logout</a>
                        </div>
                    </div>

                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                </div>
            </header>

            @include('layouts.partials.topnav')

            <main class="dv-content" id="main-content">
                <div class="container-fluid">
                    @yield('content')
                </div>
            </main>

            <footer class="dv-footer">
                <span>{{ date('Y') }} &copy; {{ config('app.name', 'Pharmex Distribution System') }}. All rights reserved.</span>
                <span>Designed &amp; developed by <a href="https://gexton.com" target="_blank" rel="noopener">GEXTON INC</a></span>
            </footer>
        </div>
    </div>

    <script src="{{ asset('admin_assets/js/bundled.min.js') }}"></script>
    {{-- Select2 everywhere + list-page filter bars (must load before the page scripts) --}}
    <script src="{{ asset('admin_assets/ui/dv-enhance.js') }}?v={{ filemtime(public_path('admin_assets/ui/dv-enhance.js')) }}"></script>
    <script>
        function pageloader(status) {
            if (status == 'hide') {
                $('.preloader').hide();
                $('#status').hide();
                return;
            }
            $('.preloader').show();
            $('#status').show();
        }
    </script>

    @yield('page-scripts')

    <script src="{{ asset('admin_assets/js/app.min.js') }}"></script>
    <script src="{{ asset('admin_assets/js/custom.js') }}"></script>
    <script>
        (function () {
            // Hide the preloader as soon as the page is usable.
            var hide = function () { $('#status').fadeOut(150); $('#preloader').fadeOut(200); };
            if (document.readyState === 'complete') { hide(); } else { window.addEventListener('load', hide); }
            setTimeout(hide, 4000);

            // Friendly defaults for every DataTable (pages can still override them).
            if ($.fn.dataTable) {
                $.extend(true, $.fn.dataTable.defaults, {
                    language: {
                        emptyTable: 'No records to show yet',
                        zeroRecords: 'No matching records found',
                        processing: '<span class="dv-spinner d-inline-block align-middle mr-2" style="width:18px;height:18px;border-width:2px"></span> Loading…',
                        search: '',
                        searchPlaceholder: 'Search…'
                    }
                });
            }
        })();
    </script>
    <script>
        // Runs after every page / theme script: Select2 on all dropdowns, filter bars on list pages.
        $(function () { if (window.DV && DV.boot) { DV.boot(); } });
    </script>
    <!-- Re-apply the design system after any late plugin CSS injected by pages -->
    <link href="{{ asset('admin_assets/ui/delivor-ui.css') }}?v={{ filemtime(public_path('admin_assets/ui/delivor-ui.css')) }}" rel="stylesheet" type="text/css" />
</body>

</html>
