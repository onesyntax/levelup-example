<?php

namespace App\Pricing;

use InvalidArgumentException;

final readonly class LineItem
{
    public function __construct(
        public string $name,
        public int $unitPriceCents,
        public int $quantity,
    ) {
        if ($unitPriceCents < 0) {
            throw new InvalidArgumentException('Unit price cannot be negative.');
        }

        if ($quantity < 1) {
            throw new InvalidArgumentException('Quantity must be at least 1.');
        }
    }

    public function subtotalCents(): int
    {
        return $this->unitPriceCents * $this->quantity;
    }
}
