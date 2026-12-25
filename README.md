# JH Dynamic Pricing & Bulk Discounts for WooCommerce

**Free and open source · GPL-2.0-or-later · Developed by [Jobayer Hossan](https://jobayerhossan.com)**

Reward shoppers for buying more with quantity thresholds, percentage discounts, fixed amount discounts, or fixed unit prices.

> **v1.1.0** — native GitHub updates. Always verify pricing and checkout on staging before deploying to a live store.

## Features

[![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-green)](LICENSE) [![Release checks](https://github.com/jobayerhossan/jh-woo-dynamic-pricing/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/jobayerhossan/jh-woo-dynamic-pricing/actions/workflows/ci.yml)
- Multiple quantity tiers, priority or best-price conflict resolution, product/category/tag/variation targeting and exclusions.
- Customer role restrictions, guest and logged-in eligibility, scheduled rules.
- Responsive WooCommerce admin with rule builder, pricing simulator, and import/export.
- Product pricing tables and cards, server-side cart pricing, order metadata.

## Installation
1. Use WordPress 6.8.3+, WooCommerce 10.0.4+ and PHP 8.2+. Test on staging first.
2. Download the [installable plugin ZIP](https://github.com/jobayerhossan/jh-woo-dynamic-pricing/releases/latest/download/jh-woo-dynamic-pricing.zip) or run `python3 scripts/package.py`.
3. In WordPress, open Plugins → Add New → Upload Plugin and upload the ZIP.
4. Activate WooCommerce and then this plugin. Open WooCommerce → Dynamic Pricing.

## Updates

For v1.0.0, upload the latest release ZIP once and choose **Replace current with uploaded**. Active installations from v1.1.0 onward receive stable GitHub releases through WordPress Plugins / Dashboard Updates. Use the official ZIP and keep the default plugin folder. WordPress handles installation and optional auto-updates; the plugin checks the GitHub release asset SHA-256 digest before updating. No credentials or API token required. GitHub receives update requests from your server; no store or customer data is sent by the updater. See [update guide](docs/updates.md).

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

**Can I use it with Blocks Checkout?** Yes. Block cart and checkout rendering and a guest Store API checkout were verified on WooCommerce 11.4.1. HPOS and Cart/Checkout Blocks compatibility are declared. Custom checkout extensions and multi-currency setups still need staging verification.

**Do rules stack?** No. A winning rule is selected for each cart line. Coupon behavior is independently configurable.

## License
[GPL-2.0-or-later](LICENSE). No client code, credentials or business data is included.
