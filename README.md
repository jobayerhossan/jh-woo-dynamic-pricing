# JH Dynamic Pricing & Bulk Discounts for WooCommerce

**Free and open source · GPL-2.0-or-later · Developed by [Jobayer Hossan](https://jobayerhossan.com)**

Reward shoppers for buying more with quantity thresholds, percentage discounts, fixed amount discounts, or fixed unit prices.

> Development preview (0.1.0). Test on an isolated store only. Real WooCommerce smoke tests have passed; no stable release or formal compatibility declaration has been approved yet.

## Features under development

[![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-green)](LICENSE) [![Preview checks](https://github.com/jobayerhossan/jh-woo-dynamic-pricing/actions/workflows/ci.yml/badge.svg?branch=develop/v1.0)](https://github.com/jobayerhossan/jh-woo-dynamic-pricing/actions/workflows/ci.yml)
- Multiple quantity tiers, priority or best-price conflict resolution, product/category/tag/variation targeting and exclusions.
- Customer role restrictions, guest and logged-in eligibility, scheduled rules.
- Responsive WooCommerce admin with rule builder, pricing simulator, and import/export.
- Product pricing tables and cards, server-side cart pricing, order metadata.

## Installation for testing
1. Use an isolated WordPress/WooCommerce test store. Target PHP 8.2+, WordPress 6.8+ and WooCommerce 10+; minimums pending verification. Runtime tested on WP 7.2 and WooCommerce 11.4.1.
2. Download a development ZIP produced by CI or run `python3 scripts/package.py`.
3. In WordPress, open Plugins → Add New → Upload Plugin and upload the ZIP.
4. Activate WooCommerce and then this plugin. Open WooCommerce → Dynamic Pricing.

## Quick start
Create a rule, target all products or a selected collection, choose percentage discounts and add tiers: 3–4 units = 10%, 5–9 = 15%, and 10 or more = 20%. Preview a sample price and quantity, then enable the rule. Verify actual cart and checkout totals before using any rules.

| Quantity | Discount | Unit price ($199 base) |
|---|---:|---:|
| 1–2 | None | $199.00 |
| 3–4 | 10% | $179.10 |
| 5–9 | 15% | $169.15 |
| 10+ | 20% | $159.20 |

## Actual screenshots

![Dynamic pricing dashboard](docs/screenshots/01-overview.png)

![Live pricing simulator](docs/screenshots/08-pricing-simulator.png)

[See all screenshots](docs/screenshots/) — captured on the fictional WooCommerce test store.

## Documentation
- [User guide](docs/user-guide.md)
- [Architecture](docs/architecture.md)
- [Developer guide](docs/developer-guide.md)
- [Compatibility](docs/compatibility.md)
- [Testing report](docs/testing-report.md)
- [Roadmap](ROADMAP.md) · [Changelog](CHANGELOG.md) · [Contributing](CONTRIBUTING.md) · [Security](SECURITY.md)

## FAQ
**Is there a paid version?** No. The code is GPL-2.0-or-later and requires no account or external service.

**Can I use it with Blocks Checkout?** The implementation uses server-side WooCommerce cart hooks, but Block cart and checkout rendering plus a guest Store API checkout were verified on WooCommerce 11.4.1; additional integration tests remain. No formal compatibility declaration has been made.

**Do rules stack?** No. A winning rule is selected for each cart line. Coupon behavior is independently configurable.

## License
[GPL-2.0-or-later](LICENSE). No client code, credentials or business data is included.
