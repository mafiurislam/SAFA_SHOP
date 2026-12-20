<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\DeliveryArea;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Services\CartService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Auto-initialize SQLite database on fresh hosting deploy if not migrated yet
        if (! $this->app->runningInConsole() && config('database.default') === 'sqlite') {
            try {
                $dbPath = config('database.connections.sqlite.database');
                if ($dbPath && $dbPath !== ':memory:' && ! file_exists($dbPath)) {
                    @mkdir(dirname($dbPath), 0755, true);
                    @touch($dbPath);
                }
                if (! Schema::hasTable('admins')) {
                    Artisan::call('migrate', ['--force' => true]);
                    Artisan::call('db:seed', ['--force' => true]);
                }
            } catch (\Throwable) {
                // Ignore if permissions prevent automatic setup
            }
        }
        View::composer('storefront.*', function ($view) {
            try {
                if (! Schema::hasTable('categories')) {
                    return;
                }

                $navCategories = Category::with('activeChildren')
                    ->whereNull('parent_id')
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->get();

                $deliveryAreas = DeliveryArea::where('is_active', true)
                    ->orderBy('area_name')
                    ->get();

                $cartSummary = app(CartService::class)->summary();
                $selectedLocation = SiteSetting::getValue('store_address', 'Begpur, Kalna, Purba Burdwan, West Bengal');
                $selectedPincode = session('delivery_pincode', '713409');
                $deliveryType = session('delivery_type', 'delivery');

                $view->with([
                    'navCategories' => $navCategories,
                    'deliveryAreas' => $deliveryAreas,
                    'cartSummary' => $cartSummary,
                    'selectedLocation' => $selectedLocation,
                    'selectedPincode' => $selectedPincode,
                    'deliveryType' => $deliveryType,
                    'siteSettings' => SiteSetting::getAllCached(),
                ]);
            } catch (\Throwable) {
                // Ignore during migrations or CLI bootstrap
            }
        });

        View::composer('admin.*', function ($view) {
            try {
                if (! Schema::hasTable('orders')) {
                    return;
                }

                $unreadOrdersCount = Order::confirmedForAdmin()->where('is_seen_by_admin', false)->count();
                $pendingOrdersCount = Order::confirmedForAdmin()->where('order_status', 'pending')->count();

                $view->with([
                    'unreadOrdersCount' => $unreadOrdersCount,
                    'pendingOrdersCount' => $pendingOrdersCount,
                    'siteSettings' => SiteSetting::getAllCached(),
                ]);
            } catch (\Throwable) {
                // Ignore during migrations
            }
        });
    }
}
