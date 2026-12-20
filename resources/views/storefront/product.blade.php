@extends('storefront.layouts.app')

@section('title', $product->name . ' - ' . ($siteSettings['store_name'] ?? 'Safa Shop'))

@section('content')
@php
    $defaultVariant = $product->default_variant;
    $images = $product->gallery_thumbnails;
    $qtyInCart = $defaultVariant ? ($cartSummary['variant_quantities'][$defaultVariant->id] ?? 0) : 0;
@endphp

<div class="container-fluid px-lg-5 py-3">
    <!-- Top Bar: Back + Share -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="javascript:history.back()" class="d-inline-flex align-items-center gap-2 fw-semibold text-dark fs-5">
            <span class="material-symbols-outlined">arrow_back</span>
            <span>Back</span>
        </a>
        <div class="dropdown">
            <button class="btn btn-sm btn-light border dropdown-toggle d-inline-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown">
                <span class="material-symbols-outlined" style="font-size:16px;">share</span>
                <span>Share</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item" href="https://api.whatsapp.com/send?text={{ urlencode($product->name . ' - ' . url()->current()) }}" target="_blank" rel="noopener">
                        Share on WhatsApp
                    </a>
                </li>
                <li>
                    <button type="button" class="dropdown-item" onclick="navigator.clipboard.writeText(window.location.href); alert('Product link copied!');">
                        Copy Product Link
                    </button>
                </li>
            </ul>
        </div>
    </div>

    <!-- Main 2-Column Split (Matching Reference PDP Layout & Large Gallery Card) -->
    <div class="row g-4 align-items-start">
        <!-- Left Column: Large Unified Gallery Card + Minimum 3 Thumbnails -->
        <div class="col-lg-5">
            <div class="pm-pdp-gallery-card">
                <div class="pm-pdp-main-img">
                    <img src="{{ $images[0] }}" id="pmPdpMainImg" alt="{{ $product->name }}">
                </div>
                <div class="pm-pdp-thumbs-bar">
                    <button type="button" class="pm-pdp-thumb-arrow" onclick="stepPdpThumb(-1)" aria-label="Previous image">
                        <span class="material-symbols-outlined">chevron_left</span>
                    </button>
                    <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                        @foreach($images as $idx => $img)
                            <img src="{{ $img }}"
                                 class="pm-pdp-thumb {{ $idx === 0 ? 'active' : '' }}"
                                 data-thumb-index="{{ $idx }}"
                                 onclick="selectPdpThumb({{ $idx }})"
                                 alt="{{ $product->name }} gallery {{ $idx + 1 }}">
                        @endforeach
                    </div>
                    <button type="button" class="pm-pdp-thumb-arrow" onclick="stepPdpThumb(1)" aria-label="Next image">
                        <span class="material-symbols-outlined">chevron_right</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Right Column: Buy Box -->
        <div class="col-lg-7">
            <h4 class="fw-semibold mb-1" style="font-size:24px;">{{ $product->name }}</h4>
            <div class="pm-pdp-title-divider"></div>

            @if($defaultVariant)
            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="fw-bold" style="font-size:34px; color:#111;" id="pmPdpPrice">₹{{ format_inr($defaultVariant->selling_price) }}</span>
                <div>
                    <div class="text-muted text-decoration-line-through" style="font-size:15px; {{ $defaultVariant->mrp > $defaultVariant->selling_price ? '' : 'display:none;' }}" id="pmPdpMrp">
                        ₹{{ format_inr($defaultVariant->mrp) }}
                    </div>
                    <span class="badge" style="background:var(--pm-offer); {{ $defaultVariant->discount_percent > 0 ? '' : 'display:none;' }}" id="pmPdpDisc">
                        {{ $defaultVariant->discount_percent }}% OFF
                    </span>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3 pb-2">
                <span class="fw-medium fs-6" id="pmPdpVariantLabel">{{ $defaultVariant->label }}</span>
                <div style="min-width:135px;" data-cart-control data-variant-id="{{ $defaultVariant->id }}" data-add-label="Add to Cart">
                    @if($qtyInCart > 0)
                        <div class="pm-qty-stepper">
                            <button type="button" data-cart-dec="{{ $defaultVariant->id }}">−</button>
                            <span>{{ $qtyInCart }}</span>
                            <button type="button" data-cart-inc="{{ $defaultVariant->id }}">+</button>
                        </div>
                    @else
                        <button type="button" class="pm-add-btn px-4" data-cart-add="{{ $defaultVariant->id }}">Add to Cart</button>
                    @endif
                </div>
            </div>

            <!-- Selectable Variant Cards -->
            <div class="d-flex flex-wrap gap-3 mb-4">
                @foreach($product->variants as $v)
                    <div class="pm-pdp-variant-card {{ $v->id === $defaultVariant->id ? 'selected' : '' }}"
                         data-pdp-variant
                         data-vid="{{ $v->id }}"
                         data-label="{{ $v->label }}"
                         data-price="{{ format_inr($v->selling_price) }}"
                         data-mrp="{{ format_inr($v->mrp) }}"
                         data-disc="{{ $v->discount_percent }}">
                        <div>
                            <div class="fw-semibold small mb-1">{{ $v->label }}</div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold">₹{{ format_inr($v->selling_price) }}</span>
                                @if($v->mrp > $v->selling_price)
                                    <span class="text-muted text-decoration-line-through small">₹{{ format_inr($v->mrp) }}</span>
                                @endif
                                @if($v->discount_percent > 0)
                                    <span class="badge" style="background:var(--pm-offer); font-size:10px;">{{ $v->discount_percent }}% OFF</span>
                                @endif
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-success pm-pdp-check" style="font-size:18px; {{ $v->id === $defaultVariant->id ? '' : 'visibility:hidden;' }}">check</span>
                    </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>

    <!-- Description & Disclaimer -->
    <div class="mt-5 pt-3 border-top">
        <h5 class="fw-bold mb-2">Description</h5>
        <p class="text-dark mb-4">{{ $product->description ?: $product->name }}</p>

        <h5 class="fw-bold mb-2">Disclaimer</h5>
        <p class="text-muted small mb-4">{{ $product->disclaimer }}</p>
    </div>

    @if($relatedProducts->isNotEmpty())
    <div class="mt-4 pt-3 border-top">
        <h5 class="fw-bold mb-3">Similar Products</h5>
        <div class="row g-3 row-cols-2 row-cols-md-3 row-cols-xl-6">
            @foreach($relatedProducts as $rel)
                <div class="col">
                    @include('storefront.partials.product-card', ['product' => $rel])
                </div>
            @endforeach
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    const pdpThumbs = Array.from(document.querySelectorAll('.pm-pdp-thumb'));
    let activeThumbIndex = 0;

    function selectPdpThumb(idx) {
        if (!pdpThumbs[idx]) return;
        activeThumbIndex = idx;
        document.getElementById('pmPdpMainImg').src = pdpThumbs[idx].src;
        pdpThumbs.forEach((t, i) => t.classList.toggle('active', i === idx));
    }

    function stepPdpThumb(delta) {
        if (!pdpThumbs.length) return;
        const next = (activeThumbIndex + delta + pdpThumbs.length) % pdpThumbs.length;
        selectPdpThumb(next);
    }

    document.querySelectorAll('[data-pdp-variant]').forEach((card) => {
        card.addEventListener('click', () => {
            document.querySelectorAll('[data-pdp-variant]').forEach((c) => {
                c.classList.remove('selected');
                const chk = c.querySelector('.pm-pdp-check');
                if (chk) chk.style.visibility = 'hidden';
            });
            card.classList.add('selected');
            const chk = card.querySelector('.pm-pdp-check');
            if (chk) chk.style.visibility = 'visible';

            const vid = card.dataset.vid;
            const price = card.dataset.price;
            const mrp = card.dataset.mrp;
            const disc = parseInt(card.dataset.disc || '0', 10);

            document.getElementById('pmPdpPrice').textContent = '₹' + price;
            document.getElementById('pmPdpVariantLabel').textContent = card.dataset.label;
            const mrpEl = document.getElementById('pmPdpMrp');
            mrpEl.textContent = '₹' + mrp;
            mrpEl.style.display = parseFloat(mrp) > parseFloat(price) ? 'block' : 'none';

            const discEl = document.getElementById('pmPdpDisc');
            discEl.textContent = disc + '% OFF';
            discEl.style.display = disc > 0 ? 'inline-block' : 'none';

            const wrap = document.querySelector('.col-lg-7 [data-cart-control]');
            if (wrap) {
                wrap.setAttribute('data-variant-id', vid);
                const qty = (window.PM_CART?.variant_quantities || {})[vid] || 0;
                wrap.innerHTML = qty > 0
                    ? `<div class="pm-qty-stepper"><button type="button" data-cart-dec="${vid}">−</button><span>${qty}</span><button type="button" data-cart-inc="${vid}">+</button></div>`
                    : `<button type="button" class="pm-add-btn px-4" data-cart-add="${vid}">Add to Cart</button>`;
            }
        });
    });
</script>
@endpush
