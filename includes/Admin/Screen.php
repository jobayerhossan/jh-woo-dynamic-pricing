<?php
namespace JH\WooDynamicPricing\Admin;

use JH\WooDynamicPricing\Rules\Repository;
use JH\WooDynamicPricing\Rules\Validator;
use JH\WooDynamicPricing\Pricing\Engine;
use JH\WooDynamicPricing\Core\Settings;
use JH\WooDynamicPricing\Core\OptionStore;
defined( 'ABSPATH' ) || exit;

final class Screen {
	private Repository $repo;
	private string $rules_revision    = '';
	private string $settings_revision = '';
	public function __construct() {
		$this->repo = new Repository(); }
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_jh_wdp_action', array( $this, 'handle' ) );
		add_action( 'wp_ajax_jh_wdp_search', array( $this, 'search' ) );
	}
	public function menu(): void {
		add_submenu_page( 'woocommerce', __( 'Dynamic Pricing', 'jh-woo-dynamic-pricing' ), __( 'Dynamic Pricing', 'jh-woo-dynamic-pricing' ), 'manage_woocommerce', 'jh-wdp', array( $this, 'render' ) );
	}
	public function assets( string $hook ): void {
		if ( 'woocommerce_page_jh-wdp' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'jh-wdp-admin', plugins_url( 'assets/css/admin.css', JH_WDP_FILE ), array(), JH_WDP_VERSION );
		wp_enqueue_script( 'jh-wdp-admin', plugins_url( 'assets/js/admin.js', JH_WDP_FILE ), array(), JH_WDP_VERSION, true );
		wp_localize_script(
			'jh-wdp-admin',
			'jhWdp',
			array(
				'ajax'      => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'jh_wdp_search' ),
				'currency'  => get_woocommerce_currency(),
				'precision' => wc_get_price_decimals(),
			)
		);
	}
	private function url( string $tab = 'overview', array $args = array() ): string {
		return add_query_arg(
			array(
				'page' => 'jh-wdp',
				'tab'  => $tab,
			) + $args,
			admin_url( 'admin.php' )
		);
	}
	private function authorize(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Access denied.', 'jh-woo-dynamic-pricing' ), '', array( 'response' => 403 ) );
		}
	}
	private function start_form( string $op, string $form_class = '' ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $form_class ) . '"><input type="hidden" name="action" value="jh_wdp_action"><input type="hidden" name="op" value="' . esc_attr( $op ) . '">';
		wp_nonce_field( 'jh_wdp_action' );
		echo '<input type="hidden" name="rules_revision" value="' . esc_attr( $this->rules_revision ) . '"><input type="hidden" name="settings_revision" value="' . esc_attr( $this->settings_revision ) . '">';
	}
	private function action( string $op, string $id, string $label ): void {
		$this->start_form( $op, 'jh-inline' );
		echo '<input type="hidden" name="id" value="' . esc_attr( $id ) . '"><button class="jh-link" type="submit"' . ( 'delete' === $op ? ' data-confirm="Delete this rule?"' : '' ) . '>' . esc_html( $label ) . '</button></form>';
	}
	private function date( $raw ): int {
		if ( '' === $raw || null === $raw ) {
			return 0;
		}
		if ( ! is_string( $raw ) ) {
			throw new \InvalidArgumentException( 'Invalid date.' );
		}
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $raw, wp_timezone() );
		if ( ! $date || $date->format( 'Y-m-d\TH:i' ) !== $raw ) {
			throw new \InvalidArgumentException( 'Invalid date.' );
		}
		return $date->getTimestamp();
	}
	public function handle(): void {
		$this->authorize();
		check_admin_referer( 'jh_wdp_action' );
		$post              = wp_unslash( $_POST );
		$op                = sanitize_key( $post['op'] ?? '' );
		$id                = sanitize_key( $post['id'] ?? '' );
		$rules             = $this->repo->all();
		$snapshot          = $rules;
		$settings_snapshot = get_option( 'jh_wdp_settings', array() );
		$tab               = 'rules';
		try {
			if ( in_array( $op, array( 'save', 'toggle', 'duplicate', 'delete', 'bulk', 'import', 'sample' ), true ) && ( $post['rules_revision'] ?? '' ) !== OptionStore::revision( $snapshot ) ) {
				throw new \InvalidArgumentException( 'Rules changed in another session. Reload and try again.' );
			}
			if ( in_array( $op, array( 'settings', 'reset' ), true ) && ( $post['settings_revision'] ?? '' ) !== OptionStore::revision( $settings_snapshot ) ) {
				$tab = 'settings';
				throw new \InvalidArgumentException( 'Settings changed in another session. Reload and try again.' );
			}
			switch ( $op ) {
				case 'save':
					$raw = $post['rule'] ?? array();
					if ( ! is_array( $raw ) || '1' !== ( $post['jh_complete'] ?? '' ) ) {
						throw new \InvalidArgumentException( 'Invalid rule.' );
					}
					$raw['name']        = sanitize_text_field( $raw['name'] ?? '' );
					$raw['description'] = sanitize_textarea_field( $raw['description'] ?? '' );
					$raw['start']       = $this->date( $raw['start'] ?? '' );
					$raw['end']         = $this->date( $raw['end'] ?? '' );
					$id                 = $id ? $id : wp_generate_uuid4();
					$rules[ $id ]       = Validator::normalize( $raw );
					if ( ! $this->repo->save( $rules, $snapshot ) ) {
						throw new \RuntimeException( 'Unable to save rule.' );
					}
					break;
				case 'toggle':
				case 'duplicate':
				case 'delete':
					if ( ! isset( $rules[ $id ] ) ) {
						throw new \InvalidArgumentException( 'Rule not found.' );
					}
					if ( 'toggle' === $op ) {
						$rules[ $id ]['enabled'] = ! $rules[ $id ]['enabled'];
					}
					if ( 'duplicate' === $op ) {
						$copy                         = $rules[ $id ];
						$copy['name']                 = substr( $copy['name'], 0, 190 ) . ' (copy)';
						$copy['enabled']              = false;
						$rules[ wp_generate_uuid4() ] = $copy;
					}
					if ( 'delete' === $op ) {
						unset( $rules[ $id ] );
					}
					if ( ! $this->repo->save( $rules, $snapshot ) ) {
						throw new \RuntimeException( 'Unable to update rules.' );
					}
					break;
				case 'bulk':
					$bulk = sanitize_key( $post['bulk'] ?? '' );
					foreach ( (array) ( $post['ids'] ?? array() ) as $key ) {
						$key = sanitize_key( $key );
						if ( ! isset( $rules[ $key ] ) ) {
							continue;
						}
						if ( 'delete' === $bulk ) {
							unset( $rules[ $key ] );
						}
						if ( in_array( $bulk, array( 'activate', 'deactivate' ), true ) ) {
							$rules[ $key ]['enabled'] = 'activate' === $bulk;
						}
					}
					if ( ! $this->repo->save( $rules, $snapshot ) ) {
						throw new \RuntimeException( 'Unable to update rules.' );
					}
					break;
				case 'settings':
					$tab = 'settings';
					if ( ! OptionStore::save( 'jh_wdp_settings', Settings::sanitize( (array) ( $post['settings'] ?? array() ) ), $settings_snapshot ) ) {
						throw new \RuntimeException( 'Unable to save settings.' );
					} break;
				case 'reset':
					$tab = 'settings';
					if ( ! OptionStore::save( 'jh_wdp_settings', Settings::defaults(), $settings_snapshot ) ) {
						throw new \RuntimeException( 'Unable to reset settings.' );
					} break;
				case 'export':
					nocache_headers();
					header( 'Content-Type: application/json; charset=utf-8' );
					header( 'Content-Disposition: attachment; filename="jh-wdp-rules.json"' );
					echo wp_json_encode(
						array(
							'schema' => 1,
							'rules'  => $rules,
						),
						JSON_PRETTY_PRINT
					);
					exit;
				case 'import_preview':
				case 'import':
					$tab  = 'tools';
					$json = $post['json'] ?? '';
					if ( ! is_string( $json ) || strlen( $json ) > 1000000 ) {
						throw new \InvalidArgumentException( 'Invalid or oversized JSON.' );
					}
					$data = json_decode( $json, true, 32, JSON_THROW_ON_ERROR );
					if ( ( $data['schema'] ?? null ) !== 1 || ! is_array( $data['rules'] ?? null ) || count( $data['rules'] ) > 500 ) {
						throw new \InvalidArgumentException( 'Unsupported import schema.' );
					}
					$normalized = array();
					foreach ( $data['rules'] as $rule ) {
						if ( ! is_array( $rule ) ) {
							throw new \InvalidArgumentException( 'Invalid import rule.' );
						}
						$rule['name']        = sanitize_text_field( $rule['name'] ?? '' );
						$rule['description'] = sanitize_textarea_field( $rule['description'] ?? '' );
						$normalized[]        = Validator::normalize( $rule );
					}
					if ( 'import_preview' === $op ) {
						set_transient( 'jh_wdp_preview_' . get_current_user_id(), $normalized, 10 * MINUTE_IN_SECONDS );
						break;
					}
					$preview = get_transient( 'jh_wdp_preview_' . get_current_user_id() );
					if ( $preview !== $normalized ) {
						throw new \InvalidArgumentException( 'Preview this exact import before saving.' );
					}
					$names = array_column( $rules, 'name' );
					foreach ( $normalized as $rule ) {
						if ( 'create' !== ( $post['duplicates'] ?? '' ) && in_array( $rule['name'], $names, true ) ) {
							continue;
						}
						$rules[ wp_generate_uuid4() ] = $rule;
						$names[]                      = $rule['name'];
					}
					if ( ! $this->repo->save( $rules, $snapshot ) ) {
						throw new \RuntimeException( 'Unable to import rules.' );
					}
					delete_transient( 'jh_wdp_preview_' . get_current_user_id() );
					break;
				case 'sample':
					$rules[ wp_generate_uuid4() ] = Validator::normalize(
						array(
							'name'    => 'Sample bulk discount',
							'enabled' => false,
							'tiers'   => array(
								array(
									'min'   => 3,
									'max'   => 4,
									'value' => 10,
								),
								array(
									'min'   => 5,
									'max'   => 9,
									'value' => 15,
								),
								array(
									'min'   => 10,
									'value' => 20,
								),
							),
						)
					);
					if ( ! $this->repo->save( $rules, $snapshot ) ) {
						throw new \RuntimeException( 'Unable to create sample.' );
					}
					break;
				case 'cache':
					wp_cache_delete( Repository::KEY, 'options' );
					$tab = 'tools';
					break;
				default:
					throw new \InvalidArgumentException( 'Unknown action.' );
			}
			wp_safe_redirect( $this->url( $tab, array( 'saved' => 1 ) ) );
			exit;
		} catch ( \Throwable $e ) {
			// Generic errors avoid leaking server details. Preserve a useful validation message.
			$message = $e instanceof \InvalidArgumentException ? $e->getMessage() : __( 'Unable to process the request. Verify the supplied data.', 'jh-woo-dynamic-pricing' );
			set_transient( 'jh_wdp_error_' . get_current_user_id(), $message, MINUTE_IN_SECONDS );
			wp_safe_redirect( $this->url( 'save' === $op ? 'editor' : $tab, $id ? array( 'id' => $id ) : array() ) );
			exit;
		}
	}
	public function search(): void {
		$this->authorize();
		check_ajax_referer( 'jh_wdp_search', 'nonce' );
		$term = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) );
		$page = min( 500, max( 1, absint( $_GET['p'] ?? 1 ) ) );
		$kind = sanitize_key( wp_unslash( $_GET['kind'] ?? 'products' ) );
		if ( ! in_array( $kind, array( 'products', 'variations', 'categories', 'tags', 'exclude_products', 'exclude_categories' ), true ) ) {
			wp_send_json_error( array( 'message' => 'Invalid search type.' ), 400 );
		}
		$results = array();
		if ( in_array( $kind, array( 'categories', 'exclude_categories', 'tags' ), true ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => 'tags' === $kind ? 'product_tag' : 'product_cat',
					'search'     => $term,
					'hide_empty' => false,
					'number'     => 21,
					'offset'     => ( $page - 1 ) * 20,
				)
			);
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $t ) {
					$results[] = array(
						'id'   => $t->term_id,
						'name' => $t->name,
					);
				}
			}
		} else {
			$query = new \WP_Query(
				array(
					'post_type'      => 'variations' === $kind ? 'product_variation' : ( 'exclude_products' === $kind ? array( 'product', 'product_variation' ) : 'product' ),
					'post_status'    => array( 'publish', 'private' ),
					's'              => $term,
					'posts_per_page' => 21,
					'offset'         => ( $page - 1 ) * 20,
					'no_found_rows'  => true,
				)
			);
			foreach ( $query->posts as $p ) {
				$results[] = array(
					'id'   => $p->ID,
					'name' => $p->post_title . ' (#' . $p->ID . ')',
				);
			}
		}
		wp_send_json_success(
			array(
				'items' => array_slice( $results, 0, 20 ),
				'more'  => count( $results ) > 20,
			)
		);
	}
	public function render(): void {
		$this->authorize();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin tab navigation.
		$tab  = sanitize_key( wp_unslash( $_GET['tab'] ?? 'overview' ) );
		$tabs = array(
			'overview' => 'Overview',
			'rules'    => 'Discount Rules',
			'settings' => 'Settings',
			'tools'    => 'Tools',
			'help'     => 'Help & About',
		);
		echo '<div class="wrap jh-wdp"><header class="jh-head"><div class="jh-brand"><span class="jh-logo" aria-hidden="true">JH</span><div><h1>Dynamic Pricing <span class="jh-version">v' . esc_html( JH_WDP_VERSION ) . '</span></h1><p>Bulk discounts for WooCommerce</p></div></div><div class="jh-head-links"><a href="https://github.com/jobayerhossan/jh-woo-dynamic-pricing/tree/main/docs">Documentation</a><a href="https://github.com/jobayerhossan/jh-woo-dynamic-pricing">GitHub ↗</a></div></header><nav class="jh-tabs" aria-label="Dynamic pricing">';
		foreach ( $tabs as $k => $label ) {
			echo '<a ' . ( $tab === $k || ( 'editor' === $tab && 'rules' === $k ) ? 'aria-current="page"' : '' ) . ' href="' . esc_url( $this->url( $k ) ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav><main class="jh-main">';
		$error = get_transient( 'jh_wdp_error_' . get_current_user_id() );
		if ( $error ) {
			echo '<p class="jh-notice error" role="alert">' . esc_html( $error ) . '</p>';
			delete_transient( 'jh_wdp_error_' . get_current_user_id() );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only success indicator.
		} elseif ( isset( $_GET['saved'] ) ) {
			echo '<p class="jh-notice" role="status">Changes saved.</p>';
		}
			$rules                   = $this->repo->all();
			$this->rules_revision    = OptionStore::revision( $rules );
			$this->settings_revision = OptionStore::revision( get_option( 'jh_wdp_settings', array() ) );
		match ( $tab ) {
			'rules'=>$this->rules( $rules ), 'editor'=>$this->editor( $rules ), 'settings'=>$this->settings(),
			'tools'=>$this->tools(), 'help'=>$this->help(), default=>$this->overview( $rules )
		};
		echo '</main></div>';
	}
	private function overview( array $rules ): void {
		$counts = array(
			'total'     => count( $rules ),
			'active'    => 0,
			'scheduled' => 0,
			'inactive'  => 0,
			'expired'   => 0,
		);
		foreach ( $rules as $r ) {
			++$counts[ Engine::status( $r, time() ) ];
		}
		echo '<div class="jh-page-title"><div><h2>Overview</h2><p>Manage automatic quantity discounts across your store.</p></div><a class="jh-button" href="' . esc_url( $this->url( 'editor' ) ) . '">+ Create discount rule</a></div><div class="jh-stats">';
		foreach ( array(
			'total'     => 'Total rules',
			'active'    => 'Active rules',
			'scheduled' => 'Scheduled rules',
			'inactive'  => 'Inactive rules',
		) as $k => $label ) {
			echo '<article class="jh-card"><span class="jh-kicker">' . esc_html( $label ) . '</span><strong>' . esc_html( $counts[ $k ] ) . '</strong></article>';
		}
		echo '</div><div class="jh-overview-grid"><section class="jh-card"><h3>Recent rules</h3>';
		if ( ! $rules ) {
			echo '<div class="jh-empty"><div class="jh-empty-icon" aria-hidden="true">%</div><h3>Create your first discount rule</h3><p>Reward customers who buy more with automatic quantity-based discounts.</p><a class="jh-button" href="' . esc_url( $this->url( 'editor' ) ) . '">Create discount rule</a></div>';
		} else {
			foreach ( array_slice( array_reverse( $rules, true ), 0, 5, true ) as $id => $r ) {
				echo '<div class="jh-recent"><a href="' . esc_url( $this->url( 'editor', array( 'id' => $id ) ) ) . '">' . esc_html( $r['name'] ) . '</a>' . wp_kses_post( $this->badge( $r ) ) . '</div>';
			}
		}
		echo '</section><section class="jh-card"><h3>Quick start</h3><ol class="jh-steps"><li>Choose the products to discount.</li><li>Set quantity tiers and values.</li><li>Preview pricing, then enable your rule.</li></ol><hr><h3>Configuration</h3><p>Discount engine: <strong>' . ( Settings::get()['enabled'] ? 'Enabled' : 'Disabled' ) . '</strong></p><p>Store currency: <strong>' . esc_html( get_woocommerce_currency() ) . '</strong></p><a href="' . esc_url( $this->url( 'settings' ) ) . '">Manage settings</a></section></div>';
	}
	private function badge( array $r ): string {
		$s = Engine::status( $r, time() );
		return '<span class="jh-status ' . esc_attr( $s ) . '">' . esc_html( ucfirst( $s ) ) . '</span>'; }
	private function rules( array $rules ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters and pagination.
		$q      = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) );
		$status = sanitize_key( wp_unslash( $_GET['status'] ?? '' ) );
		$type   = sanitize_key( wp_unslash( $_GET['type'] ?? '' ) );
		$sort   = sanitize_key( wp_unslash( $_GET['sort'] ?? 'priority' ) );
		$rules  = array_filter( $rules, static fn( $r )=>( ! $q || false !== stripos( $r['name'], $q ) ) && ( ! $status || Engine::status( $r, time() ) === $status ) && ( ! $type || $r['type'] === $type ) );
		uasort( $rules, static fn( $a, $b )=>'name' === $sort ? strcasecmp( $a['name'], $b['name'] ) : $a['priority'] <=> $b['priority'] );
		$pages = max( 1, (int) ceil( count( $rules ) / 15 ) );
		$page  = min( $pages, max( 1, absint( $_GET['pg'] ?? 1 ) ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		echo '<div class="jh-page-title"><div><h2>Discount rules</h2><p>Manage tiers, targeting and rule priorities.</p></div><a class="jh-button" href="' . esc_url( $this->url( 'editor' ) ) . '">+ Create discount rule</a></div><section class="jh-card"><form class="jh-filter" method="get"><input type="hidden" name="page" value="jh-wdp"><input type="hidden" name="tab" value="rules"><label>Search<input name="q" value="' . esc_attr( $q ) . '" placeholder="Search rules"></label>';
		$this->select(
			'status',
			'Status',
			$status,
			array(
				''          => 'All statuses',
				'active'    => 'Active',
				'scheduled' => 'Scheduled',
				'inactive'  => 'Inactive',
				'expired'   => 'Expired',
			)
		);
		$this->select(
			'type',
			'Type',
			$type,
			array(
				''        => 'All discount types',
				'percent' => 'Percentage',
				'amount'  => 'Fixed amount',
				'price'   => 'Fixed unit price',
			)
		);
		$this->select(
			'sort',
			'Sort by',
			$sort,
			array(
				'priority' => 'Priority',
				'name'     => 'Rule name',
			)
		);
		echo '<button class="jh-button secondary">Filter</button></form>';
		// Standalone bulk form, with row checkboxes associated by form ID.
		echo '<form id="jh-bulk" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="jh-filter"><input type="hidden" name="action" value="jh_wdp_action"><input type="hidden" name="op" value="bulk">';
		wp_nonce_field( 'jh_wdp_action' );
		echo '<input type="hidden" name="rules_revision" value="' . esc_attr( $this->rules_revision ) . '">';
		$this->select(
			'bulk',
			'Bulk actions',
			'',
			array(
				''           => 'Choose action',
				'activate'   => 'Enable',
				'deactivate' => 'Disable',
				'delete'     => 'Delete',
			)
		);
		echo '<button class="jh-button secondary" data-confirm="Apply the selected action to checked rules?">Apply</button></form><div class="jh-table-wrap"><table class="jh-table"><thead><tr><th><span class="screen-reader-text">Select</span></th><th>Rule name</th><th>Type / target</th><th>Tiers</th><th>Priority</th><th>Schedule</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
		foreach ( array_slice( $rules, ( $page - 1 ) * 15, 15, true ) as $id => $r ) {
			echo '<tr><td><input type="checkbox" form="jh-bulk" name="ids[]" value="' . esc_attr( $id ) . '" aria-label="' . esc_attr( 'Select ' . $r['name'] ) . '"></td><td><strong>' . esc_html( $r['name'] ) . '</strong></td><td>' . esc_html( $r['type'] . ' / ' . $r['target'] ) . '</td><td>' . esc_html( count( $r['tiers'] ) ) . '</td><td>' . esc_html( $r['priority'] ) . '</td><td>' . esc_html( $r['start'] ? wp_date( 'M j Y H:i', $r['start'] ) : 'Any time' ) . ' – ' . esc_html( $r['end'] ? wp_date( 'M j Y H:i', $r['end'] ) : 'No end' ) . '</td><td>' . wp_kses_post( $this->badge( $r ) ) . '</td><td><a href="' . esc_url( $this->url( 'editor', array( 'id' => $id ) ) ) . '">Edit</a> ';
			$this->action( 'toggle', $id, $r['enabled'] ? 'Disable' : 'Enable' );
			$this->action( 'duplicate', $id, 'Duplicate' );
			$this->action( 'delete', $id, 'Delete' );
			echo '</td></tr>';
		}
		if ( ! $rules ) {
			echo '<tr><td colspan="8" class="jh-empty">No matching discount rules.</td></tr>';
		}
		echo '</tbody></table></div><div class="jh-pagination">Page ' . esc_html( $page ) . ' of ' . esc_html( $pages );
		$last_page = min( $pages, $page + 2 );
		for ( $i = max( 1, $page - 2 ); $i <= $last_page; $i++ ) {
			echo ' <a ' . ( $i === $page ? 'aria-current="page"' : '' ) . ' href="' . esc_url(
				$this->url(
					'rules',
					array(
						'pg'     => $i,
						'q'      => $q,
						'status' => $status,
						'type'   => $type,
						'sort'   => $sort,
					)
				)
			) . '">' . esc_html( $i ) . '</a>';
		}
		echo '</div></section>';
	}
	private function input( string $name, string $label, $val, string $type = 'text', string $extra = '' ): void {
		echo wp_kses(
			'<label>' . esc_html( $label ) . '<input type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" ' . $extra . '></label>',
			array(
				'label' => array(),
				'input' => array_fill_keys( array( 'type', 'name', 'value', 'required', 'maxlength', 'min', 'max', 'step', 'placeholder' ), true ),
			)
		);
	}
	private function select( string $name, string $label, $value, array $options ): void {
		echo '<label>' . esc_html( $label ) . '<select name="' . esc_attr( $name ) . '">';
		foreach ( $options as $v => $text ) {
			echo '<option value="' . esc_attr( $v ) . '" ' . selected( $value, $v, false ) . '>' . esc_html( $text ) . '</option>';
		}
		echo '</select></label>';
	}
	private function toggle( string $name, string $label, bool $value ): void {
		echo '<label class="jh-toggle"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( $value, true, false ) . '><span>' . esc_html( $label ) . '</span></label>';
	}
	private function editor( array $rules ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only editor selection.
		$id = sanitize_key( wp_unslash( $_GET['id'] ?? '' ) );
		if ( ! isset( $rules[ $id ] ) ) {
			$id = '';
		}
		$r = $rules[ $id ] ?? Validator::normalize(
			array(
				'name'    => 'New discount rule',
				'enabled' => false,
				'tiers'   => array(
					array(
						'min'   => 3,
						'max'   => '',
						'value' => 10,
					),
				),
			)
		);
		echo '<div class="jh-page-title"><div><a href="' . esc_url( $this->url( 'rules' ) ) . '">← Discount rules</a><h2>' . ( $id ? 'Edit discount rule' : 'Create discount rule' ) . '</h2><p>Configure which customers and products qualify.</p></div></div>';
		$this->start_form( 'save', 'jh-editor' );
		echo '<input type="hidden" name="id" value="' . esc_attr( $id ) . '"><div class="jh-editor-grid"><div class="jh-fields"><section class="jh-card"><h3>General information</h3>';
		$this->input( 'rule[name]', 'Rule name', $r['name'], 'text', 'required maxlength="200"' );
		echo '<label>Internal description<textarea name="rule[description]" rows="3">' . esc_textarea( $r['description'] ) . '</textarea></label><div class="jh-two">';
		$this->input( 'rule[priority]', 'Priority (lower wins)', $r['priority'], 'number', 'min="0" required' );
		$this->toggle( 'rule[enabled]', 'Enable this rule', $r['enabled'] );
		echo '</div></section><section class="jh-card"><h3>Product targeting</h3>';
		$this->select(
			'rule[target]',
			'Applies to',
			$r['target'],
			array(
				'all'        => 'All products',
				'products'   => 'Selected products',
				'variations' => 'Selected variations',
				'categories' => 'Categories',
				'tags'       => 'Tags',
			)
		);
		foreach ( array(
			'products'           => 'Products',
			'variations'         => 'Variations',
			'categories'         => 'Categories',
			'tags'               => 'Product tags',
			'exclude_products'   => 'Excluded products',
			'exclude_categories' => 'Excluded categories',
		) as $k => $label ) {
			echo '<div class="jh-picker" data-kind="' . esc_attr( $k ) . '"><label>' . esc_html( $label ) . '<input type="search" placeholder="Search by name" class="jh-search"></label><div class="jh-results" aria-live="polite"></div><div class="jh-selected">';
			foreach ( $r[ $k ] as $v ) {
				$label = '#' . $v;
				if ( in_array( $k, array( 'categories', 'exclude_categories', 'tags' ), true ) ) {
					$term = get_term( $v, 'tags' === $k ? 'product_tag' : 'product_cat' );
					if ( $term && ! is_wp_error( $term ) ) {
						$label = $term->name;
					}
				} else {
					$selected_product = wc_get_product( $v );
					if ( $selected_product ) {
						$label = $selected_product->get_name();
					}
				}
				echo '<button type="button" class="jh-chip" aria-label="' . esc_attr( 'Remove ' . $label ) . '" data-id="' . esc_attr( $v ) . '">' . esc_html( $label ) . ' ×<input type="hidden" name="rule[' . esc_attr( $k ) . '][]" value="' . esc_attr( $v ) . '"></button>';
			}
			echo '</div></div>';
		}
		$this->select(
			'rule[mode]',
			'Quantity calculation',
			$r['mode'],
			array(
				'product'   => 'Individual purchasable product',
				'variation' => 'Individual variation',
				'parent'    => 'Combined variations of the same parent',
				'rule'      => 'All eligible products in rule',
			)
		);
		echo '<p class="jh-muted">Individual modes count each purchasable SKU; parent mode combines eligible variants; rule mode combines every eligible item.</p></section><section class="jh-card"><h3>Pricing tiers</h3>';
		$this->select(
			'rule[type]',
			'Discount type',
			$r['type'],
			array(
				'percent' => 'Percentage discount',
				'amount'  => 'Fixed amount per unit',
				'price'   => 'Fixed unit price',
			)
		);
		echo '<div id="jh-tiers">';
		foreach ( $r['tiers'] as $i => $tier ) {
			$this->tier_row( $i, $tier );
		}
		echo '</div><button class="jh-button secondary" id="jh-add-tier" type="button">+ Add pricing tier</button><p id="jh-tier-error" role="alert" class="jh-error"></p></section><section class="jh-card"><h3>Customer eligibility</h3>';
		$this->select(
			'rule[customer]',
			'Customers',
			$r['customer'],
			array(
				'all'    => 'Everyone',
				'guest'  => 'Guests only',
				'logged' => 'Logged-in only',
				'roles'  => 'Selected roles',
			)
		);
		echo '<div class="jh-role-list">';
		foreach ( wp_roles()->roles as $key => $role ) {
			echo '<label class="jh-toggle"><input type="checkbox" name="rule[roles][]" value="' . esc_attr( $key ) . '" ' . checked( in_array( $key, $r['roles'], true ), true, false ) . '><span>' . esc_html( translate_user_role( $role['name'] ) ) . '</span></label>';
		}
		echo '</div></section><section class="jh-card"><h3>Schedule</h3><p>Store timezone: ' . esc_html( wp_timezone_string() ) . '</p><div class="jh-two">';
		$this->input( 'rule[start]', 'Start date', $r['start'] ? wp_date( 'Y-m-d\TH:i', $r['start'] ) : '', 'datetime-local' );
		$this->input( 'rule[end]', 'End date', $r['end'] ? wp_date( 'Y-m-d\TH:i', $r['end'] ) : '', 'datetime-local' );
		echo '</div></section></div><aside><section class="jh-card jh-preview"><span class="jh-kicker">Live pricing preview</span><h3>Simulate a purchase</h3><p>Illustrative single-rule calculation before taxes and coupons.</p>';
		$this->input( 'preview_price', 'Example unit price', '199', 'number', 'min="0" step="0.01"' );
		$this->input( 'preview_qty', 'Quantity', '5', 'number', 'min="1" step="1"' );
		echo '<div class="jh-preview-total"><span>Discounted unit price</span><strong id="jh-unit">—</strong><span id="jh-applicable"></span></div><dl><dt>Original unit price</dt><dd id="jh-original">—</dd><dt>Order value</dt><dd id="jh-total">—</dd><dt>Total savings</dt><dd id="jh-savings">—</dd></dl><button class="jh-button jh-full" type="submit">Save discount rule</button><a class="jh-cancel" href="' . esc_url( $this->url( 'rules' ) ) . '">Cancel</a></section></aside></div><input type="hidden" name="jh_complete" value="1"></form>';
	}
	private function tier_row( $i, array $tier ): void {
		echo '<div class="jh-tier-row">';
		$this->input( "rule[tiers][$i][min]", 'Min qty', $tier['min'], 'number', 'min="1" step="1" required' );
		$this->input( "rule[tiers][$i][max]", 'Max qty', $tier['max'] ?? '', 'number', 'min="1" step="1" placeholder="Unlimited"' );
		$this->input( "rule[tiers][$i][value]", 'Value', $tier['value'], 'number', 'min="0" step="any" required' );
		echo '<button class="jh-remove" type="button" aria-label="Remove pricing tier">×</button></div>';
	}
	private function settings(): void {
		$s = Settings::get();
		echo '<div class="jh-page-title"><div><h2>Settings</h2><p>Control pricing and storefront displays.</p></div></div>';
		$this->start_form( 'settings', 'jh-fields' );
		echo '<section class="jh-card"><h3>General</h3>';
		$this->toggle( 'settings[enabled]', 'Enable discount engine', $s['enabled'] );
		$this->select(
			'settings[conflict]',
			'Rule conflicts',
			$s['conflict'],
			array(
				'priority' => 'Highest priority (lowest number)',
				'best'     => 'Lowest discounted unit price',
			)
		);
		$this->select(
			'settings[sale]',
			'Sale prices',
			$s['sale'],
			array(
				'current' => 'Discount current sale price',
				'skip'    => 'Exclude sale items',
			)
		);
		$this->select(
			'settings[coupons]',
			'Coupon interaction',
			$s['coupons'],
			array(
				'stack' => 'Allow coupons with bulk prices',
				'skip'  => 'Disable bulk pricing when coupons applied',
			)
		);
		echo '</section><section class="jh-card"><h3>Product page display</h3>';
		foreach ( array(
			'table'           => 'Show pricing tiers',
			'savings'         => 'Show savings',
			'original'        => 'Show original price',
			'discount_column' => 'Show discount column',
			'compact'         => 'Compact layout',
		) as $k => $label ) {
			$this->toggle( 'settings[' . $k . ']', $label, $s[ $k ] );
		}
		$this->input( 'settings[heading]', 'Table heading', $s['heading'] );
		$this->input( 'settings[accent]', 'Accent color', $s['accent'], 'color' );
		$this->select(
			'settings[position]',
			'Position',
			$s['position'],
			array(
				'before' => 'Before add-to-cart button',
				'after'  => 'After add-to-cart button',
				'manual' => 'Manual shortcode only',
			)
		);
		$this->select(
			'settings[style]',
			'Style',
			$s['style'],
			array(
				'table' => 'Modern table',
				'cards' => 'Pricing cards',
			)
		);
		echo '</section><section class="jh-card"><h3>Cart display</h3>';
		$this->toggle( 'settings[cart_info]', 'Show applied pricing', $s['cart_info'] );
		$this->toggle( 'settings[cart_savings]', 'Show total savings', $s['cart_savings'] );
		$this->input( 'settings[message]', 'Savings message (use %s)', $s['message'] );
		echo '</section><section class="jh-card"><h3>Data retention</h3>';
		$this->toggle( 'settings[remove_data]', 'Delete plugin rules and settings on uninstall', $s['remove_data'] );
		echo '</section><button class="jh-button">Save settings</button></form><div class="jh-reset">';
		$this->start_form( 'reset' );
		echo '<button class="jh-button secondary" data-confirm="Reset settings to defaults?">Reset settings</button></form></div>';
	}
	private function tools(): void {
		echo '<div class="jh-page-title"><div><h2>Tools</h2><p>Manage rule backups and diagnostics.</p></div></div><div class="jh-fields"><section class="jh-card"><h3>Export rules</h3><p>Download all discount rules as JSON.</p>';
		$this->start_form( 'export' );
		echo '<button class="jh-button secondary">Export JSON</button></form></section><section class="jh-card"><h3>Import rules</h3>';
		$preview = get_transient( 'jh_wdp_preview_' . get_current_user_id() );
		$this->start_form( $preview ? 'import' : 'import_preview' );
		echo '<label>Rule JSON<textarea name="json" rows="8" required>' . esc_textarea(
			$preview ? wp_json_encode(
				array(
					'schema' => 1,
					'rules'  => $preview,
				),
				JSON_PRETTY_PRINT
			) : ''
		) . '</textarea></label>';
		if ( $preview ) {
			echo '<button name="op" value="import_preview" class="jh-button secondary" type="submit">Revalidate edited JSON</button><p>Validated ' . esc_html( count( $preview ) ) . ' rules:</p><ul>';
			foreach ( $preview as $r ) {
				echo '<li>' . esc_html( $r['name'] ) . ' — ' . esc_html( count( $r['tiers'] ) ) . ' tiers</li>';
			}
			echo '</ul>';
			$this->select(
				'duplicates',
				'Duplicate names',
				'skip',
				array(
					'skip'   => 'Skip existing names',
					'create' => 'Create additional rules',
				)
			);
			echo '<button class="jh-button" data-confirm="Import these validated rules?">Import rules</button>';
		} else {
			echo '<button class="jh-button secondary">Validate and preview</button>';
		}
		echo '</form></section><section class="jh-card"><h3>Maintenance</h3>';
		$this->start_form( 'sample' );
		echo '<button class="jh-button secondary">Create disabled sample rule</button></form>';
		$this->start_form( 'cache' );
		echo '<button class="jh-button secondary">Clear rule cache</button></form>';
		echo '</section><section class="jh-card"><h3>Diagnostics</h3><label for="jh-diagnostic" class="screen-reader-text">Diagnostics report</label><textarea readonly rows="5" id="jh-diagnostic">' . esc_textarea( 'Plugin: ' . JH_WDP_VERSION . "\nWordPress: " . get_bloginfo( 'version' ) . "\nWooCommerce: " . WC_VERSION . "\nPHP: " . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . "\nRules: " . count( $this->repo->all() ) ) . '</textarea><button class="jh-button secondary" id="jh-copy" type="button">Copy report</button></section></div>';
	}
	private function help(): void {
		echo '<section class="jh-card"><h2>Help & About</h2><p>JH Dynamic Pricing & Bulk Discounts for WooCommerce is a free, open-source project by Jobayer Hossan.</p><p>Use <code>[jh_dynamic_pricing]</code> to insert a pricing table in a product context.</p><p>Lower priority numbers are evaluated first; only one discount applies to each line. The optional best-price mode chooses the lowest unit price.</p><p>Test changes on a staging store before using new discount rules in production. For tested versions and known limitations, see the compatibility guide.</p><a href="https://github.com/jobayerhossan/jh-woo-dynamic-pricing">Read source and documentation</a></section>';
	}
}
