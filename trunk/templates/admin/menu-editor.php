<?php
/**
 * nnax admin file.
 *
 * @package NnaxAdmin
 */
// phpcs:ignoreFile Squiz.Commenting.FileComment.Missing
// phpcs:disable Squiz.Commenting.FileComment.SpacingAfterComment,Squiz.Commenting.FileComment.Missing
/**
 * Menu editor template.
 *
 * @package NnaxAdmin
 */
// phpcs:disable Squiz.Commenting,WordPress.WP.GlobalVariablesOverride
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $menu;
$menu_source = \NnaxAdmin\Menu_Editor::get_full_menu_snapshot();
$menu_source = ! empty( $menu_source ) ? $menu_source : (array) $menu;
$items = array();
foreach ( $menu_source as $m ) {
	if ( ! empty( $m[2] ) ) {
		// Skip legacy Link Category menu item if the Link Manager is not active.
		if ( 'edit-tags.php?taxonomy=link_category' === $m[2] ) {
			$link_manager_enabled = (bool) apply_filters( 'pre_option_link_manager_enabled', get_option( 'link_manager_enabled' ) );
			if ( ! $link_manager_enabled ) {
				continue;
			}
		}

		$items[] = array(
			'title' => wp_strip_all_tags( $m[0] ?? $m[3] ?? '' ),
			'slug'  => $m[2],
		);
	}
}
$rule_subject = isset( $_GET['rule_subject'] ) ? sanitize_key( wp_unslash( (string) $_GET['rule_subject'] ) ) : 'legacy';
$rule_key     = isset( $_GET['rule_key'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['rule_key'] ) ) : '';
if ( ! in_array( $rule_subject, array( 'legacy', 'role', 'user' ), true ) ) {
	$rule_subject = 'legacy';
}
$s      = 'legacy' === $rule_subject ? \NnaxAdmin\Menu_Editor::get_effective_settings() : \NnaxAdmin\Menu_Editor::get_rule_for_subject( $rule_subject, $rule_key );
$hidden = (array) ( $s['hidden'] ?? array() );
$order  = (array) ( $s['order'] ?? array() );
$can_edit_menu = \NnaxAdmin\Access::current_user_can_access_section( 'nnaxadmin-menu', 'edit' );

if ( empty( $order ) ) {
		$order = array();
		$position = 1;
		foreach ( (array) $menu_source as $menu_item ) {
			if ( ! empty( $menu_item[2] ) ) {
				$order[ $menu_item[2] ] = $position;
				++$position;
			}
		}
}

if ( ! empty( $order ) ) {
	$items_by_slug = array();
	foreach ( $items as $item ) {
		$items_by_slug[ $item['slug'] ] = $item;
	}

	$ordered_items = array();
	foreach ( array_keys( $order ) as $slug ) {
		if ( isset( $items_by_slug[ $slug ] ) ) {
			$ordered_items[] = $items_by_slug[ $slug ];
			unset( $items_by_slug[ $slug ] );
		}
	}

	$items = array_merge( $ordered_items, array_values( $items_by_slug ) );
}


