<?php
namespace JH\WooDynamicPricing\Core;

defined( 'ABSPATH' ) || exit;
final class Settings {
	public static function defaults(): array {
		return array(
			'enabled'         => true,
			'conflict'        => 'priority',
			'sale'            => 'current',
			'coupons'         => 'stack',
			'table'           => true,
			'heading'         => 'Buy more, save more',
			'style'           => 'table',
			'position'        => 'before',
			'accent'          => '#059669',
			'savings'         => true,
			'discount_column' => true,
			'original'        => false,
			'compact'         => false,
			'cart_info'       => true,
			'cart_savings'    => true,
			'message'         => 'You’re saving %s with bulk pricing.',
			'remove_data'     => false,
		);
	}
	public static function get(): array {
		return wp_parse_args( get_option( 'jh_wdp_settings', array() ), self::defaults() );
	}
	public static function sanitize( array $raw ): array {
		$s = self::defaults();
		foreach ( $s as $key => $value ) {
			if ( is_bool( $value ) ) {
				$s[ $key ] = ! empty( $raw[ $key ] );
			}
		}
		foreach ( array(
			'conflict' => array( 'priority', 'best' ),
			'sale'     => array( 'current', 'skip' ),
			'coupons'  => array( 'stack', 'skip' ),
			'style'    => array( 'table', 'cards' ),
			'position' => array( 'before', 'after', 'manual' ),
		) as $key => $choices ) {
			if ( in_array( $raw[ $key ] ?? null, $choices, true ) ) {
				$s[ $key ] = $raw[ $key ];
			}
		}
		$accent       = sanitize_hex_color( $raw['accent'] ?? '' );
		$s['accent']  = $accent ? $accent : $s['accent'];
		$s['heading'] = sanitize_text_field( $raw['heading'] ?? $s['heading'] );
		$s['message'] = sanitize_text_field( $raw['message'] ?? $s['message'] );
		if ( substr_count( $s['message'], '%s' ) !== 1 ) {
			$s['message'] = self::defaults()['message'];
		}
		return $s;
	}
}
