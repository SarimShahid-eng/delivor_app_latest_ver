@extends('layouts.admin_auth')
@section('title', 'Login')
@section('heading', 'Sign in')
@section('page-heading', 'Enter your email address and password to access the admin panel.')

@section('content')
<form method="POST" action="{{ route('login') }}" novalidate x-data="{ show: false, busy: false }" @submit="busy = true">
    @csrf

    @if ($errors->has('active'))
        <div class="alert alert-danger d-flex align-items-start" role="alert" style="gap:10px">
            <i class="fe-alert-triangle mt-1"></i>
            <span>{{ $errors->first('active') }}</span>
        </div>
    @endif

    <div class="form-group">
        <label for="email">Email address</label>
        <div class="dv-input-icon">
            <i class="fe-mail" aria-hidden="true"></i>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus
                   class="form-control @error('email') is-invalid @enderror" placeholder="you@company.com">
        </div>
        @error('email')
            <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <div class="d-flex justify-content-between align-items-center">
            <label for="password">Password</label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="small font-weight-semibold mb-2">Forgot password?</a>
            @endif
        </div>
        <div class="dv-input-icon">
            <i class="fe-lock" aria-hidden="true"></i>
            <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password"
                   class="form-control @error('password') is-invalid @enderror" placeholder="Enter your password">
            <button type="button" @click="show = !show" :aria-label="show ? 'Hide password' : 'Show password'">
                <i :class="show ? 'fe-eye-off' : 'fe-eye'" class="fe-eye"></i>
            </button>
        </div>
        @error('password')
            <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <div class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
            <label class="custom-control-label font-weight-normal" for="remember">Keep me signed in</label>
        </div>
    </div>

    <button class="btn btn-primary btn-block" type="submit" :disabled="busy">
        <span x-show="!busy">Sign in</span>
        <span x-show="busy" x-cloak><span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>Signing in…</span>
    </button>
</form>
@endsection
