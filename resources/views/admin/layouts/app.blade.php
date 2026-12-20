<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Dashboard') - {{ $siteSettings['store_name'] ?? 'Safa Shop' }}</title>
    <link rel="icon" href="{{ $siteSettings['favicon_path'] ?? '/images/store/safa_logo.jpg' }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Display:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Red Hat Display', system-ui, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            overflow-x: hidden;
        }
        .adm-sidebar {
            width: 264px;
            min-height: 100vh;
            background: linear-gradient(180deg, #0b2e1e 0%, #0d4a2d 55%, #0a3622 100%);
            color: #fff;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            display: flex;
            flex-direction: column;
            transition: left 0.22s ease;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.12);
        }
        .adm-main {
            margin-left: 264px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .adm-topbar {
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 24px;
            position: sticky;
            top: 0;
            z-index: 1020;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .adm-nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 16px;
            margin: 3px 12px;
            border-radius: 10px;
            color: rgba(255, 255, 255, 0.85);
            text-decoration: none;
            font-weight: 500;
            font-size: 14.5px;
            transition: all 0.15s;
        }
        .adm-nav-link:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
        }
        .adm-nav-link.active {
            background: linear-gradient(90deg, #16a34a, #22c55e);
            color: #fff;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.35);
        }
        .adm-nav-left {
            display: flex;
            align-items: center;
            gap: 11px;
        }
        .adm-pulse-badge {
            background: #ef4444;
            color: #fff;
            font-size: 11px;
            font-weight: 800;
            padding: 2px 8px;
            border-radius: 999px;
            animation: admPulse 1.6s infinite;
        }
        @keyframes admPulse {
            0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
            70% { box-shadow: 0 0 0 8px rgba(239, 68, 68, 0); }
            100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }
        .adm-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }
        .adm-kpi {
            border-radius: 16px;
            color: #fff;
            padding: 20px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }
        .adm-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            z-index: 1035;
            display: none;
        }
        .adm-backdrop.open { display: block; }

        @media (max-width: 991px) {
            .adm-sidebar { left: -275px; }
            .adm-sidebar.open { left: 0; }
            .adm-main { margin-left: 0; padding-bottom: 70px; }
            .adm-topbar { padding: 10px 14px; }
        }
        .adm-mobile-bottom {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #fff;
            border-top: 1px solid #e2e8f0;
            z-index: 1025;
            display: none;
            justify-content: space-around;
            padding: 6px 0;
        }
        @media (max-width: 991px) {
            .adm-mobile-bottom { display: flex; }
        }
        .adm-mobile-bottom a {
            text-decoration: none;
            color: #475569;
            font-size: 11px;
            font-weight: 600;
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
        }
        .adm-mobile-bottom a.active { color: #019147; }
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
    @stack('styles')
</head>
<body>

<div class="adm-backdrop" id="admBackdrop" onclick="toggleAdminSidebar(false)"></div>

<aside class="adm-sidebar" id="admSidebar">
    <div class="p-3 d-flex align-items-center justify-content-between border-bottom border-white border-opacity-10">
        <div class="d-flex align-items-center gap-2">
            <div class="bg-white rounded-2 p-1">
                <img src="{{ $siteSettings['logo_path'] ?? '/images/store/safa_logo.jpg' }}" alt="Logo" style="height:30px;">
            </div>
            <div>
                <div class="fw-bold" style="font-size:15px;">{{ $siteSettings['store_name'] ?? 'Safa Shop' }}</div>
                <div class="text-white-50" style="font-size:11px;">Admin Control Center</div>
            </div>
        </div>
        <button type="button" class="btn btn-sm text-white d-lg-none" onclick="toggleAdminSidebar(false)">
            <span class="material-symbols-outlined">close</span>
        </button>
    </div>

    <div class="py-3 flex-grow-1 overflow-y-auto">
        <a href="{{ route('admin.dashboard') }}" class="adm-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <span class="adm-nav-left"><span class="material-symbols-outlined">dashboard</span> Dashboard</span>
        </a>
        <a href="{{ route('admin.orders.index') }}" class="adm-nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
            <span class="adm-nav-left"><span class="material-symbols-outlined">shopping_bag</span> Orders</span>
            <span class="adm-pulse-badge {{ ($unreadOrdersCount ?? 0) > 0 ? '' : 'd-none' }}" id="admSidebarOrderBadge">
                {{ $unreadOrdersCount ?? 0 }}
            </span>
        </a>
        <a href="{{ route('admin.products.index') }}" class="adm-nav-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
            <span class="adm-nav-left"><span class="material-symbols-outlined">inventory_2</span> Products</span>
        </a>
        <a href="{{ route('admin.categories.index') }}" class="adm-nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
            <span class="adm-nav-left"><span class="material-symbols-outlined">category</span> Categories</span>
        </a>
        <a href="{{ route('admin.hero_banners.index') }}" class="adm-nav-link {{ request()->routeIs('admin.hero_banners.*') ? 'active' : '' }}">
            <span class="adm-nav-left"><span class="material-symbols-outlined">slideshow</span> Hero Banners</span>
        </a>
        <a href="{{ route('admin.banners.index') }}" class="adm-nav-link {{ request()->routeIs('admin.banners.*') ? 'active' : '' }}">
            <span class="adm-nav-left"><span class="material-symbols-outlined">view_carousel</span> Banners & Home</span>
        </a>
        <a href="{{ route('admin.customers.index') }}" class="adm-nav-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">
            <span class="adm-nav-left"><span class="material-symbols-outlined">group</span> Customers</span>
        </a>
        <a href="{{ route('admin.integrations.index') }}" class="adm-nav-link {{ request()->routeIs('admin.integrations.*') ? 'active' : '' }}">
            <span class="adm-nav-left"><span class="material-symbols-outlined">hub</span> Razorpay & Shiprocket</span>
        </a>
        <a href="{{ route('admin.settings.index') }}" class="adm-nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
            <span class="adm-nav-left"><span class="material-symbols-outlined">settings</span> Site Settings</span>
        </a>
    </div>

    <div class="p-3 border-top border-white border-opacity-10">
        <a href="{{ route('home') }}" target="_blank" class="btn btn-outline-light btn-sm w-100 mb-2">
            Open Live Storefront ↗
        </a>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="btn btn-danger btn-sm w-100 fw-semibold">Logout Admin</button>
        </form>
    </div>
</aside>

<div class="adm-main">
    <header class="adm-topbar">
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-light border d-lg-none" onclick="toggleAdminSidebar(true)">
                <span class="material-symbols-outlined">menu</span>
            </button>
            <h5 class="fw-bold mb-0">@yield('page_title', 'Dashboard')</h5>
        </div>

        <div class="d-flex align-items-center gap-2 gap-md-3">
            <button type="button"
                    id="admEnableAlertsBtn"
                    class="btn btn-sm btn-outline-danger fw-semibold d-none align-items-center gap-1"
                    onclick="requestMobileOrderAlerts()">
                <span class="material-symbols-outlined" style="font-size:16px;">notifications_active</span>
                <span class="d-none d-sm-inline">Enable Mobile Alerts</span>
            </button>

            <!-- Order Notification Bell -->
            <div class="dropdown">
                <button class="btn btn-light border position-relative rounded-circle p-2" type="button" data-bs-toggle="dropdown" aria-label="Order notifications">
                    <span class="material-symbols-outlined" style="font-size:20px;">notifications</span>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger {{ ($unreadOrdersCount ?? 0) > 0 ? '' : 'd-none' }}" id="admTopBellBadge">
                        {{ $unreadOrdersCount ?? 0 }}
                    </span>
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="width:310px;" id="admNotifMenu">
                    <div class="d-flex justify-content-between align-items-center px-2 py-1 border-bottom mb-2">
                        <strong class="small">New Order Alerts</strong>
                        <form method="POST" action="{{ route('admin.orders.mark_seen') }}">
                            @csrf
                            <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none">Mark all read</button>
                        </form>
                    </div>
                    <div id="admNotifList" class="small text-muted px-2 py-2">
                        @if(($unreadOrdersCount ?? 0) > 0)
                            You have <strong class="text-danger">{{ $unreadOrdersCount }}</strong> unseen order(s).
                            <div class="mt-2"><a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="btn btn-sm btn-danger w-100">View New Orders</a></div>
                        @else
                            All orders reviewed!
                        @endif
                    </div>
                </div>
            </div>

            <div class="d-none d-sm-flex align-items-center gap-2 bg-light px-3 py-1 rounded-pill border">
                <span class="material-symbols-outlined text-success" style="font-size:20px;">admin_panel_settings</span>
                <span class="small fw-bold">{{ auth('admin')->user()->username ?? 'admin123' }}</span>
            </div>
        </div>
    </header>

    <div class="p-3 p-md-4 flex-grow-1">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show">
                {{ $errors->first() }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </div>
</div>

<!-- Confirm Delete Order Modal (2-step safety confirmation) -->
<div class="modal fade" id="admDeleteOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-danger text-white border-0">
                <h6 class="modal-title fw-bold d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined">warning</span>
                    <span>Confirm Delete Order</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-2 fw-semibold text-dark" id="admDeleteOrderPrompt">Are you sure you want to delete this order?</p>
                <p class="small text-muted mb-0">Once you click <strong>Yes, Delete</strong>, this order and its items will be permanently removed.</p>
            </div>
            <div class="modal-footer border-0 pt-0 px-4 pb-4 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light border fw-semibold px-3" data-bs-dismiss="modal">No, Cancel</button>
                <form method="POST" action="" id="admDeleteOrderForm" class="m-0">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger fw-bold px-3">Yes, Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Live New Order Toast -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index:1080;">
    <div id="admNewOrderToast" class="toast border-0 shadow-lg" role="alert">
        <div class="toast-header bg-danger text-white">
            <span class="material-symbols-outlined me-2" style="font-size:18px;">notifications_active</span>
            <strong class="me-auto">New Order Received!</strong>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
        </div>
        <div class="toast-body bg-white" id="admToastBody"></div>
    </div>
</div>

<!-- Mobile Bottom Quick Nav -->
<nav class="adm-mobile-bottom">
    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
        <span class="material-symbols-outlined">dashboard</span>
        <span>Home</span>
    </a>
    <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
        <span class="material-symbols-outlined">shopping_bag</span>
        <span>Orders</span>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger {{ ($unreadOrdersCount ?? 0) > 0 ? '' : 'd-none' }}" id="admMobileOrderBadge" style="font-size:9px;">
            {{ $unreadOrdersCount ?? 0 }}
        </span>
    </a>
    <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
        <span class="material-symbols-outlined">inventory_2</span>
        <span>Products</span>
    </a>
    <a href="{{ route('admin.integrations.index') }}" class="{{ request()->routeIs('admin.integrations.*') ? 'active' : '' }}">
        <span class="material-symbols-outlined">hub</span>
        <span>APIs</span>
    </a>
    <a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
        <span class="material-symbols-outlined">settings</span>
        <span>Settings</span>
    </a>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleAdminSidebar(open) {
    document.getElementById('admSidebar')?.classList.toggle('open', open);
    document.getElementById('admBackdrop')?.classList.toggle('open', open);
}

function updateAlertButtonState() {
    const btn = document.getElementById('admEnableAlertsBtn');
    if (!btn || !('Notification' in window)) return;
    btn.classList.toggle('d-none', Notification.permission === 'granted');
    btn.classList.toggle('d-inline-flex', Notification.permission !== 'granted');
}

async function requestMobileOrderAlerts() {
    if (!('Notification' in window)) return;
    try {
        await Notification.requestPermission();
    } catch (e) {}
    updateAlertButtonState();
}

function playOrderAlertChime() {
    try {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return;
        const ctx = new Ctx();
        [880, 1174].forEach((freq, idx) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = freq;
            gain.gain.setValueAtTime(0.12, ctx.currentTime + idx * 0.14);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + idx * 0.14 + 0.25);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(ctx.currentTime + idx * 0.14);
            osc.stop(ctx.currentTime + idx * 0.14 + 0.26);
        });
    } catch (e) {}
}

