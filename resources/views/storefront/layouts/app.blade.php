<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $siteSettings['primary_color'] ?? '#019147' }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>@yield('title', ($siteSettings['store_name'] ?? 'Safa Shop') . ' - Online Supermarket')</title>
    <link rel="icon" href="{{ $siteSettings['favicon_path'] ?? '/images/store/safa_logo.jpg' }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Display:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/storefront.css') }}?v={{ @filemtime(public_path('css/storefront.css')) ?: '1' }}" rel="stylesheet">
    <style>
        :root {
            --pm-primary: {{ $siteSettings['primary_color'] ?? '#019147' }};
            --pm-secondary: {{ $siteSettings['secondary_color'] ?? '#d52e28' }};
        }
    </style>
    @stack('styles')
</head>
<body class="pm-body @yield('body_class')">
@php
    $storeName = $siteSettings['store_name'] ?? 'Safa Shop';
    $logoPath = $siteSettings['logo_path'] ?? '/images/store/safa_logo.jpg';
    $supportPhone = $siteSettings['support_phone'] ?? '+91-8421150928';
    $footerPhones = $siteSettings['footer_phones'] ?? '8421150928';
    $supportEmail = $siteSettings['support_email'] ?? 'support@safashop.in';
    $whatsappNumber = $siteSettings['whatsapp_number'] ?? '918421150928';
    $storeAddress = $siteSettings['store_address'] ?? 'Begpur, Kalna, Purba Burdwan, West Bengal';
    $headerAddress = trim(str_replace(["\r\n", "\r", "\n"], ', ', $storeAddress));
    $customer = auth('web')->user();
    $hasRegisteredDevice = (bool) request()->cookie(\App\Http\Controllers\CustomerAuthController::REGISTERED_COOKIE);
    $hideMainHeader = View::hasSection('hide_main_header');
@endphp

<!-- Desktop Top Utility Bar -->
<div class="pm-headerstrip d-none d-lg-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center">
        <a href="{{ route('home') }}" class="fw-semibold">HOME</a>
        <span class="pm-divider"></span>
        <span class="d-inline-flex align-items-center gap-1 px-2 text-white">
            <span class="material-symbols-outlined" style="font-size:17px;">location_on</span>
            <span>{{ $headerAddress }}</span>
        </span>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supportPhone) }}">
            <span class="material-symbols-outlined" style="font-size:17px;">headset_mic</span>
            <span>Call: {{ $supportPhone }}</span>
        </a>
        <span class="pm-divider"></span>
        @if($customer)
            <a href="{{ route('customer.orders') }}">
                <span class="material-symbols-outlined" style="font-size:17px;">account_circle</span>
                <span>{{ $customer->name }} (Orders)</span>
            </a>
            <form method="POST" action="{{ route('customer.logout') }}" class="d-inline m-0">
                @csrf
                <button type="submit">Logout</button>
            </form>
        @else
            @if($hasRegisteredDevice)
                <a href="{{ route('customer.login') }}">Login</a>
            @else
                <a href="{{ route('customer.register') }}">Register</a>
            @endif
        @endif
    </div>
</div>

<!-- Mobile Top Utility Rows -->
<div class="pm-mobile-top d-lg-none">
    <div class="d-flex justify-content-between align-items-center px-2 py-1" style="font-size:13px; border-bottom:1px solid rgba(255,255,255,0.18);">
        <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-1 text-white fw-semibold">
            <span class="material-symbols-outlined" style="font-size:18px;">home</span>
            <span>{{ $storeName }}</span>
        </a>
        <div class="d-flex align-items-center gap-3">
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supportPhone) }}" class="d-inline-flex align-items-center gap-1 text-white">
                <span class="material-symbols-outlined" style="font-size:17px;">headset_mic</span>
                <span>Call Us</span>
            </a>
            @if($customer)
                <a href="{{ route('customer.orders') }}" class="text-white fw-semibold">{{ \Illuminate\Support\Str::words($customer->name, 1, '') }}</a>
            @elseif($hasRegisteredDevice)
                <a href="{{ route('customer.login') }}" class="text-white fw-semibold">Login</a>
            @else
                <a href="{{ route('customer.register') }}" class="text-white fw-semibold">Register</a>
            @endif
        </div>
    </div>
    <div class="d-flex align-items-center justify-content-between px-2 py-1" style="font-size:12.5px;">
        <button type="button" class="btn btn-sm text-white p-0 border-0 d-inline-flex align-items-center" data-open-drawer>
            <span class="material-symbols-outlined" style="font-size:26px;">menu</span>
        </button>
        <span class="text-white d-inline-flex align-items-center gap-1 text-truncate px-2">
            <span class="material-symbols-outlined" style="font-size:16px;">location_on</span>
            <span class="text-truncate">{{ $headerAddress }}</span>
        </span>
        <span></span>
    </div>
