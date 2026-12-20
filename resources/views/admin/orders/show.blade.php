@extends('admin.layouts.app')

@section('title', 'Order #' . $order->order_number)
@section('page_title', 'Order #' . $order->order_number)

@php
    $palette = \App\Models\Order::statusPalette();
    $currentSt = $palette[$order->order_status] ?? $palette['pending'];
    $paymentPalette = [
        'pending' => ['label' => 'Pending', 'badge' => 'bg-warning text-dark', 'color' => '#d97706', 'soft' => '#fef3c7'],
        'paid' => ['label' => 'Paid', 'badge' => 'bg-success text-white', 'color' => '#16a34a', 'soft' => '#dcfce7'],
        'failed' => ['label' => 'Failed', 'badge' => 'bg-danger text-white', 'color' => '#dc2626', 'soft' => '#fee2e2'],
    ];
    $currentPay = $paymentPalette[$order->payment_status] ?? $paymentPalette['pending'];

    $prevUrl = (string) url()->previous();
    $selfPath = '/admin/orders/'.$order->id;
    $backUrl = (str_contains($prevUrl, '/admin') && ! str_contains($prevUrl, $selfPath) && ! str_contains($prevUrl, '/status'))
        ? $prevUrl
        : route('admin.orders.index');
@endphp

@section('content')
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="{{ $backUrl }}" class="btn btn-sm btn-dark fw-semibold d-inline-flex align-items-center gap-1 px-3">
            <span class="material-symbols-outlined" style="font-size:17px;">arrow_back</span>
            <span>Back</span>
        </a>
        <span id="admLiveOrderBadge" class="badge {{ $currentSt['badge'] }} fs-6 px-3 py-2">
            {{ $currentSt['label'] }}
        </span>
        <span id="admLivePaymentBadge" class="badge {{ $currentPay['badge'] }} px-2 py-2">
            Payment: {{ $currentPay['label'] }}
        </span>
    </div>

    <div class="d-flex align-items-center gap-2">
        <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-dark fw-semibold">Print Invoice</button>
        <button type="button"
                class="btn btn-sm btn-danger fw-semibold d-inline-flex align-items-center gap-1"
                data-delete-order-url="{{ route('admin.orders.destroy', $order) }}"
                data-delete-order-number="#{{ $order->order_number }}"
                data-delete-order-customer="{{ $order->customer_name }}">
            <span class="material-symbols-outlined" style="font-size:16px;">delete</span>
            <span>Delete</span>
        </button>
    </div>
</div>

