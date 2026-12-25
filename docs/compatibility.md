# Compatibility status
Development targets: PHP 8.2–8.4, WP 6.8+, WooCommerce 10+. No actual runtime compatibility has yet been verified. Current recommended hosting: https://woocommerce.com/document/server-requirements/
Classic and block cart/checkout, Store API, HPOS, session restoration, tax display, order metadata, coupons, variable products, and classic/block themes all require an isolated real-store test. HPOS and Cart/Checkout Blocks compatibility are intentionally not declared.
The product table uses classic WooCommerce template hooks; block theme or custom product templates may require the shortcode and further integration. Other pricing plugins and multi-currency plugins can change prices via filters; combined use is unsupported until tested. No universal compatibility claim.
