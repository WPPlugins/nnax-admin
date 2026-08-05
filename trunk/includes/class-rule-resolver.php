<?php
/**
 * Shared rule resolution for role- and user-scoped admin settings.
 *
 * @package NnaxAdmin
 */

namespace NnaxAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves one deterministic rule for a user.
 */
class Rule_Resolver {

	/**
	 * Resolve a rule using user, role, legacy and default precedence.
	 *
	 * A user's roles are intentionally not merged. The first matching role in
	 * WordPress' stored role order wins, which keeps resolution deterministic
	 * without adding a priority-management UI.
	 *
	 * @param string $component Component identifier.
	 * @param array  $settings  Component settings.
	 * @param int    $user_id   User ID. Defaults to the current user.
	 * @return array
	 */
	public static function resolve( string $component, array $settings, int $user_id = 0 ): array {
		return self::normalize_rule( $component, self::resolve_raw( $settings, $user_id ) );
	}

	/**
	 * Resolve the raw rule selected by the shared precedence algorithm.
	 *
	 * Extensions use this method to read edition-specific fields while keeping
	 * the same user, role, legacy and default precedence as the base editor.
	 *
	 * @param array $settings Component settings.
	 * @param int   $user_id  User ID. Defaults to the current user.
	 * @return array
	 */
	public static function resolve_raw( array $settings, int $user_id = 0 ): array {
		$context = self::resolve_context( $settings, $user_id );
		return $context['rule'];
	}

	/**
	 * Resolve a raw rule and identify its precedence branch.
	 *
	 * @param array $settings Component settings.
	 * @param int   $user_id  User ID. Defaults to the current user.
	 * @return array{source:string,key:string,rule:array}
	 */
	public static function resolve_context( array $settings, int $user_id = 0 ): array {
		$user_id = $user_id > 0 ? $user_id : get_current_user_id();
		$user    = $user_id > 0 ? get_userdata( $user_id ) : false;

		if ( $user instanceof \WP_User ) {
			$user_rules = is_array( $settings['users'] ?? null ) ? $settings['users'] : array();
			$user_key   = (string) $user->ID;
			if ( isset( $user_rules[ $user_key ] ) && is_array( $user_rules[ $user_key ] ) ) {
				return array( 'source' => 'user', 'key' => $user_key, 'rule' => $user_rules[ $user_key ] );
			}

			$role_rules = is_array( $settings['roles'] ?? null ) ? $settings['roles'] : array();
			foreach ( (array) $user->roles as $role ) {
				$role = sanitize_key( (string) $role );
				if ( '' !== $role && isset( $role_rules[ $role ] ) && is_array( $role_rules[ $role ] ) ) {
					return array( 'source' => 'role', 'key' => $role, 'rule' => $role_rules[ $role ] );
				}
			}
		}

		$legacy = is_array( $settings['legacy'] ?? null ) ? $settings['legacy'] : array();
		if ( ! empty( $legacy ) ) {
			return array( 'source' => 'legacy', 'key' => 'legacy', 'rule' => $legacy );
		}

		$default = is_array( $settings['default'] ?? null ) ? $settings['default'] : array();
		return array( 'source' => 'default', 'key' => 'default', 'rule' => $default );
	}

	/**
	 * Normalize a rule without changing component-specific unknown fields.
	 *
	 * @param string $component Component identifier.
	 * @param array  $rule      Candidate rule.
	 * @return array
	 */
	private static function normalize_rule( string $component, array $rule ): array {
		if ( 'menu' === $component ) {
			return array(
				'hidden'   => array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $rule['hidden'] ?? array() ) ) ) ),
				'order'    => is_array( $rule['order'] ?? null ) ? $rule['order'] : array(),
				'trim_ui'  => ! empty( $rule['trim_ui'] ) ? 1 : 0,
			);
		}

		if ( 'dashboard' === $component ) {
			return array(
				'allowed_widgets' => is_array( $rule['allowed_widgets'] ?? null ) ? array_values( $rule['allowed_widgets'] ) : array(),
			);
		}

		return $rule;
	}
}
