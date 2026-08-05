<?php
/**
 * nnax admin file.
 *
 * @package NnaxAdmin
 */
// phpcs:ignoreFile Squiz.Commenting.FileComment.Missing
// phpcs:disable Squiz.Commenting.FileComment.SpacingAfterComment,Squiz.Commenting.FileComment.Missing
/**
 * Admin menu editor.
 *
 * @package NnaxAdmin
 */
// phpcs:disable Squiz.Commenting,Generic.Commenting.DocComment
namespace NnaxAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Menu_Editor {
	/**
	 * Snapshot of the admin menu before plugin-level hiding is applied.
	 *
	 * @var array
	 */
	private static $full_menu_snapshot = array();

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'capture_full_menu_snapshot' ), 998 );
		add_action( 'admin_menu', array( $this, 'apply_menu_customizations' ), 999 );
		add_filter( 'admin_body_class', array( $this, 'add_trim_admin_ui_class' ) );
		add_filter( 'custom_menu_order', '__return_true' );
		add_filter( 'menu_order', array( $this, 'filter_menu_order' ) );
		add_action( 'admin_post_nnaxadmin_menu_reset_hidden', array( $this, 'reset_hidden' ) );
		add_action( 'admin_post_nnaxadmin_menu_reset_order', array( $this, 'reset_order' ) );
	}

	public function capture_full_menu_snapshot() {
		global $menu;

		self::$full_menu_snapshot = is_array( $menu ) ? $menu : array();
	}

	public static function get_full_menu_snapshot(): array {
		return self::$full_menu_snapshot;
	}

	public function apply_menu_customizations() {
		$settings = self::get_effective_settings();
		$hidden   = (array) ( $settings['hidden'] ?? array() );

		foreach ( $hidden as $slug ) {
			remove_menu_page( $slug );
		}
	}

	public function add_trim_admin_ui_class( $classes ) {
		$settings = self::get_effective_settings();
		if ( empty( $settings['trim_ui'] ) ) {
			return $classes;
		}

		return trim( $classes . ' nnaxadmin-trim-ui' );
	}

	public function filter_menu_order( $menu_order ) {
		if ( ! is_array( $menu_order ) ) {
			return $menu_order;
		}

		$settings = self::get_effective_settings();
		$ordered  = array();

		foreach ( array_keys( $settings['order'] ) as $slug ) {
			if ( in_array( $slug, $menu_order, true ) ) {
				$ordered[] = $slug;
			}
		}

		foreach ( $menu_order as $slug ) {
			if ( ! in_array( $slug, $ordered, true ) ) {
				$ordered[] = $slug;
			}
		}

		return $ordered;
	}

	public function reset_hidden() {
		if ( ! Access::current_user_can_access_section( 'nnaxadmin-menu', 'edit' ) || ! check_admin_referer( 'nnaxadmin_menu_reset_hidden' ) ) {
			wp_die( esc_html__( 'No access.', 'nnax-admin' ) );
		}

		$settings           = get_option( 'nnaxadmin_menu_settings', array() );
		$settings           = is_array( $settings ) ? $settings : array();
		$subject            = isset( $_GET['rule_subject'] ) ? sanitize_key( wp_unslash( (string) $_GET['rule_subject'] ) ) : 'legacy';
		$key                = isset( $_GET['rule_key'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['rule_key'] ) ) : '';
		if ( in_array( $subject, array( 'role', 'user' ), true ) && '' !== $key ) {
			$rule            = self::get_rule_for_subject( $subject, $key );
			$rule['hidden']  = array();
			self::update_rule_for_subject( $subject, $key, $rule );
		} else {
			$settings['legacy']         = self::sanitize_rule( $settings['legacy'] ?? array(), $settings['legacy'] ?? array() );
			$settings['legacy']['hidden'] = array();
			update_option( 'nnaxadmin_menu_settings', self::sanitize_settings( $settings ) );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=nnaxadmin-menu' ) );
		exit;
	}

	public function reset_order() {
		if ( ! Access::current_user_can_access_section( 'nnaxadmin-menu', 'edit' ) || ! check_admin_referer( 'nnaxadmin_menu_reset_order' ) ) {
			wp_die( esc_html__( 'No access.', 'nnax-admin' ) );
		}

		$settings          = get_option( 'nnaxadmin_menu_settings', array() );
		$settings          = is_array( $settings ) ? $settings : array();
		$subject           = isset( $_GET['rule_subject'] ) ? sanitize_key( wp_unslash( (string) $_GET['rule_subject'] ) ) : 'legacy';
		$key               = isset( $_GET['rule_key'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['rule_key'] ) ) : '';
		if ( in_array( $subject, array( 'role', 'user' ), true ) && '' !== $key ) {
			$rule           = self::get_rule_for_subject( $subject, $key );
			$rule['order']  = array();
			self::update_rule_for_subject( $subject, $key, $rule );
		} else {
			$settings['legacy']        = self::sanitize_rule( $settings['legacy'] ?? array(), $settings['legacy'] ?? array() );
			$settings['legacy']['order'] = array();
			update_option( 'nnaxadmin_menu_settings', self::sanitize_settings( $settings ) );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=nnaxadmin-menu' ) );
		exit;
	}

	public static function sanitize_settings( $input ): array {
		$existing = get_option( 'nnaxadmin_menu_settings', array() );
		$existing = is_array( $existing ) ? $existing : array();
		$input    = is_array( $input ) ? $input : array();
		$out      = $existing;

		$legacy_input = isset( $input['legacy'] ) && is_array( $input['legacy'] ) ? $input['legacy'] : array();
		if ( ! isset( $input['legacy'] ) && ( isset( $input['hidden'] ) || isset( $input['order'] ) || isset( $input['trim_ui'] ) ) ) {
			$legacy_input = array(
				'hidden'  => $input['hidden'] ?? array(),
				'order'   => $input['order'] ?? array(),
				'trim_ui' => $input['trim_ui'] ?? 0,
			);
		}
		$out['schema_version'] = max( 2, (int) ( $input['schema_version'] ?? $existing['schema_version'] ?? 0 ) );
		$out['legacy']         = self::sanitize_rule( $legacy_input ?: ( $existing['legacy'] ?? array() ), $existing['legacy'] ?? array() );
		$out['default']        = self::sanitize_rule( $input['default'] ?? ( $existing['default'] ?? array() ), $existing['default'] ?? array() );
		$out['roles']          = self::sanitize_rule_map( $input['roles'] ?? ( $existing['roles'] ?? array() ), false, $existing['roles'] ?? array() );
		$out['users']          = self::sanitize_rule_map( $input['users'] ?? ( $existing['users'] ?? array() ), true, $existing['users'] ?? array() );

		// Keep the old top-level fields for older consumers. They are never
		// deleted during the first migration.
		if ( array_key_exists( 'hidden', $input ) ) {
			$out['hidden'] = self::sanitize_slugs( $input['hidden'] );
		}
		if ( array_key_exists( 'order', $input ) ) {
			$out['order'] = self::sanitize_order( $input['order'] );
		}
		if ( array_key_exists( 'trim_ui', $input ) ) {
			$out['trim_ui'] = ! empty( $input['trim_ui'] ) ? 1 : 0;
		}

		return $out;
	}

	public static function get_effective_settings( int $user_id = 0 ): array {
		$settings = get_option( 'nnaxadmin_menu_settings', array() );
		$settings = is_array( $settings ) ? $settings : array();
		$legacy   = $settings['legacy'] ?? array();
		if ( empty( $legacy ) && ( isset( $settings['hidden'] ) || isset( $settings['order'] ) || isset( $settings['trim_ui'] ) ) ) {
			$legacy = array(
				'hidden'  => $settings['hidden'] ?? array(),
				'order'   => $settings['order'] ?? array(),
				'trim_ui' => $settings['trim_ui'] ?? 0,
			);
		}
		$settings['legacy'] = self::sanitize_rule( $legacy );
		return Rule_Resolver::resolve( 'menu', $settings, $user_id );
	}

	public static function get_rule_for_subject( string $subject, string $key ): array {
		$settings = get_option( 'nnaxadmin_menu_settings', array() );
		$settings = is_array( $settings ) ? $settings : array();
		$subject  = sanitize_key( $subject );
		$key      = 'user' === $subject ? (string) absint( $key ) : sanitize_key( $key );
		$map      = 'user' === $subject ? ( $settings['users'] ?? array() ) : ( $settings['roles'] ?? array() );
		if ( isset( $map[ $key ] ) && is_array( $map[ $key ] ) ) {
			return self::sanitize_rule( $map[ $key ] );
		}
		return self::get_effective_settings();
	}

	public static function update_rule_for_subject( string $subject, string $key, array $rule ): void {
		$settings = get_option( 'nnaxadmin_menu_settings', array() );
		$settings = is_array( $settings ) ? $settings : array();
		$subject  = sanitize_key( $subject );
		$key      = 'user' === $subject ? (string) absint( $key ) : sanitize_key( $key );
		if ( '' === $key || ( 'user' === $subject && '0' === $key ) ) {
			return;
		}
		$map           = 'user' === $subject ? ( $settings['users'] ?? array() ) : ( $settings['roles'] ?? array() );
		$map           = is_array( $map ) ? $map : array();
		$map[ $key ]   = self::sanitize_rule( $rule, $map[ $key ] ?? array() );
		$settings[ 'user' === $subject ? 'users' : 'roles' ] = $map;
		update_option( 'nnaxadmin_menu_settings', self::sanitize_settings( $settings ) );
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
		if ( array_key_exists( 'hidden', $rule ) ) {
			$out['hidden'] = self::sanitize_slugs( $rule['hidden'] );
		}
		if ( array_key_exists( 'order', $rule ) ) {
			$out['order'] = self::sanitize_order( $rule['order'] );
		}
		if ( array_key_exists( 'trim_ui', $rule ) ) {
			$out['trim_ui'] = ! empty( $rule['trim_ui'] ) ? 1 : 0;
		}
		return $out;
	}

	private static function sanitize_slugs( $values ): array {
		$out = array();
		foreach ( (array) $values as $slug ) {
			$slug = sanitize_text_field( (string) $slug );
			if ( '' !== $slug ) {
				$out[] = $slug;
			}
		}
		return array_values( array_unique( $out ) );
	}

	private static function sanitize_order( $values ): array {
		$order = array();
		foreach ( (array) $values as $key => $value ) {
			if ( is_int( $key ) || ctype_digit( (string) $key ) ) {
				$slug     = sanitize_text_field( (string) $value );
				$position = count( $order ) + 1;
			} else {
				// Menu slugs may contain query arguments, for example ?post_type=book.
				$slug     = sanitize_text_field( (string) $key );
				$position = absint( $value );
			}

			if ( '' !== $slug && $position > 0 ) {
				$order[ $slug ] = $position;
			}
		}

		asort( $order, SORT_NUMERIC );
		$normalized_order = array();
		$position         = 1;
		foreach ( array_keys( $order ) as $slug ) {
			$normalized_order[ $slug ] = $position;
			++$position;
		}

		return $normalized_order;
	}
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'nnaxadmin_menu',
			'nnaxadmin_menu_settings',
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => array( Menu_Editor::class, 'sanitize_settings' ),
			)
		);
	}
);
