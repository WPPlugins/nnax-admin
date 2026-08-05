<?php
/**
 * nnax admin file.
 *
 * @package NnaxAdmin
 */
// phpcs:ignoreFile Squiz.Commenting.FileComment.Missing
// phpcs:disable Squiz.Commenting.FileComment.SpacingAfterComment,Squiz.Commenting.FileComment.Missing
/**
 * Asset enqueue handling.
 *
 * @package NnaxAdmin
 */
// phpcs:disable Squiz.Commenting,Generic.Commenting.DocComment,Universal.Operators.DisallowShortTernary,WordPress.Files.FileName.InvalidClassFileName
namespace NnaxAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Assets {

	/** @var string */
	private $version;

	public function __construct( $version ) {
		$this->version = (string) $version;
	}

	public function enqueue_settings_assets( $hook, array $settings_hooks ) {
		if ( empty( $settings_hooks ) || ! in_array( $hook, $settings_hooks, true ) ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_media();
		wp_enqueue_script( 'jquery-ui-sortable' );

		wp_enqueue_style(
			'nnaxadmin-admin-ui',
			NNAXADMIN_URL . 'assets/css/nnax-admin-ui.css',
			array(),
			$this->asset_version( 'assets/css/nnax-admin-ui.css' )
		);

		wp_enqueue_style(
			'nnaxadmin-admin-settings',
			NNAXADMIN_URL . 'assets/css/admin-settings.css',
			array( 'nnaxadmin-admin-ui' ),
			$this->asset_version( 'assets/css/admin-settings.css' )
		);

		wp_enqueue_script(
			'nnaxadmin-js',
			NNAXADMIN_URL . 'assets/js/admin-ui.js',
			array( 'jquery', 'wp-color-picker', 'jquery-ui-sortable' ),
			$this->asset_version( 'assets/js/admin-ui.js' ),
			true
		);

		wp_localize_script(
			'nnaxadmin-js',
			'nnaxAdmin',
			array(
				'nonce'            => wp_create_nonce( 'nnaxadmin_nonce' ),
				'ajax'             => admin_url( 'admin-ajax.php' ),
				'mediaFrameTitle'  => __( 'Choose image', 'nnax-admin' ),
				'mediaFrameButton' => __( 'Use image', 'nnax-admin' ),
				'fileChooseLabel'  => __( 'Choose file', 'nnax-admin' ),
				'fileEmptyLabel'   => __( 'No file selected', 'nnax-admin' ),
				'canEdit'          => Access::current_user_can_edit(),
			)
		);

	}

	private function asset_version( $relative_path ) {
		$path = NNAXADMIN_PATH . ltrim( $relative_path, '/' );
		if ( file_exists( $path ) ) {
			return (string) ( filemtime( $path ) ?: $this->version );
		}

		return $this->version;
	}
}