</div>

@if(!$hideMainHeader)
<!-- Desktop Sticky Main Header -->
<header class="pm-main-header d-none d-lg-flex">
    <div class="container-fluid px-4">
        <div class="row align-items-center">
            <div class="col-xl-7 col-lg-7 d-flex align-items-center">
                <a href="{{ route('home') }}" class="flex-shrink-0">
                    <img src="{{ $logoPath }}" alt="{{ $storeName }}" class="pm-logo">
                </a>
                <ul class="pm-nav-links">
                    <li class="pm-mega-wrapper">
                        <button type="button" id="pmMegaTrigger">
                            <span>Shop by Category</span>
                            <span class="material-symbols-outlined" style="font-size:18px;">expand_more</span>
                        </button>
                        <div class="pm-mega-dropdown" id="pmMegaDropdown">
                            <div class="pm-mega-left">
                                @foreach($navCategories as $idx => $cat)
                                    <a href="{{ route('category.show', ['slug' => $cat->slug, 'catid' => $cat->id]) }}"
                                       class="pm-mega-cat-item {{ $idx === 0 ? 'active' : '' }}"
                                       data-target="megaPane{{ $cat->id }}">
                                        <span class="d-flex align-items-center gap-2 min-w-0">
                                            <img src="{{ $cat->image ?: '/images/store/safa_logo.jpg' }}" alt="" class="pm-mega-cat-thumb">
                                            <span class="text-truncate">{{ $cat->name }}</span>
                                        </span>
                                        <span class="material-symbols-outlined" style="font-size:17px;">chevron_right</span>
                                    </a>
                                @endforeach
                            </div>
                            <div class="pm-mega-right">
                                @foreach($navCategories as $idx => $cat)
                                    <div class="pm-mega-pane {{ $idx === 0 ? 'active' : '' }}" id="megaPane{{ $cat->id }}">
                                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="{{ $cat->image ?: '/images/store/safa_logo.jpg' }}" alt="" style="width:34px; height:34px; border-radius:6px; object-fit:cover; border:1px solid #e5e7eb;">
                                                <h6 class="mb-0 fw-bold text-success fs-6">{{ $cat->name }}</h6>
                                            </div>
                                            <a href="{{ route('category.show', ['slug' => $cat->slug, 'catid' => $cat->id]) }}" class="btn btn-success btn-sm px-3 fw-semibold">View All →</a>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-md-4">
                                                <a href="{{ route('category.show', ['slug' => $cat->slug, 'catid' => $cat->id]) }}" class="pm-mega-sublink fw-bold">All {{ $cat->name }}</a>
                                            </div>
                                            @foreach($cat->activeChildren as $sub)
                                                <div class="col-md-4">
                                                    <a href="{{ route('category.show', ['slug' => $cat->slug, 'catid' => $cat->id, 'sub' => $sub->id]) }}" class="pm-mega-sublink">
                                                        {{ $sub->name }}
                                                    </a>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </li>
                    <li><a href="{{ route('home') }}" class="{{ request()->routeIs('home', 'root', 'home.underscore') ? 'active' : '' }}">Home</a></li>
                    <li><a href="{{ route('deals') }}" class="{{ request()->routeIs('deals') ? 'active' : '' }}">Deals</a></li>
                    <li><a href="{{ route('newarrival') }}" class="{{ request()->routeIs('newarrival') ? 'active' : '' }}">New Arrivals</a></li>
                </ul>
            </div>

            <div class="col-xl-4 col-lg-4">
                <form action="{{ route('search') }}" method="GET" class="pm-search-wrap ms-auto">
                    <div class="pm-search-box">
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search our products" autocomplete="off" data-search-input>
                        <button type="submit" aria-label="Search">
                            <span class="material-symbols-outlined">search</span>
                        </button>
                    </div>
                    <div class="pm-search-suggestions"></div>
                </form>
            </div>

            <div class="col-xl-1 col-lg-1 d-flex justify-content-end">
                <a href="{{ route('cart.view') }}" class="pm-cart-btn" aria-label="Shopping Cart">
                    <span class="material-symbols-outlined" style="font-size:30px;">shopping_cart</span>
                    <span class="pm-cart-badge" data-cart-count>{{ $cartSummary['item_count'] ?? 0 }}</span>
                </a>
            </div>
        </div>
    </div>
</header>

