<?php
/**
 * nnax admin file.
 *
 * @package NnaxAdmin
 */
// phpcs:ignoreFile Squiz.Commenting.FileComment.Missing
// phpcs:ignoreFile WordPress.Files.FileName.InvalidClassFileName
// phpcs:disable Squiz.Commenting.FileComment.SpacingAfterComment,Squiz.Commenting.FileComment.Missing
// phpcs:disable Squiz.Commenting,Generic.Commenting.DocComment,WordPress.PHP.YodaConditions,Universal.Operators.DisallowShortTernary
namespace NnaxAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once NNAXADMIN_PATH . 'includes/class-nnaxadmin-settings-admin-ui-trait.php';

class Settings {

	use Settings_Admin_UI_Trait;

	/** @var string */
	private $menu_slug = 'nnaxadmin-general';

	/** @var Admin_Menu */
	private $admin_menu;

	/** @var Assets */
	private $assets;

	/** @var array */
	private $settings_hooks = array();

	public function __construct( Admin_Menu $admin_menu, Assets $assets ) {
		$this->admin_menu = $admin_menu;
		$this->assets     = $assets;

		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_menu_icon_css' ) );
		add_filter( 'plugin_action_links_' . NNAXADMIN_BASENAME, array( $this, 'add_plugin_action_links' ) );
	}

	public function enqueue_menu_icon_css() {
		$css = '#adminmenu .toplevel_page_nnaxadmin-general .wp-menu-image {'
			. 'display:flex!important;align-items:center!important;justify-content:center!important;}'
			. '#adminmenu .toplevel_page_nnaxadmin-general .wp-menu-image img{'
			. 'width:16px!important;height:16px!important;max-width:16px!important;max-height:16px!important;object-fit:contain;padding:0;}';
		wp_register_style( 'nnaxadmin-menu-icon-size', false );
		wp_enqueue_style( 'nnaxadmin-menu-icon-size' );
		wp_add_inline_style( 'nnaxadmin-menu-icon-size', $css );
	}

	public function add_plugin_action_links( $links ) {
		if ( is_array( $links ) ) {
			$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=nnaxadmin-email' ) ) . '">' . esc_html__( 'Settings', 'nnax-admin' ) . '</a>';
			array_unshift( $links, $settings_link );
		}
		return $links;
	}

	public function add_admin_menu() {
		if ( ! Access::current_user_can_access() ) {
			return;
		}

		$can_edit = Access::current_user_can_edit();
		$can_manage = Access::current_user_can_manage();
		$plugin_label = Helper::get_plugin_label();
		$menu_icon = Helper::get_menu_icon();

		$main_hook = add_menu_page(
			$plugin_label,
			$plugin_label,
			'read',
			$this->menu_slug,
			array( $this, 'render_default_page' ),
			$menu_icon,
			99
		);

		$this->settings_hooks = array_filter( array( $main_hook ) );

		foreach ( $this->get_submenu_pages( $can_edit, $can_manage ) as $page ) {
			$callback = is_callable( $page['callback'] ) ? $page['callback'] : array( $this, $page['callback'] );
			$hook = add_submenu_page(
				$this->menu_slug,
				$page['page_title'],
				$page['menu_title'],
				'read',
				$page['slug'],
				$callback
			);

			if ( $hook ) {
				$this->settings_hooks[] = $hook;
			}
		}

		remove_submenu_page( $this->menu_slug, $this->menu_slug );
	}

	public function enqueue_admin_assets( $hook ) {
		$this->assets->enqueue_settings_assets( $hook, $this->settings_hooks );
	}

