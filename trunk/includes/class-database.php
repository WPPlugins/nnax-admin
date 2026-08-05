<?php
/**
 * nnax admin file.
 *
 * @package NnaxAdmin
 */
// phpcs:ignoreFile Squiz.Commenting.FileComment.Missing
// phpcs:disable Squiz.Commenting.FileComment.SpacingAfterComment,Squiz.Commenting.FileComment.Missing
/**
 * Database install and uninstall routines.
 *
 * @package NnaxAdmin
 */
// phpcs:disable Squiz.Commenting,Generic.Commenting.DocComment,WordPress.DB.DirectDatabaseQuery
namespace NnaxAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

class Database {
	public static function install() {
		global $wpdb;
		$charset = $wpdb->get_charset_collate();

		$table_links = $wpdb->prefix . 'nnaxadmin_links';
		$sql1        = "CREATE TABLE $table_links (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            label VARCHAR(190) NOT NULL,
            url TEXT NOT NULL,
            target VARCHAR(20) NOT NULL DEFAULT '_self',
            position INT NOT NULL DEFAULT 10,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset;";
		$table_settings = $wpdb->prefix . 'nnaxadmin_settings';
		$sql3           = "CREATE TABLE $table_settings (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            option_key VARCHAR(190) NOT NULL,
            option_value LONGTEXT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY option_key (option_key)
        ) $charset;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql1 );
		dbDelta( $sql3 );

		// Defaults for fresh install (no dummy content)
		add_option(
			'nnaxadmin_options',
			array(
				'primary'              => '',
				'accent'               => '',
				'font_stack'           => '-apple-system, Segoe UI, Roboto, Arial, sans-serif',
				'sidebar_logo'         => '',
				'sidebar_bg'           => '#1d2327',
				'sidebar_color'        => '#c3c4c7',
				'sidebar_active_bg'    => '#2271b1',
				'sidebar_active_color' => '#ffffff',
				'icon_color'           => '#c3c4c7',
				'icon_color_active'    => '#ffffff',
				'admin_color_schemes'  => array(
					'default' => 'fresh',
					'rename'  => array(),
					'hidden'  => array(),
					'deleted' => array(),
					'custom'  => array(),
					'purged'  => array(),
				),
			)
		);
		add_option(
			'nnaxadmin_menu_settings',
			array(
				'hidden'  => array(),
				'order'   => array(),
				'trim_ui' => 0,
			)
		);
		add_option(
			'nnaxadmin_update_settings',
			array(
				'hide_core'      => 0,
				'hide_themes'    => 0,
				'hide_plugins'   => 0,
				'hide_trans'     => 0,
				'plugins_hidden' => array(),
				'themes_hidden'  => array(),
			)
		);
		add_option(
			'nnaxadmin_toolbar_settings',
			array(
				'remove_wp_logo' => 0,
				'footer_text'    => '',
				'custom_links'   => array(),
			)
		);
	}
	public static function deactivate() {}
	public static function uninstall() {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			return;
		}

		if ( function_exists( 'is_multisite' ) && is_multisite() && function_exists( 'get_sites' ) ) {
			$site_ids = get_sites( array( 'fields' => 'ids' ) );
			foreach ( $site_ids as $site_id ) {
				if ( function_exists( 'switch_to_blog' ) ) {
					switch_to_blog( (int) $site_id );
				}

				self::uninstall_single_site();

				if ( function_exists( 'restore_current_blog' ) ) {
					restore_current_blog();
				}
			}

			self::delete_network_options();
			return;
		}

		self::uninstall_single_site();
	}

	private static function uninstall_single_site() {
		global $wpdb;

		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}nnaxadmin_links" );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}nnaxadmin_settings" );

		delete_transient( 'nnaxadmin_plugins_list_v1' );
		delete_transient( 'nnaxadmin_themes_list_v1' );

		// Remove all plugin options for this site.
		$like = $wpdb->esc_like( 'nnaxadmin_' ) . '%';
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				$like
			)
		);

		$transient_like = $wpdb->esc_like( '_transient_nnaxadmin_' ) . '%';
		$timeout_like   = $wpdb->esc_like( '_transient_timeout_nnaxadmin_' ) . '%';
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$transient_like,
				$timeout_like
			)
		);
	}

	private static function delete_network_options() {
		global $wpdb;

		if ( empty( $wpdb->sitemeta ) ) {
			return;
		}

		$like = $wpdb->esc_like( 'nnaxadmin_' ) . '%';
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s",
				$like
			)
		);
	}
}
