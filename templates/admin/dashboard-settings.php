<?php
/**
 * nnax admin file.
 *
 * @package NnaxAdmin
 */
// phpcs:ignoreFile Squiz.Commenting.FileComment.Missing
// phpcs:disable Squiz.Commenting.FileComment.SpacingAfterComment,Squiz.Commenting.FileComment.Missing
/**
 * Dashboard settings template.
 *
 * @package NnaxAdmin
 */
// phpcs:disable Squiz.Commenting,WordPress.WP.GlobalVariablesOverride
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$s = get_option( 'nnaxadmin_dashboard_settings', array() );

$this->render_page_header(
	__( 'Dashboard widgets (whitelist by role)', 'nnax-admin' ),
	__( 'Define which dashboard widgets are visible for each role. If none are selected, all widgets are shown.', 'nnax-admin' )
);
?>
<form method="post" action="options.php">
	<?php settings_fields( 'nnaxadmin_dashboard' ); ?>

	<div class="nnax-grid nnax-grid-2">

		<!-- <div class="nnax-card">
		</div> -->

		<?php
		$default_widgets = array(
			'dashboard_activity'    => __( 'Activity', 'nnax-admin' ),
			'dashboard_right_now'   => __( 'At a glance', 'nnax-admin' ),
			'dashboard_quick_press' => __( 'Quick draft', 'nnax-admin' ),
			'dashboard_primary'     => __( 'WordPress events and news', 'nnax-admin' ),
			'dashboard_site_health' => __( 'Site health status', 'nnax-admin' ),
		);
	$allowed_widgets = $s['allowed_widgets'] ?? array();
	$role_rules      = is_array( $s['roles'] ?? null ) ? $s['roles'] : array();
	?>

		<?php foreach ( get_editable_roles() as $role_slug => $role_data ) : ?>
			<details class="nnax-card nnax-toggle-card">
				<summary class="nnax-toggle-card__summary">
					<h4 class="nnax-toggle-card__title">
						<?php echo esc_html( translate_user_role( $role_data['name'] ) ); ?>
						<small class="nnax-toggle-card__slug">(<?php echo esc_html( $role_slug ); ?>)</small>
					</h4>
				</summary>

				<div class="nnax-toggle-card__content">
					<div class="nnax-role-card__widgets">
						<input type="hidden" name="nnaxadmin_dashboard_settings[role_allowed_widgets][<?php echo esc_attr( $role_slug ); ?>][]" value="">
						<?php foreach ( $default_widgets as $w_id => $w_label ) : ?>
							<label class="nnax-check nnax-check--block nnax-role-card__check">
								<input
									type="checkbox"
								name="nnaxadmin_dashboard_settings[role_allowed_widgets][<?php echo esc_attr( $role_slug ); ?>][]"
									value="<?php echo esc_attr( $w_id ); ?>"
								<?php checked( in_array( $w_id, (array) ( $role_rules[ $role_slug ]['allowed_widgets'] ?? $allowed_widgets[ $role_slug ] ?? array() ), true ) ); ?>>
								<span><?php echo esc_html( $w_label ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>

				</div>
			</details>
		<?php endforeach; ?>
	</div>

	<?php do_action( 'nnaxadmin_dashboard_editor_after_roles', $s, $default_widgets ); ?>

	<?php
	$selected_user_id = isset( $_GET['rule_user_id'] ) ? absint( wp_unslash( $_GET['rule_user_id'] ) ) : 0;
	$selected_user    = $selected_user_id > 0 ? get_user_by( 'id', $selected_user_id ) : false;
	$user_rule        = $selected_user_id > 0 && isset( $s['users'][ (string) $selected_user_id ] ) && is_array( $s['users'][ (string) $selected_user_id ] )
		? $s['users'][ (string) $selected_user_id ]
		: array();
	?>
	<div class="nnax-grid nnax-grid-2">
	<div class="nnax-card nnax-span-2">
		<h3><?php esc_html_e( 'Individual user rule', 'nnax-admin' ); ?></h3>
		<p class="nnax-card__muted"><?php esc_html_e( 'An individual user rule takes precedence over the user role rule.', 'nnax-admin' ); ?></p>
		<select onchange="window.location.href='<?php echo esc_url( admin_url( 'admin.php?page=nnaxadmin-dashboard' ) ); ?>&rule_user_id='+encodeURIComponent(this.value);">
			<option value="0"><?php esc_html_e( 'Select a user', 'nnax-admin' ); ?></option>
			<?php foreach ( get_users( array( 'fields' => array( 'ID', 'display_name', 'user_login' ), 'number' => 200 ) ) as $rule_user ) : ?>
				<option value="<?php echo esc_attr( $rule_user->ID ); ?>" <?php selected( $selected_user_id, (int) $rule_user->ID ); ?>><?php echo esc_html( $rule_user->display_name . ' (' . $rule_user->user_login . ')' ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php if ( $selected_user instanceof WP_User ) : ?>
			<div class="nnax-grid nnax-grid-2 nnax-row--mb-md">
				<input type="hidden" name="nnaxadmin_dashboard_settings[user_allowed_widgets][]" value="">
				<?php foreach ( $default_widgets as $w_id => $w_label ) : ?>
					<label class="nnax-check nnax-check--block nnax-role-card__check">
					<input type="checkbox" name="nnaxadmin_dashboard_settings[user_allowed_widgets][]" value="<?php echo esc_attr( $w_id ); ?>" <?php checked( in_array( $w_id, (array) ( $user_rule['allowed_widgets'] ?? array() ), true ) ); ?>>
						<span><?php echo esc_html( $w_label ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
			<input type="hidden" name="nnaxadmin_dashboard_settings[rule_user_id]" value="<?php echo esc_attr( $selected_user_id ); ?>">
		<?php endif; ?>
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
		<?php wp_nonce_field( 'nnaxadmin_reset_dashboard' ); ?>
		<input type="hidden" name="action" value="nnaxadmin_reset_dashboard">
		<div class="plugin-submit">
			<button type="submit" class="nnax-btn nnax-btn--small nnax-btn--default nnax-btn--mt-sm" aria-label="<?php echo esc_attr__( 'Reset', 'nnax-admin' ); ?>">
				<?php esc_html_e( 'Reset', 'nnax-admin' ); ?>
			</button>
		</div>
	</form>
<?php endif; ?>


<?php
$this->render_page_footer();
