<?php
/**
 * nnax admin file.
 *
 * @package NnaxAdmin
 */
// phpcs:ignoreFile Squiz.Commenting.FileComment.Missing
// phpcs:disable Squiz.Commenting.FileComment.SpacingAfterComment,Squiz.Commenting.FileComment.Missing
/**
 * Read-only banner output.
 *
 * @package NnaxAdmin
 */
// phpcs:disable Squiz.Commenting,Generic.Commenting.DocComment
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'nnaxadmin_render_readonly_banner' ) ) {
	function nnaxadmin_render_readonly_banner() {
		?>
<div class="nnax-grid nnax-grid-1 grid-readonly">
					<div class="nnax-card nnax-readonly-banner nnax-card--primary">
						<strong><?php esc_html_e( 'Read-only access enabled', 'nnax-admin' ); ?></strong>
						<p class="nnax-card__muted"><?php esc_html_e( 'Changes and critical actions are disabled for your role.', 'nnax-admin' ); ?></p>
					</div>
			</div>
		<?php
	}
}
