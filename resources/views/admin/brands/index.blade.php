@extends('admin.layouts.app')

@section('title', 'Brands')
@section('page_title', 'Brands Management')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="adm-card p-4">
            <h6 class="fw-bold mb-3">+ Add Brand</h6>
            <form method="POST" action="{{ route('admin.brands.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-bold">Brand Name *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Brand Logo</label>
                    <input type="file" name="logo_file" class="form-control form-control-sm" accept="image/*">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Sort Order</label>
                    <input type="number" name="sort_order" value="0" class="form-control form-control-sm">
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" checked>
                    <label class="form-check-label small fw-semibold">Featured in "Brands You Love"</label>
                </div>
                <input type="hidden" name="is_active" value="1">
                <button type="submit" class="btn btn-success w-100 fw-bold">Add Brand</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="adm-card p-3 p-md-4">
            <h6 class="fw-bold mb-3">All Brands ({{ $brands->count() }})</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Logo</th>
                            <th>Brand</th>
                            <th>Products</th>
                            <th>Featured</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($brands as $brand)
                            <tr>
                                <td><img src="{{ $brand->logo }}" alt="" style="width:42px; height:42px; border-radius:50%; object-fit:cover;"></td>
                                <td class="fw-bold">{{ $brand->name }}</td>
                                <td>{{ $brand->products_count }}</td>
                                <td><span class="badge bg-{{ $brand->is_featured ? 'success' : 'secondary' }}">{{ $brand->is_featured ? 'Yes' : 'No' }}</span></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editBrand{{ $brand->id }}">Edit</button>
                                    <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" class="d-inline" onsubmit="return confirm('Delete brand?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Del</button>
                                    </form>
                                </td>
                            </tr>

                            <div class="modal fade" id="editBrand{{ $brand->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="POST" action="{{ route('admin.brands.update', $brand) }}" enctype="multipart/form-data" class="modal-content">
                                        @csrf @method('PUT')
                                        <div class="modal-header">
                                            <h6 class="modal-title fw-bold">Edit {{ $brand->name }}</h6>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-2">
                                                <label class="form-label small fw-bold">Name</label>
                                                <input type="text" name="name" value="{{ $brand->name }}" class="form-control" required>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label small fw-bold">New Logo (optional)</label>
                                                <input type="file" name="logo_file" class="form-control form-control-sm" accept="image/*">
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label small fw-bold">Sort Order</label>
                                                <input type="number" name="sort_order" value="{{ $brand->sort_order }}" class="form-control form-control-sm">
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_featured" value="1" {{ $brand->is_featured ? 'checked' : '' }}>
                                                <label class="form-check-label small">Show in "Brands You Love"</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $brand->is_active ? 'checked' : '' }}>
                                                <label class="form-check-label small">Active</label>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="submit" class="btn btn-success btn-sm fw-bold">Save</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
