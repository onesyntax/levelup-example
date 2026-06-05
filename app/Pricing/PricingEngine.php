<?php

declare(strict_types=1);

namespace App\Pricing;

class PricingEngine
{
    public function priceFor(Cart $cart, ?string $couponCode = null): PriceBreakdown
    {
        $subtotal = $cart->subtotalCents();

        $coupon = Coupon::fromCode($couponCode);
        $coupon = ($coupon !== null && ! $coupon->isExpired()) ? $coupon : null;

        $discount = $this->discountCents($cart, $subtotal, $coupon);
        $discount = $this->clampDiscount($discount, $subtotal);
        $shipping = $this->shippingCents($subtotal, $coupon);

        $total = $subtotal - $discount + $shipping;

        return new PriceBreakdown($subtotal, $discount, $shipping, $total);
    }

    private function discountCents(Cart $cart, int $subtotal, ?Coupon $coupon): int
    {
        $discount = $this->percentOff($subtotal, $this->volumeRate($subtotal));

        if ($cart->customerType === CustomerType::Vip) {
            $discount += $this->percentOff($subtotal, 5);
        }

        $discount += $this->couponDiscountCents($coupon, $subtotal);

        return $discount;
    }

    private function couponDiscountCents(?Coupon $coupon, int $subtotal): int
    {
        if ($coupon === null) {
            return 0;
        }

        return match ($coupon->kind) {
            CouponKind::Flat => $coupon->value,
            CouponKind::Percent => $this->percentOff($subtotal, $coupon->value),
            CouponKind::FreeShipping => 0,
        };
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

    /**
     * Take a whole-percentage amount off a number of cents, rounded to the
     * nearest cent. The single home for the percent maths that the tier, VIP,
     * and coupon discounts all share.
     */
    private function percentOff(int $subtotal, int $points): int
    {
        return (int) round($subtotal * $points / 100);
    }

    private function clampDiscount(int $discount, int $subtotal): int
    {
        $maximum = intdiv($subtotal, 2);

        return min($discount, $maximum);
    }
}
