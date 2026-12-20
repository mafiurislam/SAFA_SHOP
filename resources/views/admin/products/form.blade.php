@extends('admin.layouts.app')

@section('title', $product->exists ? 'Edit Product' : 'Create Product')
@section('page_title', $product->exists ? 'Edit Product: '.$product->name : 'Create New Product')

@push('styles')
<style>
    .adm-red-upload-box {
        border: 2px dashed #dc2626;
        background: #fef2f2;
        border-radius: 10px;
        padding: 10px 12px;
        transition: border-color 0.15s, background 0.15s;
    }
    .adm-red-upload-box:hover {
        border-color: #b91c1c;
        background: #fee2e2;
    }
    .adm-red-file-input {
        width: 100%;
        font-size: 13px;
        color: #7f1d1d;
        font-weight: 600;
        background: transparent;
        border: none;
        padding: 2px 0;
        cursor: pointer;
    }
    .adm-red-file-input::file-selector-button,
    .adm-red-file-input::-webkit-file-upload-button {
        background: linear-gradient(135deg, #dc2626, #ef4444);
        color: #fff;
        border: none;
        border-radius: 7px;
        padding: 7px 14px;
        font-size: 12.5px;
        font-weight: 700;
        margin-right: 10px;
        cursor: pointer;
        box-shadow: 0 3px 10px rgba(220, 38, 38, 0.28);
        transition: transform 0.12s, background 0.15s;
    }
    .adm-red-file-input::file-selector-button:hover,
    .adm-red-file-input::-webkit-file-upload-button:hover {
        background: linear-gradient(135deg, #b91c1c, #dc2626);
    }
    .adm-upload-preview {
        margin-top: 8px;
        max-height: 90px;
        border-radius: 8px;
        border: 1px solid #fecaca;
        background: #fff;
        padding: 4px;
        object-fit: contain;
    }
</style>
@endpush

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-light border">← Back to Products</a>
</div>

<form method="POST"
      action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
      enctype="multipart/form-data">
    @csrf
    @if($product->exists) @method('PUT') @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="adm-card p-4 mb-4">
                <h6 class="fw-bold mb-3">Basic Product Information</h6>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-bold">Product Name *</label>
                        <input type="text" name="name" value="{{ old('name', $product->name) }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Category *</label>
                        <select name="category_id" class="form-select" required>
                            <option value="">Select Category</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}" {{ (int) old('category_id', $product->category_id) === $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Subcategory</label>
                        <select name="subcategory_id" class="form-select">
                            <option value="">None</option>
                            @foreach($categories as $c)
                                @foreach($c->children as $sub)
                                    <option value="{{ $sub->id }}" {{ (int) old('subcategory_id', $product->subcategory_id) === $sub->id ? 'selected' : '' }}>
                                        {{ $c->name }} → {{ $sub->name }}
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Description</label>
                        <textarea name="description" rows="3" class="form-control">{{ old('description', $product->description) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="adm-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">Pack Sizes / Variants & Pricing</h6>
                    <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="addVariantRow()">+ Add Variant</button>
                </div>

                @php
                    $variants = old('variants', $product->exists && $product->variants->isNotEmpty()
                        ? $product->variants->map(fn($v) => ['label' => $v->label, 'mrp' => $v->mrp, 'selling_price' => $v->selling_price, 'stock' => $v->stock, 'is_default' => $v->is_default])->toArray()
                        : [['label' => '100 gm', 'mrp' => 100, 'selling_price' => 90, 'stock' => 50, 'is_default' => true]]);
                @endphp

                <div id="variantsContainer">
                    @foreach($variants as $idx => $v)
                        <div class="row g-2 align-items-end border rounded p-2 mb-2 variant-row">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Pack Size</label>
                                <input type="text" name="variants[{{ $idx }}][label]" value="{{ $v['label'] }}" class="form-control form-control-sm" placeholder="e.g. 250 gm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">MRP (₹)</label>
                                <input type="number" step="0.01" name="variants[{{ $idx }}][mrp]" value="{{ $v['mrp'] }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Selling Price (₹)</label>
                                <input type="number" step="0.01" name="variants[{{ $idx }}][selling_price]" value="{{ $v['selling_price'] }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Stock</label>
                                <input type="number" name="variants[{{ $idx }}][stock]" value="{{ $v['stock'] }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-1 text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="if(document.querySelectorAll('.variant-row').length>1) this.closest('.variant-row').remove()">×</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="adm-card p-4 mb-4">
                <h6 class="fw-bold mb-3">Main Product Image</h6>
                <div class="text-center mb-3 bg-light p-2 rounded {{ $product->thumbnail ? '' : 'd-none' }}" id="mainThumbPreviewWrap">
                    <img src="{{ $product->thumbnail }}" alt="" id="mainThumbPreview" style="max-height:140px; object-fit:contain;">
                </div>
                <div class="adm-red-upload-box">
                    <label class="form-label small fw-bold text-danger d-block mb-2">Upload Main Image *</label>
                    <input type="file" name="thumbnail_file" class="adm-red-file-input" accept="image/*" onchange="previewMainImage(this)">
                </div>
            </div>

            <div class="adm-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0">Gallery Images (3+ Thumbnails)</h6>
                    <button type="button" class="btn btn-sm btn-danger fw-semibold py-0 px-2" onclick="addGalleryInputRow()">+ Add</button>
                </div>
                <p class="small text-muted mb-3">Upload at least 3 gallery thumbnails shown below the main product photo.</p>

                @if($product->exists && is_array($product->gallery) && count($product->gallery) > 0)
                    <div class="d-flex flex-wrap gap-2 mb-3" id="existingGalleryWrap">
                        @foreach($product->gallery as $gImg)
                            <div class="position-relative border rounded p-1 bg-white existing-gallery-item" style="width:72px;">
                                <img src="{{ $gImg }}" alt="" style="width:100%; height:58px; object-fit:contain;">
                                <input type="hidden" name="existing_gallery[]" value="{{ $gImg }}">
                                <button type="button"
                                        class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 d-flex align-items-center justify-content-center"
                                        style="width:18px; height:18px; font-size:12px;"
                                        title="Delete image"
                                        onclick="this.closest('.existing-gallery-item').remove()">×</button>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div id="newGalleryInputs">
                    @for($g = 1; $g <= 3; $g++)
                        <div class="adm-red-upload-box mb-2 gallery-input-row">
                            <label class="form-label small fw-bold text-danger d-block mb-1">Gallery Image #{{ $g }}</label>
                            <input type="file" name="gallery_files[]" class="adm-red-file-input" accept="image/*" onchange="previewGalleryImage(this)">
                            <img src="" alt="" class="adm-upload-preview d-none">
                        </div>
                    @endfor
                </div>
            </div>

            <div class="adm-card p-4">
                <h6 class="fw-bold mb-3">Visibility & Homepage Placement</h6>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="pActive" {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold" for="pActive">Active on Storefront</label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="is_deal" value="1" id="pDeal" {{ old('is_deal', $product->is_deal) ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold" for="pDeal">Show in Deals Page</label>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_new_arrival" value="1" id="pNew" {{ old('is_new_arrival', $product->is_new_arrival) ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold" for="pNew">Show in New Arrivals</label>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Homepage Carousel Section</label>
                    <select name="home_section" class="form-select form-select-sm">
                        <option value="">None</option>
                        <option value="quench_thirst" {{ old('home_section', $product->home_section) === 'quench_thirst' ? 'selected' : '' }}>Quench Your Thirst</option>
                        <option value="dairy_delights" {{ old('home_section', $product->home_section) === 'dairy_delights' ? 'selected' : '' }}>Dairy Delights For You</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-success w-100 py-2 fw-bold">
                    {{ $product->exists ? 'Update Product' : 'Create Product' }}
                </button>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
let vIndex = {{ count($variants) }};
function addVariantRow() {
    const html = `
        <div class="row g-2 align-items-end border rounded p-2 mb-2 variant-row">
            <div class="col-md-3">
                <label class="form-label small fw-bold">Pack Size</label>
                <input type="text" name="variants[${vIndex}][label]" class="form-control form-control-sm" placeholder="e.g. 500 gm" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">MRP (₹)</label>
                <input type="number" step="0.01" name="variants[${vIndex}][mrp]" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Selling Price (₹)</label>
                <input type="number" step="0.01" name="variants[${vIndex}][selling_price]" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Stock</label>
                <input type="number" name="variants[${vIndex}][stock]" value="50" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-1 text-end">
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.variant-row').remove()">×</button>
            </div>
        </div>`;
    document.getElementById('variantsContainer').insertAdjacentHTML('beforeend', html);
    vIndex++;
}

let galleryCount = 4;
function addGalleryInputRow() {
    const html = `
        <div class="adm-red-upload-box mb-2 gallery-input-row position-relative">
            <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1 py-0 px-1" onclick="this.closest('.gallery-input-row').remove()">×</button>
            <label class="form-label small fw-bold text-danger d-block mb-1">Gallery Image #${galleryCount}</label>
            <input type="file" name="gallery_files[]" class="adm-red-file-input" accept="image/*" onchange="previewGalleryImage(this)">
            <img src="" alt="" class="adm-upload-preview d-none">
        </div>`;
    document.getElementById('newGalleryInputs').insertAdjacentHTML('beforeend', html);
    galleryCount++;
}

function previewMainImage(input) {
    const wrap = document.getElementById('mainThumbPreviewWrap');
    const img = document.getElementById('mainThumbPreview');
    if (input.files && input.files[0] && wrap && img) {
        img.src = URL.createObjectURL(input.files[0]);
        wrap.classList.remove('d-none');
    }
}

function previewGalleryImage(input) {
    const img = input.closest('.gallery-input-row')?.querySelector('.adm-upload-preview');
    if (input.files && input.files[0] && img) {
        img.src = URL.createObjectURL(input.files[0]);
        img.classList.remove('d-none');
    }
}
</script>
@endpush
