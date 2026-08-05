<?php
/**
 * nnax admin file.
 *
 * @package NnaxAdmin
 */
// phpcs:ignoreFile Squiz.Commenting.FileComment.Missing
// phpcs:disable Squiz.Commenting.FileComment.SpacingAfterComment,Squiz.Commenting.FileComment.Missing
/**
 * Option synchronization store.
 *
 * @package NnaxAdmin
 */
// phpcs:disable Squiz.Commenting,Generic.Commenting.DocComment,WordPress.PHP.YodaConditions,WordPress.DB.DirectDatabaseQuery
namespace NnaxAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
class Store {
	private const CLEANUP_OPTION_KEY = 'nnaxadmin_sensitive_settings_cleanup_v1';

	public function __construct() {
		add_action( 'updated_option', array( $this, 'sync_option' ), 10, 3 );
		add_action( 'admin_init', array( $this, 'bootstrap_sync' ) );
		add_action( 'admin_init', array( $this, 'maybe_cleanup_sensitive_settings' ) );
	}
	private function get_excluded_option_keys() {
		return apply_filters( 'nnaxadmin_excluded_option_keys', array() );
	}
	public function bootstrap_sync() {
		$keys = array( 'nnaxadmin_general_settings', 'nnaxadmin_options', 'nnaxadmin_menu_settings', 'nnaxadmin_update_settings', 'nnaxadmin_toolbar_settings' );
		foreach ( $keys as $k ) {
			$v = get_option( $k, null );
			if ( $v !== null ) {
				$this->write( $k, $v ); }
		}
	}
	public function sync_option( $option, $_old_value, $new_value ) {
		if ( strpos( $option, 'nnaxadmin_' ) === 0 && ! in_array( $option, $this->get_excluded_option_keys(), true ) ) {
			$this->write( $option, $new_value ); }
	}
	private function write( $key, $value ) {
		global $wpdb;
		$table = $wpdb->prefix . 'nnaxadmin_settings';
		$data  = array(
			'option_value' => maybe_serialize( $value ),
			'updated_at'   => current_time( 'mysql' ),
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is built from trusted $wpdb->prefix.
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE option_key=%s", $key ) );
		if ( $exists ) {
			$wpdb->update( $table, $data, array( 'option_key' => $key ) ); } else {
			$wpdb->insert( $table, array_merge( array( 'option_key' => $key ), $data ) ); }
	}
	public function maybe_cleanup_sensitive_settings() {
		if ( ! current_user_can( 'manage_options' ) || get_option( self::CLEANUP_OPTION_KEY ) ) {
			return;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'nnaxadmin_settings';
		$sensitive_keys = apply_filters( 'nnaxadmin_sensitive_option_keys', array() );
		foreach ( $sensitive_keys as $key ) {
			$wpdb->delete( $table, array( 'option_key' => $key ), array( '%s' ) );
		}
		update_option( self::CLEANUP_OPTION_KEY, 1, false );
	}
}
