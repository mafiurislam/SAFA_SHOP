@extends('storefront.layouts.app')

@section('title', 'Order Confirmed - ' . ($siteSettings['store_name'] ?? 'Safa Shop'))
@section('body_class', 'pm-clean-bg')

@section('content')
<div class="container py-5" style="max-width:760px;">
    <div class="bg-white border rounded-3 p-4 p-md-5 shadow-sm text-center">
        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success" style="width:76px; height:76px;">
            <span class="material-symbols-outlined" style="font-size:42px;">check_circle</span>
        </div>
        <h2 class="fw-bold text-success mb-1">Order Placed Successfully!</h2>
        <p class="text-muted mb-4">Thank you for shopping with {{ $siteSettings['store_name'] ?? 'Safa Shop' }}.</p>

        <div class="bg-light rounded-3 p-3 text-start mb-4">
            <div class="row g-2 small">
                <div class="col-sm-6"><strong>Order Number:</strong> #{{ $order->order_number }}</div>
                <div class="col-sm-6"><strong>Payment:</strong> {{ strtoupper($order->payment_method) }} ({{ ucfirst($order->payment_status) }})</div>
                <div class="col-sm-6"><strong>Customer:</strong> {{ $order->customer_name }} ({{ $order->customer_phone }})</div>
                <div class="col-sm-6"><strong>Total Paid/Payable:</strong> <span class="text-success fw-bold">₹{{ format_inr($order->total_amount) }}</span></div>
                <div class="col-12"><strong>Delivery Address:</strong> {{ $order->delivery_address }} {{ $order->delivery_pincode ? '- '.$order->delivery_pincode : '' }}</div>
            </div>
        </div>

        <div class="text-start border rounded-3 p-3 mb-4">
            <h6 class="fw-bold mb-3">Ordered Items</h6>
            @foreach($order->items as $item)
                <div class="d-flex justify-content-between align-items-center py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ $item->product_image ?: '/images/store/product-placeholder.svg' }}" alt="" style="width:42px; height:42px; object-fit:contain;">
                        <div>
                            <div class="fw-semibold small">{{ $item->product_name }}</div>
                            <div class="text-muted" style="font-size:12px;">{{ $item->variant_label }} × {{ $item->quantity }}</div>
                        </div>
                    </div>
                    <div class="fw-semibold small">₹{{ format_inr($item->line_total) }}</div>
                </div>
            @endforeach
        </div>

        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="{{ route('customer.orders') }}" class="btn btn-outline-success px-4 fw-semibold">View My Orders</a>
            <a href="{{ route('home') }}" class="btn btn-success px-4 fw-semibold">Continue Shopping</a>
        </div>
    </div>
</div>
@endsection
