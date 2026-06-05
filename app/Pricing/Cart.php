<?php

namespace App\Pricing;

final readonly class Cart
{
    /**
     * @param  list<LineItem>  $items
     */
    public function __construct(
        public array $items,
        public CustomerType $customerType = CustomerType::Regular,
    ) {}

    public function subtotalCents(): int
    {
        $sum = 0;

        foreach ($this->items as $item) {
            $sum += $item->subtotalCents();
        }

        return $sum;
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
