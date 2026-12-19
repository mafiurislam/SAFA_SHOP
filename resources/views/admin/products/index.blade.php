@extends('admin.layouts.app')

@section('title', 'Products')
@section('page_title', 'Products Catalog')

@section('content')
<div class="adm-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <form method="GET" action="{{ route('admin.products.index') }}" class="d-flex flex-wrap gap-2">
            <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search product name..." style="min-width:200px;">
            <select name="category_id" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                <option value="">All Categories</option>
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" {{ (string)$catId === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-dark">Filter</button>
        </form>
        <a href="{{ route('admin.products.create') }}" class="btn btn-success btn-sm fw-bold px-3">+ Create New Product</a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Brand</th>
                    <th>Variants & Price</th>
                    <th>Flags</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    @php $v = $product->default_variant; @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ $product->thumbnail ?: '/images/store/product-placeholder.svg' }}" alt="" style="width:44px; height:44px; object-fit:contain; border-radius:6px; border:1px solid #eee;">
                                <div>
                                    <div class="fw-bold">{{ $product->name }}</div>
                                    <div class="text-muted">{{ $product->variants->count() }} pack size(s)</div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $product->category?->name }}</td>
                        <td>{{ $product->brand?->name ?? '—' }}</td>
                        <td>
                            @if($v)
                                <span class="fw-bold text-success">₹{{ format_inr($v->selling_price) }}</span>
                                <span class="text-muted text-decoration-line-through ms-1">₹{{ format_inr($v->mrp) }}</span>
                                <div class="text-muted">{{ $v->label }} (Stock: {{ $v->stock }})</div>
                            @endif
                        </td>
                        <td>
                            @if($product->is_deal) <span class="badge bg-danger">Deal</span> @endif
                            @if($product->is_new_arrival) <span class="badge bg-info text-dark">New</span> @endif
                        </td>
                        <td>
                            <span class="badge bg-{{ $product->is_active ? 'success' : 'secondary' }}">{{ $product->is_active ? 'Active' : 'Hidden' }}</span>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete this product?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $products->links() }}</div>
</div>
@endsection
