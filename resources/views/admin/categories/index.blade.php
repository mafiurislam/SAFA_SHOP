@extends('admin.layouts.app')

@section('title', 'Categories')
@section('page_title', 'Categories & Subcategories')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="adm-card p-4">
            <h6 class="fw-bold mb-3">+ Add Category / Subcategory</h6>
            <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-bold">Category Name *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Parent Category (Leave blank for Main)</label>
                    <select name="parent_id" class="form-select">
                        <option value="">Main Top-Level Category</option>
                        @foreach($parents as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Upload Image</label>
                    <input type="file" name="image_file" class="form-control form-control-sm" accept="image/*">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Homepage Tab Group</label>
                    <select name="homepage_tab_group" class="form-select form-select-sm">
                        <option value="">None</option>
                        <option value="daily_essentials">Your Daily Essentials</option>
                        <option value="explore_new">Explore New Categories</option>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Sort Order</label>
                        <input type="number" name="sort_order" value="0" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_curated" value="1" id="cCurated">
                            <label class="form-check-label small fw-semibold" for="cCurated">Curated Circle</label>
                        </div>
                    </div>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="cFeat" checked>
                    <label class="form-check-label small fw-semibold" for="cFeat">Show in Shop By Category</label>
                </div>
                <input type="hidden" name="is_active" value="1">
                <button type="submit" class="btn btn-success w-100 fw-bold">Add Category</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="adm-card p-3 p-md-4">
            <h6 class="fw-bold mb-3">All Categories ({{ $categories->count() }})</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Category</th>
                            <th>Type</th>
                            <th>Tab / Curated</th>
                            <th>Active</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($categories as $cat)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $cat->image ?: '/images/store/product-placeholder.svg' }}" alt="" style="width:36px; height:36px; object-fit:contain; border-radius:6px;">
                                        <div>
                                            <div class="fw-bold">{{ $cat->name }}</div>
                                            @if($cat->parent) <div class="text-muted">Under: {{ $cat->parent->name }}</div> @endif
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-{{ $cat->parent_id ? 'secondary' : 'primary' }}">{{ $cat->parent_id ? 'Subcategory' : 'Main' }}</span></td>
                                <td>
                                    @if($cat->is_curated) <span class="badge bg-info text-dark">Curated</span> @endif
                                    @if($cat->homepage_tab_group) <span class="badge bg-warning text-dark">{{ $cat->homepage_tab_group }}</span> @endif
                                </td>
                                <td>
                                    <span class="badge bg-{{ $cat->is_active ? 'success' : 'secondary' }}">{{ $cat->is_active ? 'Yes' : 'No' }}</span>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCatModal{{ $cat->id }}">Edit</button>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $cat) }}" class="d-inline" onsubmit="return confirm('Delete category?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Del</button>
                                    </form>
                                </td>
                            </tr>

                            <!-- Edit Category Modal -->
                            <div class="modal fade" id="editCatModal{{ $cat->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="POST" action="{{ route('admin.categories.update', $cat) }}" enctype="multipart/form-data" class="modal-content">
                                        @csrf @method('PUT')
                                        <div class="modal-header">
                                            <h6 class="modal-title fw-bold">Edit {{ $cat->name }}</h6>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-2">
                                                <label class="form-label small fw-bold">Name</label>
                                                <input type="text" name="name" value="{{ $cat->name }}" class="form-control" required>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label small fw-bold">Parent</label>
                                                <select name="parent_id" class="form-select">
                                                    <option value="">Main Category</option>
                                                    @foreach($parents as $p)
                                                        @if($p->id !== $cat->id)
                                                            <option value="{{ $p->id }}" {{ $cat->parent_id === $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label small fw-bold">New Image (optional)</label>
                                                <input type="file" name="image_file" class="form-control form-control-sm" accept="image/*">
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label small fw-bold">Homepage Tab Group</label>
                                                <select name="homepage_tab_group" class="form-select form-select-sm">
                                                    <option value="">None</option>
                                                    <option value="daily_essentials" {{ $cat->homepage_tab_group === 'daily_essentials' ? 'selected' : '' }}>Your Daily Essentials</option>
                                                    <option value="explore_new" {{ $cat->homepage_tab_group === 'explore_new' ? 'selected' : '' }}>Explore New Categories</option>
                                                </select>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label small fw-bold">Sort Order</label>
                                                <input type="number" name="sort_order" value="{{ $cat->sort_order }}" class="form-control form-control-sm">
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_curated" value="1" {{ $cat->is_curated ? 'checked' : '' }}>
                                                <label class="form-check-label small">Curated Circle</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_featured" value="1" {{ $cat->is_featured ? 'checked' : '' }}>
                                                <label class="form-check-label small">Show in Shop By Category</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $cat->is_active ? 'checked' : '' }}>
                                                <label class="form-check-label small">Active</label>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="submit" class="btn btn-success btn-sm fw-bold">Save Changes</button>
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
