# Testing report
Initial environment: Git and Node available; PHP, Composer, Docker, WP-CLI and MySQL unavailable. WordPress and WooCommerce integration not yet executed. No compatibility claims are authorized from these results.

## Executed checks
- Node syntax checks for admin.js and frontend.js: passed.
- PHP lint and pure engine tests: not run locally (PHP unavailable).
- Real WordPress/WooCommerce, order, Blocks, Store API, theme and responsive accessibility tests: not run.
- Security review, coding standards, dependency scan: pending.
- GitHub Actions configuration is present; execution must be checked remotely.

## Verified isolated test run, 2026-12-26
GitHub Actions run 51847842017: PHP syntax, pure engine tests, Node syntax and packaging succeeded on PHP 8.2, 8.3 and 8.4.
Local isolated store on macOS XAMPP: PHP 8.2.4, MariaDB 10.4.28, WP 7.2, WooCommerce 11.4.1, Storefront 4.6.2. Plugin activation passed. Smoke tests passed for simple thresholds, repeated calculation, quantity reduction, rule disable/re-enable, checkout line metadata action, combined variation quantities and restoration after removal.
Chromium browser: overview, rules, editor, settings, AJAX product search, live preview ($159.20 at quantity 10), classic product pricing and variation selection rendered without observed JS page errors or 500 responses. 1440, 1280, 768 and 390 widths exercised; full-page mobile capture produced a stitching artifact, so recapture the viewport before publication.
Not yet tested: actual order placement, full checkout block workflow, Store API, tax/coupon behavior, HPOS, block theme, accessibility audit, security coding standards check.
- Guest Store API checkout on HPOS-enabled local store: add 5 × $199 product, discounted unit $169.15 and line total $845.75. Submitted local COD checkout; order 16 processing, persisted total $845.75 and rule ID/base/discounted unit metadata. No real charge or live order.
