# Compatibility
Minimum supported versions: PHP 8.2, WordPress 6.8.3, WooCommerce 10.0.4. Runtime smoke tests on WordPress 6.8.3 / WooCommerce 10.0.4 and WordPress 7.2 / WooCommerce 11.4.1, both using PHP 8.2.4. Pure PHP checks target 8.2–8.4.

Verified on the newer isolated store: Storefront and Twenty Twenty-Five, Classic and Block cart/checkout rendering, guest Store API checkout, HPOS order metadata, variation aggregation, coupon and sale policies, tax-exclusive rate, restored cart sessions. HPOS and Cart/Checkout Blocks compatibility are declared. The native pricing table block and shortcode are available for custom templates.

Multi-currency, external pricing plugins, subscriptions, bundles, payment gateway extensions and arbitrary theme combinations have not been verified. Test in staging before live deployment. See [testing report](testing-report.md).
