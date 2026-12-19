@php
    $variant = $product->default_variant;
    $qtyInCart = $variant ? ($cartSummary['variant_quantities'][$variant->id] ?? 0) : 0;
    $showOfferBadge = empty($hideBadge) && $variant && $variant->discount_percent > 0;
@endphp

@if($variant)
<div class="pm-prod-card">
    <span class="pm-offer-badge" style="{{ $showOfferBadge ? '' : 'display:none;' }}" data-hide-badge="{{ !empty($hideBadge) ? '1' : '0' }}">
        {{ $variant->discount_percent }}% OFF
    </span>

    <a href="{{ route('product.show', ['slug' => $product->slug, 'pid' => $product->id]) }}" class="pm-prod-img-wrap">
        <img src="{{ $product->thumbnail ?: '/images/store/product-placeholder.svg' }}" alt="{{ $product->name }}">
    </a>

    <a href="{{ route('product.show', ['slug' => $product->slug, 'pid' => $product->id]) }}" class="pm-prod-title" title="{{ $product->name }}">
        {{ $product->name }}
    </a>

    @if($product->variants->count() > 1)
        <select class="pm-variant-select" aria-label="Select pack size">
            @foreach($product->variants as $v)
                <option value="{{ $v->id }}"
                        data-mrp="{{ format_inr($v->mrp) }}"
                        data-price="{{ format_inr($v->selling_price) }}"
                        data-discount="{{ $v->discount_percent }}"
                        {{ $v->id === $variant->id ? 'selected' : '' }}>
                    {{ $v->label }}
                </option>
            @endforeach
        </select>
    @else
        <div class="pm-variant-static">{{ $variant->label }}</div>
    @endif

    <div class="pm-price-row">
        @if($variant->mrp > $variant->selling_price)
            <span class="pm-price-mrp">₹{{ format_inr($variant->mrp) }}</span>
        @else
            <span class="pm-price-mrp" style="display:none;"></span>
        @endif
        <span class="pm-price-sell">₹{{ format_inr($variant->selling_price) }}</span>
    </div>

    <div data-cart-control data-variant-id="{{ $variant->id }}" data-add-label="Add to Cart">
        @if($qtyInCart > 0)
            <div class="pm-qty-stepper">
                <button type="button" data-cart-dec="{{ $variant->id }}" aria-label="Decrease">−</button>
                <span>{{ $qtyInCart }}</span>
                <button type="button" data-cart-inc="{{ $variant->id }}" aria-label="Increase">+</button>
            </div>
        @else
            <button type="button" class="pm-add-btn" data-cart-add="{{ $variant->id }}">Add to Cart</button>
        @endif
    </div>
</div>
@endif
