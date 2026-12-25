<?php
namespace JH\WooDynamicPricing\Rules;
use JH\WooDynamicPricing\Core\OptionStore;
defined( 'ABSPATH' ) || exit;
final class Repository {
    const KEY = 'jh_wdp_rules';
    const MAX_RULES = 500;
    public function all(): array {
        $rules = get_option( self::KEY, array() );
        return is_array( $rules ) ? $rules : array();
    }
    public function save( array $rules, ?array $expected = null ): bool {
        if ( count( $rules ) > self::MAX_RULES ) {
            throw new \InvalidArgumentException( 'Maximum of 500 rules reached.' );
        }
        return OptionStore::save( self::KEY, $rules, $expected ?? $this->all() );
    }
}
