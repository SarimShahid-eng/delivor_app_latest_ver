@extends('layouts.admin')

@section('content')

@php
    $company = optional(auth()->user()->company);
@endphp

<x-page-header title="Welcome, {{ auth()->user()->full_name }}" subtitle="Company portal{{ $company->company_name ? ' · '.$company->company_name : '' }}" />

<div class="row">
    <div class="col-md-6 col-xl-4 mb-4">
        <x-stat-card label="Your products" :value="$company->company_name ?? 'Company'" icon="fe-package" tone="brand"
                     :href="route('admin.company.products')" hint="See sales value per product" />
    </div>
    <div class="col-md-6 col-xl-4 mb-4">
        <x-stat-card label="Policies & announcements" value="View" icon="fe-file-text" tone="blue"
                     :href="route('admin.policies.index')" hint="Latest bonus and policy updates" />
    </div>
</div>

@endsection