<!-- Mobile Sticky Search Header -->
<div class="pm-mobile-search-bar d-lg-none">
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('home') }}">
            <img src="{{ $logoPath }}" alt="{{ $storeName }}" class="pm-mobile-circle-logo">
        </a>
        <form action="{{ route('search') }}" method="GET" class="pm-search-wrap flex-grow-1">
            <div class="pm-search-box" style="background:#fff;">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search our products" autocomplete="off" data-search-input style="padding:8px 10px;">
                <button type="submit" style="background:transparent; color:#666; width:38px; height:38px;">
                    <span class="material-symbols-outlined">search</span>
                </button>
            </div>
            <div class="pm-search-suggestions"></div>
        </form>
        <a href="{{ route('cart.view') }}" class="pm-cart-btn">
            <span class="material-symbols-outlined" style="font-size:28px;">shopping_cart</span>
            <span class="pm-cart-badge" data-cart-count>{{ $cartSummary['item_count'] ?? 0 }}</span>
        </a>
    </div>
</div>
@endif

<!-- Mobile Navigation Drawer -->
<div class="pm-drawer-backdrop" id="pmDrawerBackdrop" data-close-drawer></div>
<aside class="pm-mobile-drawer" id="pmMobileDrawer">
    <div class="p-3 d-flex justify-content-between align-items-center text-white" style="background:var(--pm-primary);">
        <span class="fw-bold">{{ $storeName }} Menu</span>
        <button type="button" class="btn btn-sm text-white border-0" data-close-drawer>
            <span class="material-symbols-outlined">close</span>
        </button>
    </div>
    <div class="p-2 border-bottom d-flex flex-column gap-1">
        <a href="{{ route('home') }}" class="pm-mega-sublink fw-semibold">🏠 Home</a>
        <a href="{{ route('deals') }}" class="pm-mega-sublink fw-semibold">🏷️ Deals</a>
        <a href="{{ route('newarrival') }}" class="pm-mega-sublink fw-semibold">✨ New Arrivals</a>
        <a href="{{ route('cart.view') }}" class="pm-mega-sublink fw-semibold"><span>🛒 View Cart (<span data-cart-count>{{ $cartSummary['item_count'] ?? 0 }}</span>)</span></a>
        @if($customer)
            <a href="{{ route('customer.orders') }}" class="pm-mega-sublink fw-semibold text-success">📦 My Orders ({{ $customer->name }})</a>
            <form method="POST" action="{{ route('customer.logout') }}" class="px-2">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger w-100 mt-1">Logout</button>
            </form>
        @elseif($hasRegisteredDevice)
            <a href="{{ route('customer.login') }}" class="pm-mega-sublink fw-semibold text-success">🔑 Customer Login</a>
        @else
            <a href="{{ route('customer.register') }}" class="pm-mega-sublink fw-semibold text-success">📝 Register New Customer</a>
        @endif
    </div>
    <div class="p-2">
        <div class="px-2 py-2 text-muted small fw-bold text-uppercase">Shop By Category</div>
        <div class="d-flex flex-column gap-1">
            @foreach($navCategories as $cat)
                <a href="{{ route('category.show', ['slug' => $cat->slug, 'catid' => $cat->id]) }}" class="pm-mega-sublink">
                    <span class="d-flex align-items-center gap-2">
                        <img src="{{ $cat->image ?: '/images/store/safa_logo.jpg' }}" alt="" style="width:26px; height:26px; border-radius:6px; object-fit:cover;">
                        <span>{{ $cat->name }}</span>
                    </span>
                    <span class="material-symbols-outlined text-muted" style="font-size:18px;">chevron_right</span>
                </a>
            @endforeach
        </div>
    </div>
</aside>

