@extends('layouts.admin_auth')
@section('title', 'Reset Password')
@section('heading', 'Reset your password')
@section('page-heading', 'Enter the email address of your account and we will send you a reset link.')

@section('content')
@if (session('status'))
    <div class="alert alert-success" role="alert">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <div class="form-group">
        <label for="email">Email address</label>
        <div class="dv-input-icon">
            <i class="fe-mail" aria-hidden="true"></i>
            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus placeholder="you@company.com">
        </div>
        @error('email')
            <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
        @enderror
    </div>

    <button type="submit" class="btn btn-primary btn-block">Send password reset link</button>
</form>
@endsection

@section('after-page')
<p class="text-center mt-4 mb-0"><a href="{{ route('login') }}"><i class="fe-arrow-left mr-1"></i>Back to sign in</a></p>
@endsection
