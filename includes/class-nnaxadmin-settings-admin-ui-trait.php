<?php
/**
 * nnax admin file.
 *
 * @package NnaxAdmin
 */
// phpcs:ignoreFile Squiz.Commenting.FileComment.Missing
// phpcs:disable Squiz.Commenting.FileComment.SpacingAfterComment,Squiz.Commenting.FileComment.Missing
/**
 * Shared settings admin UI trait.
 *
 * @package NnaxAdmin
 */
// phpcs:disable Squiz.Commenting,Generic.Commenting.DocComment,WordPress.PHP.YodaConditions
namespace NnaxAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Settings_Admin_UI_Trait {

	private function get_admin_sections() {
		return apply_filters(
			'nnaxadmin_admin_sections',
			array(
				'nnaxadmin-logo'        => __( 'Logo & Design', 'nnax-admin' ),
				'nnaxadmin-toolbar'     => __( 'Toolbar & Footer', 'nnax-admin' ),
				'nnaxadmin-menu'        => __( 'Menu Editor', 'nnax-admin' ),
				'nnaxadmin-updates'     => __( 'Update Manager', 'nnax-admin' ),
				'nnaxadmin-userprofile' => __( 'User Profile', 'nnax-admin' ),
			)
		);
	}

	private function render_page_header( $title, $subtitle = '' ) {
		$is_readonly = ! \NnaxAdmin\Access::current_user_can_edit();
		$page        = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';
		$title       = apply_filters( 'nnaxadmin_ui_page_header_title', $title, $page );
		$subtitle    = is_string( $subtitle ) ? preg_replace( '/\.\s*$/u', '', $subtitle ) : $subtitle;
		$subtitle    = apply_filters( 'nnaxadmin_ui_page_header_subtitle', $subtitle, $page, $title );
		$show_logo   = \NnaxAdmin\Helper::should_show_header_logo();
		$header_logo = \NnaxAdmin\Helper::get_header_logo_url();
		?>
		<div class="wrap nnaxadmin-wrap nnax-container nnax-admin<?php echo $is_readonly ? ' nnax-admin--readonly' : ''; ?>">
			<h1 class="nnax-page-title"><?php echo esc_html( $title ); ?></h1>

			<div class="nnax-header">
				<div class="nnax-header-left">
					<h2><?php echo esc_html( $title ); ?></h2>
					<?php if ( $subtitle !== '' ) : ?>
						<h3><?php echo esc_html( $subtitle ); ?></h3>
					<?php endif; ?>
				</div>
				<?php if ( $show_logo && '' !== $header_logo ) : ?>
					<div class="nnax-header-right">
						<img class="nnax-header-logo" alt="" src="<?php echo esc_url( $header_logo ); ?>"/>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( $is_readonly ) : ?>
				<?php nnaxadmin_render_readonly_banner(); ?>
			<?php endif; ?>

			<?php $settings_updated = isset( $_GET['settings-updated'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['settings-updated'] ) ) : ''; ?>
			<?php if ( ! empty( $settings_updated ) && '' !== $page ) : ?>
				<?php if ( strpos( $page, 'nnaxadmin-' ) === 0 ) : ?>
					<div class="nnax-grid nnax-grid-1">
						<div class="nnax-card nnax-feedback nnax-feedback--success">
							<strong><?php esc_html_e( 'Success', 'nnax-admin' ); ?></strong>
							<p class="nnax-card__muted"><?php esc_html_e( 'Saved.', 'nnax-admin' ); ?></p>
						</div>
					</div>
				<?php endif; ?>
			<?php endif; ?>
			<?php if ( \NnaxAdmin\Access::current_user_can_access() ) : ?>
				<?php
				$nnaxadmin_import = isset( $_GET['nnaxadmin_import'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['nnaxadmin_import'] ) ) : '';
				$ok_param         = isset( $_GET['ok'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['ok'] ) ) : '';
				?>
					<?php if ( ! empty( $nnaxadmin_import ) ) : ?>
						<?php
						$ok = (int) ( $ok_param ?? 0 );
						if ( $ok > 0 ) {
							/* translators: %d: number of imported items. */
							$msg = sprintf( __( 'Import successful - %d items were applied.', 'nnax-admin' ), $ok );
						} else {
							$msg = __( 'Import completed.', 'nnax-admin' );
						}
						$type  = $ok > 0 ? 'success' : 'info';
						$title = $type === 'success' ? __( 'Success', 'nnax-admin' ) : __( 'Notice', 'nnax-admin' );
						?>
					<div class="nnax-grid nnax-grid-1">
						<div class="nnax-card nnax-feedback nnax-feedback--<?php echo esc_attr( $type ); ?>">
							<strong><?php echo esc_html( $title ); ?></strong>
							<p class="nnax-card__muted"><?php echo esc_html( $msg ); ?></p>
						</div>
					</div>
				<?php endif; ?>

				<?php
				$nnaxadmin_msg      = isset( $_GET['nnaxadmin_msg'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['nnaxadmin_msg'] ) ) : '';
				$nnaxadmin_msg_type = isset( $_GET['nnaxadmin_msg_type'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['nnaxadmin_msg_type'] ) ) : '';
				?>
				<?php if ( ! empty( $nnaxadmin_msg ) ) : ?>
					<?php
					$type = sanitize_key( (string) ( $nnaxadmin_msg_type ?? 'success' ) );
					if ( ! in_array( $type, array( 'success', 'warning', 'error', 'info' ), true ) ) {
						$type = 'info';
					}
					$titles = array(
						'success' => __( 'Success', 'nnax-admin' ),
						'warning' => __( 'Warning', 'nnax-admin' ),
						'error'   => __( 'Error', 'nnax-admin' ),
						'info'    => __( 'Notice', 'nnax-admin' ),
					);
					?>
					<div class="nnax-grid nnax-grid-1">
						<div class="nnax-card nnax-feedback nnax-feedback--<?php echo esc_attr( $type ); ?>">
							<strong><?php echo esc_html( $titles[ $type ] ); ?></strong>
							<p class="nnax-card__muted"><?php echo esc_html( sanitize_text_field( wp_unslash( (string) $nnaxadmin_msg ) ) ); ?></p>
						</div>
					</div>
				<?php endif; ?>

				<?php $nnaxadmin_error = isset( $_GET['nnaxadmin_error'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['nnaxadmin_error'] ) ) : ''; ?>
				<?php if ( ! empty( $nnaxadmin_error ) ) : ?>
					<div class="nnax-grid nnax-grid-1">
						<div class="nnax-card nnax-feedback nnax-feedback--error">
							<strong><?php esc_html_e( 'Error', 'nnax-admin' ); ?></strong>
							<p class="nnax-card__muted"><?php echo esc_html( sanitize_text_field( wp_unslash( (string) $nnaxadmin_error ) ) ); ?></p>
						</div>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		<?php
	}

	private function render_page_footer() {
		echo '</div>';
	}
}
