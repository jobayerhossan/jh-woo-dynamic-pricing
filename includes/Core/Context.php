<?php
namespace JH\WooDynamicPricing\Core;

defined( 'ABSPATH' ) || exit;
final class Context {
	private static array $terms = array();
	public static function customer(): array {
		return array(
			'logged' => is_user_logged_in(),
			'roles'  => wp_get_current_user()->roles,
		);
	}
	public static function item( \WC_Product $product, int $qty, array $settings ): array {
		$parent_id = $product->get_parent_id();
		$parent    = $parent_id ? $parent_id : $product->get_id();
		if ( ! isset( self::$terms[ $parent ] ) ) {
			self::$terms[ $parent ] = array(
				'categories' => wc_get_product_term_ids( $parent, 'product_cat' ),
				'tags'       => wc_get_product_term_ids( $parent, 'product_tag' ),
			);
		}
		$item = self::$terms[ $parent ] + array(
			'product'   => $parent,
			'variation' => $product->is_type( 'variation' ) ? $product->get_id() : 0,
			'quantity'  => $qty,
			'base'      => (float) $product->get_price(),
			'eligible'  => '' !== $product->get_price() && ( 'skip' !== $settings['sale'] || ! $product->is_on_sale() ),
		);
		return apply_filters( 'jh_wdp_eligible_item', $item, $product );
	}
}
