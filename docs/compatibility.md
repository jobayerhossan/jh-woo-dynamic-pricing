# Compatibility status
Development targets: PHP 8.2–8.4, WP 6.8+, WooCommerce 10+. These minimums are provisional, pending testing. Current recommended hosting: https://woocommerce.com/document/server-requirements/

Verified on an isolated WordPress 7.2 / WooCommerce 11.4.1 / PHP 8.2.4 store: Storefront 4.6.2 and Twenty Twenty-Five 1.5, plugin activation, classic cart/checkout rendering, Cart/Checkout Blocks pricing and savings, guest Store API checkout, HPOS order metadata, simple/variation quantities, coupon and sale policies and one tax-exclusive rate. Pure engine tests and lint ran in PHP 8.2–8.4 CI. See the [testing report](testing-report.md) for precise scope and remaining gates.

HPOS and Cart/Checkout Blocks compatibility declarations remain intentionally withheld until stable release QA is complete. Product tables use WooCommerce template hooks; custom templates may require the shortcode. Multi-currency and other pricing plugins are not verified. No universal theme/plugin compatibility claim.
