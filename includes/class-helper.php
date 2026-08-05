<?php
/**
 * nnax admin file.
 *
 * @package NnaxAdmin
 */
// phpcs:ignoreFile Squiz.Commenting.FileComment.Missing
// phpcs:disable Squiz.Commenting.FileComment.SpacingAfterComment,Squiz.Commenting.FileComment.Missing
/**
 * Helper utility methods.
 *
 * @package NnaxAdmin
 */
// phpcs:disable Squiz.Commenting,Generic.Commenting.DocComment,Generic.CodeAnalysis.UnusedFunctionParameter

namespace NnaxAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Helper {


	/**
	 * Get the plugin label used in the plugin UI.
	 *
	 * @return string
	 */
	public static function get_plugin_label(): string {
		$label = apply_filters( 'nnaxadmin_ui_plugin_label', __( 'nnax Admin', 'nnax-admin' ) );
		$label = is_string( $label ) ? trim( $label ) : '';

		return '' !== $label ? $label : __( 'nnax Admin', 'nnax-admin' );
	}

	/**
	 * Get the header logo asset URL.
	 *
	 * @return string
	 */
	public static function get_header_logo_url(): string {
		$url = apply_filters( 'nnaxadmin_ui_header_logo_url', NNAXADMIN_URL . 'assets/img/nnax-headericon.png' );

		return is_string( $url ) ? $url : '';
	}

	/**
	 * Whether the plugin UI header logo should be displayed.
	 *
	 * @return bool
	 */
	public static function should_show_header_logo(): bool {
		return (bool) apply_filters( 'nnaxadmin_ui_show_header_logo', true );
	}

	/**
	 * Get the menu icon used for the plugin admin menu entry.
	 *
	 * @return string
	 */
	public static function get_menu_icon(): string {
		$icon = apply_filters( 'nnaxadmin_ui_menu_icon', NNAXADMIN_URL . 'assets/img/nnax-admin-logo.png' );

		return is_string( $icon ) && '' !== trim( $icon ) ? trim( $icon ) : 'dashicons-admin-generic';
	}

	/**
	 * Filter plugin UI copy for optional neutralization.
	 *
	 * @param string $text UI text fragment.
	 * @return string
	 */
	public static function filter_ui_text( string $text ): string {
		$text = apply_filters( 'nnaxadmin_ui_text', $text );

		return is_string( $text ) ? $text : '';
	}

	/**
	 * Cached plugin list for update settings UI.
	 */
	public static function get_cached_plugins(): array {
		$cache_key = 'nnaxadmin_plugins_list_v1';
		$plugins   = get_transient( $cache_key );
		if ( is_array( $plugins ) ) {
			return $plugins;
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugins = get_plugins();
		set_transient( $cache_key, $plugins, 5 * MINUTE_IN_SECONDS );

		return is_array( $plugins ) ? $plugins : array();
	}

	/**
	 * Cached theme list for update settings UI.
	 */
	public static function get_cached_themes(): array {
		$cache_key = 'nnaxadmin_themes_list_v1';
		$themes    = get_transient( $cache_key );
		if ( is_array( $themes ) ) {
			return $themes;
		}

		$themes = wp_get_themes();
		set_transient( $cache_key, $themes, 5 * MINUTE_IN_SECONDS );

		return is_array( $themes ) ? $themes : array();
	}

	/**
	 * Invalidate cached plugin/theme lists after updates or activation changes.
	 */
	public static function invalidate_update_list_cache( ...$unused ): void {
		delete_transient( 'nnaxadmin_plugins_list_v1' );
		delete_transient( 'nnaxadmin_themes_list_v1' );
	}

	/**
	 * Sanitize dashboard settings.
	 *
	 * @param mixed $input Raw settings input.
	 * @return array
	 */
	public static function sanitize_dashboard_settings( $input ): array {
		if ( ! is_array( $input ) ) {
			return array();
		}

		$sanitized = array();

		// Sanitize allowed_widgets: array of roles -> array of widget IDs
		$sanitized['allowed_widgets'] = array();
		if ( isset( $input['allowed_widgets'] ) && is_array( $input['allowed_widgets'] ) ) {
			foreach ( $input['allowed_widgets'] as $role => $widgets ) {
				if ( is_array( $widgets ) ) {
					$sanitized['allowed_widgets'][ sanitize_key( $role ) ] = array_map( 'sanitize_key', $widgets );
				}
			}
		}

		// Sanitize custom_widget_ids and merge them into allowed_widgets
		if ( isset( $input['custom_widget_ids'] ) && is_array( $input['custom_widget_ids'] ) ) {
			foreach ( $input['custom_widget_ids'] as $role => $custom_ids ) {
				$role_key = sanitize_key( $role );
				$custom_ids_str = is_string( $custom_ids ) ? trim( $custom_ids ) : '';
				if ( '' !== $custom_ids_str ) {
					$exploded = array_filter( array_map( 'trim', explode( ',', $custom_ids_str ) ) );
					$sanitized_custom = array_map( 'sanitize_key', $exploded );

					if ( ! isset( $sanitized['allowed_widgets'][ $role_key ] ) ) {
						$sanitized['allowed_widgets'][ $role_key ] = array();
					}
					$sanitized['allowed_widgets'][ $role_key ] = array_unique( array_merge( $sanitized['allowed_widgets'][ $role_key ], $sanitized_custom ) );
				}
			}
		}

		// Sanitize redirect_urls
		$sanitized['redirect_urls'] = array();
		if ( isset( $input['redirect_urls'] ) && is_array( $input['redirect_urls'] ) ) {
			foreach ( $input['redirect_urls'] as $role => $url ) {
				$url_str = is_string( $url ) ? trim( $url ) : '';
				if ( '' !== $url_str ) {
					$sanitized['redirect_urls'][ sanitize_key( $role ) ] = esc_url_raw( $url_str );
				}
			}
		}

		return $sanitized;
	}
}
