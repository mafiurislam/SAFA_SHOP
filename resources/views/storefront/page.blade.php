@extends('storefront.layouts.app')

@section('title', $title . ' - ' . ($siteSettings['store_name'] ?? 'Safa Shop'))

@section('content')
<div class="pm-breadcrumb-strip">
    <div class="container-fluid px-lg-4">
        <a href="{{ route('home') }}">Home</a> / <span class="fw-semibold">{{ $title }}</span>
    </div>
</div>
<div class="container py-5">
    <div class="bg-white border rounded-3 p-4 p-md-5 shadow-sm">
        <h2 class="fw-bold mb-4">{{ $title }}</h2>
        <div class="text-dark" style="line-height:1.85; white-space:pre-line;">{{ $content }}</div>
    </div>
</div>
@endsection
