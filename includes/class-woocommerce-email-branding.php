<?php
/**
 * WooCommerce email branding module.
 *
 * @package NnaxAdminPremium
 */

namespace NnaxAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WooCommerce_Email_Branding {
	public function __construct() {
		add_filter( 'woocommerce_mail_content', array( $this, 'wrap_woocommerce_email' ), 100 );
	}

	/**
	 * Wrap WooCommerce email content with the configured NNAX email template.
	 *
	 * @param string $content Email body content.
	 * @return string
	 */
	public function wrap_woocommerce_email( $content ) {
		$stored          = get_option( 'nnaxadmin_email_template', array() );
		$template        = ! empty( $stored['template'] ) ? Email_Branding::sanitize_template_html( (string) $stored['template'] ) : '';
		$logo_url        = ! empty( $stored['logo_url'] ) ? Email_Branding::sanitize_logo_url( (string) $stored['logo_url'] ) : '';
		$logo_width      = Email_Branding::sanitize_logo_width( $stored['logo_width'] ?? 180 );
		$logo_width_unit = Email_Branding::sanitize_logo_width_unit( isset( $stored['logo_width_unit'] ) ? (string) $stored['logo_width_unit'] : 'px' );
		$enabled         = isset( $stored['enabled'] ) ? (string) $stored['enabled'] : '1';

		if ( '1' !== $enabled ) {
			return $content;
		}

		if ( empty( $template ) || false === stripos( $template, '{message}' ) ) {
			return $content;
		}

		$logo_html = '';
		if ( ! empty( $logo_url ) ) {
			$logo_html = '<div style="text-align:center;margin-bottom:16px;"><img src="' . esc_url( $logo_url ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '" style="' . esc_attr( Email_Branding::get_logo_style( $logo_width, $logo_width_unit ) ) . '" /></div>';
		}

		$template = Email_Branding::normalize_logo_placeholder_markup( $template );

		return Email_Branding::get_woocommerce_branding_marker() . str_replace(
			array( '{logo}', '{message}', '{footer}' ),
			array(
				$logo_html,
				$content,
				'<p style="color:#777;font-size:12px;">' . esc_html__( 'This is your email footer.', 'nnax-admin' ) . '</p>',
			),
			$template
		);
	}
}
