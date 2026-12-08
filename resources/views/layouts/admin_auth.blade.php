<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8" />
    <title>@yield('title') · {{ config('app.name', 'Pharmex Distribution System') }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sign in to the Pharmex Distribution System admin panel.">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0f172a">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <link rel="shortcut icon" href="{{ asset('admin_assets/images/favicon.png') }}">
    <link rel="preload" href="{{ asset('admin_assets/ui/fonts/inter-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>

    <link href="{{ asset('admin_assets/css/bundled.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin_assets/ui/delivor-ui.css') }}?v={{ filemtime(public_path('admin_assets/ui/delivor-ui.css')) }}" rel="stylesheet" type="text/css" />
    <script defer src="{{ asset('admin_assets/ui/vendor/alpine.min.js') }}"></script>
</head>

<body class="dv-body">

    <div class="dv-auth">
        <aside class="dv-auth__aside">
            <div class="dv-auth__brand">
                <span class="dv-brand-mark">PX</span>
                <strong>Pharmex Distribution System</strong>
            </div>

            <div class="dv-auth__hero">
                <h1>Run your pharma distribution from one place.</h1>
                <p>Orders from the field, routes and customers, stock batches and expiry returns — all in a single, secure workspace.</p>

                <div class="dv-auth__features">
                    <div class="dv-auth__feature"><i class="fe-shopping-cart"></i><div><strong>Orders</strong>Booked from the mobile app</div></div>
                    <div class="dv-auth__feature"><i class="fe-map"></i><div><strong>Routes &amp; towns</strong>Customers by territory</div></div>
                    <div class="dv-auth__feature"><i class="fe-rotate-ccw"></i><div><strong>Expiry returns</strong>Approve, lift and claim</div></div>
                    <div class="dv-auth__feature"><i class="fe-clipboard"></i><div><strong>Targets</strong>Monthly tasks per booker</div></div>
                </div>
            </div>

            <div class="dv-auth__foot">{{ date('Y') }} &copy; {{ config('app.name') }} · Developed by GEXTON INC</div>
        </aside>

        <main class="dv-auth__main">
            <div class="dv-auth__card">
                <div class="dv-auth__mobile-brand align-items-center" style="gap:12px">
                    <span class="dv-brand-mark">PX</span>
                    <strong style="font-size:16px">Pharmex Distribution System</strong>
                </div>

                <h2>@yield('heading', 'Welcome back')</h2>
                <p>@yield('page-heading')</p>

                @yield('content')

                @yield('after-page')
            </div>
        </main>
    </div>

    @yield('page-scripts')
</body>

</html>
