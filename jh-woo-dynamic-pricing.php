<?php
/**
 * Plugin Name: JH Dynamic Pricing & Bulk Discounts for WooCommerce
 * Description: Configurable quantity discounts and tiered product pricing.
 * Version: 1.1.0
 * Requires at least: 6.8.3
 * Requires PHP: 8.2
 * Requires Plugins: woocommerce
 * WC requires at least: 10.0.4
 * WC tested up to: 11.4.1
 * Author: Jobayer Hossan
 * Author URI: https://jobayerhossan.com
 * Plugin URI: https://github.com/jobayerhossan/jh-woo-dynamic-pricing
 * Update URI: https://github.com/jobayerhossan/jh-woo-dynamic-pricing
 * License: GPL-2.0-or-later
 * Text Domain: jh-woo-dynamic-pricing
 */
defined( 'ABSPATH' ) || exit;

define( 'JH_WDP_VERSION', '1.1.0' );
define( 'JH_WDP_FILE', __FILE__ );
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'JH\\WooDynamicPricing\\';
		if ( strpos( $class_name, $prefix ) !== 0 ) {
			return;
		}
		$file = __DIR__ . '/includes/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);
JH\WooDynamicPricing\Core\Updater::register();

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		JH\WooDynamicPricing\Core\Plugin::boot();
	}
);

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);
