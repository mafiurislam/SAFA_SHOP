<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalRevenue = Order::confirmedForAdmin()->where('order_status', '!=', 'cancelled')->sum('total_amount');
        $todayRevenue = Order::confirmedForAdmin()->where('order_status', '!=', 'cancelled')
            ->whereDate('created_at', today())
            ->sum('total_amount');
        $totalOrders = Order::confirmedForAdmin()->count();
        $pendingOrders = Order::confirmedForAdmin()->where('order_status', 'pending')->count();
        $unreadOrders = Order::confirmedForAdmin()->where('is_seen_by_admin', false)->count();
        $totalProducts = Product::count();
        $totalCategories = Category::whereNull('parent_id')->count();
        $totalCustomers = User::count();

        $recentOrders = Order::confirmedForAdmin()->with('items')
            ->orderByDesc('id')
            ->take(8)
            ->get();

        $lowStockVariants = ProductVariant::with('product')
            ->where('stock', '<=', 15)
            ->orderBy('stock')
            ->take(6)
            ->get();

        // 7-day sales chart data
        $chartLabels = [];
        $chartValues = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $chartLabels[] = $day->format('d M');
            $chartValues[] = (float) Order::confirmedForAdmin()->where('order_status', '!=', 'cancelled')
                ->whereDate('created_at', $day->toDateString())
                ->sum('total_amount');
        }

        return view('admin.dashboard', compact(
            'totalRevenue',
            'todayRevenue',
            'totalOrders',
            'pendingOrders',
            'unreadOrders',
            'totalProducts',
            'totalCategories',
            'totalCustomers',
            'recentOrders',
            'lowStockVariants',
            'chartLabels',
            'chartValues'
        ));
    }

    public function pollNotifications(): JsonResponse
    {
        $unreadCount = Order::confirmedForAdmin()->where('is_seen_by_admin', false)->count();
        $pendingCount = Order::confirmedForAdmin()->where('order_status', 'pending')->count();
        $latestUnread = Order::confirmedForAdmin()->where('is_seen_by_admin', false)
            ->orderByDesc('id')
            ->take(5)
            ->get(['id', 'order_number', 'customer_name', 'total_amount', 'payment_method', 'created_at'])
            ->map(fn ($o) => [
                'id' => $o->id,
                'order_number' => $o->order_number,
                'customer_name' => $o->customer_name,
                'total_amount' => format_inr($o->total_amount),
                'payment_method' => strtoupper($o->payment_method),
                'time' => $o->created_at->diffForHumans(),
                'url' => route('admin.orders.show', $o->id),
            ]);

        return response()->json([
            'unread_count' => $unreadCount,
            'pending_count' => $pendingCount,
            'latest_unread' => $latestUnread,
        ]);
    }
}