function fireMobileBrowserNotification(newest) {
    if (!('Notification' in window) || Notification.permission !== 'granted') return;
    try {
        const notif = new Notification(`New Order #${newest.order_number} (₹${newest.total_amount})`, {
            body: `${newest.customer_name} • ${newest.payment_method} — Tap to view & confirm`,
            icon: '{{ $siteSettings["favicon_path"] ?? "/images/store/safa_logo.jpg" }}',
            tag: `safa-order-${newest.id}`,
        });
        notif.onclick = () => {
            window.focus();
            window.location.href = newest.url;
        };
    } catch (e) {}
}

async function refreshAdminOrderTable() {
    const tbody = document.querySelector('.table tbody');
    if (!tbody || (!window.location.pathname.endsWith('/admin/dashboard') && !window.location.pathname.includes('/admin/orders'))) {
        return;
    }
    if (window.location.pathname.match(/\/admin\/orders\/\d+/)) return;
    try {
        const res = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (!res.ok) return;
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const nextBody = doc.querySelector('.table tbody');
        if (nextBody) {
            tbody.innerHTML = nextBody.innerHTML;
        }
    } catch (e) {}
}

updateAlertButtonState();

let lastUnreadCount = {{ (int) ($unreadOrdersCount ?? 0) }};
async function pollOrderNotifications() {
    try {
        const res = await fetch('{{ route("admin.notifications.poll") }}');
        if (!res.ok) return;
        const data = await res.json();
        const count = data.unread_count || 0;

        ['admSidebarOrderBadge', 'admTopBellBadge', 'admMobileOrderBadge'].forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            el.textContent = count;
            el.classList.toggle('d-none', count <= 0);
        });

        const listEl = document.getElementById('admNotifList');
        if (listEl && data.latest_unread) {
            if (data.latest_unread.length === 0) {
                listEl.innerHTML = '<div class="text-muted py-2">All orders reviewed!</div>';
            } else {
                listEl.innerHTML = data.latest_unread.map(o => `
                    <a href="${o.url}" class="d-block p-2 rounded text-decoration-none text-dark border-bottom bg-danger-subtle mb-1">
                        <div class="d-flex justify-content-between fw-bold">
                            <span class="text-danger">● #${o.order_number}</span>
                            <span>₹${o.total_amount}</span>
                        </div>
                        <div class="small text-muted">${o.customer_name} • ${o.payment_method} • ${o.time}</div>
                    </a>
                `).join('');
            }
        }

        if (count > lastUnreadCount && data.latest_unread?.length) {
            const newest = data.latest_unread[0];
            document.getElementById('admToastBody').innerHTML = `
                <div class="fw-bold mb-1">#${newest.order_number} — ₹${newest.total_amount}</div>
                <div class="small text-muted mb-2">${newest.customer_name} (${newest.payment_method})</div>
                <a href="${newest.url}" class="btn btn-sm btn-danger w-100">Review & Confirm Order</a>
            `;
            new bootstrap.Toast(document.getElementById('admNewOrderToast')).show();
            playOrderAlertChime();
            fireMobileBrowserNotification(newest);
            refreshAdminOrderTable();
        }
        lastUnreadCount = count;
    } catch (e) {}
}
setInterval(pollOrderNotifications, 5000);

window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
        window.location.reload();
    }
});

document.addEventListener('click', function (event) {
    const trigger = event.target.closest('[data-delete-order-url]');
    if (!trigger) return;

    const modalEl = document.getElementById('admDeleteOrderModal');
    const formEl = document.getElementById('admDeleteOrderForm');
    const promptEl = document.getElementById('admDeleteOrderPrompt');
    if (!modalEl || !formEl || !promptEl) return;

    const orderNum = trigger.getAttribute('data-delete-order-number') || '';
    const customer = trigger.getAttribute('data-delete-order-customer') || '';
    formEl.setAttribute('action', trigger.getAttribute('data-delete-order-url'));
    promptEl.textContent = customer
        ? `Confirm delete Order ${orderNum} (${customer})?`
        : `Confirm delete Order ${orderNum}?`;

    bootstrap.Modal.getOrCreateInstance(modalEl).show();
});
</script>
@stack('scripts')
</body>
</html>
