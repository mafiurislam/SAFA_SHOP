@extends('admin.layouts.app')

@section('title', 'Orders Management')
@section('page_title', 'Orders Management')

@section('content')
<div class="adm-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div class="d-flex flex-wrap gap-2">
            @foreach(['all' => 'All', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'packed' => 'Packed', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'] as $key => $label)
                <a href="{{ route('admin.orders.index', ['status' => $key, 'q' => $search]) }}"
                   class="btn btn-sm {{ $status === $key ? ($key === 'pending' ? 'btn-danger' : 'btn-success') : 'btn-light border' }} fw-semibold">
                    {{ $label }} ({{ $statusCounts[$key] ?? 0 }})
                </a>
            @endforeach
        </div>

        <div class="d-flex gap-2">
            <form method="GET" action="{{ route('admin.orders.index') }}" class="d-flex gap-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Order #, Name, Phone...">
                <button type="submit" class="btn btn-sm btn-dark">Search</button>
            </form>
            <form method="POST" action="{{ route('admin.orders.mark_seen') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-secondary">Mark Read</button>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>Order #</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Order Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr class="{{ !$order->is_seen_by_admin ? 'table-danger' : '' }}">
                        <td class="fw-bold">
                            @if(!$order->is_seen_by_admin)
                                <span class="badge bg-danger me-1">NEW</span>
                            @endif
                            #{{ $order->order_number }}
                        </td>
                        <td>{{ $order->created_at->format('d M, h:i A') }}</td>
                        <td>
                            <div class="fw-semibold">{{ $order->customer_name }}</div>
                            <div class="text-muted">{{ $order->customer_phone }}</div>
                        </td>
                        <td>{{ $order->items->sum('quantity') }} item(s)</td>
                        <td class="fw-bold text-success">₹{{ format_inr($order->total_amount) }}</td>
                        <td>
                            <span class="badge bg-dark">{{ strtoupper($order->payment_method) }}</span>
                            <span class="badge bg-{{ $order->payment_status === 'paid' ? 'success' : 'warning text-dark' }}">{{ ucfirst($order->payment_status) }}</span>
                        </td>
                        <td>
                            <span class="badge bg-{{ $order->order_status === 'delivered' ? 'success' : ($order->order_status === 'pending' ? 'danger' : ($order->order_status === 'cancelled' ? 'secondary' : 'primary')) }}">
                                {{ ucfirst($order->order_status) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-success fw-semibold">View / Confirm</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No orders match this filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $orders->links() }}</div>
</div>
@endsection
