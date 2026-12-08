<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · {{ config('app.name', 'Pharmex Distribution System') }}</title>
    <link href="{{ asset('admin_assets/css/bundled.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('admin_assets/ui/delivor-ui.css') }}" rel="stylesheet" type="text/css" />
</head>
<body class="dv-body">
    <div class="dv-error">
        <div class="dv-error__card">
            <div class="dv-error__code">@yield('code')</div>
            <h1>@yield('title')</h1>
            <p>@yield('message')</p>
            <a href="{{ url('/admin') }}" class="btn btn-primary"><i class="fe-home mr-1"></i> Back to dashboard</a>
            <a href="javascript:history.back()" class="btn btn-secondary ml-2">Go back</a>
        </div>
    </div>
</body>
</html>
