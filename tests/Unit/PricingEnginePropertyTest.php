<?php

namespace Tests\Unit;

use App\Pricing\Cart;
use App\Pricing\CustomerType;
use App\Pricing\LineItem;
use App\Pricing\PriceBreakdown;
use App\Pricing\PricingEngine;
use Eris\Generator;
use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

final class PricingEnginePropertyTest extends TestCase
{
    use TestTrait;

    public function test_the_total_is_never_negative(): void
    {
        $this->forAll($this->carts(), $this->customerTypes(), $this->couponCodes())
            ->then(function (array $itemSpecs, string $type, ?string $coupon): void {
                $breakdown = $this->price($itemSpecs, $type, $coupon);

                $this->assertGreaterThanOrEqual(
                    0,
                    $breakdown->totalCents,
                    'A customer should never be paid to check out.',
                );
            });
    }

    public function test_the_discount_never_exceeds_half_the_subtotal(): void
    {
        $this->forAll($this->carts(), $this->customerTypes(), $this->couponCodes())
            ->then(function (array $itemSpecs, string $type, ?string $coupon): void {
                $breakdown = $this->price($itemSpecs, $type, $coupon);

                $this->assertLessThanOrEqual(
                    intdiv($breakdown->subtotalCents, 2),
                    $breakdown->discountCents,
                    'The total discount should be capped at 50% of the subtotal.',
                );
            });
    }

    public function test_a_valid_coupon_never_increases_the_total(): void
    {
        $this->forAll($this->carts(), $this->customerTypes())
            ->then(function (array $itemSpecs, string $type): void {
                $without = $this->price($itemSpecs, $type, null);
                $withCoupon = $this->price($itemSpecs, $type, 'WELCOME10');

                $this->assertLessThanOrEqual(
                    $without->totalCents,
                    $withCoupon->totalCents,
                    'Applying a discount coupon should never make an order more expensive.',
                );
            });
    }

    /**
     * @param  list<array{0: int, 1: int}>  $itemSpecs
     */
    private function price(array $itemSpecs, string $type, ?string $coupon): PriceBreakdown
    {
        $items = array_map(
            fn (array $spec): LineItem => new LineItem('Item', $spec[0], $spec[1]),
            $itemSpecs,
        );

        $cart = new Cart($items, CustomerType::from($type));

        return (new PricingEngine)->priceFor($cart, $coupon);
    }

    private function carts(): Generator
    {
        return Generators::seq(Generators::tuple(
            Generators::choose(0, 50000), // unit price in cents ($0 - $500)
            Generators::choose(1, 5),     // quantity
        ));
    }

    private function customerTypes(): Generator
    {
        return Generators::elements('regular', 'vip');
    }

    private function couponCodes(): Generator
    {
        return Generators::elements(null, 'WELCOME10', 'SAVE25', 'FREESHIP', 'OLD5', 'BOGUS');
    }
}
