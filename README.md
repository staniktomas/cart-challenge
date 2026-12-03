# Shopping Cart Domain

A framework-independent shopping cart domain in PHP 8.4+, built test-first with PHPUnit and 100 % code coverage.

## Quick start

```bash
composer install
composer test        # run the test suite
composer coverage    # text summary + HTML report in coverage/ (needs Xdebug or PCOV)
composer demo        # print the worked example price breakdown as JSON
```

## Tester guide

### 1. Prerequisites

| Tool               | Version      | Check with           |
|--------------------|--------------|----------------------|
| PHP (CLI)          | 8.4 or newer | `php -v`             |
| Composer           | 2.x          | `composer --version` |
| Xdebug or PCOV     | any recent   | `php -m`             |

The tests and the demo only need PHP and Composer. A coverage driver (Xdebug or PCOV) is required for the
coverage report only.

**Install PHP and Composer**

- macOS (Homebrew): `brew install php composer`
- Ubuntu/Debian: `sudo add-apt-repository ppa:ondrej/php && sudo apt update && sudo apt install php8.4-cli php8.4-xml php8.4-mbstring unzip`,
  then install Composer from <https://getcomposer.org/download/>
- Windows: install PHP 8.4 from <https://windows.php.net/download/> and add it to `PATH`, then run the
  Composer installer from <https://getcomposer.org/download/>

**Install a coverage driver** (pick one)

- Xdebug: `pecl install xdebug` (macOS/Linux), `sudo apt install php8.4-xdebug` (Ubuntu), or the DLL
  suggested by <https://xdebug.org/wizard> (Windows)
- PCOV (faster, coverage only): `pecl install pcov` or `sudo apt install php8.4-pcov`

Afterwards `php -m` must list `xdebug` or `pcov`.

### 2. Install the project

```bash
git clone <repository-url> shopping-cart   # or unpack the delivered archive
cd shopping-cart
composer install
```

`composer install` installs PHPUnit into `vendor/` at the exact versions locked in `composer.lock`, and
sets up autoloading. No database, web server or environment variables are needed.

### 3. Run the tests

```bash
composer test
```

Expected result (the counts grow as tests are added):

```
OK (288 tests, 797 assertions)
```

Useful variations:

```bash
vendor/bin/phpunit --testdox                          # readable list of every behaviour under test
vendor/bin/phpunit --filter ShoppingCartTest          # one test class
vendor/bin/phpunit --filter 'freeShipping'            # tests whose name matches
vendor/bin/phpunit tests/Acceptance                   # only the end-to-end worked example
```

On Windows use `vendor\bin\phpunit` instead of `vendor/bin/phpunit`.

### 4. Check code coverage

```bash
composer coverage
```

The summary at the end must show:

```
  Classes:  100.00% (33/33)
  Methods:  100.00% (128/128)
  Lines:    100.00% (389/389)
```

The browsable HTML report is written to `coverage/index.html`; open it in a browser to see the coverage
of each file and line. Every test declares `#[CoversClass]`, so a class only counts as covered by tests
written for it.

### 5. Run the demo

```bash
composer demo
```

It runs the usage flow from the assignment (2 × T-shirt, 1 × book, COURIER, CASH_ON_DELIVERY, TSHIRT20) and
prints the price breakdown. The output must match the example in the assignment, ending with
`"grossTotal": 7871`.

To try your own scenario, edit the cart operations in `bin/demo.php`. The catalog is in
`products.json`, and shipping methods, payment methods and promotions are in `config/*.php`. An invalid
operation stops the script with an uncaught domain error that explains the problem. For example, adding
`TSHIRT-RED-XL` reports:

```
Uncaught App\Catalog\CatalogException: Variation "TSHIRT-RED-XL" of product "TSHIRT" is not available.
```

### 6. Where to look

| What                                      | Where                                                  |
|-------------------------------------------|--------------------------------------------------------|
| Expected JSON from the assignment         | `tests/Acceptance/WorkedExampleTest.php`               |
| Cart operations and their error cases     | `tests/Unit/Cart/ShoppingCartTest.php`                 |
| Totals, VAT, free shipping, invariants    | `tests/Unit/Pricing/PriceCalculatorTest.php`           |
| Promotion rules                           | `tests/Unit/Pricing/Promotion/*StrategyTest.php`       |
| Discount split and rounding               | `tests/Unit/Pricing/Promotion/DiscountAllocatorTest.php` |
| Catalog lookup errors                     | `tests/Unit/Catalog/InMemoryProductRepositoryTest.php` |
| TDD history (red → green commits)         | `git log --oneline`                                    |

### 7. Troubleshooting

| Symptom                                                         | Fix                                                                                 |
|-----------------------------------------------------------------|-------------------------------------------------------------------------------------|
| `Your requirements could not be resolved` / `php >=8.4` error  | Your PHP is older than 8.4. Upgrade, and check that `php -v` uses the new binary.   |
| `No code coverage driver available`                             | Install Xdebug or PCOV (step 1) and confirm it appears in `php -m`.                 |
| Coverage runs but reports 0 % with Xdebug                       | Run through `composer coverage`, which sets `XDEBUG_MODE=coverage` for you.         |
| `vendor/autoload.php` not found                                 | Run `composer install` in the project root first.                                   |
| `composer` asks to unzip / download fails                       | Install `unzip` (Linux), or let Composer fall back to source with `--prefer-source`. |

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
  `calculateDiscount`, `assertValid`) chosen by `PromotionStrategyResolver`. The shared algorithm is a
  template method in `ProductLinesPromotionStrategy`: filter the targeted lines, compute the amount, then
  allocate it. A subclass only supplies its type and the amount (`PercentagePromotionStrategy` covers both
  percentage types). To add a promotion type, register a new strategy; the cart and the calculator don't
  change. Promotion config is validated against the strategies when it loads, so an unknown type or a
  percentage above 100 fails at startup, not at checkout.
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

- IDs and codes are case-sensitive. Every cart operation rejects a blank ID or code, or one with leading or
  trailing whitespace, with an `InvalidArgument` before any lookup.
- A line's quantity is 1 to 999 (`CartItem::MAX_QUANTITY`), including after merging lines. Adding a
  variation that is already in the cart increases its quantity. `updateQuantity()` never removes an item;
  removing is done with `removeItem()`.
- The catalog must declare `"currency": "EUR"`; any other currency is rejected when it loads.
- `changeVariation()` keeps the line's position. If the target variation is already in the cart, the two
  lines are merged.
- One promotion can be active at a time, and applying another replaces it. `applyPromotion()` fails fast
  if the promotion doesn't apply to the current cart, and the previous promotion stays active. If a later
  change makes the active promotion ineligible (for example, the T-shirt is removed while `TSHIRT20` is
  active), `calculate()` raises a `PromotionException` rather than silently applying no discount.
- `applyPromotion()` validates the whole cart, so any domain error rolls it back, including an unrelated
  item that has sold out since it was added.
- A promotion that applies to a product in the cart stays applied even if its discount rounds to 0 cents
  (e.g. 1 % of 5 cents). The "no silent zero discount" rule covers carts without an applicable product.
- A percentage is rounded once on the eligible total and then split across lines, not rounded per line.
- A full discount still charges shipping and payment: a zero subtotal is below every free-shipping
  threshold.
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
