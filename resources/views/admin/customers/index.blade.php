@extends('admin.layouts.app')

@section('title', 'Customers')
@section('page_title', 'Registered Customers')

@section('content')
<div class="adm-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h6 class="fw-bold mb-0">Registered Customer Profiles ({{ $customers->total() }})</h6>
        <form method="GET" action="{{ route('admin.customers.index') }}" class="d-flex gap-2">
            <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Name, Phone, Address...">
            <button type="submit" class="btn btn-sm btn-dark">Search</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Phone Number</th>
                    <th>Delivery Address</th>
                    <th>Orders</th>
                    <th>Total Spent</th>
                    <th>Joined</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $c)
                    <tr>
                        <td class="fw-bold">{{ $c->name }}</td>
                        <td><span class="badge bg-success-subtle text-success">{{ $c->phone }}</span></td>
                        <td>{{ $c->address }} {{ $c->pincode ? '('.$c->pincode.')' : '' }}</td>
                        <td>{{ $c->orders_count }}</td>
                        <td class="fw-bold">₹{{ format_inr($c->orders_sum_total_amount ?? 0) }}</td>
                        <td>{{ $c->created_at->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No registered customers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $customers->links() }}</div>
</div>
@endsection
