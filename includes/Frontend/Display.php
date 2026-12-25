<?php
namespace JH\WooDynamicPricing\Frontend;

use JH\WooDynamicPricing\Core\Context;
use JH\WooDynamicPricing\Core\Settings;
use JH\WooDynamicPricing\Pricing\Engine;
use JH\WooDynamicPricing\Rules\Repository;
defined( 'ABSPATH' ) || exit;
final class Display {
	public function register(): void {
		$position = Settings::get()['position'];
		if ( 'manual' !== $position ) {
			add_action( 'before' === $position ? 'woocommerce_before_add_to_cart_button' : 'woocommerce_after_add_to_cart_button', array( $this, 'output' ), 15 );
		}
		add_shortcode( 'jh_dynamic_pricing', array( $this, 'shortcode' ) );
		add_filter( 'woocommerce_available_variation', array( $this, 'variation' ), 10, 3 );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'init', array( $this, 'register_block' ) );
	}
	public function register_block(): void {
		wp_register_script( 'jh-wdp-block', plugins_url( 'assets/js/block.js', JH_WDP_FILE ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-i18n' ), JH_WDP_VERSION, true );
		wp_set_script_translations( 'jh-wdp-block', 'jh-woo-dynamic-pricing' );
		register_block_type(
			'jh-wdp/pricing-table',
			array(
				'api_version'     => 3,
				'editor_script'   => 'jh-wdp-block',
				'render_callback' => array( $this, 'render_block' ),
				'uses_context'    => array( 'postId', 'postType' ),
				'supports'        => array( 'html' => false ),
			)
		);
	}
	public function render_block( array $attributes, string $content, \WP_Block $block ): string {
		$id      = (int) ( $block->context['postId'] ?? get_the_ID() );
		$product = $id ? wc_get_product( $id ) : false;
		if ( ! $product instanceof \WC_Product ) {
			return '';
		}
		$this->enqueue();
		return $this->html( $product );
	}
	public function assets(): void {
		if ( is_product() ) {
			$this->enqueue();
		}
	}
	private function enqueue(): void {
		wp_enqueue_style( 'jh-wdp-front', plugins_url( 'assets/css/frontend.css', JH_WDP_FILE ), array(), JH_WDP_VERSION );
		wp_enqueue_script( 'jh-wdp-front', plugins_url( 'assets/js/frontend.js', JH_WDP_FILE ), array( 'jquery' ), JH_WDP_VERSION, true );
	}
	public function shortcode(): string {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			$product = wc_get_product( get_the_ID() ); }
		if ( ! $product instanceof \WC_Product ) {
			return '';
		}
		$this->enqueue();
		return $this->html( $product );
	}
	public function output(): void {
		echo $this->shortcode(); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in html() */ }
	public function variation( array $data, $_parent_product, $variation ): array {
		$data['jh_wdp_html'] = $variation->is_purchasable() && $variation->is_in_stock() ? $this->table( $variation ) : '';
		return $data;
	}
	private function html( \WC_Product $product ): string {
		if ( $product->is_type( 'variable' ) ) {
			return '<div class="jh-wdp-variation" data-product-id="' . esc_attr( $product->get_id() ) . '" aria-live="polite"></div>';
		}
		return $this->table( $product );
	}
	private function table( \WC_Product $product ): string {
		$s = Settings::get();
		if ( ! $s['enabled'] || ! $s['table'] || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return '';
		}
		$rules    = ( new Repository() )->all();
		$item     = Context::item( $product, 1, $s );
		$eligible = array_filter( $rules, static fn( $r )=>Engine::eligible( $r, $item, Context::customer(), time() ) );
		if ( ! $eligible ) {
			return '';
		}
		// Show each candidate rule separately rather than falsely promising one rule wins at every tier.
		uasort( $eligible, static fn( $a, $b )=>$a['priority'] <=> $b['priority'] );
		$parent_id = $product->get_parent_id();
		$html      = '<section data-product-id="' . esc_attr( $parent_id ? $parent_id : $product->get_id() ) . '" class="jh-wdp-tiers ' . esc_attr( $s['compact'] ? 'jh-wdp-compact' : '' ) . '" style="--jh-wdp-accent:' . esc_attr( $s['accent'] ) . '"><h3>' . esc_html( $s['heading'] ) . '</h3>';
		foreach ( $eligible as $rule ) {
			$estimated = count( $eligible ) > 1 || in_array( $rule['mode'], array( 'parent', 'rule' ), true ) || 'skip' === $s['coupons'];
			$html     .= '<div class="jh-wdp-rule">';
			if ( $estimated ) {
				$html .= '<p class="jh-wdp-estimate">' . esc_html__( 'Estimated pricing — final eligibility is determined in your cart.', 'jh-woo-dynamic-pricing' ) . '</p>';
			}
			$cards         = 'cards' === $s['style'];
			$html         .= $cards ? '<div class="jh-wdp-cards">' : '<table><thead><tr><th scope="col">' . esc_html__( 'Quantity', 'jh-woo-dynamic-pricing' ) . '</th><th scope="col">' . esc_html__( 'Unit price', 'jh-woo-dynamic-pricing' ) . '</th>' . ( $s['discount_column'] ? '<th scope="col">' . esc_html__( 'Discount', 'jh-woo-dynamic-pricing' ) . '</th>' : '' ) . '</tr></thead><tbody>';
			$display_tiers = array();
			$next          = 1;
			foreach ( $rule['tiers'] as $tier ) {
				if ( $tier['min'] > $next ) {
					$display_tiers[] = array(
						'min'     => $next,
						'max'     => $tier['min'] - 1,
						'value'   => 0,
						'regular' => true,
					);
				}
				$display_tiers[] = $tier;
				$next            = null === $tier['max'] ? null : $tier['max'] + 1;
			}
			if ( null !== $next ) {
				$display_tiers[] = array(
					'min'     => $next,
					'max'     => null,
					'value'   => 0,
					'regular' => true,
				);
			}
			foreach ( $display_tiers as $tier ) {
				$unit  = ! empty( $tier['regular'] ) ? $item['base'] : Engine::price( $item['base'], $rule['type'], $tier['value'], wc_get_price_decimals() );
				$old   = wc_get_price_to_display( $product, array( 'price' => $item['base'] ) );
				$new   = wc_get_price_to_display( $product, array( 'price' => $unit ) );
				$range = $tier['min'] . ( null === $tier['max'] ? '+' : '–' . $tier['max'] );
				$price = ( $s['original'] ? '<del>' . wc_price( $old ) . '</del> ' : '' ) . wc_price( $new );
				/* translators: %s: amount saved per unit. */
				$save     = $s['savings'] && $new < $old ? '<small>' . sprintf( esc_html__( 'Save %s per unit', 'jh-woo-dynamic-pricing' ), wc_price( max( 0, $old - $new ) ) ) . '</small>' : '';
				$discount = ! empty( $tier['regular'] ) ? esc_html__( 'Regular price', 'jh-woo-dynamic-pricing' ) : ( 'percent' === $rule['type'] ? esc_html( $tier['value'] . '%' ) : wc_price( max( 0, $old - $new ) ) );
				$attr     = ' data-min="' . esc_attr( $tier['min'] ) . '" data-max="' . esc_attr( $tier['max'] ?? '' ) . '"';
				$html    .= $cards ? '<div class="jh-wdp-tier"' . $attr . '><span>' . esc_html( $range ) . '</span><strong>' . $price . '</strong>' . $save . '</div>' : '<tr class="jh-wdp-tier"' . $attr . '><td>' . esc_html( $range ) . '</td><td>' . $price . $save . '</td>' . ( $s['discount_column'] ? '<td>' . $discount . '</td>' : '' ) . '</tr>';
			}
			$html .= ( $cards ? '</div>' : '</tbody></table>' ) . '</div>';
		}
		return $html . '</section>';
	}
}
