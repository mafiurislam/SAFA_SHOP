@extends('storefront.layouts.app')

@section('title', 'My Orders & Profile - ' . ($siteSettings['store_name'] ?? 'Safa Shop'))

@section('content')
<div class="pm-breadcrumb-strip">
    <div class="container-fluid px-lg-4">
        <a href="{{ route('home') }}">Home</a> / <span class="fw-semibold">My Account & Orders</span>
    </div>
</div>

<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="bg-white border rounded-3 p-4 shadow-sm">
                <h5 class="fw-bold mb-3">My Profile</h5>
                <form method="POST" action="{{ route('customer.profile.update') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="name" value="{{ $user->name }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Registered Phone Number</label>
                        <input type="text" value="{{ $user->phone }}" class="form-control bg-light" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Delivery Address</label>
                        <textarea name="address" rows="3" class="form-control" required>{{ $user->address }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pincode</label>
                        <input type="text" name="pincode" value="{{ $user->pincode }}" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-success w-100 fw-semibold">Save Profile</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="bg-white border rounded-3 p-4 shadow-sm">
                <h5 class="fw-bold mb-3">My Orders</h5>
                @if($orders->isEmpty())
                    <p class="text-muted mb-0">You haven't placed any orders yet. <a href="{{ route('home') }}" class="text-success fw-semibold">Start shopping!</a></p>
                @else
                    @foreach($orders as $order)
                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom pb-2 mb-2">
                                <div>
                                    <span class="fw-bold">#{{ $order->order_number }}</span>
                                    <span class="text-muted small ms-2">{{ $order->created_at->format('d M Y, h:i A') }}</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-{{ $order->order_status === 'delivered' ? 'success' : ($order->order_status === 'cancelled' ? 'danger' : 'warning text-dark') }}">
                                        {{ ucfirst($order->order_status) }}
                                    </span>
                                    <span class="fw-bold text-success">₹{{ format_inr($order->total_amount) }}</span>
                                </div>
                            </div>
                            @foreach($order->items as $item)
                                <div class="d-flex justify-content-between small py-1">
                                    <span>{{ $item->product_name }} ({{ $item->variant_label }}) × {{ $item->quantity }}</span>
                                    <span>₹{{ format_inr($item->line_total) }}</span>
                                </div>
                            @endforeach
                            @if($order->shiprocket_awb)
                                <div class="mt-2 pt-2 border-top small text-primary">
                                    Shiprocket AWB: <strong>{{ $order->shiprocket_awb }}</strong> ({{ $order->shiprocket_courier }})
                                </div>
                            @endif
                        </div>
                    @endforeach
                    {{ $orders->links() }}
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
