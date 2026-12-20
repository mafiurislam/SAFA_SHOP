<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\RazorpayService;
use App\Support\QrImageValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cart,
        private RazorpayService $razorpay
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if (! Auth::guard('web')->check()) {
            session(['url.intended' => route('checkout.index')]);
            $targetRoute = $request->cookie(CustomerAuthController::REGISTERED_COOKIE)
                ? 'customer.login'
                : 'customer.register';

            return redirect()->route($targetRoute)
                ->with('info', 'Please register first (or login with your registered phone number) before placing an order.');
        }

        $summary = $this->cart->summary();
        if (empty($summary['items'])) {
            return redirect()->route('cart.view')->with('info', 'Your cart is empty.');
        }

        $user = Auth::guard('web')->user();
        $codEnabled = store_setting('cod_enabled', '1') === '1';
        $razorpayEnabled = $this->razorpay->isConfigured();
        $razorpayKeyId = $this->razorpay->keyId();
        $qrImagePath = (string) store_setting('qr_image_path', '');
        $upiId = trim((string) store_setting('upi_id', ''));
        if ($upiId === '') {
            $upiId = QrImageValidator::parseUpiPayload((string) store_setting('qr_decoded_payload', ''))['upi_id'];
        }
        $qrEnabled = store_setting('qr_enabled', '0') === '1' && ($qrImagePath !== '' || $upiId !== '');

        return view('storefront.checkout', compact(
            'user',
            'summary',
            'codEnabled',
            'razorpayEnabled',
            'razorpayKeyId',
            'qrEnabled',
            'qrImagePath',
            'upiId'
        ));
    }

    public function placeOrder(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::guard('web')->user();
        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'redirect' => route('customer.login')], 401);
            }

            return redirect()->route('customer.login');
        }

        $summary = $this->cart->summary();
        if (empty($summary['items'])) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Your cart is empty.'], 422);
            }

            return redirect()->route('cart.view');
        }

        $data = $request->validate([
            'customer_name' => 'nullable|string|max:120',
            'customer_phone' => 'nullable|string|max:20',
            'delivery_address' => 'nullable|string|max:500',
            'delivery_pincode' => 'nullable|string|max:15',
            'delivery_type' => 'nullable|in:delivery,pickup',
            'payment_method' => 'required|in:cod,razorpay,upi_qr',
            'notes' => 'nullable|string|max:500',
        ]);

        $data['customer_name'] = trim((string) (($data['customer_name'] ?? '') ?: $user->name));
        $data['customer_phone'] = trim((string) (($data['customer_phone'] ?? '') ?: $user->phone));
        $data['delivery_address'] = trim((string) (($data['delivery_address'] ?? '') ?: $user->address));
        $data['delivery_pincode'] = trim((string) (($data['delivery_pincode'] ?? '') ?: $user->pincode ?: '713409'));

        if ($data['payment_method'] === 'cod' && store_setting('cod_enabled', '1') !== '1') {
            return $this->failResponse($request, 'Cash on Delivery is currently disabled.');
        }

        if ($data['payment_method'] === 'razorpay' && ! $this->razorpay->isConfigured()) {
            return $this->failResponse($request, 'Razorpay online payment is not configured yet.');
        }

        if ($data['payment_method'] === 'upi_qr' && store_setting('qr_enabled', '0') !== '1') {
            return $this->failResponse($request, 'QR Code / UPI payment is currently disabled.');
        }

        $order = DB::transaction(function () use ($data, $user, $summary) {
            $orderNumber = 'SS-'.now()->format('Ymd').'-'.str_pad((string) (Order::max('id') + 1001), 4, '0', STR_PAD_LEFT);

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => $user->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'delivery_address' => $data['delivery_address'],
                'delivery_pincode' => $data['delivery_pincode'] ?? $user->pincode ?? session('delivery_pincode', '713409'),
                'delivery_area' => store_setting('store_address', 'Begpur, Kalna, Purba Burdwan, West Bengal'),
                'delivery_type' => $data['delivery_type'] ?? session('delivery_type', 'delivery'),
                'mrp_total' => $summary['mrp_total'],
                'subtotal' => $summary['subtotal'],
                'discount_total' => $summary['discount_total'],
                'delivery_fee' => $summary['delivery_fee'],
                'total_amount' => $summary['total_amount'],
                'payment_method' => $data['payment_method'],
                'payment_status' => 'pending',
                'order_status' => 'pending',
                // Online payments stay hidden from admin notifications until payment is completed
                'is_seen_by_admin' => $data['payment_method'] !== 'cod',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($summary['items'] as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'variant_id' => $item['variant_id'],
                    'product_name' => $item['product_name'],
                    'variant_label' => $item['variant_label'],
                    'product_image' => $item['image'],
                    'mrp' => $item['mrp'],
                    'unit_price' => $item['unit_price'],
                    'quantity' => $item['quantity'],
                    'line_total' => $item['line_total'],
                ]);

                ProductVariant::where('id', $item['variant_id'])
                    ->where('stock', '>=', $item['quantity'])
                    ->decrement('stock', $item['quantity']);
            }

            return $order;
        });

        if ($data['payment_method'] === 'cod') {
            $this->cart->clear();

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'payment_method' => 'cod',
                    'redirect' => route('order.success', ['orderNumber' => $order->order_number]),
                ]);
            }

            return redirect()->route('order.success', ['orderNumber' => $order->order_number]);
        }

        if ($data['payment_method'] === 'upi_qr') {
            $decodedPayload = (string) store_setting('qr_decoded_payload', '');
            $parsedPayload = QrImageValidator::parseUpiPayload($decodedPayload);
            $upiId = trim((string) store_setting('upi_id', '')) ?: $parsedPayload['upi_id'];
            $payeeName = trim((string) store_setting('upi_payee_name', '')) ?: $parsedPayload['payee_name'] ?: trim((string) store_setting('store_name', 'Safa Shop'));
            $qrImage = (string) store_setting('qr_image_path', '');
            $amountStr = number_format((float) $order->total_amount, 2, '.', '');

            $upiParams = [];
            if ($decodedPayload !== '' && stripos($decodedPayload, 'upi://pay') === 0) {
                $qs = parse_url($decodedPayload, PHP_URL_QUERY);
                if (is_string($qs) && $qs !== '') {
                    parse_str($qs, $upiParams);
                }
            }
            if ($upiId !== '') {
                $upiParams['pa'] = $upiId;
                $upiParams['pn'] = $payeeName;
                $upiParams['am'] = $amountStr;
                $upiParams['cu'] = 'INR';
                $upiParams['tn'] = 'Order '.$order->order_number;
            }

            $upiQuery = ! empty($upiParams['pa']) ? http_build_query($upiParams) : '';

            return response()->json([
                'ok' => true,
                'payment_method' => 'upi_qr',
                'order_number' => $order->order_number,
                'amount' => format_inr($order->total_amount),
                'qr_image' => $qrImage,
                'upi_id' => $upiId,
                'payee_name' => $payeeName,
                'upi_link' => $upiQuery ? 'upi://pay?'.$upiQuery : '',
                'gpay_link' => $upiQuery ? 'tez://upi/pay?'.$upiQuery : '',
                'phonepe_link' => $upiQuery ? 'phonepe://pay?'.$upiQuery : '',
                'paytm_link' => $upiQuery ? 'paytmmp://pay?'.$upiQuery : '',
            ]);
        }

        // Razorpay flow
        try {
            $rpOrder = $this->razorpay->createOrder($order->total_amount, $order->order_number);
            $order->update(['razorpay_order_id' => $rpOrder['id']]);

            return response()->json([
                'ok' => true,
                'payment_method' => 'razorpay',
                'order_number' => $order->order_number,
                'razorpay' => [
                    'key' => $this->razorpay->keyId(),
                    'amount' => $rpOrder['amount'],
                    'currency' => 'INR',
                    'name' => store_setting('store_name', 'Safa Shop'),
                    'description' => 'Order #'.$order->order_number,
                    'order_id' => $rpOrder['id'],
                    'prefill' => [
                        'name' => $order->customer_name,
                        'contact' => $order->customer_phone,
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            $order->update(['payment_status' => 'failed', 'order_status' => 'cancelled']);

            return $this->failResponse($request, $e->getMessage());
        }
    }

    public function verifyRazorpay(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_number' => 'required|string',
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        $order = Order::where('order_number', $data['order_number'])
            ->where('razorpay_order_id', $data['razorpay_order_id'])
            ->firstOrFail();

        if (! $this->razorpay->verifySignature(
            $data['razorpay_order_id'],
            $data['razorpay_payment_id'],
            $data['razorpay_signature']
        )) {
            $order->update(['payment_status' => 'failed']);

            return response()->json(['ok' => false, 'message' => 'Payment signature verification failed.'], 422);
        }

        $order->update([
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'razorpay_payment_id' => $data['razorpay_payment_id'],
            'razorpay_signature' => $data['razorpay_signature'],
            'is_seen_by_admin' => false,
        ]);

        $this->cart->clear();

        return response()->json([
            'ok' => true,
            'redirect' => route('order.success', ['orderNumber' => $order->order_number]),
        ]);
    }

    public function confirmUpi(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_number' => 'required|string',
            'upi_transaction_id' => 'nullable|string|max:120',
            'upi_launched' => 'nullable|boolean',
        ]);

        $txId = trim((string) ($data['upi_transaction_id'] ?? ''));
        $upiLaunched = $request->boolean('upi_launched');

        if (strlen($txId) < 6 && ! $upiLaunched) {
            return response()->json([
                'ok' => false,
                'message' => 'Please scan the QR code or complete payment in PhonePe / Google Pay / Paytm first, then enter your UTR or confirm.',
            ], 422);
        }

        $user = Auth::guard('web')->user();
        $order = Order::where('order_number', $data['order_number'])
            ->when($user, fn ($q) => $q->where('user_id', $user->id))
            ->firstOrFail();

        $order->update([
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'upi_transaction_id' => $txId !== '' ? $txId : 'UPI-APP-CONFIRMED',
            'is_seen_by_admin' => false,
        ]);

        $this->cart->clear();

        return response()->json([
            'ok' => true,
            'redirect' => route('order.success', ['orderNumber' => $order->order_number]),
        ]);
    }

    public function success(string $orderNumber): View
    {
        $order = Order::with('items')->where('order_number', $orderNumber)->firstOrFail();

        return view('storefront.order-success', compact('order'));
    }

    private function failResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], 422);
        }

        return back()->withErrors(['checkout' => $message]);
    }
}
