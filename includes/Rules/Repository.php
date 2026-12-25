<?php
namespace JH\WooDynamicPricing\Rules;
defined( 'ABSPATH' ) || exit;
final class Repository {
    const KEY = 'jh_wdp_rules';
    public function all(): array {
        $rules = get_option( self::KEY, array() );
        return is_array( $rules ) ? $rules : array();
    }
    public function save( array $rules ): bool {
        return update_option( self::KEY, $rules, false ) || $this->all() === $rules;
    }
}
