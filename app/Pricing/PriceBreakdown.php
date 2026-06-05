<?php

namespace App\Pricing;

final readonly class PriceBreakdown
{
    public function __construct(
        public int $subtotalCents,
        public int $discountCents,
        public int $shippingCents,
        public int $totalCents,
    ) {}
}