$this->render_page_header(
	__( 'Menu customization', 'nnax-admin' ),
	__( 'Hide menu items and customize the menu order.', 'nnax-admin' )
);
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="nnax-form">
	<?php wp_nonce_field( 'nnaxadmin_save_menu' ); ?>
	<input type="hidden" name="action" value="nnaxadmin_save_menu">
	<input type="hidden" name="nnaxadmin_menu_settings[rule_subject]" value="<?php echo esc_attr( $rule_subject ); ?>">
	<input type="hidden" name="nnaxadmin_menu_settings[rule_key]" value="<?php echo esc_attr( $rule_key ); ?>">

	<div class="nnax-grid nnax-grid-2">
	<div class="nnax-card nnax-span-2">
		<h3><?php esc_html_e( 'Rule scope', 'nnax-admin' ); ?></h3>
		<p class="nnax-card__muted"><?php esc_html_e( 'Select a role or individual user. Individual user rules take precedence over role rules.', 'nnax-admin' ); ?></p>
		<div class="nnax-row nnax-row--gap-sm">
			<select onchange="window.location.href='<?php echo esc_url( admin_url( 'admin.php?page=nnaxadmin-menu' ) ); ?>&rule_subject='+encodeURIComponent(this.value);">
				<option value="legacy" <?php selected( $rule_subject, 'legacy' ); ?>><?php esc_html_e( 'Default / legacy rule', 'nnax-admin' ); ?></option>
				<option value="role" <?php selected( $rule_subject, 'role' ); ?>><?php esc_html_e( 'Role rule', 'nnax-admin' ); ?></option>
				<option value="user" <?php selected( $rule_subject, 'user' ); ?>><?php esc_html_e( 'User rule', 'nnax-admin' ); ?></option>
			</select>
			<?php if ( 'role' === $rule_subject ) : ?>
				<select onchange="window.location.href='<?php echo esc_url( admin_url( 'admin.php?page=nnaxadmin-menu&rule_subject=role' ) ); ?>&rule_key='+encodeURIComponent(this.value);">
					<?php foreach ( wp_roles()->role_names as $role_slug => $role_name ) : ?>
						<option value="<?php echo esc_attr( $role_slug ); ?>" <?php selected( $rule_key, $role_slug ); ?>><?php echo esc_html( translate_user_role( $role_name ) ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php elseif ( 'user' === $rule_subject ) : ?>
				<select onchange="window.location.href='<?php echo esc_url( admin_url( 'admin.php?page=nnaxadmin-menu&rule_subject=user' ) ); ?>&rule_key='+encodeURIComponent(this.value);">
					<?php foreach ( get_users( array( 'fields' => array( 'ID', 'display_name', 'user_login' ), 'number' => 200 ) ) as $rule_user ) : ?>
						<option value="<?php echo esc_attr( $rule_user->ID ); ?>" <?php selected( $rule_key, (string) $rule_user->ID ); ?>><?php echo esc_html( $rule_user->display_name . ' (' . $rule_user->user_login . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
		</div>
	</div>

		<!-- Left: Hide -->
		<div class="nnax-card">
			<h3><?php esc_html_e( 'Hide menu items', 'nnax-admin' ); ?></h3>

			<div class="nnax-grid nnax-grid-2 nnax-grid-gap-sm">
				<?php foreach ( $items as $it ) : ?>
					<label class="nnax-check nnax-check--block list-bg">
						<input
							type="checkbox"
							name="nnaxadmin_menu_settings[hidden][]"
							value="<?php echo esc_attr( $it['slug'] ); ?>"
							<?php disabled( ! $can_edit_menu ); ?>
							<?php checked( in_array( $it['slug'], $hidden, true ) ); ?>>
						<span><?php echo esc_html( $it['title'] . ' — ' . $it['slug'] ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>

			<?php if ( $can_edit_menu ) : ?>
				<div class="plugin-submit plugin-submit--left">
					<a class="nnax-btn nnax-btn--small nnax-btn--default nnax-btn--mt-sm" role="button"
						href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'nnaxadmin_menu_reset_hidden', 'rule_subject' => $rule_subject, 'rule_key' => $rule_key ), admin_url( 'admin-post.php' ) ), 'nnaxadmin_menu_reset_hidden' ) ); ?>">
						<?php esc_html_e( 'Show all again', 'nnax-admin' ); ?>
					</a>
				</div>
			<?php else : ?>
				<p class="nnax-card__muted"><?php esc_html_e( 'Read-only access: editing menu visibility requires edit rights for this area.', 'nnax-admin' ); ?></p>
			<?php endif; ?>
		</div>

		<!-- Right: Sort -->
		<div class="nnax-card">
			<h3><?php esc_html_e( 'Order (sort via drag and drop)', 'nnax-admin' ); ?></h3>
			<p class="nnax-card__muted"><?php esc_html_e( 'Drag the menu items into the desired order.', 'nnax-admin' ); ?></p>
			<ul id="nnaxadmin-sortable" class="nnax-sortable">
				<?php foreach ( $items as $item ) : ?>
					<li class="nnax-sortable__item nnaxadmin-sort-item" data-slug="<?php echo esc_attr( $item['slug'] ); ?>">
						<?php echo esc_html( $item['title'] . ' — ' . $item['slug'] ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<input type="hidden" id="nnaxadmin-order-json" name="nnaxadmin_menu_settings[order_json]" value="<?php echo esc_attr( wp_json_encode( $order ) ); ?>">

			<?php if ( $can_edit_menu ) : ?>
				<div class="plugin-submit plugin-submit--left">
					<a class="nnax-btn nnax-btn--small nnax-btn--default nnax-btn--mt-sm" role="button"
						href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'nnaxadmin_menu_reset_order', 'rule_subject' => $rule_subject, 'rule_key' => $rule_key ), admin_url( 'admin-post.php' ) ), 'nnaxadmin_menu_reset_order' ) ); ?>">
						<?php esc_html_e( 'Reset order', 'nnax-admin' ); ?>
					</a>
				</div>
			<?php else : ?>
				<p class="nnax-card__muted"><?php esc_html_e( 'Read-only access: changing the menu order requires edit rights for this area.', 'nnax-admin' ); ?></p>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $can_edit_menu ) : ?>
	<div class="plugin-submit">
		<button type="submit" name="submit" id="submit" class="nnax-btn nnax-btn--primary">
			<?php esc_html_e( 'Save settings', 'nnax-admin' ); ?>
		</button>
		</div>
	<?php endif; ?>
</form>
<dialog id="nnax-menu-warning-dialog" class="nnax-dialog">
	<h3><?php esc_html_e( 'Hide nnax Admin?', 'nnax-admin' ); ?></h3>
	<p><?php esc_html_e( 'If you hide the nnax Admin menu item, the settings pages will no longer be visible in the sidebar. You can still access the settings anytime via the "Settings" link in the plugin overview page.', 'nnax-admin' ); ?></p>
	<div class="nnax-dialog-actions">
		<button type="button" class="nnax-btn nnax-btn--default" id="nnax-dialog-cancel"><?php esc_html_e( 'Cancel', 'nnax-admin' ); ?></button>
		<button type="button" class="nnax-btn nnax-btn--primary" id="nnax-dialog-confirm"><?php esc_html_e( 'Hide Menu Item', 'nnax-admin' ); ?></button>
	</div>
</dialog>
<?php
$this->render_page_footer();
