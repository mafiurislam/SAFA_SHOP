@extends('storefront.layouts.app')

@section('title', $activeCollection->name . ' - ' . ($siteSettings['store_name'] ?? 'Safa Shop'))

@section('content')
<div class="container-fluid px-lg-4 py-4">
    <div class="row g-4">
        <!-- Left Sidebar: Everyday Essentials Collection List -->
        <div class="col-lg-3 d-none d-lg-block">
            <h5 class="fw-normal mb-3" style="font-size:18px; color:#222;">Everyday Essentials</h5>
            <div class="bg-white border rounded-3 p-3 shadow-sm">
                @foreach($collections as $col)
                    @php $isActive = $col->id === $activeCollection->id; @endphp
                    <a href="{{ route('collection.show', ['slug' => $col->slug]) }}"
                       class="d-block px-3 py-2 rounded-2 mb-1 small {{ $isActive ? 'text-white fw-semibold' : 'text-dark border-bottom' }}"
                       style="{{ $isActive ? 'background:var(--pm-primary);' : '' }}">
                        {{ $col->name }}
                    </a>
                @endforeach
            </div>
        </div>

        <!-- Main Collection Grid -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3 d-lg-none">
                <span class="small fw-bold text-muted">Everyday Essentials</span>
                <button type="button" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="offcanvas" data-bs-target="#pmMobileColCanvas">
                    <span class="material-symbols-outlined" style="font-size:17px;">grid_view</span>
                    <span>Collections</span>
                </button>
            </div>
            <h1 class="fw-bold text-center mb-4" style="font-size:clamp(24px, 2.6vw, 34px);">{{ $activeCollection->name }}</h1>

            @if($products->isEmpty())
                <div class="bg-white border rounded-3 p-5 text-center shadow-sm">
                    <h5 class="fw-bold">Products coming soon in {{ $activeCollection->name }}</h5>
                    <a href="{{ route('home') }}" class="btn btn-success mt-3">Back to Home</a>
                </div>
            @else
                <div class="row g-2 g-md-3 row-cols-2 row-cols-md-3 row-cols-xl-4">
                    @foreach($products as $product)
                        <div class="col">
                            @include('storefront.partials.product-card', ['product' => $product])
                        </div>
                    @endforeach
                </div>

                @if($products->hasPages())
                    <div class="d-flex justify-content-center align-items-center gap-2 mt-4">
                        @if($products->previousPageUrl())
                            <a href="{{ $products->previousPageUrl() }}" class="btn btn-outline-success btn-sm px-3">← Previous</a>
                        @endif
                        @if($products->nextPageUrl())
                            <a href="{{ $products->nextPageUrl() }}" class="btn btn-success px-4 fw-semibold">Load more</a>
                        @endif
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>

<!-- Mobile Collections Offcanvas -->
<div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="pmMobileColCanvas">
    <div class="offcanvas-header text-white" style="background:var(--pm-primary);">
        <h6 class="offcanvas-title fw-bold">Everyday Essentials</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        @foreach($collections as $col)
            @php $isActive = $col->id === $activeCollection->id; @endphp
            <a href="{{ route('collection.show', ['slug' => $col->slug]) }}"
               class="d-block px-3 py-2 rounded-2 mb-1 small {{ $isActive ? 'text-white fw-semibold' : 'text-dark border-bottom' }}"
               style="{{ $isActive ? 'background:var(--pm-primary);' : '' }}">
                {{ $col->name }}
            </a>
        @endforeach
    </div>
</div>
@endsection
