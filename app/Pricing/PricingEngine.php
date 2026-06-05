<?php

namespace App\Pricing;

use DateTimeImmutable;

class PricingEngine
{
    public function priceFor(Cart $cart, ?string $couponCode = null): PriceBreakdown
    {
        $subtotal = $cart->subtotalCents();
        $discount = 0;

        // Volume discount tiers, applied to the subtotal.
        if ($subtotal >= 100000) {
            $points = 15;
            $amount = $subtotal * $points;
            $amount = $amount / 100;
            $cents = (int) round($amount);
            $discount = $discount + $cents;
        } elseif ($subtotal >= 50000) {
            $points = 10;
            $amount = $subtotal * $points;
            $amount = $amount / 100;
            $cents = (int) round($amount);
            $discount = $discount + $cents;
        } elseif ($subtotal >= 10000) {
            $points = 5;
            $amount = $subtotal * $points;
            $amount = $amount / 100;
            $cents = (int) round($amount);
            $discount = $discount + $cents;
        }

        // VIP customers get an extra 5% off the subtotal.
        if ($cart->customerType === CustomerType::Vip) {
            $points = 5;
            $amount = $subtotal * $points;
            $amount = $amount / 100;
            $cents = (int) round($amount);
            $discount = $discount + $cents;
        }

        // Shipping is a flat fee, waived for large orders.
        $shipping = 700;
        if ($subtotal >= 100000) {
            $shipping = 0;
        }

        // Apply a coupon code, if one was supplied and is still valid.
        $coupon = Coupon::fromCode($couponCode);
        if ($coupon !== null && ! ($coupon->expiresAt !== null && $coupon->expiresAt < new DateTimeImmutable)) {
            if ($coupon->kind === CouponKind::Percent) {
                $points = $coupon->value;
                $amount = $subtotal * $points;
                $amount = $amount / 100;
                $cents = (int) round($amount);
                $discount = $discount + $cents;
            } elseif ($coupon->kind === CouponKind::Flat) {
                $discount = $discount + $coupon->value;
            } elseif ($coupon->kind === CouponKind::FreeShipping) {
                $shipping = 0;
            }
        }

        // NOTE: the discount is never clamped, so a large flat coupon on a small
        // cart can push the total below zero, and stacked discounts can exceed
        // the intended 50% ceiling.
        $total = $subtotal - $discount + $shipping;

        return new PriceBreakdown($subtotal, $discount, $shipping, $total);
    }
}
