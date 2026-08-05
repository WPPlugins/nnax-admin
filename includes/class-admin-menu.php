<?php
/**
 * nnax admin file.
 *
 * @package NnaxAdmin
 */
// phpcs:ignoreFile Squiz.Commenting.FileComment.Missing
// phpcs:disable Squiz.Commenting.FileComment.SpacingAfterComment,Squiz.Commenting.FileComment.Missing
// phpcs:disable Squiz.Commenting,Generic.Commenting.DocComment,WordPress.PHP.YodaConditions,Universal.Operators.DisallowShortTernary
namespace NnaxAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

class Admin_Menu {
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );

		// Handlers
		add_action( 'admin_post_nnaxadmin_save_menu', array( $this, 'handle_save_menu' ) );
		add_action( 'admin_post_nnaxadmin_reset_all', array( $this, 'handle_reset_all' ) );
		add_action( 'admin_post_nnaxadmin_reset_userprofile', array( $this, 'handle_reset_userprofile' ) );
	}
	public function register_settings() {
		register_setting( 'nnaxadmin_userprofile', 'nnaxadmin_userprofile_settings', array( 'sanitize_callback' => array( $this, 'sanitize_userprofile' ) ) );
	}

	public function maybe_show_notices() {
		if ( ! Access::current_user_can_access() ) {
			return;
		}

		$settings_updated = isset( $_GET['settings-updated'] ) && 'true' === sanitize_text_field( wp_unslash( (string) $_GET['settings-updated'] ) );

		$nnaxadmin_import = isset( $_GET['nnaxadmin_import'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['nnaxadmin_import'] ) ) : '';
		$ok_param         = isset( $_GET['ok'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['ok'] ) ) : '';
		$nnaxadmin_msg    = isset( $_GET['nnaxadmin_msg'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['nnaxadmin_msg'] ) ) : '';
		$msg_type_param   = isset( $_GET['nnaxadmin_msg_type'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['nnaxadmin_msg_type'] ) ) : '';
		$nnaxadmin_error  = isset( $_GET['nnaxadmin_error'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['nnaxadmin_error'] ) ) : '';

		if ( ! empty( $nnaxadmin_import ) ) {
			$ok = (int) ( $ok_param ?: 0 );
			if ( $ok > 0 ) {
				/* translators: %d: number of imported items. */
				$msg = sprintf( __( 'Import successful - %d items were applied.', 'nnax-admin' ), $ok );
			} else {
				$msg = __( 'Import completed.', 'nnax-admin' );
			}
			$type  = $ok > 0 ? 'success' : 'info';
			$title = $type === 'success' ? __( 'Success', 'nnax-admin' ) : __( 'Notice', 'nnax-admin' );
			echo '<div class="nnax-grid nnax-grid-1"><div class="nnax-card nnax-feedback nnax-feedback--' . esc_attr( $type ) . '"><strong>' . esc_html( $title ) . '</strong><p class="nnax-card__muted">' . esc_html( $msg ) . '</p></div></div>';
		}
		if ( ! $settings_updated && ! empty( $nnaxadmin_msg ) ) {
			$type = sanitize_key( (string) ( $msg_type_param ?? 'success' ) );
			if ( ! in_array( $type, array( 'success', 'warning', 'error', 'info' ), true ) ) {
				$type = 'info';
			}
			$titles = array(
				'success' => __( 'Success', 'nnax-admin' ),
				'warning' => __( 'Warning', 'nnax-admin' ),
				'error'   => __( 'Error', 'nnax-admin' ),
				'info'    => __( 'Notice', 'nnax-admin' ),
			);
			echo '<div class="nnax-grid nnax-grid-1"><div class="nnax-card nnax-feedback nnax-feedback--' . esc_attr( $type ) . '"><strong>' . esc_html( $titles[ $type ] ) . '</strong><p class="nnax-card__muted">' . esc_html( sanitize_text_field( wp_unslash( (string) $nnaxadmin_msg ) ) ) . '</p></div></div>';
		}
		if ( ! empty( $nnaxadmin_error ) ) {
			echo '<div class="nnax-grid nnax-grid-1"><div class="nnax-card nnax-feedback nnax-feedback--error"><strong>' . esc_html__( 'Error', 'nnax-admin' ) . '</strong><p class="nnax-card__muted">' . esc_html( sanitize_text_field( wp_unslash( (string) $nnaxadmin_error ) ) ) . '</p></div></div>';
		}
	}

	public function sanitize_userprofile( $input ) {
		$input = is_array( $input ) ? $input : array();
		// This form submits the complete profile configuration. Unchecked
		// checkboxes are omitted by the browser and must therefore clear the
		// stored values instead of preserving the previous option value.
		$out           = array();
		$out['enabled'] = ! empty( $input['enabled'] ) ? 1 : 0;
		$out['roles']   = array_values( array_filter( array_map( 'sanitize_key', (array) ( $input['roles'] ?? array() ) ) ) );
		if ( array_key_exists( 'slug', $input ) ) {
			$out['slug'] = sanitize_title( $input['slug'] );
		} else {
			$out['slug'] = 'nnax-my-profile';
		}
		return $out;
	}

	// Pages
	public function menu_page() {
		include NNAXADMIN_PATH . 'templates/admin/menu-editor.php'; }
	public function userprofile_page() {
		include NNAXADMIN_PATH . 'templates/admin/userprofile.php'; }



	// Actions
	public function handle_save_menu() {
		if ( ! Access::current_user_can_access_section( 'nnaxadmin-menu', 'edit' ) || ! check_admin_referer( 'nnaxadmin_save_menu' ) ) {
			wp_die( esc_html__( 'No access.', 'nnax-admin' ) );
		}
		$input  = isset( $_POST['nnaxadmin_menu_settings'] ) ? wp_unslash( $_POST['nnaxadmin_menu_settings'] ) : array();
		$input  = is_array( $input ) ? $input : array();

		$order_json = isset( $input['order_json'] ) ? (string) $input['order_json'] : '';
		$order      = json_decode( $order_json, true );
		if ( is_array( $order ) ) {
			$input['order'] = $order;
		}

		$subject = isset( $input['rule_subject'] ) ? sanitize_key( (string) $input['rule_subject'] ) : 'legacy';
		$key     = isset( $input['rule_key'] ) ? sanitize_text_field( (string) $input['rule_key'] ) : '';
		$rule    = array(
			'hidden'  => $input['hidden'] ?? array(),
			'order'   => $input['order'] ?? array(),
			'trim_ui' => $input['trim_ui'] ?? 0,
		);
		if ( in_array( $subject, array( 'role', 'user' ), true ) && '' !== $key ) {
			Menu_Editor::update_rule_for_subject( $subject, $key, $rule );
		} else {
			$settings         = get_option( 'nnaxadmin_menu_settings', array() );
			$settings         = is_array( $settings ) ? $settings : array();
			$settings['legacy'] = $rule;
			update_option( 'nnaxadmin_menu_settings', Menu_Editor::sanitize_settings( $settings ) );
		}
		wp_safe_redirect(
			add_query_arg(
				array(
					'nnaxadmin_msg'      => rawurlencode( __( 'Saved.', 'nnax-admin' ) ),
					'nnaxadmin_msg_type' => 'success',
				),
				admin_url( 'admin.php?page=nnaxadmin-menu' )
			)
		);
		exit;
	}

	public function handle_reset_all() {
		if ( ! Access::current_user_can_manage() || ! check_admin_referer( 'nnaxadmin_reset_all' ) ) {
			wp_die( esc_html__( 'No access.', 'nnax-admin' ) );
		}
		$options_to_delete = apply_filters(
			'nnaxadmin_reset_option_keys',
			array(
				'nnaxadmin_menu_settings',
				'nnaxadmin_dashboard_settings',
				'nnaxadmin_userprofile_settings',
				'nnaxadmin_email_settings',
				'nnaxadmin_email_template',
			)
		);
		foreach ( $options_to_delete as $opt ) {
			delete_option( $opt );
		}
		\NnaxAdmin\Database::install();

		wp_safe_redirect(
			add_query_arg(
				array(
					'nnaxadmin_msg'      => rawurlencode( __( 'Reset complete.', 'nnax-admin' ) ),
					'nnaxadmin_msg_type' => 'success',
				),
				admin_url( 'admin.php?page=nnaxadmin-email' )
			)
		);
		exit;
	}

	public function handle_reset_userprofile() {
		if ( ! Access::current_user_can_manage() || ! check_admin_referer( 'nnaxadmin_reset_userprofile' ) ) {
			wp_die( esc_html__( 'No access.', 'nnax-admin' ) );
		}

		update_option(
			'nnaxadmin_userprofile_settings',
			array(
				'enabled' => 0,
				'roles'   => array(),
				'slug'    => 'nnax-my-profile',
			)
		);
		wp_safe_redirect(
			add_query_arg(
				array(
					'nnaxadmin_msg'      => rawurlencode( __( 'Reset complete.', 'nnax-admin' ) ),
					'nnaxadmin_msg_type' => 'success',
				),
				admin_url( 'admin.php?page=nnaxadmin-userprofile' )
			)
		);
		exit;
	}
}
