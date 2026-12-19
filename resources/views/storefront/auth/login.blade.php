@extends('storefront.layouts.app')

@section('title', 'Login - ' . ($siteSettings['store_name'] ?? 'Safa Shop'))
@section('body_class', 'pm-clean-bg')
@section('hide_main_header', true)
@section('hide_footer', true)
@section('hide_floating', true)
@section('hide_mobile_nav', true)

@section('content')
@php
    $storeName = $siteSettings['store_name'] ?? 'Safa Shop';
    $logoPath = $siteSettings['logo_path'] ?? '/images/store/safa_logo.jpg';
@endphp
<div class="container py-4 py-md-5 d-flex flex-column align-items-center justify-content-center" style="min-height:92vh; background:radial-gradient(circle at center, #eef8f2 0%, #f7fcf9 70%);">
    <!-- Circular Store Logo Above Card -->
    <div class="mb-4">
        <div class="bg-white rounded-circle shadow-sm d-flex align-items-center justify-content-center border" style="width:94px; height:94px; padding:8px;">
            <img src="{{ $logoPath }}" alt="{{ $storeName }}" style="max-width:74px; max-height:74px; object-fit:contain; border-radius:50%;">
        </div>
    </div>

    <!-- Clean Login Card matching reference screenshot -->
    <div class="bg-white rounded-2 p-4 p-md-5 w-100" style="max-width:460px; box-shadow: 0 10px 34px rgba(0,0,0,0.08); border:1px solid #eceff1;">
        <h2 class="fw-bold mb-4" style="font-size:29px; color:#111;">Login</h2>

        <form method="POST" action="{{ route('customer.login.post') }}">
            @csrf
            <label class="form-label mb-2" style="font-size:13.5px; color:#333;">Enter your mobile number</label>
            <div class="input-group mb-3" style="background:#f8f9fa; border:1px solid {{ $errors->has('phone') ? '#dc2626' : '#cfd4da' }}; border-radius:4px;">
                <span class="input-group-text bg-transparent border-0 text-muted pe-1">
                    <span class="material-symbols-outlined" style="font-size:20px;">call</span>
                </span>
                <input type="tel"
                       name="phone"
                       value="{{ old('phone') }}"
                       class="form-control border-0 bg-transparent shadow-none py-2"
                       placeholder=""
                       required
                       autofocus>
            </div>

            @error('phone')
                <div class="alert alert-danger py-2 px-3 small fw-semibold mb-3" role="alert">
                    {{ $message }}
                </div>
            @enderror

            <button type="submit" class="btn w-100 py-2 fw-semibold text-white fs-6 mb-3" style="background:var(--pm-primary); border-radius:4px; height:46px;">
                Proceed
            </button>
        </form>

        <p class="text-center mb-0" style="font-size:13px; color:#333; line-height:1.6;">
            By continuing, you agree to {{ $storeName }}'s<br>
            <a href="{{ route('page.show', 'terms-and-conditions') }}" style="color:var(--pm-primary); font-weight:500;">Conditions of Use</a>
            and
            <a href="{{ route('page.show', 'privacy-policy') }}" style="color:var(--pm-primary); font-weight:500;">Privacy Notice</a>.
        </p>

        @if(empty($hasRegistered))
            <div class="text-center border-top pt-3 mt-3">
                <span class="small text-muted">First time here?</span>
                <a href="{{ route('customer.register') }}" class="btn btn-outline-success btn-sm w-100 mt-2 fw-semibold">
                    Register (Name, Phone &amp; Address)
                </a>
            </div>
        @endif
    </div>

    <!-- Pill Home Button Below Card -->
    <a href="{{ route('home') }}" class="btn bg-white border rounded-pill px-4 py-2 mt-4 shadow-sm fw-semibold text-dark d-inline-flex align-items-center gap-2" style="min-width:130px; justify-content:center;">
        <span class="material-symbols-outlined" style="font-size:18px;">arrow_back</span>
        <span>Home</span>
    </a>
</div>
@endsection
