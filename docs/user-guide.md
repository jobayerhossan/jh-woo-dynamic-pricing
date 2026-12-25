# User guide
Do not use the preview on a live store. Open WooCommerce → Dynamic Pricing. Choose Create discount rule. Specify the name, target, quantity mode, discount type, and non-overlapping tiers. A blank maximum means unlimited. An end date is exclusive; times are interpreted in the WordPress store timezone.
- Individual product / variation: counts the exact purchasable SKU across lines.
- Combined parent: counts eligible variants of one parent.
- Combined rule: counts all eligible cart items, even distinct products.
- Exclusions override inclusions. Target categories use directly assigned term IDs.
- Lower priority numbers win, with stable rule ID tie-breaking; optional best-price mode chooses the lowest unit price.
- Fixed amount and fixed price can never raise prices or produce a negative price.
- The simulator is illustrative, not authoritative. Cart-only combined discounts and coupons can change actual totals.
Use Settings to configure sale prices, coupons, pricing table style/position, savings, and uninstall retention. The shortcode is `[jh_dynamic_pricing]` in a product context. Tools exports rules as JSON and can preview/import them. Product/term IDs are store-specific: check targeting after importing a backup from another store. Sample rules are disabled by default.
