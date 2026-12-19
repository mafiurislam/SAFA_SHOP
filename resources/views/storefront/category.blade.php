@extends('storefront.layouts.app')

@section('title', $pageTitle . ' - ' . ($siteSettings['store_name'] ?? 'Safa Shop'))

@section('content')
<!-- Light Green Breadcrumb Strip -->
<div class="pm-breadcrumb-strip">
    <div class="container-fluid px-lg-4">
        @foreach($breadcrumbs as $idx => $bc)
            @if($bc['url'])
                <a href="{{ $bc['url'] }}">{{ $bc['label'] }}</a>
            @else
                <span class="fw-semibold">{{ $bc['label'] }}</span>
            @endif
            @if(!$loop->last) <span class="mx-1">/</span> @endif
        @endforeach
    </div>
</div>

<div class="container-fluid px-lg-4 py-4">
    <div class="row g-4">
        <!-- Left Sidebar (Categories Accordion + Brand Search Filter) -->
        <div class="col-lg-3 d-none d-lg-block">
            <div class="pm-sidebar-card">
                <h6 class="pm-sidebar-title">Categories</h6>
                <div>
                    @foreach($sidebarCategories as $cat)
                        @php $isOpen = $activeParent && $activeParent->id === $cat->id; @endphp
                        <div>
                            <a href="{{ route('category.show', ['slug' => $cat->slug, 'catid' => $cat->id]) }}"
                               class="pm-cat-acc-btn {{ $isOpen ? 'active' : '' }}">
                                <span>{{ $cat->name }}</span>
                                <span class="material-symbols-outlined" style="font-size:18px;">
                                    {{ $isOpen ? 'expand_more' : 'chevron_right' }}
                                </span>
                            </a>
                            @if($isOpen && $cat->activeChildren->isNotEmpty())
                                <div class="ps-2 py-2 border-bottom">
                                    <a href="{{ route('category.show', ['slug' => $cat->slug, 'catid' => $cat->id]) }}"
                                       class="pm-subcat-link {{ !$activeSub ? 'active' : '' }}">
                                        All
                                    </a>
                                    @foreach($cat->activeChildren as $sub)
                                        <a href="{{ route('category.show', ['slug' => $cat->slug, 'catid' => $cat->id, 'sub' => $sub->id]) }}"
                                           class="pm-subcat-link {{ ($activeSub && $activeSub->id === $sub->id) ? 'active' : '' }}">
                                            {{ $sub->name }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="pm-sidebar-card">
                <h6 class="pm-sidebar-title">Brands</h6>
                <input type="text" id="pmBrandFilterInput" class="form-control form-control-sm mb-2" placeholder="Search Brand">
                <form method="GET" action="{{ url()->current() }}" id="pmBrandFilterForm">
                    @if(request('sub')) <input type="hidden" name="sub" value="{{ request('sub') }}"> @endif
                    @if(request('q')) <input type="hidden" name="q" value="{{ request('q') }}"> @endif
                    @if(request('sort')) <input type="hidden" name="sort" value="{{ request('sort') }}"> @endif

                    <div style="max-height:260px; overflow-y:auto;" id="pmBrandCheckboxList">
                        @foreach($sidebarBrands as $brand)
                            <label class="d-flex align-items-center gap-2 py-1 small pm-brand-option" style="cursor:pointer;">
                                <input type="checkbox"
                                       name="brands[]"
                                       value="{{ $brand->id }}"
                                       class="form-check-input mt-0"
                                       onchange="document.getElementById('pmBrandFilterForm').submit()"
                                       {{ in_array($brand->id, array_map('intval', $selectedBrands)) ? 'checked' : '' }}>
                                <span>{{ $brand->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </form>
            </div>
        </div>

        <!-- Main Product Grid -->
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h3 class="fw-bold mb-0">{{ $pageTitle }}</h3>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-success btn-sm d-lg-none d-inline-flex align-items-center gap-1" data-bs-toggle="offcanvas" data-bs-target="#pmMobileFilterCanvas">
                        <span class="material-symbols-outlined" style="font-size:17px;">tune</span>
                        <span>Categories</span>
                    </button>
                    <form method="GET" action="{{ url()->current() }}" class="d-flex align-items-center">
                        @if(request('sub')) <input type="hidden" name="sub" value="{{ request('sub') }}"> @endif
                        @if(request('q')) <input type="hidden" name="q" value="{{ request('q') }}"> @endif
                        @foreach($selectedBrands as $sb)
                            <input type="hidden" name="brands[]" value="{{ $sb }}">
                        @endforeach
                        <select name="sort" class="pm-sort-select" onchange="this.form.submit()">
                            <option value="recommended" {{ $sort === 'recommended' ? 'selected' : '' }}>Recommended</option>
                            <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                            <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                            <option value="new" {{ $sort === 'new' ? 'selected' : '' }}>New Arrival</option>
                            <option value="offer" {{ $sort === 'offer' ? 'selected' : '' }}>Offer</option>
                        </select>
                    </form>
                </div>
            </div>

            @if($products->isEmpty())
                <div class="bg-white border rounded-3 p-5 text-center shadow-sm">
                    <span class="material-symbols-outlined text-muted" style="font-size:48px;">inventory_2</span>
                    <h5 class="mt-2 fw-bold">No products found</h5>
                    <p class="text-muted mb-3">Try clearing filters or browsing another category.</p>
                    <a href="{{ route('home') }}" class="btn btn-success">Back to Home</a>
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

<!-- Mobile Category & Brand Filter Offcanvas -->
<div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="pmMobileFilterCanvas">
    <div class="offcanvas-header text-white" style="background:var(--pm-primary);">
        <h6 class="offcanvas-title fw-bold">Categories &amp; Brands</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <h6 class="fw-bold mb-2">Categories</h6>
        <div class="mb-4">
            @foreach($sidebarCategories as $cat)
                @php $isOpen = $activeParent && $activeParent->id === $cat->id; @endphp
                <a href="{{ route('category.show', ['slug' => $cat->slug, 'catid' => $cat->id]) }}"
                   class="pm-cat-acc-btn {{ $isOpen ? 'active' : '' }}">
                    <span>{{ $cat->name }}</span>
                    <span class="material-symbols-outlined" style="font-size:18px;">{{ $isOpen ? 'expand_more' : 'chevron_right' }}</span>
                </a>
                @if($isOpen && $cat->activeChildren->isNotEmpty())
                    <div class="ps-2 py-2 border-bottom">
                        <a href="{{ route('category.show', ['slug' => $cat->slug, 'catid' => $cat->id]) }}" class="pm-subcat-link {{ !$activeSub ? 'active' : '' }}">All</a>
                        @foreach($cat->activeChildren as $sub)
                            <a href="{{ route('category.show', ['slug' => $cat->slug, 'catid' => $cat->id, 'sub' => $sub->id]) }}" class="pm-subcat-link {{ ($activeSub && $activeSub->id === $sub->id) ? 'active' : '' }}">{{ $sub->name }}</a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('pmBrandFilterInput')?.addEventListener('input', (e) => {
        const term = e.target.value.toLowerCase();
        document.querySelectorAll('.pm-brand-option').forEach((row) => {
            row.style.display = row.textContent.toLowerCase().includes(term) ? 'flex' : 'none';
        });
    });
</script>
@endpush
