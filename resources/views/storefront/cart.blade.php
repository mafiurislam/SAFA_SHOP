@extends('storefront.layouts.app')

@section('title', 'Cart - ' . ($siteSettings['store_name'] ?? 'Safa Shop'))
@section('body_class', 'pm-clean-bg')
@section('hide_main_header', true)
@section('hide_footer', true)
@section('hide_floating', true)

@section('content')
<div class="container py-5">
    <div class="bg-white border rounded-2 p-4 mx-auto" style="max-width:1080px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0">
                Cart <span class="text-muted fw-normal fs-5">(<span id="cartPageItemCount">{{ $summary['item_count'] }}</span>)</span>
            </h4>
            @if(!empty($summary['items']))
                <form method="POST" action="{{ route('cart.clear') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-success btn-sm px-3 fw-semibold">Clear</button>
                </form>
            @endif
        </div>

        @if(empty($summary['items']))
            <div class="text-center py-5">
                <span class="material-symbols-outlined text-muted" style="font-size:64px;">shopping_cart</span>
                <h5 class="fw-bold mt-3">Your cart is empty</h5>
                <p class="text-muted mb-4">Add fresh groceries and daily essentials to start shopping.</p>
                <a href="{{ route('home') }}" class="btn btn-success px-4 py-2 fw-semibold">Continue Shopping</a>
            </div>
        @else
            <div class="border rounded-2 p-3 mb-4" id="cartItemsContainer">
                @foreach($summary['items'] as $item)
                    <div class="row align-items-center g-3 py-3 {{ !$loop->last ? 'border-bottom' : '' }}" data-cart-row="{{ $item['variant_id'] }}">
                        <div class="col-3 col-md-2 text-center">
                            <a href="{{ route('product.show', ['slug' => $item['product_slug'], 'pid' => $item['product_id']]) }}">
                                <img src="{{ $item['image'] }}" alt="{{ $item['product_name'] }}" style="width:76px; height:76px; object-fit:contain;">
                            </a>
                        </div>
                        <div class="col-9 col-md-4">
                            <a href="{{ route('product.show', ['slug' => $item['product_slug'], 'pid' => $item['product_id']]) }}" class="fw-semibold text-dark d-block">
                                {{ $item['product_name'] }}
                            </a>
                            <div class="text-muted small">{{ $item['variant_label'] }}</div>
                        </div>
                        <div class="col-4 col-md-2">
                            <div class="fw-semibold">₹ {{ format_inr($item['unit_price']) }}</div>
                            @if($item['mrp'] > $item['unit_price'])
                                <div class="text-muted text-decoration-line-through small">₹ {{ format_inr($item['mrp']) }}</div>
                            @endif
                        </div>
                        <div class="col-4 col-md-2">
                            <div class="d-inline-flex align-items-center gap-2">
                                <button type="button" class="btn btn-success btn-sm fw-bold px-2" style="width:32px; height:32px;" data-cart-dec="{{ $item['variant_id'] }}">−</button>
                                <span class="fw-bold px-2" data-row-qty="{{ $item['variant_id'] }}">{{ $item['quantity'] }}</span>
                                <button type="button" class="btn btn-success btn-sm fw-bold px-2" style="width:32px; height:32px;" data-cart-inc="{{ $item['variant_id'] }}">+</button>
                            </div>
                        </div>
                        <div class="col-4 col-md-2 text-end d-flex flex-column flex-sm-row align-items-end align-items-sm-center justify-content-end gap-2">
                            <span class="fw-bold" data-row-total="{{ $item['variant_id'] }}">
                                ₹ {{ format_inr($item['line_total']) }}
                            </span>
                            <button type="button"
                                    class="btn btn-danger btn-sm d-inline-flex align-items-center gap-1 fw-semibold px-2 py-1"
                                    data-cart-remove="{{ $item['variant_id'] }}">
                                <span class="material-symbols-outlined" style="font-size:15px;">delete</span>
                                <span>Remove</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="row align-items-center g-4">
                <div class="col-md-6 text-center text-md-end">
                    <a href="{{ route('home') }}" class="btn btn-outline-success px-4 py-2 fw-semibold">Continue Shopping</a>
                </div>
                <div class="col-md-6">
                    <div class="border rounded-2 p-4 shadow-sm bg-white ms-md-auto" style="max-width:420px;">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <div class="fw-bold fs-5">Total</div>
                                <div class="text-muted small"><span id="cartSummaryCount">{{ $summary['item_count'] }}</span> {{ \Illuminate\Support\Str::plural('Item', $summary['item_count']) }}</div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold fs-4" id="cartSummaryTotal">₹{{ format_inr($summary['total_amount']) }}</div>
                                <div class="d-flex align-items-center justify-content-end gap-2 mt-1" id="cartSavingsWrap" style="{{ $summary['discount_total'] > 0 ? '' : 'display:none!important;' }}">
                                    <span class="badge" style="background:var(--pm-offer);" id="cartSummarySavings">₹ {{ format_inr($summary['discount_total']) }} OFF</span>
                                    <span class="text-muted text-decoration-line-through small" id="cartSummaryMrp">₹{{ number_format($summary['mrp_total'], 2) }}</span>
                                </div>
                            </div>
                        </div>
                        <a href="{{ route('checkout.index') }}" class="btn btn-success w-100 py-2 fs-6 fw-semibold">
                            Check Out
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.onCartPageUpdated = function(cart) {
        if (!cart.items || cart.items.length === 0) {
            window.location.reload();
            return;
        }
        const fmt = (n) => {
            const v = parseFloat(n || 0);
            return Math.abs(v - Math.round(v)) < 0.001 ? String(Math.round(v)) : v.toFixed(2).replace(/\.?0+$/, '');
        };
        document.getElementById('cartPageItemCount').textContent = cart.item_count;
        document.getElementById('cartSummaryCount').textContent = cart.item_count;
        document.getElementById('cartSummaryTotal').textContent = '₹' + fmt(cart.total_amount);
        document.getElementById('cartSummarySavings').textContent = '₹ ' + fmt(cart.discount_total) + ' OFF';
        document.getElementById('cartSummaryMrp').textContent = '₹' + parseFloat(cart.mrp_total).toFixed(2);

        const activeIds = new Set(cart.items.map(i => String(i.variant_id)));
        document.querySelectorAll('[data-cart-row]').forEach(row => {
            if (!activeIds.has(row.getAttribute('data-cart-row'))) {
                row.remove();
            }
        });
        cart.items.forEach(item => {
            const qtyEl = document.querySelector(`[data-row-qty="${item.variant_id}"]`);
            const totEl = document.querySelector(`[data-row-total="${item.variant_id}"]`);
            if (qtyEl) qtyEl.textContent = item.quantity;
            if (totEl) totEl.textContent = '₹ ' + fmt(item.line_total);
        });
    };
</script>
@endpush
