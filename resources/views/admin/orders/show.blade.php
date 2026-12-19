@extends('admin.layouts.app')

@section('title', 'Order #' . $order->order_number)
@section('page_title', 'Order #' . $order->order_number)

@section('content')
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-light border">← Back to Orders</a>
    <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-dark">Print Invoice</button>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="adm-card p-4 mb-4">
            <h6 class="fw-bold mb-3">Ordered Items</h6>
            <div class="table-responsive">
                <table class="table align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Product</th>
                            <th>Variant</th>
                            <th>Unit Price</th>
                            <th>Qty</th>
                            <th class="text-end">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $item->product_image ?: '/images/store/product-placeholder.svg' }}" alt="" style="width:40px; height:40px; object-fit:contain;">
                                        <span class="fw-semibold">{{ $item->product_name }}</span>
                                    </div>
                                </td>
                                <td>{{ $item->variant_label }}</td>
                                <td>₹{{ format_inr($item->unit_price) }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td class="text-end fw-bold">₹{{ format_inr($item->line_total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-top mt-3 pt-3 text-end small">
                <div>Subtotal: <strong>₹{{ format_inr($order->subtotal) }}</strong></div>
                <div>Delivery Fee: <strong>₹{{ format_inr($order->delivery_fee) }}</strong></div>
                <div class="fs-5 fw-bold text-success mt-1">Total: ₹{{ format_inr($order->total_amount) }}</div>
            </div>
        </div>

        <div class="adm-card p-4">
            <h6 class="fw-bold mb-3">Customer & Delivery Details</h6>
            <div class="row g-2 small">
                <div class="col-sm-6"><strong>Name:</strong> {{ $order->customer_name }}</div>
                <div class="col-sm-6"><strong>Phone:</strong> <a href="tel:{{ $order->customer_phone }}">{{ $order->customer_phone }}</a></div>
                <div class="col-12"><strong>Address:</strong> {{ $order->delivery_address }} ({{ $order->delivery_pincode }})</div>
                <div class="col-sm-6"><strong>Area:</strong> {{ $order->delivery_area }}</div>
                <div class="col-sm-6"><strong>Mode:</strong> {{ ucfirst($order->delivery_type) }}</div>
                @if($order->notes)
                    <div class="col-12"><strong>Notes:</strong> {{ $order->notes }}</div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="adm-card p-4 mb-4">
            <h6 class="fw-bold mb-3">Update Order & Payment Status</h6>
            <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-bold">Order Status</label>
                    <select name="order_status" class="form-select">
                        @foreach(['pending', 'confirmed', 'packed', 'shipped', 'delivered', 'cancelled'] as $st)
                            <option value="{{ $st }}" {{ $order->order_status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Payment Status ({{ strtoupper($order->payment_method) }})</label>
                    <select name="payment_status" class="form-select">
                        @foreach(['pending', 'paid', 'failed'] as $pst)
                            <option value="{{ $pst }}" {{ $order->payment_status === $pst ? 'selected' : '' }}>{{ ucfirst($pst) }}</option>
                        @endforeach
                    </select>
                </div>

                @if($order->razorpay_payment_id)
                    <div class="small bg-light p-2 rounded mb-3">
                        <strong>Razorpay Payment ID:</strong><br>{{ $order->razorpay_payment_id }}
                    </div>
                @endif
                @if($order->upi_transaction_id)
                    <div class="small bg-success-subtle text-success p-2 rounded mb-3">
                        <strong>UPI / QR Reference:</strong><br>{{ $order->upi_transaction_id }}
                    </div>
                @endif

                <button type="submit" class="btn btn-success w-100 fw-bold mb-2">Save Status</button>
            </form>

            <div class="d-flex gap-2 mt-2">
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex-fill">
                    @csrf
                    <input type="hidden" name="order_status" value="confirmed">
                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">✓ Confirm</button>
                </form>
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex-fill">
                    @csrf
                    <input type="hidden" name="order_status" value="delivered">
                    <input type="hidden" name="payment_status" value="paid">
                    <button type="submit" class="btn btn-sm btn-success w-100 fw-semibold">✓ Delivered</button>
                </form>
            </div>
        </div>

        <div class="adm-card p-4">
            <h6 class="fw-bold mb-2">Shiprocket Delivery Integration</h6>
            @if($order->shiprocket_order_id)
                <div class="alert alert-success small py-2 mb-3">
                    <div><strong>Shiprocket Order ID:</strong> {{ $order->shiprocket_order_id }}</div>
                    <div><strong>Shipment ID:</strong> {{ $order->shiprocket_shipment_id }}</div>
                    @if($order->shiprocket_awb) <div><strong>AWB:</strong> {{ $order->shiprocket_awb }}</div> @endif
                    <div><strong>Status:</strong> {{ $order->shiprocket_status }}</div>
                </div>
            @endif

            @if($shiprocketConfigured)
                <form method="POST" action="{{ route('admin.orders.shiprocket', $order) }}">
                    @csrf
                    <button type="submit" class="btn btn-info text-dark w-100 fw-bold">
                        🚀 Push Order to Shiprocket
                    </button>
                </form>
            @else
                <p class="small text-muted mb-2">Shiprocket is not configured yet.</p>
                <a href="{{ route('admin.integrations.index') }}" class="btn btn-sm btn-outline-primary w-100">Configure Shiprocket API →</a>
            @endif
        </div>
    </div>
</div>
@endsection
