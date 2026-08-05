<?php
/**
 * Access and capability handling.
 *
 * @package NnaxAdmin
 */

namespace NnaxAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Access {

	const VIEW_CAPABILITY   = 'nnaxadmin_view';
	const EDIT_CAPABILITY   = 'nnaxadmin_edit';
	const MANAGE_CAPABILITY = 'nnaxadmin_manage';

	public function __construct() {
		add_filter( 'map_meta_cap', array( $this, 'map_plugin_capability' ), 10, 4 );
	}

	public static function current_user_can_access() {
		return current_user_can( self::VIEW_CAPABILITY );
	}

	public static function current_user_can_manage() {
		return current_user_can( self::MANAGE_CAPABILITY );
	}

	public static function current_user_can_edit() {
		return current_user_can( self::EDIT_CAPABILITY );
	}

	public function map_plugin_capability( $caps, $cap, $user_id, $args ) {
		if ( ! in_array( $cap, array( self::VIEW_CAPABILITY, self::EDIT_CAPABILITY, self::MANAGE_CAPABILITY ), true ) ) {
			return $caps;
		}

		// By default, only users with 'manage_options' have access to view, edit, or manage settings.
		// Add-ons can hook into this filter to implement custom capability mappings or role-based access.
		$required_cap = apply_filters( 'nnaxadmin_map_capability', 'manage_options', $cap, $user_id, $args );

		return array( $required_cap );
	}

	public static function current_user_can_access_section( $section, $default_required_level = 'view' ) {
		// By default, any user with view capability has access to the sections.
		// Add-ons can filter this check to restrict section access by role.
		$has_access = current_user_can( self::VIEW_CAPABILITY );

		return apply_filters( 'nnaxadmin_user_can_access_section', $has_access, $section, $default_required_level, get_current_user_id() );
	}
}