<!-- Flash Alerts -->
@if(session('success') || session('info') || $errors->any())
<div class="container-fluid px-lg-4 mt-2">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 mb-2">
            {{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show py-2 mb-2">
            {{ session('info') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show py-2 mb-2">
            {{ $errors->first() }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif
</div>
@endif

<!-- Main Page Content -->
<main>
    @yield('content')
</main>

@if(!View::hasSection('hide_footer'))
<!-- Footer -->
<footer class="pm-footer mt-5">
    <div class="container-fluid px-lg-5">
        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <img src="{{ $logoPath }}" alt="{{ $storeName }}" style="max-width:175px; margin-bottom:16px;">
                <p class="mb-0" style="line-height:1.8; white-space:pre-line;">{{ $storeAddress }}</p>
            </div>
            <div class="col-lg-3 col-md-6">
                <h6>Need Help</h6>
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="material-symbols-outlined text-success">headset_mic</span>
                    <span class="fw-semibold">{{ $footerPhones }}</span>
                </div>
                <hr class="my-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined">mail</span>
                    <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>
                </div>
            </div>
            <div class="col-lg-6">
                <h6>Categories</h6>
                <div class="pm-footer-cats mb-4">
                    @foreach($navCategories as $idx => $cat)
                        <a href="{{ route('category.show', ['slug' => $cat->slug, 'catid' => $cat->id]) }}">{{ $cat->name }}</a>@if(!$loop->last) <span class="text-muted mx-1">|</span> @endif
                    @endforeach
                </div>
                <h6>Links</h6>
                <div class="d-flex gap-4">
                    <a href="{{ route('home') }}">Home</a>
                    <a href="{{ route('deals') }}">Deals</a>
                    <a href="{{ route('newarrival') }}">New Arrivals</a>
                </div>
            </div>
        </div>

        <hr class="my-4">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <div class="d-flex flex-wrap gap-2 small mb-1">
                    <a href="{{ route('page.show', 'privacy-policy') }}">Privacy Policy</a> |
                    <a href="{{ route('page.show', 'refund-policy') }}">Refund Policy</a> |
                    <a href="{{ route('page.show', 'shipping-policy') }}">Shipping Policy</a> |
                    <a href="{{ route('page.show', 'terms-and-conditions') }}">Terms and Condition</a>
                </div>
                <div class="small text-muted">{{ $siteSettings['copyright_text'] ?? 'Copyright © 2026 Safa Shop. All Rights Reserved' }}</div>
            </div>
            <div class="col-lg-4 text-lg-end small text-muted">
                {{ $siteSettings['powered_by_text'] ?? 'Powered By Safa Shop' }}
            </div>
        </div>
    </div>
</footer>
@endif

<!-- Floating WhatsApp & Scroll to Top -->
@if(!View::hasSection('hide_floating'))
<div class="pm-floating-actions {{ ($cartSummary['item_count'] ?? 0) > 0 ? 'has-sticky-cart' : '' }}" id="pmFloatingActions">
    <a href="https://api.whatsapp.com/send?phone={{ preg_replace('/\D+/', '', $whatsappNumber) }}" target="_blank" rel="noopener" class="pm-whatsapp-pill">
        <span class="pm-whatsapp-text">Click to chat</span>
        <span class="pm-whatsapp-circle">
            <span class="material-symbols-outlined" style="font-size:19px;">chat</span>
        </span>
    </a>
    <button type="button" class="pm-scroll-top-btn" id="pmScrollTopBtn" aria-label="Scroll to top">
        <span class="material-symbols-outlined">arrow_upward</span>
    </button>
</div>

<!-- Sticky Bottom Cart Bar -->
<div class="pm-sticky-cart-bar {{ ($cartSummary['item_count'] ?? 0) > 0 ? 'show' : '' }}" id="pmStickyCartBar">
    <span class="fw-semibold" id="pmStickyCartText">
        {{ $cartSummary['item_count'] ?? 0 }} item(s) | Rs.{{ format_inr($cartSummary['total_amount'] ?? 0) }}
    </span>
    <a href="{{ route('cart.view') }}" class="text-white fw-bold text-decoration-none">View Cart →</a>
</div>
@endif

@if(!View::hasSection('hide_mobile_nav'))
<!-- Mobile Web-App Bottom Navigation Bar -->
<nav class="pm-mobile-app-nav d-lg-none" aria-label="Mobile app navigation">
    <a href="{{ route('home') }}" class="{{ request()->routeIs('home', 'root', 'home.underscore') ? 'active' : '' }}">
        <span class="material-symbols-outlined">home</span>
        <span>Home</span>
    </a>
    <button type="button" data-open-drawer>
        <span class="material-symbols-outlined">grid_view</span>
        <span>Categories</span>
    </button>
    <a href="{{ route('deals') }}" class="{{ request()->routeIs('deals') ? 'active' : '' }}">
        <span class="material-symbols-outlined">local_offer</span>
        <span>Deals</span>
    </a>
    <a href="{{ route('cart.view') }}" class="{{ request()->routeIs('cart.view') ? 'active' : '' }}">
        <span class="material-symbols-outlined">shopping_cart</span>
        <span>Cart</span>
        <span class="pm-mobile-nav-badge" data-cart-count>{{ $cartSummary['item_count'] ?? 0 }}</span>
    </a>
    @if($customer)
        <a href="{{ route('customer.orders') }}" class="{{ request()->routeIs('customer.orders') ? 'active' : '' }}">
            <span class="material-symbols-outlined">person</span>
            <span>Orders</span>
        </a>
    @elseif($hasRegisteredDevice)
        <a href="{{ route('customer.login') }}">
            <span class="material-symbols-outlined">login</span>
            <span>Login</span>
        </a>
    @else
        <a href="{{ route('customer.register') }}">
            <span class="material-symbols-outlined">person_add</span>
            <span>Register</span>
        </a>
    @endif
</nav>
@endif

<script>
    window.PM_INITIAL_CART = @json($cartSummary);
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/storefront.js') }}"></script>
@stack('scripts')
</body>
</html>
