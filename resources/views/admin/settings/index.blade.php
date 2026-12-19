@extends('admin.layouts.app')

@section('title', 'Site Settings')
@section('page_title', 'Dynamic Website Control (Header, Footer, Logo, Theme)')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="adm-card p-4">
            <h6 class="fw-bold mb-3">Brand, Header, Footer & Pricing Rules</h6>
            <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Store Name</label>
                        <input type="text" name="store_name" value="{{ $settings['store_name'] ?? 'Safa Shop' }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Support Email</label>
                        <input type="email" name="support_email" value="{{ $settings['support_email'] ?? 'support@safashop.in' }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Upload New Logo</label>
                        <input type="file" name="logo_file" class="form-control form-control-sm" accept="image/*">
                        @if(!empty($settings['logo_path']))
                            <img src="{{ $settings['logo_path'] }}" alt="Logo" class="mt-2 rounded border p-1 bg-white" style="height:42px;">
                        @endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Upload Favicon</label>
                        <input type="file" name="favicon_file" class="form-control form-control-sm" accept="image/*">
                        @if(!empty($settings['favicon_path']))
                            <img src="{{ $settings['favicon_path'] }}" alt="Favicon" class="mt-2 rounded border p-1 bg-white" style="height:32px;">
                        @endif
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Primary Theme Color</label>
                        <input type="color" name="primary_color" value="{{ $settings['primary_color'] ?? '#019147' }}" class="form-control form-control-color w-100">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Secondary/Offer Accent</label>
                        <input type="color" name="secondary_color" value="{{ $settings['secondary_color'] ?? '#d52e28' }}" class="form-control form-control-color w-100">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">WhatsApp Number (with 91)</label>
                        <input type="text" name="whatsapp_number" value="{{ $settings['whatsapp_number'] ?? '918421150928' }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Header Support Phone</label>
                        <input type="text" name="support_phone" value="{{ $settings['support_phone'] ?? '+91-8421150928' }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Footer Help Phone(s)</label>
                        <input type="text" name="footer_phones" value="{{ $settings['footer_phones'] ?? '8421150928' }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Delivery Fee (₹)</label>
                        <input type="number" step="0.01" name="delivery_fee" value="{{ $settings['delivery_fee'] ?? '0' }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Free Delivery Above (₹)</label>
                        <input type="number" step="0.01" name="free_delivery_above" value="{{ $settings['free_delivery_above'] ?? '499' }}" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Store Address (Shown in Header & Footer)</label>
                        <textarea name="store_address" rows="3" class="form-control">{{ $settings['store_address'] ?? 'Begpur, Kalna, Purba Burdwan, West Bengal' }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Copyright Text</label>
                        <input type="text" name="copyright_text" value="{{ $settings['copyright_text'] ?? '' }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Powered By Text</label>
                        <input type="text" name="powered_by_text" value="{{ $settings['powered_by_text'] ?? '' }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Privacy Policy</label>
                        <textarea name="policy_privacy" rows="2" class="form-control">{{ $settings['policy_privacy'] ?? '' }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Refund Policy</label>
                        <textarea name="policy_refund" rows="2" class="form-control">{{ $settings['policy_refund'] ?? '' }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Shipping Policy</label>
                        <textarea name="policy_shipping" rows="2" class="form-control">{{ $settings['policy_shipping'] ?? '' }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Terms & Conditions</label>
                        <textarea name="policy_terms" rows="2" class="form-control">{{ $settings['policy_terms'] ?? '' }}</textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-success px-4 py-2 fw-bold mt-4">Save Website Settings</button>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="adm-card p-4 mb-4">
            <h6 class="fw-bold mb-3">Delivery Service Areas</h6>
            <form method="POST" action="{{ route('admin.settings.areas.store') }}" class="row g-2 mb-3">
                @csrf
                <div class="col-7">
                    <input type="text" name="area_name" class="form-control form-control-sm" placeholder="Area Name" required>
                </div>
                <div class="col-5">
                    <input type="text" name="pincode" class="form-control form-control-sm" placeholder="Pincode" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">+ Add Delivery Area</button>
                </div>
            </form>
            <div style="max-height:220px; overflow-y:auto;">
                @foreach($deliveryAreas as $area)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                        <span>{{ $area->label }}</span>
                        <form method="POST" action="{{ route('admin.settings.areas.destroy', $area) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">×</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="adm-card p-4">
            <h6 class="fw-bold mb-3">Admin Login Credentials</h6>
            <form method="POST" action="{{ route('admin.settings.password') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-bold">Admin Username</label>
                    <input type="text" name="new_username" value="{{ auth('admin')->user()->username }}" class="form-control form-control-sm" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">New Password (leave blank to keep current)</label>
                    <input type="password" name="new_password" class="form-control form-control-sm" placeholder="Minimum 6 characters">
                </div>
                <button type="submit" class="btn btn-dark btn-sm w-100 fw-semibold">Update Admin Login</button>
            </form>
        </div>
    </div>
</div>
@endsection
