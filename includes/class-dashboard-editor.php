<?php
/**
 * Role- and user-scoped dashboard editor.
 *
 * @package NnaxAdmin
 */

namespace NnaxAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Dashboard_Editor {
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'apply_widget_visibility' ), 999 );
		add_action( 'admin_post_nnaxadmin_reset_dashboard', array( $this, 'handle_reset_dashboard' ) );
	}

	public function register_setting(): void {
		register_setting(
			'nnaxadmin_dashboard',
			'nnaxadmin_dashboard_settings',
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => array( self::class, 'sanitize_settings' ),
			)
		);
	}

	public static function sanitize_settings( $input ): array {
		$existing = get_option( 'nnaxadmin_dashboard_settings', array() );
		$out      = is_array( $existing ) ? $existing : array();
		$input    = is_array( $input ) ? $input : array();

		$out['schema_version'] = max( 2, (int) ( $out['schema_version'] ?? 0 ) );
		$out['legacy']         = self::sanitize_rule( $input['legacy'] ?? ( $out['legacy'] ?? array() ), $out['legacy'] ?? array() );
		$out['default']        = self::sanitize_rule( $input['default'] ?? ( $out['default'] ?? array() ), $out['default'] ?? array() );
		$out['roles']          = self::sanitize_rule_map( $input['roles'] ?? ( $out['roles'] ?? array() ), false, $out['roles'] ?? array() );
		$out['users']          = self::sanitize_rule_map( $input['users'] ?? ( $out['users'] ?? array() ), true, $out['users'] ?? array() );

		// The role editor writes only the base-owned field. Keep the historical
		// role map untouched and store the new role rules in the shared schema.
		if ( array_key_exists( 'role_allowed_widgets', $input ) ) {
			$out['roles'] = self::merge_role_widgets( $out['roles'], $input['role_allowed_widgets'] );
		}

		// Preserve the legacy role map without allowing the free sanitizer to
		// consume Premium-owned custom widget or redirect fields.
		if ( array_key_exists( 'allowed_widgets', $input ) ) {
			$out['allowed_widgets'] = self::merge_allowed_widgets( $out['allowed_widgets'] ?? array(), $input['allowed_widgets'] );
		} elseif ( ! isset( $out['allowed_widgets'] ) ) {
			$out['allowed_widgets'] = array();
		}

		$user_id = isset( $input['rule_user_id'] ) ? absint( $input['rule_user_id'] ) : 0;
		if ( $user_id > 0 && array_key_exists( 'user_allowed_widgets', $input ) ) {
			$out['users'] = is_array( $out['users'] ?? null ) ? $out['users'] : array();
			$out['users'][ (string) $user_id ] = self::sanitize_rule(
				array( 'allowed_widgets' => $input['user_allowed_widgets'] ),
				$out['users'][ (string) $user_id ] ?? array()
			);
		}

		return apply_filters( 'nnaxadmin_sanitize_dashboard_settings', $out, $input );
	}

	public function apply_widget_visibility(): void {
		global $wp_meta_boxes;

		if ( ! isset( $wp_meta_boxes['dashboard'] ) ) {
			return;
		}

		$settings = get_option( 'nnaxadmin_dashboard_settings', array() );
		$settings = is_array( $settings ) ? $settings : array();
		$rule     = Rule_Resolver::resolve( 'dashboard', $settings );

		// Backward-compatible fallback for the old role map. This is only used
		// when no new user, role, legacy or default rule exists.
		if ( empty( $rule['allowed_widgets'] ) && empty( $settings['users'] ) && empty( $settings['roles'] ) && empty( $settings['legacy'] ) && empty( $settings['default'] ) ) {
			$user = wp_get_current_user();
			foreach ( (array) $user->roles as $role ) {
				if ( isset( $settings['allowed_widgets'][ $role ] ) ) {
					$rule['allowed_widgets'] = array_values( array_map( 'sanitize_key', (array) $settings['allowed_widgets'][ $role ] ) );
					break;
				}
			}
		}

		$allowed = array_values( array_filter( array_map( 'sanitize_key', (array) ( $rule['allowed_widgets'] ?? array() ) ) ) );
		if ( empty( $allowed ) ) {
			return;
		}

		foreach ( $wp_meta_boxes['dashboard'] as $context => $priorities ) {
			foreach ( $priorities as $priority => $widgets ) {
				foreach ( $widgets as $widget_id => $widget_data ) {
					if ( ! in_array( sanitize_key( $widget_id ), $allowed, true ) && ! in_array( (string) $widget_id, $allowed, true ) ) {
						unset( $wp_meta_boxes['dashboard'][ $context ][ $priority ][ $widget_id ] );
					}
				}
			}
		}
	}

	public function handle_reset_dashboard(): void {
		if ( ! Access::current_user_can_manage() || ! check_admin_referer( 'nnaxadmin_reset_dashboard' ) ) {
			wp_die( esc_html__( 'No access.', 'nnax-admin' ) );
		}

		$settings = get_option( 'nnaxadmin_dashboard_settings', array() );
		$settings = is_array( $settings ) ? $settings : array();
		foreach ( array( 'legacy', 'default' ) as $rule_key ) {
			if ( isset( $settings[ $rule_key ] ) && is_array( $settings[ $rule_key ] ) ) {
				$settings[ $rule_key ] = self::reset_base_rule( $settings[ $rule_key ] );
			}
		}
		foreach ( array( 'roles', 'users' ) as $map_key ) {
			if ( ! is_array( $settings[ $map_key ] ?? null ) ) {
				continue;
			}
			foreach ( $settings[ $map_key ] as $rule_key => $rule ) {
				if ( is_array( $rule ) ) {
					$settings[ $map_key ][ $rule_key ] = self::reset_base_rule( $rule );
				}
			}
		}
		if ( isset( $settings['allowed_widgets'] ) && is_array( $settings['allowed_widgets'] ) ) {
			$settings['allowed_widgets'] = self::reset_legacy_widget_map( $settings['allowed_widgets'] );
		}
		$reset_keys = apply_filters( 'nnaxadmin_dashboard_reset_keys', array( 'custom_widget_ids', 'redirect_urls' ) );
		foreach ( array_unique( array_map( 'sanitize_key', (array) $reset_keys ) ) as $key ) {
			unset( $settings[ $key ] );
		}
		update_option( 'nnaxadmin_dashboard_settings', $settings );

		wp_safe_redirect(
			add_query_arg(
				array(
					'nnaxadmin_msg'      => rawurlencode( __( 'Reset complete.', 'nnax-admin' ) ),
					'nnaxadmin_msg_type' => 'success',
				),
				admin_url( 'admin.php?page=nnaxadmin-dashboard' )
			)
		);
		exit;
	}

	private static function sanitize_rule_map( $map, bool $user_map = false, $existing = array() ): array {
		$out = array();
		foreach ( is_array( $map ) ? $map : array() as $key => $rule ) {
			$key = $user_map ? absint( $key ) : sanitize_key( (string) $key );
			if ( ( $user_map && $key <= 0 ) || ( ! $user_map && '' === $key ) ) {
				continue;
			}
			$out[ (string) $key ] = self::sanitize_rule( $rule, $existing[ (string) $key ] ?? array() );
		}
		return $out;
	}

	private static function sanitize_rule( $rule, $existing = array() ): array {
		$rule     = is_array( $rule ) ? $rule : array();
		$existing = is_array( $existing ) ? $existing : array();
		$out      = $existing;
		if ( array_key_exists( 'allowed_widgets', $rule ) ) {
			$out['allowed_widgets'] = array_values( array_filter( array_map( 'sanitize_key', (array) $rule['allowed_widgets'] ) ) );
		} elseif ( ! isset( $out['allowed_widgets'] ) ) {
			$out['allowed_widgets'] = array();
		}
		return $out;
	}

	private static function merge_role_widgets( $existing, $input ): array {
		$out = is_array( $existing ) ? $existing : array();
		foreach ( is_array( $input ) ? $input : array() as $role => $widgets ) {
			$role = sanitize_key( (string) $role );
			if ( '' === $role ) {
				continue;
			}
			$out[ $role ] = is_array( $out[ $role ] ?? null ) ? $out[ $role ] : array();
			$out[ $role ]['allowed_widgets'] = array_values( array_filter( array_map( 'sanitize_key', (array) $widgets ) ) );
		}
		return $out;
	}

	private static function sanitize_allowed_widgets( $map ): array {
		$out = array();
		foreach ( is_array( $map ) ? $map : array() as $role => $widgets ) {
			$role = sanitize_key( (string) $role );
			if ( '' !== $role ) {
				$out[ $role ] = array_values( array_filter( array_map( 'sanitize_key', (array) $widgets ) ) );
			}
		}
		return $out;
	}

	private static function reset_base_rule( array $rule ): array {
		if ( isset( $rule['allowed_widgets'] ) && is_array( $rule['allowed_widgets'] ) ) {
			$core_ids = array_flip( self::get_core_widget_ids() );
			$rule['allowed_widgets'] = array_values(
				array_filter(
					array_map( 'sanitize_key', $rule['allowed_widgets'] ),
					static function ( $widget_id ) use ( $core_ids ) {
						return ! isset( $core_ids[ $widget_id ] );
					}
				)
			);
		}
		return $rule;
	}

	private static function reset_legacy_widget_map( array $map ): array {
		$out = array();
		foreach ( $map as $role => $widgets ) {
			$role = sanitize_key( (string) $role );
			if ( '' !== $role ) {
				$out[ $role ] = self::reset_base_rule( array( 'allowed_widgets' => (array) $widgets ) )['allowed_widgets'] ?? array();
			}
		}
		return $out;
	}

	private static function merge_allowed_widgets( $existing, $input ): array {
		$existing = self::sanitize_allowed_widgets( $existing );
		$input    = self::sanitize_allowed_widgets( $input );
		$core_ids = array_flip( self::get_core_widget_ids() );
		$out      = $existing;

		foreach ( $input as $role => $widgets ) {
			$preserved = array_filter(
				(array) ( $existing[ $role ] ?? array() ),
				static function ( $widget_id ) use ( $core_ids ) {
					return ! isset( $core_ids[ $widget_id ] );
				}
			);
			$core      = array_filter(
				$widgets,
				static function ( $widget_id ) use ( $core_ids ) {
					return isset( $core_ids[ $widget_id ] );
				}
			);
			$out[ $role ] = array_values( array_unique( array_merge( $preserved, $core ) ) );
		}

		return $out;
	}

	public static function get_core_widget_ids(): array {
		return array(
			'dashboard_activity',
			'dashboard_right_now',
			'dashboard_quick_press',
			'dashboard_primary',
			'dashboard_site_health',
		);
	}
}
