@extends('storefront.layouts.app')

@section('title', 'Checkout - ' . ($siteSettings['store_name'] ?? 'Safa Shop'))
@section('body_class', 'pm-clean-bg')
@section('hide_main_header', true)
@section('hide_floating', true)
@section('hide_mobile_nav', true)

@section('content')
<div class="container py-4" style="max-width:1100px;">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('cart.view') }}" class="btn btn-sm btn-outline-success">← Back to Cart</a>
            <h3 class="fw-bold mb-0">Checkout</h3>
        </div>
        <span class="badge bg-success-subtle text-success px-3 py-2">Logged in as {{ $user->name }} ({{ $user->phone }})</span>
    </div>

    <form id="pmCheckoutForm" method="POST" action="{{ route('checkout.place') }}">
        @csrf
        <div class="row g-4">
            <!-- Left: Auto-Filled Delivery Address & Payment Method -->
            <div class="col-lg-7">
                <div class="bg-white border rounded-3 p-4 shadow-sm mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0 d-flex align-items-center gap-2">
                            <span class="material-symbols-outlined text-success">local_shipping</span>
                            <span>1. Delivery Address (Auto-Filled)</span>
                        </h5>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('pmAddressEditBox').classList.toggle('d-none')">
                            Edit
                        </button>
                    </div>

                    <div class="p-3 rounded-3 border border-success-subtle mb-3" style="background:#f5fbf7;">
                        <div class="d-flex align-items-center gap-2 fw-bold text-dark mb-1">
                            <span class="material-symbols-outlined text-success" style="font-size:19px;">check_circle</span>
                            <span>{{ $user->name }}</span>
                            <span class="badge bg-success ms-1">{{ $user->phone }}</span>
                        </div>
                        <div class="small text-dark ps-4">
                            {{ $user->address }}{{ $user->pincode ? ' - '.$user->pincode : '' }}
                        </div>
                    </div>

                    <div id="pmAddressEditBox" class="row g-3 d-none border-top pt-3 mt-1">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Recipient Name</label>
                            <input type="text" name="customer_name" value="{{ old('customer_name', $user->name) }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Mobile Number</label>
                            <input type="tel" name="customer_phone" value="{{ old('customer_phone', $user->phone) }}" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Delivery Address</label>
                            <textarea name="delivery_address" rows="3" class="form-control" required>{{ old('delivery_address', $user->address) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Pincode</label>
                            <input type="text" name="delivery_pincode" value="{{ old('delivery_pincode', $user->pincode ?: '713409') }}" class="form-control">
                        </div>
                    </div>
                </div>

                <div class="bg-white border rounded-3 p-4 shadow-sm">
                    <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
                        <span class="material-symbols-outlined text-success">payments</span>
                        <span>2. Select Payment Method</span>
                    </h5>

                    @if(!$codEnabled && !$razorpayEnabled && !$qrEnabled)
                        <div class="alert alert-warning">No payment method is currently enabled by the store admin.</div>
                    @endif

                    @php
                        $defaultMethod = $codEnabled ? 'cod' : ($qrEnabled ? 'upi_qr' : ($razorpayEnabled ? 'razorpay' : ''));
                    @endphp

                    <div class="d-flex flex-column gap-3">
                        @if($codEnabled)
                            <label class="border rounded-3 p-3 d-flex align-items-center gap-3" style="cursor:pointer; background:#f8fffb;">
                                <input type="radio" name="payment_method" value="cod" class="form-check-input mt-0" {{ $defaultMethod === 'cod' ? 'checked' : '' }}>
                                <div>
                                    <div class="fw-bold">Cash on Delivery (COD)</div>
                                    <div class="small text-muted">Pay in cash or UPI when your order arrives at your doorstep.</div>
                                </div>
                            </label>
                        @endif

                        @if($qrEnabled)
                            <label class="border rounded-3 p-3 d-flex align-items-center gap-3" style="cursor:pointer; background:#f4fbf7;">
                                <input type="radio" name="payment_method" value="upi_qr" class="form-check-input mt-0" {{ $defaultMethod === 'upi_qr' ? 'checked' : '' }}>
                                <div class="flex-grow-1">
                                    <div class="fw-bold d-flex align-items-center flex-wrap gap-2">
                                        <span>Pay via QR Code / UPI App</span>
                                        <span class="badge bg-success">PhonePe • Google Pay • Paytm</span>
                                    </div>
                                    <div class="small text-muted">Scan QR code or pay directly from PhonePe, GPay, Paytm or any UPI app on your phone.</div>
                                </div>
                            </label>
                        @endif

                        @if($razorpayEnabled)
                            <label class="border rounded-3 p-3 d-flex align-items-center gap-3" style="cursor:pointer; background:#f8faff;">
                                <input type="radio" name="payment_method" value="razorpay" class="form-check-input mt-0" {{ $defaultMethod === 'razorpay' ? 'checked' : '' }}>
                                <div class="flex-grow-1">
                                    <div class="fw-bold d-flex align-items-center gap-2">
                                        <span>Pay Online via Razorpay</span>
                                        <span class="badge bg-primary">UPI / Cards / Netbanking</span>
                                    </div>
                                    <div class="small text-muted">Instant &amp; secure online checkout powered by Razorpay.</div>
                                </div>
                            </label>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Right: Order Summary -->
            <div class="col-lg-5">
                <div class="bg-white border rounded-3 p-4 shadow-sm">
                    <h5 class="fw-bold mb-3">Order Summary ({{ $summary['item_count'] }} {{ \Illuminate\Support\Str::plural('Item', $summary['item_count']) }})</h5>

                    <div class="mb-3" style="max-height:280px; overflow-y:auto;">
                        @foreach($summary['items'] as $item)
                            <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $item['image'] }}" alt="" style="width:42px; height:42px; object-fit:contain;">
                                    <div>
                                        <div class="small fw-semibold">{{ $item['product_name'] }}</div>
                                        <div class="text-muted" style="font-size:12px;">{{ $item['variant_label'] }} × {{ $item['quantity'] }}</div>
                                    </div>
                                </div>
                                <div class="fw-semibold small">₹{{ format_inr($item['line_total']) }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">MRP Total</span>
                        <span>₹{{ format_inr($summary['mrp_total']) }}</span>
                    </div>
                    <div class="d-flex justify-content-between small mb-2 text-success fw-semibold">
                        <span>Product Savings</span>
                        <span>− ₹{{ format_inr($summary['discount_total']) }}</span>
                    </div>
                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Delivery Fee</span>
                        <span>{{ $summary['delivery_fee'] > 0 ? '₹'.format_inr($summary['delivery_fee']) : 'FREE' }}</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fw-bold fs-5">Total Payable</span>
                        <span class="fw-bold fs-4 text-success">₹{{ format_inr($summary['total_amount']) }}</span>
                    </div>

                    <div id="pmCheckoutError" class="alert alert-danger d-none py-2 small"></div>

                    <button type="submit" id="pmPlaceOrderBtn" class="btn btn-success w-100 py-3 fw-bold fs-6" {{ (!$codEnabled && !$razorpayEnabled && !$qrEnabled) ? 'disabled' : '' }}>
                        Place Order Now
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Instant QR Code & Mobile UPI Auto-Pay Modal -->
<div class="modal fade" id="pmQrPayModal" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header text-white" style="background:var(--pm-primary);">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined">qr_code_scanner</span>
                    <span>Scan &amp; Pay via UPI</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="resetPlaceBtn()"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="small text-muted mb-1">Order #<span id="qrOrderNum" class="fw-bold text-dark"></span></div>
                <div class="fs-2 fw-bold text-success mb-3">₹<span id="qrAmountText"></span></div>

                <div id="qrImageWrap" class="mb-3 d-none">
                    <div class="d-inline-block p-2 border rounded-3 bg-white shadow-sm">
                        <img id="qrCodeImg" src="" alt="Payment QR Code" style="max-width:220px; max-height:220px; object-fit:contain;">
                    </div>
                </div>

                <div id="qrUpiInfo" class="small text-muted mb-3 d-none">
                    UPI ID: <strong id="qrUpiIdText" class="text-dark"></strong>
                </div>

                <!-- Direct Mobile UPI App Buttons -->
                <div id="qrMobileAppsWrap" class="mb-3 d-none">
                    <a id="btnPayNowAuto" href="#" class="btn btn-primary w-100 py-2 fw-bold mb-2 d-flex align-items-center justify-content-center gap-2" data-upi-launch>
                        <span class="material-symbols-outlined" style="font-size:19px;">account_balance_wallet</span>
                        <span>Pay Now (Auto-Open UPI App)</span>
                    </a>
                    <div class="small text-muted mb-2">Or choose an app directly:</div>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a id="btnPayPhonepe" href="#" class="btn btn-outline-primary btn-sm fw-bold px-3" data-upi-launch>PhonePe</a>
                        <a id="btnPayGpay" href="#" class="btn btn-outline-dark btn-sm fw-bold px-3" data-upi-launch>Google Pay</a>
                        <a id="btnPayPaytm" href="#" class="btn btn-outline-info text-dark btn-sm fw-bold px-3" data-upi-launch>Paytm</a>
                        <a id="btnPayAnyUpi" href="#" class="btn btn-outline-success btn-sm fw-bold px-3" data-upi-launch>Other UPI</a>
                    </div>
                </div>

                <div class="text-start mb-2">
                    <label class="form-label small fw-semibold">UPI Transaction / UTR Reference (Required if scanned from another phone)</label>
                    <input type="text" id="qrUtrInput" class="form-control form-control-sm" placeholder="Enter 12-digit UTR / Transaction ID">
                </div>

                <div id="qrPaymentLockHint" class="small text-danger fw-semibold mb-3">
                    Scan the QR code (and enter UTR) or tap Pay Now via your UPI app to unlock order confirmation.
                </div>

                <div id="qrConfirmErr" class="alert alert-danger d-none py-2 small"></div>

                <button type="button" id="btnConfirmUpiPaid" class="btn btn-success w-100 py-3 fw-bold fs-6 shadow-sm" disabled>
                    ✓ Payment Completed — Confirm Order
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if($razorpayEnabled)
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
@endif
<script>
let activeQrOrderNumber = '';
let upiAppLaunched = false;

function refreshConfirmUpiState() {
    const confirmBtn = document.getElementById('btnConfirmUpiPaid');
    const lockHint = document.getElementById('qrPaymentLockHint');
    const utrVal = (document.getElementById('qrUtrInput')?.value || '').trim();
    const canConfirm = upiAppLaunched || utrVal.length >= 6;
    if (confirmBtn) confirmBtn.disabled = !canConfirm;
    if (lockHint) lockHint.classList.toggle('d-none', canConfirm);
}

function markUpiAppLaunched() {
    setTimeout(() => {
        upiAppLaunched = true;
        refreshConfirmUpiState();
    }, 1500);
}

document.querySelectorAll('[data-upi-launch]').forEach((link) => {
    link.addEventListener('click', () => {
        markUpiAppLaunched();
    });
});

document.getElementById('qrUtrInput')?.addEventListener('input', refreshConfirmUpiState);

window.addEventListener('focus', () => {
    if (activeQrOrderNumber && upiAppLaunched) {
        refreshConfirmUpiState();
    }
});

document.addEventListener('visibilitychange', () => {
    if (!document.hidden && activeQrOrderNumber && upiAppLaunched) {
        refreshConfirmUpiState();
    }
});

function resetPlaceBtn() {
    const btn = document.getElementById('pmPlaceOrderBtn');
    if (btn) {
        btn.disabled = false;
        btn.textContent = 'Place Order Now';
    }
}

document.getElementById('pmCheckoutForm')?.addEventListener('submit', async (e) => {
    const method = document.querySelector('input[name="payment_method"]:checked')?.value;
    if (method === 'cod') return; // Normal form submit for COD

    e.preventDefault();
    const btn = document.getElementById('pmPlaceOrderBtn');
    const errBox = document.getElementById('pmCheckoutError');
    errBox.classList.add('d-none');
    btn.disabled = true;
    btn.textContent = method === 'upi_qr' ? 'Opening QR / UPI...' : 'Starting Razorpay...';

    const formData = new FormData(e.target);
    try {
        const res = await fetch('{{ route("checkout.place") }}', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: formData
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            throw new Error(data.message || 'Unable to start payment.');
        }

        if (data.payment_method === 'upi_qr') {
            activeQrOrderNumber = data.order_number;
            upiAppLaunched = false;
            const utrEl = document.getElementById('qrUtrInput');
            if (utrEl) utrEl.value = '';
            refreshConfirmUpiState();

            document.getElementById('qrOrderNum').textContent = data.order_number;
            document.getElementById('qrAmountText').textContent = data.amount;

            const qrWrap = document.getElementById('qrImageWrap');
            const qrImg = document.getElementById('qrCodeImg');
            if (data.qr_image) {
                qrImg.src = data.qr_image;
                qrWrap.classList.remove('d-none');
            } else {
                qrWrap.classList.add('d-none');
            }

            const upiInfo = document.getElementById('qrUpiInfo');
            const appsWrap = document.getElementById('qrMobileAppsWrap');
            if (data.upi_link) {
                document.getElementById('qrUpiIdText').textContent = data.upi_id;
                upiInfo.classList.remove('d-none');
                appsWrap.classList.remove('d-none');
                document.getElementById('btnPayNowAuto').href = data.upi_link;
                document.getElementById('btnPayGpay').href = data.gpay_link;
                document.getElementById('btnPayPhonepe').href = data.phonepe_link;
                document.getElementById('btnPayPaytm').href = data.paytm_link;
                document.getElementById('btnPayAnyUpi').href = data.upi_link;
            } else {
                upiInfo.classList.add('d-none');
                appsWrap.classList.add('d-none');
            }

            new bootstrap.Modal(document.getElementById('pmQrPayModal')).show();

            // On mobile devices, automatically open installed UPI app (single app opens directly; multiple apps show OS chooser)
            const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
            if (isMobile && data.upi_link) {
                markUpiAppLaunched();
                setTimeout(() => { window.location.href = data.upi_link; }, 350);
            }
            return;
        }

        const options = {
            ...data.razorpay,
            handler: async function (response) {
                const verifyRes = await fetch('{{ route("checkout.razorpay.verify") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        order_number: data.order_number,
                        razorpay_order_id: response.razorpay_order_id,
                        razorpay_payment_id: response.razorpay_payment_id,
                        razorpay_signature: response.razorpay_signature
                    })
                });
                const vData = await verifyRes.json();
                if (vData.ok && vData.redirect) {
                    window.location.href = vData.redirect;
                } else {
                    errBox.textContent = vData.message || 'Payment verification failed.';
                    errBox.classList.remove('d-none');
                }
            },
            modal: {
                ondismiss: function () {
                    resetPlaceBtn();
                }
            }
        };
        const rzp = new Razorpay(options);
        rzp.open();
    } catch (err) {
        errBox.textContent = err.message;
        errBox.classList.remove('d-none');
        resetPlaceBtn();
    }
});

document.getElementById('btnConfirmUpiPaid')?.addEventListener('click', async () => {
    const confirmBtn = document.getElementById('btnConfirmUpiPaid');
    const errEl = document.getElementById('qrConfirmErr');
    errEl.classList.add('d-none');
    confirmBtn.disabled = true;
    confirmBtn.textContent = 'Confirming Order...';

    try {
        const res = await fetch('{{ route("checkout.upi.confirm") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                order_number: activeQrOrderNumber,
                upi_transaction_id: document.getElementById('qrUtrInput')?.value || '',
                upi_launched: upiAppLaunched
            })
        });
        const data = await res.json();
        if (data.ok && data.redirect) {
            window.location.href = data.redirect;
        } else {
            throw new Error(data.message || 'Unable to confirm order.');
        }
    } catch (e) {
        errEl.textContent = e.message;
        errEl.classList.remove('d-none');
        confirmBtn.disabled = false;
        confirmBtn.textContent = '✓ Payment Completed — Confirm Order';
    }
});
</script>
@endpush
