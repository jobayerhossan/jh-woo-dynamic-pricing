<?php
namespace JH\WooDynamicPricing\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Compare-and-swap writes for the plugin's small configuration options.
 * WordPress reads retain their usual object-cache behavior.
 */
final class OptionStore {
    public static function revision( array $value ): string {
        return hash( 'sha256', serialize( $value ) );
    }

    public static function save( string $key, array $value, array $expected ): bool {
        global $wpdb;

        // Restrict direct SQL to these two plugin-owned options.
        if ( ! in_array( $key, array( 'jh_wdp_rules', 'jh_wdp_settings' ), true ) ) {
            return false;
        }

        $encoded = maybe_serialize( $value );
        if ( strlen( $encoded ) > 2 * MB_IN_BYTES ) {
            throw new \InvalidArgumentException( 'Configuration is too large. Reduce rule or target counts.' );
        }

        // Read the database, not a potentially stale object-cache value.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- CAS must use the current database value.
        $current = $wpdb->get_var( $wpdb->prepare( 'SELECT option_value FROM %i WHERE option_name = %s', $wpdb->options, $key ) );
        if ( null === $current ) {
            if ( array() !== $expected ) {
                return false;
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- unique option_name prevents concurrent initial inserts.
            $changed = $wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, %s, %s)', $wpdb->options, $key, $encoded, 'no' ) );
        } else {
            if ( maybe_unserialize( $current ) !== $expected ) {
                return false;
            }
            if ( $encoded === $current ) {
                return true;
            }
            // Binary comparison prevents a case-insensitive collation matching different serialized values.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- atomic conditional update.
            $changed = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET option_value = %s, autoload = %s WHERE option_name = %s AND BINARY option_value = BINARY %s', $wpdb->options, $encoded, 'no', $key, $current ) );
        }

        if ( 1 !== $changed ) {
            return false;
        }

        wp_cache_delete( $key, 'options' );
        wp_cache_delete( 'alloptions', 'options' );
        wp_cache_delete( 'notoptions', 'options' );
        return true;
    }
}
