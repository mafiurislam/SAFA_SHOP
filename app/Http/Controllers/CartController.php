<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function view(): View
    {
        $summary = $this->cart->summary();

        return view('storefront.cart', compact('summary'));
    }

    public function summary(): JsonResponse
    {
        return response()->json($this->cart->summary());
    }

    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => 'required|integer|exists:product_variants,id',
            'quantity' => 'nullable|integer|min:1|max:99',
        ]);

        $summary = $this->cart->add((int) $data['variant_id'], (int) ($data['quantity'] ?? 1));

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'cart' => $summary]);
        }

        return back()->with('success', 'Item added to cart.');
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => 'required|integer',
            'quantity' => 'required|integer|min:0|max:99',
        ]);

        $summary = $this->cart->update((int) $data['variant_id'], (int) $data['quantity']);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'cart' => $summary]);
        }

        return back();
    }

    public function remove(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => 'required|integer',
        ]);

        $summary = $this->cart->remove((int) $data['variant_id']);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'cart' => $summary]);
        }

        return back();
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        $summary = $this->cart->clear();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'cart' => $summary]);
        }

        return redirect()->route('cart.view')->with('success', 'Cart cleared.');
    }
}
