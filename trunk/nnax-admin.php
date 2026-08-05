<?php
/**
 * Plugin Name: nnax Admin
 * Plugin URI:  https://www.expertonaut.de/produkt/nnax-admin/
 * Description: WordPress admin menu, dashboard, profile, and email branding controls with premium extension hooks.
 * Version:     1.0.0
 * Author:      S. Heinrich - nnax IT-Lösungen
 * Author URI:  https://www.nnax.de
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Text Domain: nnax-admin
 * Domain Path: /languages
 *
 * @package NnaxAdmin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin bootstrap class.
 */
final class NNAXADMIN_Plugin {

	/** @var NNAXADMIN_Plugin|null */
	private static $instance = null;

	/** @var string */
	private $version = '1.0.0';

	/** @var string */
	private $plugin_dir;

	/** @var string */
	private $plugin_url;

	/**
	 * Returns singleton instance.
	 *
	 * @return NNAXADMIN_Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->plugin_dir = plugin_dir_path( __FILE__ );
		$this->plugin_url = plugin_dir_url( __FILE__ );

		$this->define_constants();
		$this->includes();
		$this->init_components();
	}

	/**
	 * Defines plugin constants.
	 *
	 * @return void
	 */
	private function define_constants() {
		if ( ! defined( 'NNAXADMIN_VERSION' ) ) {
			define( 'NNAXADMIN_VERSION', $this->version );
		}
		if ( ! defined( 'NNAXADMIN_PATH' ) ) {
			define( 'NNAXADMIN_PATH', $this->plugin_dir );
		}
		if ( ! defined( 'NNAXADMIN_URL' ) ) {
			define( 'NNAXADMIN_URL', $this->plugin_url );
		}
		if ( ! defined( 'NNAXADMIN_BASENAME' ) ) {
			define( 'NNAXADMIN_BASENAME', plugin_basename( __FILE__ ) );
		}
		if ( ! defined( 'NNAXADMIN_COMPATIBILITY_VERSION' ) ) {
			define( 'NNAXADMIN_COMPATIBILITY_VERSION', 2 );
		}
		if ( ! defined( 'NNAXADMIN_OPTIONS_SCHEMA_VERSION' ) ) {
			define( 'NNAXADMIN_OPTIONS_SCHEMA_VERSION', 2 );
		}
	}

	/**
	 * Loads required PHP files.
	 *
	 * @return void
	 */
	private function includes() {
		$this->load_file( 'includes/class-translations.php' );
		$this->load_file( 'includes/readonly-banner.php', false );
		$this->load_file( 'includes/class-database.php' );
		$this->load_file( 'includes/class-store.php' );
		$this->load_file( 'includes/class-helper.php' );
		$this->load_file( 'includes/class-access.php' );
		$this->load_file( 'includes/class-rule-resolver.php' );
		$this->load_file( 'includes/class-admin-menu.php' );
		$this->load_file( 'includes/class-nnaxadmin-assets.php' );
		$this->load_file( 'includes/class-nnaxadmin-settings.php' );
		$this->load_file( 'includes/class-menu-editor.php' );
		$this->load_file( 'includes/class-dashboard-editor.php' );
		$this->load_file( 'includes/class-email-branding.php' );
		$this->load_file( 'includes/class-woocommerce-email-branding.php' );
		$this->load_file( 'includes/class-my-profile.php' );

		if ( ! function_exists( 'nnaxadmin_render_readonly_banner' ) ) {
			function nnaxadmin_render_readonly_banner() {
				return;
			}
		}
	}

	/**
	 * Loads a plugin PHP file from the includes tree.
	 *
	 * @param string $relative_path Relative file path from plugin root.
	 * @param bool   $required      Whether the file is required for plugin bootstrap.
	 * @return void
	 */
	private function load_file( $relative_path, $required = true ) {
		$path = NNAXADMIN_PATH . ltrim( (string) $relative_path, '/' );
		if ( file_exists( $path ) ) {
			require_once $path;
			return;
		}

		if ( $required ) {
			wp_die(
				esc_html(
					sprintf(
						/* translators: %s: relative plugin file path. */
						__( 'Required plugin file is missing: %s', 'nnax-admin' ),
						$relative_path
					)
				)
			);
		}

	}

	/**
	 * Initializes plugin components.
	 *
	 * @return void
	 */
	private function init_components() {
		NnaxAdmin\Translations::init();
		new NnaxAdmin\Access();
		$assets     = new NnaxAdmin\Assets( $this->version );
		$admin_menu = new NnaxAdmin\Admin_Menu();
		new NnaxAdmin\Settings( $admin_menu, $assets );

		new NnaxAdmin\Menu_Editor();
		new NnaxAdmin\Dashboard_Editor();
		new NnaxAdmin\Email_Branding();
		if ( class_exists( 'WooCommerce' ) ) {
			new NnaxAdmin\WooCommerce_Email_Branding();
		}
		new NnaxAdmin\Store();
		new NnaxAdmin\My_Profile_Page();

		// Invalidate cached plugin/theme lists when update-relevant state changes.
		add_action( 'upgrader_process_complete', array( 'NnaxAdmin\\Helper', 'invalidate_update_list_cache' ) );
		add_action( 'switch_theme', array( 'NnaxAdmin\\Helper', 'invalidate_update_list_cache' ) );
		add_action( 'activated_plugin', array( 'NnaxAdmin\\Helper', 'invalidate_update_list_cache' ) );
		add_action( 'deactivated_plugin', array( 'NnaxAdmin\\Helper', 'invalidate_update_list_cache' ) );
	}

	/**
	 * Activation callback.
	 *
	 * @return void
	 */
	public static function activate() {
		NnaxAdmin\Database::install();
	}

	/**
	 * Deactivation callback.
	 *
	 * @return void
	 */
	public static function deactivate() {
		NnaxAdmin\Database::deactivate();
	}
}

if ( ! class_exists( 'Nnax_Admin_Plugin', false ) ) {
	class_alias( 'NNAXADMIN_Plugin', 'Nnax_Admin_Plugin' );
}

if ( ! class_exists( 'NNAX_Admin_Plugin', false ) ) {
	class_alias( 'NNAXADMIN_Plugin', 'NNAX_Admin_Plugin' );
}

register_activation_hook( __FILE__, array( 'NNAXADMIN_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'NNAXADMIN_Plugin', 'deactivate' ) );
register_uninstall_hook( __FILE__, array( 'NnaxAdmin\\Database', 'uninstall' ) );

NNAXADMIN_Plugin::get_instance();
