Feature: Cart pricing
  In order to charge customers the right amount
  As the storefront
  Volume discounts, VIP perks, coupons, and shipping are applied to a cart

  Background:
    Given a regular customer

  Scenario: Small orders receive no volume discount
    Given a cart containing:
      | item     | unit price | quantity |
      | Notebook | 40.00      | 1        |
    When I price the cart
    Then the subtotal should be 40.00
    And the discount should be 0.00
    And the shipping should be 7.00
    And the total should be 47.00

  Scenario Outline: Volume discounts apply in tiers
    Given a cart with a subtotal of <subtotal>
    When I price the cart
    Then the discount should be <discount>

    Examples:
      | subtotal | discount |
      | 80.00    | 0.00     |
      | 250.00   | 12.50    |
      | 600.00   | 60.00    |
      | 1500.00  | 225.00   |

  Scenario: VIP customers receive an extra 5% off
    Given a VIP customer
    And a cart with a subtotal of 250.00
    When I price the cart
    Then the discount should be 25.00
    And the total should be 232.00

  Scenario: A percentage coupon stacks on top of the volume discount
    Given a cart with a subtotal of 200.00
    When I price the cart with coupon "WELCOME10"
    Then the discount should be 30.00
    And the total should be 177.00

  Scenario: A flat coupon reduces the total
    Given a cart with a subtotal of 250.00
    When I price the cart with coupon "SAVE25"
    Then the discount should be 37.50
    And the total should be 219.50

  Scenario: The free-shipping coupon waives shipping
    Given a cart with a subtotal of 250.00
    When I price the cart with coupon "FREESHIP"
    Then the shipping should be 0.00
    And the total should be 237.50

  Scenario: Large orders ship for free
    Given a cart with a subtotal of 1500.00
    When I price the cart
    Then the shipping should be 0.00
    And the total should be 1275.00

  Scenario: Expired coupons are ignored
    Given a cart with a subtotal of 250.00
    When I price the cart with coupon "OLD5"
    Then the discount should be 12.50
    And the total should be 244.50
