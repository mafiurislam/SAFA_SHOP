@extends('admin.layouts.app')

@section('title', 'Banners & Homepage')
@section('page_title', 'Banners & Homepage Sections')

@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <div class="adm-card p-4 mb-4">
            <h6 class="fw-bold mb-3">+ Add Hero / Promo Banner</h6>
            <form method="POST" action="{{ route('admin.banners.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-bold">Placement *</label>
                    <select name="placement" class="form-select form-select-sm" required>
                        <option value="hero">Hero Top Carousel</option>
                        <option value="promo_1">Promo Banner #1 (After Shop By Category)</option>
                        <option value="promo_2">Promo Banner #2 (After Brands)</option>
                        <option value="promo_3">Promo Banner #3 (After Quench Your Thirst)</option>
                        <option value="promo_4">Promo Banner #4 (After Daily Essentials)</option>
                        <option value="promo_5">Promo Banner #5 (After Explore New)</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold">Title / Alt Text</label>
                    <input type="text" name="title" class="form-control form-control-sm">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold">Click Link URL</label>
                    <input type="text" name="link_url" value="/deals" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Banner Image *</label>
                    <input type="file" name="image_file" class="form-control form-control-sm" accept="image/*">
                </div>
                <input type="hidden" name="is_active" value="1">
                <button type="submit" class="btn btn-success w-100 fw-bold btn-sm py-2">Upload & Add Banner</button>
            </form>
        </div>

        <div class="adm-card p-4">
            <h6 class="fw-bold mb-3">Homepage Sections Control</h6>
            <form method="POST" action="{{ route('admin.sections.update') }}">
                @csrf
                @foreach($sections as $sec)
                    <div class="border rounded p-2 mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-light text-dark border">{{ $sec->key }}</span>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="sections[{{ $sec->id }}][is_active]" value="1" {{ $sec->is_active ? 'checked' : '' }}>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-9">
                                <input type="text" name="sections[{{ $sec->id }}][title]" value="{{ $sec->title }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-3">
                                <input type="number" name="sections[{{ $sec->id }}][sort_order]" value="{{ $sec->sort_order }}" class="form-control form-control-sm">
                            </div>
                        </div>
                    </div>
                @endforeach
                <button type="submit" class="btn btn-primary w-100 fw-bold btn-sm mt-2">Save Homepage Sections</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="adm-card p-4">
            <h6 class="fw-bold mb-3">Active Banners</h6>
            @foreach($banners as $banner)
                <div class="border rounded-3 p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <span class="badge bg-success">{{ strtoupper($banner->placement) }}</span>
                            <strong class="ms-2 small">{{ $banner->title ?: 'Untitled Banner' }}</strong>
                        </div>
                        <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" onsubmit="return confirm('Delete banner?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </div>
                    <img src="{{ $banner->image }}" alt="" class="img-fluid rounded mb-2" style="max-height:130px; width:100%; object-fit:cover;">
                    <form method="POST" action="{{ route('admin.banners.update', $banner) }}" enctype="multipart/form-data" class="row g-2 align-items-center">
                        @csrf @method('PUT')
                        <input type="hidden" name="placement" value="{{ $banner->placement }}">
                        <div class="col-md-4">
                            <input type="text" name="title" value="{{ $banner->title }}" class="form-control form-control-sm" placeholder="Title">
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="link_url" value="{{ $banner->link_url }}" class="form-control form-control-sm" placeholder="Link URL">
                        </div>
                        <div class="col-md-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $banner->is_active ? 'checked' : '' }}>
                                <label class="form-check-label small">On</label>
                            </div>
                        </div>
                        <div class="col-md-2 text-end">
                            <button type="submit" class="btn btn-sm btn-outline-success w-100">Save</button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
