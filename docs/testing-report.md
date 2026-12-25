# Testing report — development preview 0.1.0
Date: 2026-12-26 (Asia/Dhaka). This is not a stable release certification.

## Automated checks
GitHub Actions [run 51847842017](https://github.com/jobayerhossan/jh-woo-dynamic-pricing/actions/runs/51847842017) completed successfully on PHP 8.2, 8.3 and 8.4: PHP syntax, pure PHP engine suite, JavaScript syntax, ZIP packaging and artifact upload. Engine suite and PHP lint also passed on the connected Mac after UI refinements. Local ZIP integrity passed.

## Real WooCommerce test environment
Disposable local test store, never a client site: WordPress 7.2, WooCommerce 11.4.1, PHP 8.2.4, MariaDB 10.4.28, Storefront 4.6.2 and Twenty Twenty-Five 1.5. Test products and order data were fictional; no real payment processed.

| Scenario | Result |
| --- | --- |
| WordPress plugin activation | Pass |
| Simple product 1/2/3/4/5/9/10 thresholds | Pass |
| Repeat calculation and 10 → 2 restoration | Pass |
| Rule disable and re-enable in same cart | Pass |
| Two eligible variation quantities combined; removal restores price | Pass |
| Guest Store API cart, quantity 5 at $169.15 | Pass |
| Guest Store API checkout, local COD order 16 | Pass |
| HPOS enabled: order $845.75 and stored base/discount/rule metadata | Pass |
| Cart Block and Checkout Block pricing and per-line savings | Pass |
| Classic cart and checkout rendering and savings | Pass |
| Percentage/fixed amount/fixed price pure engine tests | Pass |
| Coupon skip / stack policies, sale skip / current policies | Pass |
| Tax-exclusive subtotal $537.30 plus 10% tax $53.73 | Pass |
| Rule creation, duplication, deletion, AJAX product search | Pass |
| Simulator at quantity 10: $159.20 | Pass |
| JSON validation preview and import | Pass |
| Settings persistence | Pass |
| Classic and block theme rendering | Pass |
| Browser viewport checks 1440 / 1280 / 768 / 390 | Pass, visual smoke only |
| Visible storefront tier highlighting and variant selection | Pass |

Browser screenshot evidence is in [screenshots](screenshots/). Original mobile full-page screenshots had a stitching issue; replaced with viewport captures. Screenshots feature placeholder product imagery and fictional catalog data.

## Not yet verified / release blockers
- Full role/capability negative tests, CSRF/import fuzzing, concurrency, upgrade/uninstall and data retention, session persistence after browser restart, taxes inclusive and rounding edge cases, multiple currencies.
- Classic checkout actual order submission, logged-in checkout end-to-end, all block product template placements, AJAX mini-cart updates.
- Formal WordPress Coding Standards (PHPCS), dependency/workflow security review, accessibility audit and performance benchmarks.
- Compatibility across proposed minimum versions; this report verifies only the exact WooCommerce/WordPress runtime listed above.
- Release approval, official compatibility declarations, native Gutenberg block, marketing banners and production-grade portfolio imagery.