	public function render_default_page() {
		foreach ( $this->get_submenu_pages( Access::current_user_can_edit(), Access::current_user_can_manage() ) as $page ) {
			$callback = $page['callback'] ?? '';
			if ( is_string( $callback ) && method_exists( $this, $callback ) ) {
				$this->{$callback}();
				return;
			}
		}

		wp_die( esc_html__( 'No access.', 'nnax-admin' ) );
	}
	public function render_menu_page() {
		$this->require_section_access( 'nnaxadmin-menu', 'view' );
		$this->render_settings_page_template( 'menu-editor' ); }
	public function render_userprofile_page() {
		$this->require_section_access( 'nnaxadmin-userprofile', 'view' );
		$this->render_settings_page_template( 'userprofile' ); }
	public function render_dashboard_page() {
		$this->require_section_access( 'nnaxadmin-dashboard', 'view' );
		$this->render_settings_page_template( 'dashboard-settings' ); }
	public function render_email_page() {
		$this->require_section_access( 'nnaxadmin-email', 'view' );
		$this->render_settings_page_template( 'email-branding' ); }
	private function render_settings_page_template( $template ) {
		if ( ! Access::current_user_can_access() ) {
			wp_die( esc_html__( 'No access.', 'nnax-admin' ) );
		}

		$template_path = NNAXADMIN_PATH . 'templates/admin/' . $template . '.php';
		$template_path = apply_filters( 'nnaxadmin_settings_template_path', $template_path, $template );
		if ( file_exists( $template_path ) ) {
			require $template_path;
		}
	}

	private function require_view_access() {
		if ( ! Access::current_user_can_access() ) {
			wp_die( esc_html__( 'No access.', 'nnax-admin' ) );
		}
	}

	private function require_section_access( $section, $default_level ) {
		if ( ! Access::current_user_can_access_section( $section, $default_level ) ) {
			wp_die( esc_html__( 'No access.', 'nnax-admin' ) );
		}
	}

	private function require_manage_access() {
		if ( ! Access::current_user_can_manage() ) {
			wp_die( esc_html__( 'No access.', 'nnax-admin' ) );
		}
	}

	private function get_submenu_pages( $can_edit, $can_manage ) {
		$pages = array(
			array(
				'slug'       => 'nnaxadmin-menu',
				'page_title' => __( 'Menu Editor', 'nnax-admin' ),
				'menu_title' => __( 'Menu Editor', 'nnax-admin' ),
				'access_level' => 'view',
				'callback'   => 'render_menu_page',
			),
			array(
				'slug'       => 'nnaxadmin-dashboard',
				'page_title' => __( 'Dashboard', 'nnax-admin' ),
				'menu_title' => __( 'Dashboard', 'nnax-admin' ),
				'access_level' => 'view',
				'callback'   => 'render_dashboard_page',
			),
			array(
				'slug'       => 'nnaxadmin-email',
				'page_title' => __( 'Email Branding', 'nnax-admin' ),
				'menu_title' => __( 'Email Branding', 'nnax-admin' ),
				'access_level' => 'view',
				'callback'   => 'render_email_page',
			),
			array(
				'slug'       => 'nnaxadmin-userprofile',
				'page_title' => __( 'User Profile', 'nnax-admin' ),
				'menu_title' => __( 'User Profile', 'nnax-admin' ),
				'access_level' => 'view',
				'callback'   => 'render_userprofile_page',
			),
		);

		return apply_filters(
			'nnaxadmin_settings_pages',
			array_values(
				array_filter(
					$pages,
					function ( $page ) {
						return Access::current_user_can_access_section( $page['slug'] ?? '', $page['access_level'] ?? 'view' );
					}
				)
			),
			$can_edit,
			$can_manage
		);
	}

	public function __call( $name, $args ) {
		if ( 0 === strpos( $name, 'render_' ) && '_page' === substr( $name, -5 ) ) {
			$template = str_replace( array( 'render_', '_page' ), '', $name );
			$premium_template_aliases = array(
				'logo'    => 'logo-colors',
				'toolbar' => 'toolbar-settings',
				'updates' => 'update-settings',
			);
			if ( isset( $premium_template_aliases[ $template ] ) ) {
				$template = $premium_template_aliases[ $template ];
			}
			$premium_templates = array( 'export-import', 'audit', 'general-settings', 'logo-colors', 'update-settings', 'toolbar-settings' );
			if ( 'export' === $template ) {
				$template = 'export-import';
			} elseif ( 'general_settings' === $template ) {
				$template = 'general-settings';
			}

			if ( in_array( $template, $premium_templates, true ) ) {
				$this->render_settings_page_template( $template );
				return;
			}
		}

		trigger_error( 'Call to undefined method ' . __CLASS__ . '::' . $name . '()', E_USER_ERROR );
	}
}
