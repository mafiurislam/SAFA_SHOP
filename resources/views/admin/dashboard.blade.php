@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Store Dashboard Overview')

@section('content')
<!-- Colorful KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="adm-kpi" style="background: linear-gradient(135deg, #059669, #10b981);">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-semibold text-white-50">TOTAL REVENUE</span>
                <span class="material-symbols-outlined">currency_rupee</span>
            </div>
            <div class="fs-3 fw-bold">₹{{ format_inr($totalRevenue) }}</div>
            <div class="small mt-1">Today: ₹{{ format_inr($todayRevenue) }}</div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="adm-kpi" style="background: linear-gradient(135deg, {{ $pendingOrders > 0 ? '#dc2626, #f97316' : '#2563eb, #3b82f6' }});">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-semibold text-white-50">PENDING ORDERS</span>
                <span class="material-symbols-outlined">notifications_active</span>
            </div>
            <div class="fs-3 fw-bold">{{ $pendingOrders }}</div>
            <div class="small mt-1">Total Orders: {{ $totalOrders }}</div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="adm-kpi" style="background: linear-gradient(135deg, #7c3aed, #a855f7);">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-semibold text-white-50">PRODUCTS & CATS</span>
                <span class="material-symbols-outlined">inventory_2</span>
            </div>
            <div class="fs-3 fw-bold">{{ $totalProducts }}</div>
            <div class="small mt-1">{{ $totalCategories }} Main Categories</div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="adm-kpi" style="background: linear-gradient(135deg, #0284c7, #06b6d4);">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-semibold text-white-50">CUSTOMERS</span>
                <span class="material-symbols-outlined">group</span>
            </div>
            <div class="fs-3 fw-bold">{{ $totalCustomers }}</div>
            <div class="small mt-1">Registered Phone Profiles</div>
        </div>
    </div>
</div>

<!-- Quick Shortcuts -->
<div class="adm-card p-3 mb-4 d-flex flex-wrap gap-2">
    <a href="{{ route('admin.products.create') }}" class="btn btn-success btn-sm fw-semibold">+ Add Product</a>
    <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="btn btn-danger btn-sm fw-semibold">
        Pending Orders ({{ $pendingOrders }})
    </a>
    <a href="{{ route('admin.categories.index') }}" class="btn btn-primary btn-sm fw-semibold">Manage Categories</a>
    <a href="{{ route('admin.banners.index') }}" class="btn btn-warning btn-sm fw-semibold text-dark">Edit Banners & Sections</a>
    <a href="{{ route('admin.integrations.index') }}" class="btn btn-info btn-sm fw-semibold text-dark">Razorpay & Shiprocket Setup</a>
    <a href="{{ route('admin.settings.index') }}" class="btn btn-dark btn-sm fw-semibold">Logo, Header & Footer</a>
</div>

<div class="row g-4">
    <!-- Recent Orders Table -->
    <div class="col-lg-8">
        <div class="adm-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Recent Orders</h6>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-success">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Payment</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @php($palette = \App\Models\Order::statusPalette())
                        @forelse($recentOrders as $order)
                            @php($stMeta = $palette[$order->order_status] ?? $palette['pending'])
                            <tr class="{{ !$order->is_seen_by_admin ? 'table-danger' : '' }}">
                                <td class="fw-bold">
                                    @if(!$order->is_seen_by_admin)
                                        <span class="badge bg-danger me-1">NEW</span>
                                    @endif
                                    #{{ $order->order_number }}
                                </td>
                                <td>
                                    <div>{{ $order->customer_name }}</div>
                                    <div class="text-muted">{{ $order->customer_phone }}</div>
                                </td>
                                <td><span class="badge bg-secondary">{{ strtoupper($order->payment_method) }}</span></td>
                                <td class="fw-bold text-success">₹{{ format_inr($order->total_amount) }}</td>
                                <td>
                                    <span class="badge {{ $stMeta['badge'] }}">
                                        {{ $stMeta['label'] }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-success fw-semibold">View / Confirm</a>
                                        <button type="button"
                                                class="btn btn-sm btn-danger fw-semibold"
                                                data-delete-order-url="{{ route('admin.orders.destroy', $order) }}"
                                                data-delete-order-number="#{{ $order->order_number }}"
                                                data-delete-order-customer="{{ $order->customer_name }}">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No orders yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Sales Chart + Low Stock -->
    <div class="col-lg-4">
        <div class="adm-card p-4 mb-4">
            <h6 class="fw-bold mb-3">7-Day Revenue Trend</h6>
            <canvas id="admRevenueChart" height="190"></canvas>
        </div>

        <div class="adm-card p-4">
            <h6 class="fw-bold mb-3">Low Stock Alert</h6>
            @forelse($lowStockVariants as $v)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                    <div>
                        <div class="fw-semibold">{{ $v->product?->name }}</div>
                        <div class="text-muted">{{ $v->label }}</div>
                    </div>
                    <span class="badge bg-danger">{{ $v->stock }} left</span>
                </div>
            @empty
                <div class="small text-success fw-semibold">All product variants are well stocked!</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('admRevenueChart'), {
    type: 'bar',
    data: {
        labels: @json($chartLabels),
        datasets: [{
            label: 'Revenue (₹)',
            data: @json($chartValues),
            backgroundColor: '#16a34a',
            borderRadius: 6
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});
</script>
@endpush
