<?php

namespace App\Services;

use App\Models\ProductVariant;

class CartService
{
    public const SESSION_KEY = 'pothys_cart';

    public function getRawCart(): array
    {
        return session()->get(self::SESSION_KEY, []);
    }

    public function add(int $variantId, int $qty = 1): array
    {
        $variant = ProductVariant::with('product')->findOrFail($variantId);
        $cart = $this->getRawCart();
        $current = (int) ($cart[$variantId] ?? 0);
        $newQty = max(1, min($current + $qty, max(1, $variant->stock)));
        $cart[$variantId] = $newQty;
        session()->put(self::SESSION_KEY, $cart);

        return $this->summary();
    }

    public function update(int $variantId, int $qty): array
    {
        $cart = $this->getRawCart();
        if ($qty <= 0) {
            unset($cart[$variantId]);
        } else {
            $variant = ProductVariant::find($variantId);
            if ($variant) {
                $cart[$variantId] = min($qty, max(1, $variant->stock));
            }
        }
        session()->put(self::SESSION_KEY, $cart);

        return $this->summary();
    }

    public function remove(int $variantId): array
    {
        $cart = $this->getRawCart();
        unset($cart[$variantId]);
        session()->put(self::SESSION_KEY, $cart);

        return $this->summary();
    }

    public function clear(): array
    {
        session()->forget(self::SESSION_KEY);

        return $this->summary();
    }

    public function summary(): array
    {
        $raw = $this->getRawCart();
        if (empty($raw)) {
            return [
                'items' => [],
                'variant_quantities' => [],
                'item_count' => 0,
                'unique_count' => 0,
                'mrp_total' => 0.0,
                'subtotal' => 0.0,
                'discount_total' => 0.0,
                'delivery_fee' => 0.0,
                'total_amount' => 0.0,
            ];
        }

        $variants = ProductVariant::with('product')
            ->whereIn('id', array_keys($raw))
            ->get()
            ->keyBy('id');

        $items = [];
        $variantQuantities = [];
        $mrpTotal = 0.0;
        $subtotal = 0.0;
        $itemCount = 0;

        foreach ($raw as $variantId => $qty) {
            $variant = $variants->get((int) $variantId);
            if (! $variant || ! $variant->product || ! $variant->product->is_active) {
                continue;
            }
            $qty = max(1, (int) $qty);
            $lineMrp = round($variant->mrp * $qty, 2);
            $lineTotal = round($variant->selling_price * $qty, 2);

            $mrpTotal += $lineMrp;
            $subtotal += $lineTotal;
            $itemCount += $qty;
            $variantQuantities[$variant->id] = $qty;

            $items[] = [
                'variant_id' => $variant->id,
                'product_id' => $variant->product->id,
                'product_name' => $variant->product->name,
                'product_slug' => $variant->product->slug,
                'variant_label' => $variant->label,
                'image' => $variant->product->thumbnail ?: '/images/store/product-placeholder.svg',
                'mrp' => $variant->mrp,
                'unit_price' => $variant->selling_price,
                'quantity' => $qty,
                'line_mrp' => $lineMrp,
                'line_total' => $lineTotal,
                'discount_percent' => $variant->discount_percent,
            ];
        }

        $mrpTotal = round($mrpTotal, 2);
        $subtotal = round($subtotal, 2);
        $discountTotal = max(0, round($mrpTotal - $subtotal, 2));

        $configuredFee = (float) store_setting('delivery_fee', 0);
        $freeAbove = (float) store_setting('free_delivery_above', 499);
        $deliveryFee = ($subtotal > 0 && $configuredFee > 0 && ($freeAbove <= 0 || $subtotal < $freeAbove))
            ? $configuredFee
            : 0.0;

        $totalAmount = round($subtotal + $deliveryFee, 2);

        return [
            'items' => $items,
            'variant_quantities' => $variantQuantities,
            'item_count' => $itemCount,
            'unique_count' => count($items),
            'mrp_total' => $mrpTotal,
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'delivery_fee' => $deliveryFee,
            'total_amount' => $totalAmount,
        ];
    }
}
