<?php
/**
 * Plugin Name: JH Dynamic Pricing & Bulk Discounts for WooCommerce
 * Description: Configurable quantity discounts and tiered product pricing.
 * Version: 0.1.0
 * Requires at least: 6.8
 * Requires PHP: 8.2
 * Requires Plugins: woocommerce
 * Author: Jobayer Hossan
 * Author URI: https://jobayerhossan.com
 * Plugin URI: https://github.com/jobayerhossan/jh-woo-dynamic-pricing
 * License: GPL-2.0-or-later
 * Text Domain: jh-woo-dynamic-pricing
 */
defined( 'ABSPATH' ) || exit;

define( 'JH_WDP_VERSION', '0.1.0' );
define( 'JH_WDP_FILE', __FILE__ );
spl_autoload_register( static function ( $class ) {
    $prefix = 'JH\\WooDynamicPricing\\';
    if ( strpos( $class, $prefix ) !== 0 ) {
        return;
    }
    $file = __DIR__ . '/includes/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
    if ( is_readable( $file ) ) {
        require $file;
    }
} );
add_action( 'plugins_loaded', static function () {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }
    JH\WooDynamicPricing\Core\Plugin::boot();
} );
