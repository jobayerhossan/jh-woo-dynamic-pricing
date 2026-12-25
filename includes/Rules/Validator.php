<?php
namespace JH\WooDynamicPricing\Rules;

use InvalidArgumentException;

/** Normalize untrusted rule data before persistence. */
final class Validator {
    public static function normalize( array $rule ): array {
        if ( ! is_string( $rule['name'] ?? null ) || ! is_string( $rule['description'] ?? '' ) ) {
            throw new InvalidArgumentException( 'Invalid rule text.' );
        }
        $name = trim( $rule['name'] );
        if ( $name === '' || strlen( $name ) > 200 ) {
            throw new InvalidArgumentException( 'A rule name of 1–200 characters is required.' );
        }
        $type = self::choice( $rule, 'type', array( 'percent', 'amount', 'price' ), 'percent' );
        $mode = self::choice( $rule, 'mode', array( 'product', 'variation', 'parent', 'rule' ), 'variation' );
        $target = self::choice( $rule, 'target', array( 'all', 'products', 'variations', 'categories', 'tags' ), 'all' );
        $customer = self::choice( $rule, 'customer', array( 'all', 'guest', 'logged', 'roles' ), 'all' );
        $tiers = array();
        if ( ! is_array( $rule['tiers'] ?? null ) || count( $rule['tiers'] ) > 100 ) {
            throw new InvalidArgumentException( 'Provide between 1 and 100 tiers.' );
        }
        foreach ( $rule['tiers'] as $tier ) {
            if ( ! is_array( $tier ) ) {
                throw new InvalidArgumentException( 'Invalid tier.' );
            }
            $min = self::integer( $tier['min'] ?? null, 1, 1000000 );
            $max = ( $tier['max'] ?? '' ) === '' || ( $tier['max'] ?? null ) === null ? null : self::integer( $tier['max'], $min, 1000000 );
            $value = $tier['value'] ?? null;
            if ( ! is_numeric( $value ) || ! is_finite( (float) $value ) || (float) $value < 0 || (float) $value > ( 'percent' === $type ? 100 : 1000000000 ) ) {
                throw new InvalidArgumentException( 'Invalid discount value.' );
            }
            $tiers[] = array( 'min' => $min, 'max' => $max, 'value' => (float) $value );
        }
        if ( ! $tiers ) {
            throw new InvalidArgumentException( 'At least one pricing tier is required.' );
        }
        usort( $tiers, static fn( $a, $b ) => $a['min'] <=> $b['min'] );
        foreach ( $tiers as $i => $tier ) {
            if ( $i && ( null === $tiers[ $i - 1 ]['max'] || $tiers[ $i - 1 ]['max'] >= $tier['min'] ) ) {
                throw new InvalidArgumentException( 'Pricing tiers must not overlap.' );
            }
        }
        $start = self::integer( $rule['start'] ?? 0, 0, PHP_INT_MAX );
        $end = self::integer( $rule['end'] ?? 0, 0, PHP_INT_MAX );
        if ( $end && $start && $end <= $start ) {
            throw new InvalidArgumentException( 'End time must be after start time.' );
        }
        $result = array(
            'name' => $name, 'description' => substr( (string) ( $rule['description'] ?? '' ), 0, 2000 ),
            'enabled' => filter_var( $rule['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE ) ?? false,
            'priority' => self::integer( $rule['priority'] ?? 10, 0, 1000000 ),
            'type' => $type, 'mode' => $mode, 'target' => $target, 'customer' => $customer,
            'start' => $start, 'end' => $end, 'tiers' => $tiers,
        );
        $target_count = 0;
        foreach ( array( 'products', 'variations', 'categories', 'tags', 'exclude_products', 'exclude_categories' ) as $key ) {
            $ids = $rule[ $key ] ?? array();
            if ( ! is_array( $ids ) || count( $ids ) > 500 ) {
                throw new InvalidArgumentException( 'Invalid target list.' );
            }
            $target_count += count( $ids );
            if ( $target_count > 500 ) {
                throw new InvalidArgumentException( 'A rule may contain at most 500 target and exclusion selections.' );
            }
            $result[ $key ] = array_values( array_unique( array_map( static fn( $id ) => self::integer( $id, 1, PHP_INT_MAX ), $ids ) ) );
        }
        $roles = $rule['roles'] ?? array();
        if ( ! is_array( $roles ) || count( $roles ) > 100 ) {
            throw new InvalidArgumentException( 'Invalid roles.' );
        }
        $result['roles'] = array_values( array_filter( $roles, static fn( $role ) => is_string( $role ) && preg_match( '/^[a-zA-Z0-9_-]+$/D', $role ) ) );
        if ( 'all' !== $target && ! $result[ $target ] || 'roles' === $customer && ! $result['roles'] ) {
            throw new InvalidArgumentException( 'Select at least one eligible target or role.' );
        }
        return $result;
    }

    private static function choice( array $rule, string $key, array $choices, string $default ): string {
        $value = $rule[ $key ] ?? $default;
        if ( ! in_array( $value, $choices, true ) ) {
            throw new InvalidArgumentException( 'Invalid rule configuration.' );
        }
        return $value;
    }

    private static function integer( $value, int $min, int $max ): int {
        if ( ! is_int( $value ) && ! is_string( $value ) ) {
            throw new InvalidArgumentException( 'Invalid integer or quantity range.' );
        }
        $value = filter_var( $value, FILTER_VALIDATE_INT );
        if ( false === $value || $value < $min || $value > $max ) {
            throw new InvalidArgumentException( 'Invalid integer or quantity range.' );
        }
        return $value;
    }
}
