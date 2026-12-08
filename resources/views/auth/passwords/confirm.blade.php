@extends('layouts.admin_auth')
@section('title', 'Confirm Password')
@section('heading', 'Confirm your password')
@section('page-heading', 'Please confirm your password before continuing.')

@section('content')
<form method="POST" action="{{ route('password.confirm') }}">
    @csrf
    <div class="form-group">
        <label for="password">Password</label>
        <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="current-password">
        @error('password')
            <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
        @enderror
    </div>

    <button type="submit" class="btn btn-primary btn-block">Confirm password</button>

    @if (Route::has('password.request'))
        <p class="text-center mt-3 mb-0"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
    @endif
</form>
@endsection
