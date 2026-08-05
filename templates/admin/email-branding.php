<?php
/**
 * Premium email branding template.
 *
 * @package NnaxAdminPremium
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$s        = get_option( 'nnaxadmin_email_template', array() );
$enabled  = isset( $s['enabled'] ) ? (int) $s['enabled'] : 1;
$template = ! empty( $s['template'] ) ? \NnaxAdmin\Email_Branding::sanitize_template_html( (string) $s['template'] ) : \NnaxAdmin\Email_Branding::get_default_template();
$logo_url = \NnaxAdmin\Email_Branding::sanitize_logo_url( (string) ( $s['logo_url'] ?? '' ) );
$logo_width = \NnaxAdmin\Email_Branding::sanitize_logo_width( $s['logo_width'] ?? 180 );
$logo_width_unit = \NnaxAdmin\Email_Branding::sanitize_logo_width_unit( (string) ( $s['logo_width_unit'] ?? 'px' ) );
$footer_html = ! empty( $s['footer_html'] )
	? wp_kses_post( (string) $s['footer_html'] )
	: '<p class="nnax-email-preview-footer">' . esc_html__( 'This is the email footer.', 'nnax-admin' ) . '</p>';
$preview_logo = '';
if ( ! empty( $logo_url ) ) {
	$preview_logo = '<div style="text-align:center;margin-bottom:16px;"><img src="' . esc_url( $logo_url ) . '" alt="' . esc_attr__( 'Logo', 'nnax-admin' ) . '" style="' . esc_attr( \NnaxAdmin\Email_Branding::get_logo_style( $logo_width, $logo_width_unit ) ) . '" /></div>';
}
$preview_html = str_replace(
	array( '{logo}', '{message}', '{footer}' ),
	array(
		$preview_logo,
		'<p>' . esc_html__( 'This is sample content for the email preview.', 'nnax-admin' ) . '</p>',
		$footer_html,
	),
	\NnaxAdmin\Email_Branding::normalize_logo_placeholder_markup( $template )
);
$current_user = wp_get_current_user();
$test_email   = sanitize_email( (string) ( $current_user->user_email ?? get_option( 'admin_email' ) ) );

$this->render_page_header(
	__( 'Email branding', 'nnax-admin' ),
	__( 'Customize the email template here.', 'nnax-admin' )
);
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<?php wp_nonce_field( 'nnaxadmin_save_email_template' ); ?>
	<input type="hidden" name="action" value="nnaxadmin_save_email_template">

	<div class="nnax-grid nnax-grid-2">
	<div class="nnax-card nnax-card--split">
		<div>
			<h3><label class="nnax-label" for="nnax_email_branding_enabled"><?php esc_html_e( 'Enable email branding', 'nnax-admin' ); ?></label></h3>
			<label class="toggle-switch">
			<input
				type="checkbox"
				id="nnax_email_branding_enabled"
				name="nnaxadmin_email_template[enabled]"
				value="1"
				<?php checked( $enabled, 1 ); ?>>
			<span class="slider"></span>
			</label>
		</div>
		<div>
			<h3><label class="nnax-label" for="nnaxadmin_test_email"><?php esc_html_e( 'Send test email', 'nnax-admin' ); ?></label></h3>
			<div class="nnax-row nnax-row--field-action nnax-row--align-center nnax-row--mb-md">
				<input type="email" name="nnaxadmin_test_email" id="nnaxadmin_test_email" value="<?php echo esc_attr( $test_email ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'recipient@example.com', 'nnax-admin' ); ?>">
				<button type="submit" name="nnaxadmin_email_template_intent" value="send_test" class="nnax-btn nnax-btn--default nnax-btn--ml-sm">
					<?php esc_html_e( 'Send test email', 'nnax-admin' ); ?>
				</button>
			</div>
		</div>
	</div>

	<div class="nnax-card nnax-card--split">
		<div>
			<h3><label class="nnax-label" for="nnax_template_logo_url"><?php esc_html_e( 'Fallback logo (if theme has no logo)', 'nnax-admin' ); ?></label></h3>
			<div class="nnax-row nnax-row--field-action nnax-row--align-center nnax-row--mb-md">
			<input type="url" name="nnaxadmin_email_template[logo_url]" id="nnax_template_logo_url" value="<?php echo esc_attr( $logo_url ); ?>" class="regular-text">
			<button type="button" class="nnax-btn nnax-btn--primary nnaxadmin-media-button" data-target="#nnax_template_logo_url"><?php esc_html_e( 'Choose image', 'nnax-admin' ); ?></button>
			</div>
		</div>
		<div>
			<h3><label class="nnax-label" for="nnax_template_logo_width"><?php esc_html_e( 'Adjust logo width', 'nnax-admin' ); ?></label></h3>
			<div class="nnax-row nnax-row--field-action nnax-row--align-center nnax-row--mb-md">
				<input type="number" min="1" max="1200" step="1" name="nnaxadmin_email_template[logo_width]" id="nnax_template_logo_width" value="<?php echo esc_attr( $logo_width ); ?>" class="small-text">
				<select name="nnaxadmin_email_template[logo_width_unit]" id="nnax_template_logo_width_unit">
					<option value="px" <?php selected( $logo_width_unit, 'px' ); ?>>px</option>
					<option value="%" <?php selected( $logo_width_unit, '%' ); ?>>%</option>
				</select>
			</div>
		</div>
	</div>
	</div>

	<div class="nnax-grid nnax-grid-2">
		<div class="nnax-card nnax-card--split">
			<div>
				<h3><label class="nnax-label" for="nnax_template_from_name"><?php esc_html_e( 'Sender name', 'nnax-admin' ); ?></label></h3>
				<input type="text" name="nnaxadmin_email_template[from_name]" id="nnax_template_from_name" value="<?php echo esc_attr( $s['from_name'] ?? '' ); ?>" class="regular-text nnax-input--full">
			</div>
			<div>
				<h3><label class="nnax-label" for="nnax_template_from_email"><?php esc_html_e( 'Sender email', 'nnax-admin' ); ?></label></h3>
				<input type="email" name="nnaxadmin_email_template[from_email]" id="nnax_template_from_email" value="<?php echo esc_attr( $s['from_email'] ?? '' ); ?>" class="regular-text nnax-input--full">
			</div>
		</div>

		<div class="nnax-card">
			<h3><label class="nnax-label" for="nnax_template_footer_html"><?php esc_html_e( 'Footer HTML', 'nnax-admin' ); ?></label></h3>
			<textarea name="nnaxadmin_email_template[footer_html]" id="nnax_template_footer_html" rows="3" class="large-text code nnax-textarea-footer nnax-input--full"><?php echo esc_textarea( $s['footer_html'] ?? '' ); ?></textarea>
		</div>
	</div>

	<div class="nnax-grid nnax-grid-2">
	<div class="nnax-card">
		<h2><?php esc_html_e( 'HTML template', 'nnax-admin' ); ?></h2>
		<textarea id="email-template" name="nnaxadmin_email_template[template]" rows="16" class="large-text code nnax-email-template-editor"><?php echo esc_textarea( $template ); ?></textarea>
	</div>

	<div class="nnax-card nnax-email-preview-card">
			<h2><?php esc_html_e( 'Live preview', 'nnax-admin' ); ?></h2>
			<div class="nnax-email-preview-shell">
				<iframe id="email-preview-frame" class="nnax-email-preview" sandbox="" referrerpolicy="no-referrer" srcdoc="<?php echo esc_attr( $preview_html ); ?>"></iframe>
			</div>
		</div>
	</div>

	<div class="plugin-submit nnax-row">
	<button type="submit" name="nnaxadmin_email_template_intent" value="save" class="nnax-btn nnax-btn--primary">
		<?php esc_html_e( 'Save settings', 'nnax-admin' ); ?>
	</button>
	<?php if ( \NnaxAdmin\Access::current_user_can_manage() ) : ?>
	<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=nnaxadmin_reset_email_template' ), 'nnaxadmin_reset_email_template' ) ); ?>"
		class="nnax-btn nnax-btn--default nnax-btn--ml-sm">
		<?php esc_html_e( 'Reset to default', 'nnax-admin' ); ?>
	</a>
	<?php endif; ?>
	</div>
</form>
<?php
$this->render_page_footer();
?>

<?php
// phpcs:enable
