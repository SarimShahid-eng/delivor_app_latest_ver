{{-- GRK AFRIDI — 2026-12-07 — the old (Laravel 6) errors/503 view, for /api/* during maintenance (Rule 1). --}}
@extends('errors.legacy.minimal')

@section('title', __('Service Unavailable'))
@section('code', '503')
@section('message', __($message ?: 'Service Unavailable'))
