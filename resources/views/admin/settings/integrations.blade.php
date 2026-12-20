@extends('admin.layouts.app')

@section('title', 'Payment Gateways & Shiprocket')
@section('page_title', 'Payment Methods & Delivery Partner Setup')

@section('content')
<form method="POST" action="{{ route('admin.integrations.update') }}" enctype="multipart/form-data">
    @csrf

    <div class="row g-4">
        <!-- 1. Cash on Delivery -->
        <div class="col-lg-6">
            <div class="adm-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0 text-success">Cash on Delivery (COD)</h5>
                        <div class="small text-muted">Toggle ON/OFF to show or hide Cash on Delivery on website checkout.</div>
                    </div>
                    <span class="badge bg-{{ ($settings['cod_enabled'] ?? '1') === '1' ? 'success' : 'secondary' }} fs-6">
                        {{ ($settings['cod_enabled'] ?? '1') === '1' ? 'ACTIVE' : 'OFF' }}
                    </span>
                </div>

                <div class="form-check form-switch d-flex align-items-center gap-2 p-3 bg-success-subtle rounded-3">
                    <input class="form-check-input ms-0 flex-shrink-0" type="checkbox" name="cod_enabled" value="1" id="codToggle" {{ ($settings['cod_enabled'] ?? '1') === '1' ? 'checked' : '' }}>
                    <label class="form-check-label fw-bold text-success mb-0" for="codToggle">Enable Cash on Delivery (COD)</label>
                </div>
            </div>
        </div>

        <!-- 2. QR Code / UPI Direct Payment -->
        <div class="col-lg-6">
            <div class="adm-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">QR Code / UPI Direct Pay</h5>
                        <div class="small text-muted">Upload your QR code &amp; UPI ID. Customers can scan QR or auto-open PhonePe, Google Pay, Paytm on mobile.</div>
                    </div>
                    <span class="badge bg-{{ ($settings['qr_enabled'] ?? '0') === '1' ? 'success' : 'secondary' }} fs-6">
                        {{ ($settings['qr_enabled'] ?? '0') === '1' ? 'ACTIVE' : 'OFF' }}
                    </span>
                </div>

                <div class="form-check form-switch d-flex align-items-center gap-2 mb-3 p-3 bg-light rounded-3">
                    <input class="form-check-input ms-0 flex-shrink-0" type="checkbox" name="qr_enabled" value="1" id="qrToggle" {{ ($settings['qr_enabled'] ?? '0') === '1' ? 'checked' : '' }}>
                    <label class="form-check-label fw-bold mb-0" for="qrToggle">Enable QR Code / UPI Payment</label>
                </div>

                <div class="row g-3 align-items-center">
                    <div class="col-md-8">
                        <div class="adm-red-upload-box mb-2">
                            <label class="form-label small fw-bold text-danger d-block mb-1" for="qrFileInput">Upload Payment QR Code Image (QR Code Only) *</label>
                            <input type="file"
                                   name="qr_image_file"
                                   id="qrFileInput"
                                   class="adm-red-file-input"
                                   accept="image/*"
                                   onchange="validateAndPreviewQr(this)">
                            <input type="hidden" name="qr_decoded_payload" id="qrDecodedPayload" value="{{ old('qr_decoded_payload', $settings['qr_decoded_payload'] ?? '') }}">
                        </div>
                        @error('qr_image_file')
                            <div class="alert alert-danger py-2 px-3 small fw-semibold mb-2">{{ $message }}</div>
                        @enderror
                        <div id="qrClientError" class="alert alert-danger d-none py-2 px-3 small fw-semibold mb-2"></div>
                        <div id="qrClientSuccess" class="alert alert-success d-none py-2 px-3 small fw-semibold mb-2"></div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Merchant UPI ID (Auto-filled from QR or enter manually)</label>
                            <input type="text" name="upi_id" id="upiIdInput" value="{{ old('upi_id', $settings['upi_id'] ?? '') }}" class="form-control form-control-sm" placeholder="e.g. 8421150928@ybl or shop@okaxis">
                        </div>
                        <div>
                            <label class="form-label small fw-bold">Payee / Shop Name</label>
                            <input type="text" name="upi_payee_name" id="upiPayeeInput" value="{{ old('upi_payee_name', $settings['upi_payee_name'] ?? ($settings['store_name'] ?? 'Safa Shop')) }}" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="col-md-4 text-center">
                        <div class="border rounded-3 p-2 bg-white {{ !empty($settings['qr_image_path']) ? '' : 'd-none' }}" id="qrPreviewCard">
                            <img src="{{ $settings['qr_image_path'] ?? '' }}" alt="Payment QR" id="qrPreviewImg" class="img-fluid" style="max-height:135px; object-fit:contain;">
                            <div class="small text-success fw-semibold mt-1" id="qrPreviewLabel">Uploaded QR</div>
                        </div>
                        @if(empty($settings['qr_image_path']))
                            <div class="border rounded-3 p-3 bg-light text-muted small" id="qrEmptyBox">No QR uploaded yet</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Razorpay Online Payment -->
        <div class="col-lg-6">
            <div class="adm-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0 text-primary">Razorpay Online Payment</h5>
                        <div class="small text-muted">Toggle ON/OFF and add your Razorpay API keys for UPI / Cards / Netbanking.</div>
                    </div>
                    <span class="badge bg-{{ ($settings['razorpay_enabled'] ?? '0') === '1' ? 'success' : 'secondary' }} fs-6">
                        {{ ($settings['razorpay_enabled'] ?? '0') === '1' ? 'ACTIVE' : 'OFF' }}
                    </span>
                </div>

                <div class="form-check form-switch d-flex align-items-center gap-2 mb-3 p-3 bg-light rounded-3">
                    <input class="form-check-input ms-0 flex-shrink-0" type="checkbox" name="razorpay_enabled" value="1" id="rpToggle" {{ ($settings['razorpay_enabled'] ?? '0') === '1' ? 'checked' : '' }}>
                    <label class="form-check-label fw-bold mb-0" for="rpToggle">Enable Razorpay Checkout</label>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Razorpay Key ID</label>
                    <input type="text" name="razorpay_key_id" value="{{ $settings['razorpay_key_id'] ?? '' }}" class="form-control" placeholder="rzp_live_xxxxxxxxxxxx or rzp_test_xxxxxxxxxxxx">
                </div>

                <div>
                    <label class="form-label small fw-bold">Razorpay Key Secret</label>
                    <input type="password" name="razorpay_key_secret" value="{{ $settings['razorpay_key_secret'] ?? '' }}" class="form-control" placeholder="Enter your Razorpay Key Secret">
                </div>
            </div>
        </div>

        <!-- 4. Shiprocket Delivery Partner -->
        <div class="col-lg-6">
            <div class="adm-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0 text-info">Shiprocket Delivery Partner</h5>
                        <div class="small text-muted">Connect your Shiprocket API account to push orders &amp; generate shipments in 1 click.</div>
                    </div>
                    <span class="badge bg-{{ ($settings['shiprocket_enabled'] ?? '0') === '1' ? 'success' : 'secondary' }} fs-6">
                        {{ ($settings['shiprocket_enabled'] ?? '0') === '1' ? 'ACTIVE' : 'OFF' }}
                    </span>
                </div>

                <div class="form-check form-switch d-flex align-items-center gap-2 mb-3 p-3 bg-light rounded-3">
                    <input class="form-check-input ms-0 flex-shrink-0" type="checkbox" name="shiprocket_enabled" value="1" id="srToggle" {{ ($settings['shiprocket_enabled'] ?? '0') === '1' ? 'checked' : '' }}>
                    <label class="form-check-label fw-bold mb-0" for="srToggle">Enable Shiprocket Integration</label>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Shiprocket API Email</label>
                    <input type="email" name="shiprocket_email" value="{{ $settings['shiprocket_email'] ?? '' }}" class="form-control" placeholder="api@yourcompany.com">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Shiprocket API Password</label>
                    <input type="password" name="shiprocket_password" value="{{ $settings['shiprocket_password'] ?? '' }}" class="form-control" placeholder="Enter Shiprocket API user password">
                </div>

                <div>
                    <label class="form-label small fw-bold">Pickup Location Name (as in Shiprocket)</label>
                    <input type="text" name="shiprocket_pickup_location" value="{{ $settings['shiprocket_pickup_location'] ?? 'Primary' }}" class="form-control" placeholder="Primary">
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex flex-wrap gap-3">
        <button type="submit" id="saveIntegrationsBtn" class="btn btn-success px-5 py-2 fw-bold fs-6 shadow-sm">
            Save Payment &amp; Integration Settings
        </button>
    </div>
