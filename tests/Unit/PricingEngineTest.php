<?php

use App\Pricing\Cart;
use App\Pricing\CustomerType;
use App\Pricing\LineItem;
use App\Pricing\PriceBreakdown;
use App\Pricing\PricingEngine;

/**
 * @param  list<LineItem>  $items
 */
function priceCart(array $items, ?string $coupon = null, CustomerType $type = CustomerType::Regular): PriceBreakdown
{
    return (new PricingEngine)->priceFor(new Cart($items, $type), $coupon);
}

mutates(PricingEngine::class);

it('sums the line items into a subtotal', function () {
    $breakdown = priceCart([
        new LineItem('Pen', 1000, 2),
        new LineItem('Pad', 500, 1),
    ]);

    expect($breakdown->subtotalCents)->toBe(2500);
});

it('applies no volume discount below the first tier', function () {
    $breakdown = priceCart([new LineItem('Pen', 5000, 1)]);

    expect($breakdown->discountCents)->toBe(0);
});

it('applies a 5% discount in the first volume tier', function () {
    $breakdown = priceCart([new LineItem('Desk', 25000, 1)]);

    expect($breakdown->discountCents)->toBe(1250);
});

it('applies a 10% discount in the second volume tier', function () {
    $breakdown = priceCart([new LineItem('Sofa', 60000, 1)]);

    expect($breakdown->discountCents)->toBe(6000);
});

it('charges flat shipping on a small order', function () {
    $breakdown = priceCart([new LineItem('Pen', 5000, 1)]);

    expect($breakdown->shippingCents)->toBe(700);
});

it('stacks a percentage coupon on top of the volume discount', function () {
    $breakdown = priceCart([new LineItem('Desk', 20000, 1)], 'WELCOME10');

    expect($breakdown->discountCents)->toBe(3000)
        ->and($breakdown->totalCents)->toBe(17700);
});

it('applies a flat coupon', function () {
    $breakdown = priceCart([new LineItem('Desk', 25000, 1)], 'SAVE25');

    expect($breakdown->discountCents)->toBe(3750);
});

it('gives a VIP customer an extra discount', function () {
    $breakdown = priceCart([new LineItem('Desk', 25000, 1)], null, CustomerType::Vip);

    expect($breakdown->discountCents)->toBe(2500);
});

it('applies a 15% discount in the top volume tier', function () {
    $breakdown = priceCart([new LineItem('Bed', 150000, 1)]);

    expect($breakdown->discountCents)->toBe(22500);
});

it('ships large orders for free', function () {
    $breakdown = priceCart([new LineItem('Bed', 150000, 1)]);

    expect($breakdown->shippingCents)->toBe(0);
});

it('waives shipping with the FREESHIP coupon', function () {
    $breakdown = priceCart([new LineItem('Desk', 25000, 1)], 'FREESHIP');

    expect($breakdown->shippingCents)->toBe(0)
        ->and($breakdown->discountCents)->toBe(1250);
});

it('ignores an expired coupon', function () {
    $breakdown = priceCart([new LineItem('Desk', 25000, 1)], 'OLD5');

    expect($breakdown->discountCents)->toBe(1250);
});

it('stacks the VIP perk with a coupon', function () {
    $breakdown = priceCart([new LineItem('Desk', 25000, 1)], 'WELCOME10', CustomerType::Vip);

    expect($breakdown->discountCents)->toBe(5000);
});

it('ignores an unknown coupon code', function () {
    $breakdown = priceCart([new LineItem('Desk', 25000, 1)], 'BOGUS');

    expect($breakdown->discountCents)->toBe(1250);
});

it('caps the discount at half the subtotal', function () {
    // A $25 flat coupon on a $10 cart would otherwise produce a negative total.
    $breakdown = priceCart([new LineItem('Pen', 1000, 1)], 'SAVE25');

    expect($breakdown->discountCents)->toBe(500)
        ->and($breakdown->totalCents)->toBe(1200);
});

it('applies the exact volume rate at each tier boundary', function (int $subtotalCents, int $expectedDiscount) {
    expect(priceCart([new LineItem('X', $subtotalCents, 1)])->discountCents)->toBe($expectedDiscount);
})->with([
    'just below the 5% tier' => [9999, 0],
    'exactly at the 5% tier' => [10000, 500],
    'just below the 10% tier' => [49999, 2500],
    'exactly at the 10% tier' => [50000, 5000],
    'just below the 15% tier' => [99999, 10000],
    'exactly at the 15% tier' => [100000, 15000],
]);

it('switches to free shipping exactly at the threshold', function (int $subtotalCents, int $expectedShipping) {
    expect(priceCart([new LineItem('X', $subtotalCents, 1)])->shippingCents)->toBe($expectedShipping);
})->with([
    'just below the threshold' => [99999, 700],
    'exactly at the threshold' => [100000, 0],
]);

it('rounds a fractional discount to the nearest cent', function (int $subtotalCents, int $expectedDiscount) {
    expect(priceCart([new LineItem('X', $subtotalCents, 1)])->discountCents)->toBe($expectedDiscount);
})->with([
    'rounds down' => [10004, 500], // 5% of 100.04 = 5.002
    'rounds up' => [10018, 501],   // 5% of 100.18 = 5.009
]);
