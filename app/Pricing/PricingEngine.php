<?php

namespace App\Pricing;

class PricingEngine
{
    public function priceFor(Cart $cart, ?string $couponCode = null): PriceBreakdown
    {
        $subtotal = $cart->subtotalCents();

        $coupon = Coupon::fromCode($couponCode);
        $coupon = ($coupon !== null && ! $coupon->isExpired()) ? $coupon : null;

        $discount = $this->discountCents($cart, $subtotal, $coupon);
        $shipping = $this->shippingCents($subtotal, $coupon);

        // NOTE: the discount is never clamped, so a large flat coupon on a small
        // cart can push the total below zero, and stacked discounts can exceed
        // the intended 50% ceiling.
        $total = $subtotal - $discount + $shipping;

        return new PriceBreakdown($subtotal, $discount, $shipping, $total);
    }

    private function discountCents(Cart $cart, int $subtotal, ?Coupon $coupon): int
    {
        $discount = 0;

        $points = $this->volumeRate($subtotal);
        $amount = $subtotal * $points;
        $amount = $amount / 100;
        $cents = (int) round($amount);
        $discount = $discount + $cents;

        if ($cart->customerType === CustomerType::Vip) {
            $points = 5;
            $amount = $subtotal * $points;
            $amount = $amount / 100;
            $cents = (int) round($amount);
            $discount = $discount + $cents;
        }

        $discount = $discount + $this->couponDiscountCents($coupon, $subtotal);

        return $discount;
    }

    private function volumeRate(int $subtotal): int
    {
        if ($subtotal >= 100000) {
            return 15;
        }

        if ($subtotal >= 50000) {
            return 10;
        }

        if ($subtotal >= 10000) {
            return 5;
        }

        return 0;
    }

    private function couponDiscountCents(?Coupon $coupon, int $subtotal): int
    {
        if ($coupon === null) {
            return 0;
        }

        if ($coupon->kind === CouponKind::Flat) {
            return $coupon->value;
        }

        if ($coupon->kind === CouponKind::Percent) {
            $points = $coupon->value;
            $amount = $subtotal * $points;
            $amount = $amount / 100;

            return (int) round($amount);
        }

        return 0;
    }

    private function shippingCents(int $subtotal, ?Coupon $coupon): int
    {
        if ($coupon !== null && $coupon->kind === CouponKind::FreeShipping) {
            return 0;
        }

        if ($subtotal >= 100000) {
            return 0;
        }

        return 700;
    }
}
