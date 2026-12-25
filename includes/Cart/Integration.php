<?php
namespace JH\WooDynamicPricing\Cart;

use JH\WooDynamicPricing\Core\Context;
use JH\WooDynamicPricing\Core\Settings;
use JH\WooDynamicPricing\Pricing\Engine;
use JH\WooDynamicPricing\Rules\Repository;
defined( 'ABSPATH' ) || exit;
final class Integration {
	private array $originals = array();
	public function register(): void {
		add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'restore_session' ), 20 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'calculate' ), 90 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'item_data' ), 10, 2 );
		add_action( 'woocommerce_cart_totals_before_order_total', array( $this, 'savings' ) );
		add_action( 'woocommerce_review_order_before_order_total', array( $this, 'savings' ) );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'order_item' ), 10, 3 );
	}
	public function restore_session( \WC_Cart $cart ): void {
		// Stored totals may predate a scheduled rule, account change or disable action.
		// Refresh restored carts only when rules exist or previous discounts need removal.
		if ( $cart->is_empty() ) {
			return;
		}
		$had_discount = false;
		foreach ( $cart->get_cart() as $line ) {
			if ( ! empty( $line['jh_wdp_applied'] ) ) {
				$had_discount = true;
				break; }
		}
		if ( $had_discount || ( Settings::get()['enabled'] && ( new Repository() )->all() ) ) {
			$cart->calculate_totals();
		}
	}
	public function calculate( \WC_Cart $cart ): void {
		$settings = Settings::get();
		$items    = array();
		foreach ( $cart->get_cart() as $key => $line ) {
			$product = $line['data'];
			if ( ! $product instanceof \WC_Product ) {
				continue;
			}
			// Restore only our own previous mutation of the same product instance.
			if ( isset( $this->originals[ $key ] ) && $this->originals[ $key ]['object'] === $product ) {
				if ( (float) $product->get_price( 'edit' ) === $this->originals[ $key ]['applied'] ) {
					$product->set_price( $this->originals[ $key ]['base'] );
				}
			}
			unset( $this->originals[ $key ], $cart->cart_contents[ $key ]['jh_wdp_applied'] );
			$items[ $key ] = Context::item( $product, (int) $line['quantity'], $settings );
		}
		if ( ! $settings['enabled'] || ( 'skip' === $settings['coupons'] && $cart->get_applied_coupons() ) ) {
			return;
		}
		$rules   = apply_filters( 'jh_wdp_applicable_rules', ( new Repository() )->all(), $items );
		$winners = Engine::calculate( $rules, $items, Context::customer(), time(), wc_get_price_decimals(), $settings['conflict'] );
		foreach ( $winners as $key => $result ) {
			$product = $cart->cart_contents[ $key ]['data'];
			// Clone so separate cart lines never share mutated prices.
			$product = clone $product;
			$price   = apply_filters( 'jh_wdp_discounted_unit_price', $result['price'], $result, $product );
			if ( ! is_numeric( $price ) || ! is_finite( (float) $price ) ) {
				continue;
			}
			$price = min( $result['base'], max( 0, round( (float) $price, wc_get_price_decimals() ) ) );
			if ( $price >= $result['base'] ) {
				continue;
			}
			$this->originals[ $key ] = array(
				'object'  => $product,
				'base'    => (float) $product->get_price( 'edit' ),
				'applied' => $price,
			);
			$product->set_price( $price );
			$result['price']                               = $price;
			$cart->cart_contents[ $key ]['data']           = $product;
			$cart->cart_contents[ $key ]['jh_wdp_applied'] = $result;
		}
	}
	public function item_data( array $data, array $line ): array {
		if ( ! Settings::get()['cart_info'] || empty( $line['jh_wdp_applied'] ) ) {
			return $data;
		}
		$r         = $line['jh_wdp_applied'];
		$product   = $line['data'];
		$inclusive = WC()->cart && WC()->cart->display_prices_including_tax();
		$display   = static function ( float $price, int $qty = 1 ) use ( $product, $inclusive ): float {
			$args = array(
				'price' => $price,
				'qty'   => $qty,
			);
			return (float) ( $inclusive ? wc_get_price_including_tax( $product, $args ) : wc_get_price_excluding_tax( $product, $args ) );
		};
		$plain     = static fn( float $price ): string => html_entity_decode( wp_strip_all_tags( wc_price( $price ) ), ENT_QUOTES, 'UTF-8' );
		$data[]    = array(
			'key'   => __( 'Bulk pricing', 'jh-woo-dynamic-pricing' ),
			/* translators: %1$s: original unit price, %2$s: discounted unit price. */
			'value' => sprintf( __( '%1$s → %2$s per unit', 'jh-woo-dynamic-pricing' ), $plain( $display( $r['base'] ) ), $plain( $display( $r['price'] ) ) ),
		);
		if ( Settings::get()['cart_savings'] ) {
			$qty     = (int) $line['quantity'];
			$savings = max( 0, $display( $r['base'], $qty ) - $display( $r['price'], $qty ) );
			$data[]  = array(
				'key'   => __( 'Bulk savings', 'jh-woo-dynamic-pricing' ),
				'value' => $plain( $savings ),
			);
		}
		return $data;
	}
	public function savings(): void {
		if ( ! Settings::get()['cart_savings'] || ! WC()->cart ) {
			return;
		}
		$total = 0;
		foreach ( WC()->cart->get_cart() as $line ) {
			if ( empty( $line['jh_wdp_applied'] ) ) {
				continue;
			}
			$r             = $line['jh_wdp_applied'];
			$p             = $line['data'];
			$qty           = $line['quantity'];
			$args          = array(
				'qty'   => $qty,
				'price' => $r['base'],
			);
			$old           = WC()->cart->display_prices_including_tax() ? wc_get_price_including_tax( $p, $args ) : wc_get_price_excluding_tax( $p, $args );
			$args['price'] = $r['price'];
			$new           = WC()->cart->display_prices_including_tax() ? wc_get_price_including_tax( $p, $args ) : wc_get_price_excluding_tax( $p, $args );
			$total        += max( 0, $old - $new );
		}
		if ( $total > 0 ) {
			echo '<tr class="jh-wdp-cart-savings"><th colspan="2">' . wp_kses_post( str_replace( '%s', wc_price( $total ), Settings::get()['message'] ) ) . '</th></tr>';
		}
	}
	public function order_item( $item, $key, $values ): void {
		if ( empty( $values['jh_wdp_applied'] ) ) {
			return;
		}
		$r = $values['jh_wdp_applied'];
		$item->add_meta_data( '_jh_wdp_rule_id', $r['id'], true );
		$item->add_meta_data( '_jh_wdp_base_unit', $r['base'], true );
		$item->add_meta_data( '_jh_wdp_discounted_unit', $r['price'], true );
	}
}