<div id="admStatusLiveAlert" class="alert alert-success d-none align-items-center justify-content-between py-2 px-3 mb-3 fw-semibold" role="alert">
    <span id="admStatusLiveMsg"></span>
    <button type="button" class="btn-close btn-sm" onclick="document.getElementById('admStatusLiveAlert').classList.add('d-none')"></button>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="adm-card p-3 p-md-4 mb-4">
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

        <div class="adm-card p-3 p-md-4">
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
        <div class="adm-card p-3 p-md-4 mb-4">
            <h6 class="fw-bold mb-3">Update Order & Payment Status</h6>

            <div class="mb-3">
                <div class="small fw-bold text-muted mb-2">Quick Order Status (Tap to Apply)</div>
                <div class="row g-2" id="admQuickStatusGrid">
                    @foreach($palette as $stKey => $meta)
                        @php($isActive = $order->order_status === $stKey)
                        <div class="col-6">
                            <button type="button"
                                    class="btn btn-sm w-100 fw-bold d-flex align-items-center justify-content-center gap-1 py-2 adm-quick-status-btn"
                                    data-quick-order-status="{{ $stKey }}"
                                    style="border:2px solid {{ $meta['color'] }}; background:{{ $isActive ? $meta['color'] : $meta['soft'] }}; color:{{ $isActive ? '#fff' : $meta['color'] }}; border-radius:9px;">
                                <span class="material-symbols-outlined" style="font-size:16px;">{{ $meta['icon'] }}</span>
                                <span>{{ $meta['label'] }}</span>
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>

            <form method="POST" action="{{ route('admin.orders.status', $order) }}" id="admOrderStatusForm">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-bold">Order Status</label>
                    <select name="order_status" id="admOrderStatusSelect" class="form-select">
                        @foreach($palette as $stKey => $meta)
                            <option value="{{ $stKey }}" {{ $order->order_status === $stKey ? 'selected' : '' }}>{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Payment Status ({{ strtoupper($order->payment_method) }})</label>
                    <div class="d-flex gap-2 mb-2" id="admQuickPayGrid">
                        @foreach($paymentPalette as $pKey => $pMeta)
                            @php($isPayActive = $order->payment_status === $pKey)
                            <button type="button"
                                    class="btn btn-sm flex-fill fw-bold py-1 adm-quick-pay-btn"
                                    data-quick-payment-status="{{ $pKey }}"
                                    style="border:2px solid {{ $pMeta['color'] }}; background:{{ $isPayActive ? $pMeta['color'] : $pMeta['soft'] }}; color:{{ $isPayActive ? '#fff' : $pMeta['color'] }}; border-radius:8px;">
                                {{ $pMeta['label'] }}
                            </button>
                        @endforeach
                    </div>
                    <select name="payment_status" id="admPaymentStatusSelect" class="form-select">
                        @foreach($paymentPalette as $pKey => $pMeta)
                            <option value="{{ $pKey }}" {{ $order->payment_status === $pKey ? 'selected' : '' }}>{{ $pMeta['label'] }}</option>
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

                <button type="submit" class="btn btn-success w-100 fw-bold py-2" id="admSaveStatusBtn">Save Status</button>
            </form>
        </div>

        <div class="adm-card p-3 p-md-4 mb-3">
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

        <div class="d-grid d-lg-none">
            <a href="{{ $backUrl }}" class="btn btn-dark fw-semibold d-flex align-items-center justify-content-center gap-1 py-2">
                <span class="material-symbols-outlined" style="font-size:18px;">arrow_back</span>
                <span>Back to Orders</span>
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const orderPalette = @json($palette);
    const paymentPalette = @json($paymentPalette);
    const form = document.getElementById('admOrderStatusForm');
    const orderSelect = document.getElementById('admOrderStatusSelect');
    const paySelect = document.getElementById('admPaymentStatusSelect');
    const liveOrderBadge = document.getElementById('admLiveOrderBadge');
    const livePayBadge = document.getElementById('admLivePaymentBadge');
    const alertBox = document.getElementById('admStatusLiveAlert');
    const alertMsg = document.getElementById('admStatusLiveMsg');
    const saveBtn = document.getElementById('admSaveStatusBtn');

    function applyVisualState(orderStatus, paymentStatus) {
        if (orderSelect && orderStatus) orderSelect.value = orderStatus;
        if (paySelect && paymentStatus) paySelect.value = paymentStatus;

        const stMeta = orderPalette[orderStatus] || orderPalette.pending;
        if (liveOrderBadge && stMeta) {
            liveOrderBadge.className = `badge ${stMeta.badge} fs-6 px-3 py-2`;
            liveOrderBadge.textContent = stMeta.label;
        }

        const pMeta = paymentPalette[paymentStatus] || paymentPalette.pending;
        if (livePayBadge && pMeta) {
            livePayBadge.className = `badge ${pMeta.badge} px-2 py-2`;
            livePayBadge.textContent = `Payment: ${pMeta.label}`;
        }

        document.querySelectorAll('.adm-quick-status-btn').forEach(btn => {
            const key = btn.getAttribute('data-quick-order-status');
            const meta = orderPalette[key];
            if (!meta) return;
            const active = key === orderStatus;
            btn.style.background = active ? meta.color : meta.soft;
            btn.style.color = active ? '#fff' : meta.color;
        });

        document.querySelectorAll('.adm-quick-pay-btn').forEach(btn => {
            const key = btn.getAttribute('data-quick-payment-status');
            const meta = paymentPalette[key];
            if (!meta) return;
            const active = key === paymentStatus;
            btn.style.background = active ? meta.color : meta.soft;
            btn.style.color = active ? '#fff' : meta.color;
        });
    }

    async function saveOrderStatus(orderStatus, paymentStatus) {
        if (!form) return;
        const tokenInput = form.querySelector('input[name="_token"]');
        if (saveBtn) saveBtn.disabled = true;

        try {
            const res = await fetch(form.getAttribute('action'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': tokenInput ? tokenInput.value : '',
                },
                body: JSON.stringify({
                    order_status: orderStatus,
                    payment_status: paymentStatus,
                }),
            });

            if (!res.ok) {
                form.submit();
                return;
            }

            const data = await res.json();
            applyVisualState(data.order_status, data.payment_status);

            if (alertBox && alertMsg) {
                alertMsg.textContent = data.message || 'Status updated!';
                alertBox.classList.remove('d-none');
                alertBox.classList.add('d-flex');
            }
        } catch (err) {
            form.submit();
        } finally {
            if (saveBtn) saveBtn.disabled = false;
        }
    }

    document.querySelectorAll('.adm-quick-status-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const nextStatus = btn.getAttribute('data-quick-order-status');
            let nextPay = paySelect ? paySelect.value : 'pending';
            if (nextStatus === 'delivered' && nextPay === 'pending') {
                nextPay = 'paid';
            }
            applyVisualState(nextStatus, nextPay);
            saveOrderStatus(nextStatus, nextPay);
        });
    });

    document.querySelectorAll('.adm-quick-pay-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const nextPay = btn.getAttribute('data-quick-payment-status');
            const curStatus = orderSelect ? orderSelect.value : 'pending';
            applyVisualState(curStatus, nextPay);
            saveOrderStatus(curStatus, nextPay);
        });
    });

    form?.addEventListener('submit', (e) => {
        e.preventDefault();
        saveOrderStatus(orderSelect ? orderSelect.value : 'pending', paySelect ? paySelect.value : 'pending');
    });
})();
</script>
@endpush
