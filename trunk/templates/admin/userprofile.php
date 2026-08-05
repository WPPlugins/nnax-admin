<?php
/**
 * nnax admin file.
 *
 * @package NnaxAdmin
 */
// phpcs:ignoreFile Squiz.Commenting.FileComment.Missing
// phpcs:disable Squiz.Commenting.FileComment.SpacingAfterComment,Squiz.Commenting.FileComment.Missing
/**
 * User profile settings template.
 *
 * @package NnaxAdmin
 */
// phpcs:disable Squiz.Commenting,WordPress.WP.GlobalVariablesOverride
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings = get_option(
	'nnaxadmin_userprofile_settings',
	array(
		'enabled' => 0,
		'roles'   => array(),
		'slug'    => 'nnax-my-profile',
	)
);

$wp_roles  = wp_roles();
$all_roles = $wp_roles->role_names;

$this->render_page_header(
	__( 'User profile', 'nnax-admin' ),
	__( 'Configuring profile pages for user roles', 'nnax-admin' )
);
?>
<form method="post" action="options.php">
	<?php settings_fields( 'nnaxadmin_userprofile' ); ?>

	<div class="nnax-grid nnax-grid-2">
		<div class="nnax-card">
			<h3><label class="nnax-label" for="enabled"><?php esc_html_e( 'Enable custom profile page', 'nnax-admin' ); ?></label></h3>
			<div>
				<label class="toggle-switch">
					<input
						type="checkbox"
						name="nnaxadmin_userprofile_settings[enabled]"
						id="enabled"
						value="1"
						<?php checked( 1, $settings['enabled'] ); ?>>
					<span class="slider"></span>
				</label>
			</div>
		</div>

		<div class="nnax-card">
			<h3><label class="nnax-label" for="slug"><?php esc_html_e( 'Page Slug', 'nnax-admin' ); ?></label></h3>
			<input
				type="text"
				name="nnaxadmin_userprofile_settings[slug]"
				id="slug"
				value="<?php echo esc_attr( $settings['slug'] ); ?>"
				class="regular-text nnax-input--full">
		</div>

		<div class="nnax-card nnax-span-2">
			<h3><label class="nnax-label"><?php esc_html_e( 'Allowed roles', 'nnax-admin' ); ?></label></h3>

			<div class="nnax-rolelist">
				<?php foreach ( $all_roles as $role_key => $role_name ) : ?>
					<label class="nnax-rolelist__item nnax-check nnax-check--block">
						<input
							type="checkbox"
							name="nnaxadmin_userprofile_settings[roles][]"
							value="<?php echo esc_attr( $role_key ); ?>"
							<?php checked( in_array( $role_key, (array) $settings['roles'], true ) ); ?>>
						<span>
							<?php echo esc_html( translate_user_role( $role_name ) ); ?>
							<span class="smallmuted-text">(<?php echo esc_html( $role_key ); ?>)</span>
						</span>
					</label>
				<?php endforeach; ?>
			</div>

			<p class="description"><?php esc_html_e( 'Select the roles that should have their own profile page.', 'nnax-admin' ); ?></p>
		</div>

		<div class="nnax-card nnax-span-2">
			<h3><?php esc_html_e( 'Profile fields', 'nnax-admin' ); ?></h3>
			<p class="nnax-card__muted"><?php esc_html_e( 'The custom profile page provides a simplified interface displaying only key fields, hiding unnecessary fields (like biography, website, social handles, etc.):', 'nnax-admin' ); ?></p>
			<ul class="nnax-card__muted nnax-list-disc">
				<li><?php esc_html_e( 'Color scheme selection', 'nnax-admin' ); ?></li>
				<li><?php esc_html_e( 'Username (read-only)', 'nnax-admin' ); ?></li>
				<li><?php esc_html_e( 'First & Last name', 'nnax-admin' ); ?></li>
				<li><?php esc_html_e( 'Email address', 'nnax-admin' ); ?></li>
				<li><?php esc_html_e( 'Password generator & change', 'nnax-admin' ); ?></li>
				<li><?php esc_html_e( 'Active sessions (log out of all other sessions)', 'nnax-admin' ); ?></li>
			</ul>
		</div>
	</div>

	<div class="plugin-submit">
		<button type="submit" name="submit" id="submit" class="nnax-btn nnax-btn--primary">
			<?php esc_html_e( 'Save settings', 'nnax-admin' ); ?>
		</button>
	</div>
</form>

<?php if ( \NnaxAdmin\Access::current_user_can_manage() ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'nnaxadmin_reset_userprofile' ); ?>
		<input type="hidden" name="action" value="nnaxadmin_reset_userprofile">
		<div class="plugin-submit">
			<button type="submit" class="nnax-btn nnax-btn--small nnax-btn--default nnax-btn--mt-sm" aria-label="<?php echo esc_attr__( 'Reset', 'nnax-admin' ); ?>">
				<?php esc_html_e( 'Reset', 'nnax-admin' ); ?>
			</button>
		</div>
	</form>
<?php endif; ?>
<?php
$this->render_page_footer();
