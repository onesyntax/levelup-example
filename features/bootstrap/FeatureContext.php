<?php

use App\Pricing\Cart;
use App\Pricing\CustomerType;
use App\Pricing\LineItem;
use App\Pricing\PriceBreakdown;
use App\Pricing\PricingEngine;
use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;

final class FeatureContext implements Context
{
    private CustomerType $customerType = CustomerType::Regular;

    /** @var list<LineItem> */
    private array $items = [];

    private ?PriceBreakdown $breakdown = null;

    /**
     * @Given a regular customer
     */
    public function aRegularCustomer(): void
    {
        $this->customerType = CustomerType::Regular;
    }

    /**
     * @Given a VIP customer
     */
    public function aVipCustomer(): void
    {
        $this->customerType = CustomerType::Vip;
    }

    /**
     * @Given a cart containing:
     */
    public function aCartContaining(TableNode $table): void
    {
        $this->items = [];

        foreach ($table->getHash() as $row) {
            $this->items[] = new LineItem(
                $row['item'],
                $this->toCents($row['unit price']),
                (int) $row['quantity'],
            );
        }
    }

    /**
     * @Given a cart with a subtotal of :amount
     */
    public function aCartWithASubtotalOf(string $amount): void
    {
        $this->items = [new LineItem('Item', $this->toCents($amount), 1)];
    }

    /**
     * @When I price the cart
     */
    public function iPriceTheCart(): void
    {
        $this->breakdown = (new PricingEngine())->priceFor(
            new Cart($this->items, $this->customerType),
        );
    }

    /**
     * @When I price the cart with coupon :code
     */
    public function iPriceTheCartWithCoupon(string $code): void
    {
        $this->breakdown = (new PricingEngine())->priceFor(
            new Cart($this->items, $this->customerType),
            $code,
        );
    }

    /**
     * @Then the subtotal should be :amount
     */
    public function theSubtotalShouldBe(string $amount): void
    {
        $this->assertMoney($amount, $this->breakdown->subtotalCents, 'subtotal');
    }

    /**
     * @Then the discount should be :amount
     */
    public function theDiscountShouldBe(string $amount): void
    {
        $this->assertMoney($amount, $this->breakdown->discountCents, 'discount');
    }

    /**
     * @Then the shipping should be :amount
     */
    public function theShippingShouldBe(string $amount): void
    {
        $this->assertMoney($amount, $this->breakdown->shippingCents, 'shipping');
    }

    /**
     * @Then the total should be :amount
     */
    public function theTotalShouldBe(string $amount): void
    {
        $this->assertMoney($amount, $this->breakdown->totalCents, 'total');
    }

    private function toCents(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function assertMoney(string $expected, int $actualCents, string $label): void
    {
        $expectedCents = $this->toCents($expected);

        if ($expectedCents !== $actualCents) {
            throw new RuntimeException(sprintf(
                'Expected %s of %s but got %s.',
                $label,
                number_format($expectedCents / 100, 2),
                number_format($actualCents / 100, 2),
            ));
        }
    }
}