</form>

<div class="d-flex flex-wrap gap-2 mt-3">
    <form method="POST" action="{{ route('admin.integrations.test_razorpay') }}">
        @csrf
        <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold">Verify Razorpay Keys</button>
    </form>
    <form method="POST" action="{{ route('admin.integrations.test_shiprocket') }}">
        @csrf
        <button type="submit" class="btn btn-outline-info btn-sm fw-semibold text-dark">Test Shiprocket Connection</button>
    </form>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/jsqr.js') }}"></script>
<script>
function decodeQrFromImage(imgEl) {
    if (!window.jsQR) return null;

    const attempts = [
        { sx: 0, sy: 0, sw: imgEl.naturalWidth, sh: imgEl.naturalHeight, scales: [1, 0.75, 0.5, 0.35] },
        {
            sx: Math.round(imgEl.naturalWidth * 0.1),
            sy: Math.round(imgEl.naturalHeight * 0.15),
            sw: Math.round(imgEl.naturalWidth * 0.8),
            sh: Math.round(imgEl.naturalHeight * 0.7),
            scales: [1, 0.7],
        },
    ];

    for (const region of attempts) {
        if (region.sw < 40 || region.sh < 40) continue;
        for (const s of region.scales) {
            const w = Math.max(80, Math.round(region.sw * s));
            const h = Math.max(80, Math.round(region.sh * s));
            const pad = 24;
            const canvas = document.createElement('canvas');
            canvas.width = w + pad * 2;
            canvas.height = h + pad * 2;
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            if (!ctx) continue;

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(imgEl, region.sx, region.sy, region.sw, region.sh, pad, pad, w, h);

            const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const code = window.jsQR(imgData.data, canvas.width, canvas.height, { inversionAttempts: 'attemptBoth' });
            if (code && code.data) {
                return code.data;
            }
        }
    }
    return null;
}

