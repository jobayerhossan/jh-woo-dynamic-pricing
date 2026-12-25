<?php
namespace JH\WooDynamicPricing\Core;

defined( 'ABSPATH' ) || exit;

final class Updater {
	const REPOSITORY = 'https://github.com/jobayerhossan/jh-woo-dynamic-pricing';
	const API        = 'https://api.github.com/repos/jobayerhossan/jh-woo-dynamic-pricing/releases/';
	const SLUG       = 'jh-woo-dynamic-pricing';
	const FILE       = 'jh-woo-dynamic-pricing/jh-woo-dynamic-pricing.php';
	const ASSET      = 'jh-woo-dynamic-pricing.zip';

	public static function register(): void {
		// The official ZIP always installs this directory. Avoid duplicate installations from renamed folders.
		if ( self::FILE !== plugin_basename( JH_WDP_FILE ) ) {
			return;
		}
		add_filter( 'update_plugins_github.com', array( self::class, 'update' ), 10, 3 );
		add_filter( 'plugins_api', array( self::class, 'details' ), 10, 3 );
		add_filter( 'upgrader_pre_download', array( self::class, 'verify_download' ), 1000, 4 );
		add_action( 'delete_site_transient_update_plugins', array( self::class, 'clear_cache' ) );
	}

	public static function clear_cache(): void {
		delete_site_transient( 'jh_wdp_release_latest' );
	}

	public static function normalize( $data ): ?array {
		if ( ! is_array( $data ) || false !== ( $data['draft'] ?? null ) || false !== ( $data['prerelease'] ?? null ) ) {
			return null;
		}
		$tag = $data['tag_name'] ?? '';
		if ( ! is_string( $tag ) || ! preg_match( '/^v[0-9]+\.[0-9]+\.[0-9]+$/D', $tag ) || ! is_array( $data['assets'] ?? null ) ) {
			return null;
		}
		$package = self::REPOSITORY . '/releases/download/' . $tag . '/' . self::ASSET;
		foreach ( $data['assets'] as $asset ) {
			if ( ! is_array( $asset ) || self::ASSET !== ( $asset['name'] ?? '' ) || 'uploaded' !== ( $asset['state'] ?? '' ) || ( $asset['browser_download_url'] ?? '' ) !== $package ) {
				continue;
			}
			$digest = $asset['digest'] ?? '';
			if ( ! is_string( $digest ) || ! preg_match( '/^sha256:([a-f0-9]{64})$/D', $digest, $matches ) ) {
				continue;
			}
			return array(
				'version' => substr( $tag, 1 ),
				'package' => $package,
				'digest'  => $matches[1],
				'url'     => self::REPOSITORY . '/releases/tag/' . $tag,
				'body'    => is_string( $data['body'] ?? null ) ? sanitize_textarea_field( substr( $data['body'], 0, 24000 ) ) : '',
			);
		}
		return null;
	}

	private static function release( string $tag = 'latest' ): ?array {
		$key    = 'jh_wdp_release_' . $tag;
		$cached = get_site_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached['release'] ?? null;
		}
		$response = wp_safe_remote_get(
			self::API . ( 'latest' === $tag ? 'latest' : 'tags/' . rawurlencode( $tag ) ),
			array(
				'timeout'             => 8,
				'redirection'         => 0,
				'limit_response_size' => 262144,
				'user-agent'          => 'JH-Dynamic-Pricing/' . JH_WDP_VERSION,
				'headers'             => array( 'Accept' => 'application/vnd.github+json' ),
			)
		);
		$release  = null;
		if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
			$release = self::normalize( json_decode( wp_remote_retrieve_body( $response ), true ) );
			if ( null !== $release && 'latest' !== $tag && 'v' . $release['version'] !== $tag ) {
				$release = null;
			}
		}
		set_site_transient( $key, array( 'release' => $release ), null === $release ? 15 * MINUTE_IN_SECONDS : HOUR_IN_SECONDS );
		return $release;
	}

	public static function update( $update, array $plugin_data, string $plugin_file ) {
		if ( self::FILE !== $plugin_file || self::REPOSITORY !== ( $plugin_data['UpdateURI'] ?? '' ) ) {
			return $update;
		}
		$release = self::release();
		if ( null === $release ) {
			return $update;
		}
		return array(
			'id'      => self::REPOSITORY,
			'slug'    => self::SLUG,
			'version' => $release['version'],
			'url'     => $release['url'],
			'package' => $release['package'],
		);
	}

	public static function details( $result, string $action, $args ) {
		if ( 'plugin_information' !== $action || self::SLUG !== ( $args->slug ?? '' ) ) {
			return $result;
		}
		$release = self::release();
		if ( null === $release ) {
			return $result;
		}
		return (object) array(
			'name'          => 'JH Dynamic Pricing & Bulk Discounts for WooCommerce',
			'slug'          => self::SLUG,
			'version'       => $release['version'],
			'author'        => 'Jobayer Hossan',
			'homepage'      => self::REPOSITORY,
			'download_link' => $release['package'],
			'sections'      => array(
				'description' => esc_html__( 'Quantity-based pricing for WooCommerce.', 'jh-woo-dynamic-pricing' ),
				'changelog'   => wpautop( esc_html( $release['body'] ) ),
			),
		);
	}

	public static function verify_download( $reply, string $package, $upgrader, array $extra ) {
		if ( self::FILE !== ( $extra['plugin'] ?? '' ) || is_wp_error( $reply ) ) {
			return $reply;
		}
		$pattern = '~^' . preg_quote( self::REPOSITORY . '/releases/download/', '~' ) . '(v[0-9]+\.[0-9]+\.[0-9]+)/' . preg_quote( self::ASSET, '~' ) . '$~D';
		if ( ! preg_match( $pattern, $package, $matches ) ) {
			return new \WP_Error( 'jh_wdp_update_source', __( 'The plugin update source is not recognized.', 'jh-woo-dynamic-pricing' ) );
		}
		$release = self::release( $matches[1] );
		if ( null === $release || $package !== $release['package'] ) {
			return new \WP_Error( 'jh_wdp_update_metadata', __( 'The update checksum could not be retrieved. Please try again later.', 'jh-woo-dynamic-pricing' ) );
		}
		$file = false === $reply ? download_url( $package, 60 ) : $reply;
		if ( is_wp_error( $file ) ) {
			return $file;
		}
		if ( ! is_string( $file ) || ! is_file( $file ) ) {
			return new \WP_Error( 'jh_wdp_update_file', __( 'The downloaded update file is not available.', 'jh-woo-dynamic-pricing' ) );
		}
		$digest = hash_file( 'sha256', $file );
		if ( ! is_string( $digest ) || ! hash_equals( $release['digest'], $digest ) ) {
			wp_delete_file( $file );
			return new \WP_Error( 'jh_wdp_update_checksum', __( 'The update package failed checksum verification and was not installed.', 'jh-woo-dynamic-pricing' ) );
		}
		return $file;
	}
}
