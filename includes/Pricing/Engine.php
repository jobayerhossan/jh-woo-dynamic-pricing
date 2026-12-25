<?php
namespace JH\WooDynamicPricing\Pricing;

/** Pure, independently testable pricing logic. Inputs are trusted normalized rules and catalog prices. */
final class Engine {
    public static function status( array $rule, int $now ): string {
        if ( ! $rule['enabled'] ) return 'inactive';
        if ( $rule['end'] && $now >= $rule['end'] ) return 'expired';
        if ( $rule['start'] && $now < $rule['start'] ) return 'scheduled';
        return 'active';
    }

    public static function eligible( array $rule, array $item, array $customer, int $now ): bool {
        if ( 'active' !== self::status( $rule, $now ) || empty( $item['eligible'] ) ) return false;
        if ( 'guest' === $rule['customer'] && $customer['logged'] ) return false;
        if ( 'logged' === $rule['customer'] && ! $customer['logged'] ) return false;
        if ( 'roles' === $rule['customer'] && ! array_intersect( $rule['roles'], $customer['roles'] ) ) return false;
        if ( array_intersect( $rule['exclude_products'], array( $item['product'], $item['variation'] ) ) || array_intersect( $rule['exclude_categories'], $item['categories'] ) ) return false;
        return match ( $rule['target'] ) {
            'all' => true,
            'products' => in_array( $item['product'], $rule['products'], true ),
            'variations' => in_array( $item['variation'], $rule['variations'], true ),
            'categories' => (bool) array_intersect( $rule['categories'], $item['categories'] ),
            'tags' => (bool) array_intersect( $rule['tags'], $item['tags'] ),
            default => false,
        };
    }

    public static function tier( array $tiers, int $quantity ): ?array {
        foreach ( $tiers as $tier ) {
            if ( $quantity >= $tier['min'] && ( null === $tier['max'] || $quantity <= $tier['max'] ) ) return $tier;
        }
        return null;
    }

    public static function price( float $base, string $type, float $value, int $precision = 2 ): float {
        $base = max( 0, $base );
        $price = match ( $type ) {
            'percent' => $base * ( 1 - $value / 100 ),
            'amount' => $base - $value,
            'price' => $value,
            default => $base,
        };
        return min( $base, max( 0, round( $price, $precision ) ) );
    }

    public static function calculate( array $rules, array $items, array $customer, int $now, int $precision = 2, string $conflict = 'priority' ): array {
        $winner = array();
        uksort( $rules, static fn( $a, $b ) => ( $rules[$a]['priority'] <=> $rules[$b]['priority'] ) ?: strcmp( (string) $a, (string) $b ) );
        foreach ( $rules as $id => $rule ) {
            $groups = $eligible = array();
            foreach ( $items as $key => $item ) {
                if ( $item['quantity'] <= 0 || ! self::eligible( $rule, $item, $customer, $now ) ) continue;
                $group = match ( $rule['mode'] ) {
                    'rule' => 'all',
                    'parent' => 'p' . $item['product'],
                    'product' => 'p' . ( $item['variation'] ?: $item['product'] ),
                    default => 'v' . ( $item['variation'] ?: $item['product'] ),
                };
                $eligible[ $key ] = $group;
                $groups[ $group ] = ( $groups[ $group ] ?? 0 ) + $item['quantity'];
            }
            foreach ( $eligible as $key => $group ) {
                $tier = self::tier( $rule['tiers'], $groups[ $group ] );
                if ( ! $tier ) continue;
                $base = (float) $items[$key]['base'];
                $price = self::price( $base, $rule['type'], $tier['value'], $precision );
                if ( $price >= $base ) continue;
                if ( isset( $winner[$key] ) && ( 'best' !== $conflict || $winner[$key]['price'] <= $price ) ) continue;
                $winner[$key] = array( 'id' => (string) $id, 'name' => $rule['name'], 'base' => $base, 'price' => $price, 'quantity' => $groups[$group], 'tier' => $tier );
            }
        }
        return $winner;
    }
}
