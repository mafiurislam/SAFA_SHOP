@extends('admin.layouts.app')

@section('title', 'Hero Banners')
@section('page_title', 'Hero Banners')

@section('content')
<div class="row g-4">
    <!-- Simplified Add Hero Banner Card (Image Upload Only) -->
    <div class="col-lg-4">
        <div class="adm-card p-4">
            <h6 class="fw-bold mb-3">+ Add Hero Banner</h6>

            <form method="POST" action="{{ route('admin.banners.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="placement" value="hero">
                <input type="hidden" name="link_url" value="/deals">
                <input type="hidden" name="sort_order" value="{{ $heroBanners->count() + 1 }}">
                <input type="hidden" name="is_active" value="1">

                <div class="mb-3">
                    <label class="form-label small fw-bold">Banner Image <span class="text-danger">*</span></label>
                    <input type="file" name="image_file" class="form-control" accept="image/*" required>
                </div>

                <button type="submit" class="btn btn-success w-100 py-2 fw-bold">
                    Upload &amp; Add Hero Banner
                </button>
            </form>
        </div>
    </div>

    <!-- Existing Hero Banners (Preview + Delete) -->
    <div class="col-lg-8">
        <div class="adm-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Hero Banners ({{ $heroBanners->count() }})</h6>
                <a href="{{ route('home') }}" target="_blank" class="btn btn-sm btn-outline-success">View Live Slider ↗</a>
            </div>

            @forelse($heroBanners as $idx => $banner)
                <div class="border rounded-3 p-3 mb-3 bg-light bg-opacity-50">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-success">Slide #{{ $idx + 1 }}</span>
                        <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" onsubmit="return confirm('Delete this hero banner?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger fw-semibold">Delete</button>
                        </form>
                    </div>
                    <img src="{{ $banner->image }}" alt="Hero Banner {{ $idx + 1 }}" class="img-fluid rounded border bg-white" style="max-height:175px; width:100%; object-fit:cover;">
                </div>
            @empty
                <div class="text-center text-muted py-4">No hero banners uploaded yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
