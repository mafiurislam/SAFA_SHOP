<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\BannerController as AdminBannerController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Storefront Routes
Route::get('/', [StorefrontController::class, 'home'])->name('root');
Route::get('/home', [StorefrontController::class, 'home'])->name('home');
Route::get('/home_', [StorefrontController::class, 'home'])->name('home.underscore');

Route::get('/collection', [StorefrontController::class, 'collection'])->name('collection.show');
Route::get('/cat/{slug}/catid/{catid?}', [StorefrontController::class, 'category'])->name('category.show');
Route::get('/cat/{slug}', [StorefrontController::class, 'category'])->name('category.slug');

Route::get('/pn/{slug}/pid/{pid?}', [StorefrontController::class, 'product'])->name('product.show');
Route::get('/product/{slug}', [StorefrontController::class, 'product'])->name('product.slug');

Route::get('/deals', [StorefrontController::class, 'deals'])->name('deals');
Route::get('/newarrival', [StorefrontController::class, 'newArrivals'])->name('newarrival');
Route::get('/brand/{slug}', [StorefrontController::class, 'brand'])->name('brand.show');
Route::get('/search', [StorefrontController::class, 'search'])->name('search');
Route::get('/api/search-suggestions', [StorefrontController::class, 'searchSuggestions'])->name('search.suggestions');
Route::get('/page/{slug}', [StorefrontController::class, 'page'])->name('page.show');
Route::post('/location/set', [StorefrontController::class, 'setLocation'])->name('location.set');

// Cart Routes
Route::prefix('cart')->name('cart.')->group(function () {
    Route::get('/view', [CartController::class, 'view'])->name('view');
    Route::get('/summary', [CartController::class, 'summary'])->name('summary');
    Route::post('/add', [CartController::class, 'add'])->name('add');
    Route::post('/update', [CartController::class, 'update'])->name('update');
    Route::post('/remove', [CartController::class, 'remove'])->name('remove');
    Route::post('/clear', [CartController::class, 'clear'])->name('clear');
});

// Customer Auth & Account Routes
Route::prefix('auth')->name('customer.')->group(function () {
    Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [CustomerAuthController::class, 'login'])->name('login.post');
    Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [CustomerAuthController::class, 'register'])->name('register.post');
    Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');
});

Route::redirect('/login', '/auth/login')->name('login');

Route::get('/account/orders', [CustomerAuthController::class, 'orders'])->name('customer.orders');
Route::post('/account/profile', [CustomerAuthController::class, 'updateProfile'])->name('customer.profile.update');

// Checkout & Order Routes
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout/place-order', [CheckoutController::class, 'placeOrder'])->name('checkout.place');
Route::post('/checkout/razorpay/verify', [CheckoutController::class, 'verifyRazorpay'])->name('checkout.razorpay.verify');
Route::post('/checkout/upi/confirm', [CheckoutController::class, 'confirmUpi'])->name('checkout.upi.confirm');
Route::get('/order-success/{orderNumber}', [CheckoutController::class, 'success'])->name('order.success');

// Admin Portal Routes (Hidden from storefront UI — accessed via /admin/admin or /admin/login)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminAuthController::class, 'root'])->name('root');

    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::get('/admin', [AdminAuthController::class, 'showLogin'])->name('portal');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.post');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::middleware('admin.auth')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/notifications/poll', [AdminDashboardController::class, 'pollNotifications'])->name('notifications.poll');

        // Orders
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::post('/orders/mark-all-seen', [AdminOrderController::class, 'markAllSeen'])->name('orders.mark_seen');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
        Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy'])->name('orders.destroy');
        Route::post('/orders/{order}/shiprocket', [AdminOrderController::class, 'pushShiprocket'])->name('orders.shiprocket');

        // Products
        Route::resource('products', AdminProductController::class)->except(['show']);

        // Categories
        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

        // Brands
        Route::get('/brands', [AdminBrandController::class, 'index'])->name('brands.index');
        Route::post('/brands', [AdminBrandController::class, 'store'])->name('brands.store');
        Route::put('/brands/{brand}', [AdminBrandController::class, 'update'])->name('brands.update');
        Route::delete('/brands/{brand}', [AdminBrandController::class, 'destroy'])->name('brands.destroy');

        // Hero Banners (Dedicated) & Banners / Homepage Sections
        Route::get('/hero-banners', [AdminBannerController::class, 'heroIndex'])->name('hero_banners.index');
        Route::get('/banners', [AdminBannerController::class, 'index'])->name('banners.index');
        Route::post('/banners', [AdminBannerController::class, 'store'])->name('banners.store');
        Route::put('/banners/{banner}', [AdminBannerController::class, 'update'])->name('banners.update');
        Route::delete('/banners/{banner}', [AdminBannerController::class, 'destroy'])->name('banners.destroy');
        Route::post('/home-sections', [AdminBannerController::class, 'updateSections'])->name('sections.update');

        // Customers
        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');

        // Settings & Integrations
        Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [AdminSettingController::class, 'updateGeneral'])->name('settings.update');
        Route::post('/settings/areas', [AdminSettingController::class, 'storeDeliveryArea'])->name('settings.areas.store');
        Route::delete('/settings/areas/{area}', [AdminSettingController::class, 'deleteDeliveryArea'])->name('settings.areas.destroy');
        Route::post('/settings/admin-password', [AdminSettingController::class, 'updateAdminPassword'])->name('settings.password');

        Route::get('/integrations', [AdminSettingController::class, 'integrations'])->name('integrations.index');
        Route::post('/integrations', [AdminSettingController::class, 'updateIntegrations'])->name('integrations.update');
        Route::post('/integrations/test-razorpay', [AdminSettingController::class, 'testRazorpay'])->name('integrations.test_razorpay');
        Route::post('/integrations/test-shiprocket', [AdminSettingController::class, 'testShiprocket'])->name('integrations.test_shiprocket');
    });
});
