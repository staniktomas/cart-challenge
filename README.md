# Shopping Cart Domain

A framework-independent shopping cart domain in PHP 8.4+, built test-first with PHPUnit and 100 % code coverage.

## Setup

```bash
composer install
composer test        # run the test suite
composer coverage    # text summary + HTML report in coverage/ (requires Xdebug)
php bin/demo.php     # prints the worked example price breakdown as JSON
```

## Usage

```php
$cart->addItem('TSHIRT', 'TSHIRT-BLACK-XL', 2);
$cart->addItem('BOOK', 'BOOK-PAPERBACK', 1);
$cart->setShippingMethod('COURIER');
$cart->setPaymentMethod('CASH_ON_DELIVERY');
$cart->applyPromotion('TSHIRT20');

$priceBreakdown = $cart->calculate();   // PriceBreakdown, JsonSerializable, toArray()
```

Other operations: `removeItem()`, `updateQuantity()`, `changeVariation()`, `removePromotion()`, `items()`.
See `bin/demo.php` for the wiring.

## Structure

| Namespace               | Responsibility                                                                                                                       |
|-------------------------|--------------------------------------------------------------------------------------------------------------------------------------|
| `App\Shared`            | `Money` (non-negative cents, half-up percentages, overflow-safe), `VatRate`, `Guard`, `ArrayRecord` (typed config reader), `DomainError` |
| `App\Catalog`           | `Product`, `ProductVariation`, `ProductRepository` + `InMemoryProductRepository` (loads `products.json`)                              |
| `App\Checkout`          | `ShippingMethod` (inclusive free-shipping threshold), `PaymentMethod` and their repositories                                         |
| `App\Pricing`           | `PriceCalculator`, `PricedLine(s)`, `PriceBreakdown`, `LineBreakdown`, `VatBreakdown`                                                |
| `App\Pricing\Promotion` | `Promotion`, `PromotionStrategy` + strategies, `PromotionStrategyResolver`, `DiscountAllocator`, `PromotionRepository`               |
| `App\Cart`              | `ShoppingCart` (state + operations), `CartItem`                                                                                      |

Configuration fixtures live in `products.json` and `config/*.php`.

## Design notes

- **Repository pattern.** The cart and the calculator depend only on the `ProductRepository`,
  `ShippingMethodRepository`, `PaymentMethodRepository` and `PromotionRepository` interfaces. The in-memory
  implementations can be replaced by a database or a remote catalog without changing the cart or the pricing.
  The calculator re-validates every item through the repository, so a variation that has since become
  unavailable is reported, not priced.
- **Strategy pattern.** Each promotion type is a `PromotionStrategy` (`supports`, `isEligible`,
  `calculateDiscount`) chosen by `PromotionStrategyResolver`. The shared algorithm is a template method in
  `ProductLinesPromotionStrategy`: filter the targeted lines, compute the amount, then allocate it. A subclass
  only supplies its type and the amount. To add a promotion type, register a new strategy; the cart and the
  calculator don't change.
- **Money.** All amounts are integer cents in a `Money` value object that can't go negative or overflow
  silently. Percentages and VAT round half-up, and VAT is rounded per line and per charge.
- **Discount allocation.** The discount is computed on the eligible subtotal, then split across the eligible
  lines in proportion to their subtotals, using the largest remainder method. Ties go to the earlier line, so
  the split is deterministic and the line discounts always add up to the exact total. VAT is computed after
  allocation, so mixed VAT rates are handled correctly.
- **Errors.** Every failure is a subclass of `App\Shared\DomainError`: `InvalidArgument`, `CatalogException`,
  `CheckoutOptionNotFound`, `PromotionException`, `CartException`. Each message names the offending ID or
  code. A failed operation leaves the cart unchanged.

### Behaviour decisions

- IDs and codes are case-sensitive and must not be blank.
- Adding a variation that is already in the cart increases its quantity. `updateQuantity()` requires a
  positive quantity, and removing an item is done with `removeItem()`.
- `changeVariation()` keeps the line's position. If the target variation is already in the cart, the two
  lines are merged.
- One promotion can be active at a time, and applying another replaces it. `applyPromotion()` fails fast
  if the promotion doesn't apply to the current cart, and the previous promotion stays active. If a later
  change makes the active promotion ineligible (for example, the T-shirt is removed while `TSHIRT20` is
  active), `calculate()` raises a `PromotionException` rather than silently applying no discount.
- An empty cart calculates to zero. Shipping and payment are only charged when there is something to ship.
- A charge with a net of zero (free shipping, card payment) adds nothing to the VAT breakdown.
- `vatBreakdown` is sorted by rate and always encoded as a JSON object.

## Tests

The implementation was built red → green → refactor; `git log` shows the alternating `test:` and `feat:`
commits. `tests/Unit` mirrors `src/`, and `tests/Acceptance/WorkedExampleTest` checks the JSON from the
assignment byte for byte. Every test declares `#[CoversClass]` (`requireCoverageMetadata`), so the 100 %
only counts code a test deliberately targets.

## What I would improve for production

- **Persistence and concurrency:** a `CartRepository` that stores the cart aggregate (items and selected
  codes), optimistic locking, and domain events such as `ItemAdded` and `PromotionApplied`.
- **Catalog:** a database or catalog-service repository with caching, stock levels and reservations at
  checkout, and price snapshots so a customer sees a price change before paying.
- **Money and tax:** a money library (e.g. `brick/money`) for multi-currency support, per-country VAT
  rules (OSS, reverse charge, B2B), and tax-inclusive price display.
- **Promotions:** validity windows, usage limits per customer and per code, minimum order values,
  stacking and priority rules, free-shipping and buy-X-get-Y strategies, and an audit trail. Strategies
  would be registered as tagged services in a DI container.
- **Errors and API:** stable error codes and translatable messages on the domain errors, plus a thin
  application layer (commands and handlers) for HTTP or CLI adapters.
- **Quality gates:** PHPStan at max level, mutation testing (Infection), PHP-CS-Fixer with PSR-12, and CI
  that enforces the coverage threshold.