function validateAndPreviewQr(input) {
    const errBox = document.getElementById('qrClientError');
    const okBox = document.getElementById('qrClientSuccess');
    const payloadInput = document.getElementById('qrDecodedPayload');
    const card = document.getElementById('qrPreviewCard');
    const img = document.getElementById('qrPreviewImg');
    const label = document.getElementById('qrPreviewLabel');
    const emptyBox = document.getElementById('qrEmptyBox');
    const toggle = document.getElementById('qrToggle');
    const saveBtn = document.getElementById('saveIntegrationsBtn');

    if (errBox) errBox.classList.add('d-none');
    if (okBox) okBox.classList.add('d-none');

    if (!input.files || !input.files[0]) return;

    if (payloadInput) payloadInput.value = '';
    if (saveBtn) saveBtn.disabled = true;

    const fileUrl = URL.createObjectURL(input.files[0]);
    const testImg = new Image();
    testImg.onload = function () {
        const decoded = decodeQrFromImage(testImg);
        if (saveBtn) saveBtn.disabled = false;
        if (!decoded) {
            input.value = '';
            if (payloadInput) payloadInput.value = '';
            if (errBox) {
                errBox.textContent = 'Invalid file! Only a valid, scannable QR Code image can be uploaded. Normal photos or non-QR images are blocked.';
                errBox.classList.remove('d-none');
            }
            if (card && !@json(!empty($settings['qr_image_path']))) {
                card.classList.add('d-none');
                if (emptyBox) emptyBox.classList.remove('d-none');
            }
            URL.revokeObjectURL(fileUrl);
            return;
        }

        if (payloadInput) payloadInput.value = decoded;
        if (toggle) toggle.checked = true;

        if (/^upi:\/\/pay/i.test(decoded)) {
            try {
                const qs = decoded.split('?')[1] || '';
                const params = new URLSearchParams(qs);
                const pa = (params.get('pa') || '').trim();
                const pn = (params.get('pn') || '').trim();
                const upiEl = document.getElementById('upiIdInput');
                const payeeEl = document.getElementById('upiPayeeInput');
                if (upiEl && pa) upiEl.value = pa;
                if (payeeEl && pn) payeeEl.value = pn;
            } catch (e) {}
        }

        if (okBox) {
            okBox.textContent = '✓ Valid scannable QR Code verified! Click Save below to apply.';
            okBox.classList.remove('d-none');
        }
        if (card && img) {
            img.src = fileUrl;
            card.classList.remove('d-none');
            if (emptyBox) emptyBox.classList.add('d-none');
            if (label) label.textContent = 'Verified QR (Click Save)';
        }
    };
    testImg.onerror = function () {
        if (saveBtn) saveBtn.disabled = false;
        input.value = '';
        if (errBox) {
            errBox.textContent = 'Could not read image. Please upload a valid QR Code PNG or JPG.';
            errBox.classList.remove('d-none');
        }
        URL.revokeObjectURL(fileUrl);
    };
    testImg.src = fileUrl;
}
</script>
@endpush
