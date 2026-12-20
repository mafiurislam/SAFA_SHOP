<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ShiprocketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->input('status', 'all');
        $search = trim((string) $request->input('q', ''));

        $query = Order::confirmedForAdmin()->with('items')->orderByDesc('id');

        if ($status !== 'all') {
            $query->where('order_status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', '%'.$search.'%')
                    ->orWhere('customer_name', 'like', '%'.$search.'%')
                    ->orWhere('customer_phone', 'like', '%'.$search.'%');
            });
        }

        $orders = $query->paginate(15)->withQueryString();

        $statusCounts = [
            'all' => Order::confirmedForAdmin()->count(),
            'pending' => Order::confirmedForAdmin()->where('order_status', 'pending')->count(),
            'confirmed' => Order::confirmedForAdmin()->where('order_status', 'confirmed')->count(),
            'packed' => Order::confirmedForAdmin()->where('order_status', 'packed')->count(),
            'shipped' => Order::confirmedForAdmin()->where('order_status', 'shipped')->count(),
            'delivered' => Order::confirmedForAdmin()->where('order_status', 'delivered')->count(),
            'cancelled' => Order::confirmedForAdmin()->where('order_status', 'cancelled')->count(),
        ];

        return view('admin.orders.index', compact('orders', 'status', 'search', 'statusCounts'));
    }

    public function show(Order $order): View
    {
        if (! $order->is_seen_by_admin) {
            $order->update(['is_seen_by_admin' => true]);
        }

        $order->load(['items', 'user']);
        $shiprocketConfigured = app(ShiprocketService::class)->isConfigured();

        return view('admin.orders.show', compact('order', 'shiprocketConfigured'));
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'order_status' => 'required|in:pending,confirmed,packed,shipped,delivered,cancelled',
            'payment_status' => 'nullable|in:pending,paid,failed',
        ]);

        $order->update([
            'order_status' => $data['order_status'],
            'payment_status' => $data['payment_status'] ?? $order->payment_status,
            'is_seen_by_admin' => true,
        ]);

        $message = 'Order #'.$order->order_number.' updated to '.ucfirst($order->order_status).'.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'order_status' => $order->order_status,
                'payment_status' => $order->payment_status,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        $orderNumber = $order->order_number;
        $orderId = $order->id;
        $order->items()->delete();
        $order->delete();

        $message = 'Order #'.$orderNumber.' deleted successfully.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
            ]);
        }

        $previous = (string) url()->previous();
        if (str_contains($previous, '/admin/orders/'.$orderId)) {
            return redirect()->route('admin.orders.index')->with('success', $message);
        }

        return back()->with('success', $message);
    }

    public function pushShiprocket(Order $order, ShiprocketService $shiprocket): RedirectResponse
    {
        try {
            $shiprocket->createOrder($order);
            if ($order->order_status === 'pending' || $order->order_status === 'confirmed') {
                $order->update(['order_status' => 'shipped']);
            }

            return back()->with('success', 'Order pushed to Shiprocket successfully!');
        } catch (\Throwable $e) {
            return back()->withErrors(['shiprocket' => $e->getMessage()]);
        }
    }

    public function markAllSeen(): RedirectResponse
    {
        Order::where('is_seen_by_admin', false)->update(['is_seen_by_admin' => true]);

        return back()->with('success', 'All order notifications marked as read.');
    }
}
