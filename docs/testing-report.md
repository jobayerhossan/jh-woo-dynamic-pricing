# Testing report — v1.0.0
Date: 2026-12-26 (Asia/Dhaka). Smoke and regression coverage, not a universal compatibility certification.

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

## Release verification
- PHP engine and regression checks, syntax, JavaScript checks, deterministic ZIP and SHA-256 verification passed locally. WordPress Coding Standards scan passed with documented PSR-4 filename and docblock style exceptions; output escaping and input validation addressed.
- Actual WooCommerce 10.0.4 / WordPress 6.8.3 isolated store: activation, simple quantity pricing and restoration, repeated calculations, variation aggregation, and order metadata tests passed.
- Atomic settings/rule updates reject stale snapshots; malformed import and invalid nonce rejected; subscriber writes and search denied; restored guest cart re-priced after disabling rule; native block registration verified.
- Scoped axe WCAG A/AA checks passed on overview, rules, rule editor, settings, tools and mobile product pricing table after correcting a diagnostics label. Automated accessibility scan is not a complete manual accessibility audit.
- 500 rules × 100 lines benchmark: under 100 ms in observed local runs; not an end-to-end page load benchmark.

## Remaining coverage
- Broader tax-inclusive/rounding scenarios, logged-in/Classic checkout order submission, third-party gateway and currency extensions, arbitrary themes and mini-cart integrations are not comprehensively tested.
- Verify rules on a staging copy before activating in production. WordPress.org submission and recorded marketing demo are outside this release.
