<?php
/**
 * Email branding module.
 *
 * @package NnaxAdminPremium
 */

namespace NnaxAdmin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Email_Branding {
	private const OPTION_KEY = 'nnaxadmin_email_template';
	private const WOOCOMMERCE_BRANDING_MARKER = '<!-- nnaxadmin-woocommerce-branded -->';
	private $runtime_settings_override = null;
	private $mail_error = null;

	public function __construct() {
		add_filter( 'wp_mail_from_name', array( $this, 'from_name' ) );
		add_filter( 'wp_mail_from', array( $this, 'from_email' ) );
		add_filter( 'wp_mail', array( $this, 'brand_html' ), 10, 1 );
		add_action( 'admin_post_nnaxadmin_save_email_template', array( $this, 'handle_save_template' ) );
		add_action( 'admin_post_nnaxadmin_reset_email_template', array( $this, 'handle_reset_template' ) );
	}

	public function log_mail_error( $error ) {
		$this->mail_error = $error;
	}

	protected function settings(): array {
		if ( is_array( $this->runtime_settings_override ) ) {
			return $this->runtime_settings_override;
		}

		$template_data = get_option( 'nnaxadmin_email_template', array() );
		return $this->build_settings_from_template_data( is_array( $template_data ) ? $template_data : array() );
	}

	private function build_settings_from_template_data( array $template_data ): array {
		$email_data    = get_option( 'nnaxadmin_email_settings', array() );

		return array(
			'template'        => self::sanitize_template_html( isset( $template_data['template'] ) ? (string) $template_data['template'] : '' ),
			'logo_url'        => self::sanitize_logo_url( isset( $template_data['logo_url'] ) ? (string) $template_data['logo_url'] : '' ),
			'logo_width'      => self::sanitize_logo_width( $template_data['logo_width'] ?? 180 ),
			'logo_width_unit' => self::sanitize_logo_width_unit( isset( $template_data['logo_width_unit'] ) ? (string) $template_data['logo_width_unit'] : 'px' ),
			'enabled'         => isset( $template_data['enabled'] ) ? (string) $template_data['enabled'] : '1',
			'from_name'       => isset( $template_data['from_name'] ) ? (string) $template_data['from_name'] : ( isset( $email_data['from_name'] ) ? (string) $email_data['from_name'] : '' ),
			'from_email'      => isset( $template_data['from_email'] ) ? (string) $template_data['from_email'] : ( isset( $email_data['from_email'] ) ? (string) $email_data['from_email'] : '' ),
			'footer_html'     => isset( $template_data['footer_html'] ) ? wp_kses_post( $template_data['footer_html'] ) : '',
		);
	}

	public static function sanitize_logo_url( string $logo_url ): string {
		return esc_url_raw( $logo_url );
	}

	public static function sanitize_logo_width( $logo_width ): int {
		$logo_width = absint( $logo_width );

		if ( $logo_width < 1 ) {
			return 180;
		}

		return min( $logo_width, 1200 );
	}

	public static function sanitize_logo_width_unit( string $logo_width_unit ): string {
		return in_array( $logo_width_unit, array( 'px', '%' ), true ) ? $logo_width_unit : 'px';
	}

	public static function get_logo_style( int $logo_width, string $logo_width_unit ): string {
		$logo_width      = self::sanitize_logo_width( $logo_width );
		$logo_width_unit = self::sanitize_logo_width_unit( $logo_width_unit );
		$max_width       = $logo_width . $logo_width_unit;
		$width           = '%' === $logo_width_unit ? $max_width : '100%';

		return 'display:block;max-width:' . $max_width . ';width:' . $width . ';height:auto;margin:0 auto 24px;border:0;';
	}

	public static function normalize_logo_placeholder_markup( string $template ): string {
		return (string) preg_replace( '/<img\b[^>]*\bsrc=(["\'])\{logo\}\1[^>]*>/i', '{logo}', $template );
	}

	public static function sanitize_template_html( string $template ): string {
		$template = wp_unslash( $template );

		$placeholders = array(
			'{logo}'    => 'NNAXADMIN_PLACEHOLDER_LOGO',
			'{message}' => 'NNAXADMIN_PLACEHOLDER_MESSAGE',
			'{footer}'  => 'NNAXADMIN_PLACEHOLDER_FOOTER',
		);
		$protected    = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $template );

		$allowed_html = array(
			'table'  => array( 'class' => true, 'style' => true, 'width' => true, 'height' => true, 'cellpadding' => true, 'cellspacing' => true, 'border' => true, 'align' => true ),
			'thead'  => array( 'class' => true, 'style' => true ),
			'tbody'  => array( 'class' => true, 'style' => true ),
			'tfoot'  => array( 'class' => true, 'style' => true ),
			'tr'     => array( 'class' => true, 'style' => true, 'align' => true ),
			'td'     => array( 'class' => true, 'style' => true, 'align' => true, 'colspan' => true, 'rowspan' => true, 'width' => true, 'height' => true ),
			'th'     => array( 'class' => true, 'style' => true, 'align' => true, 'colspan' => true, 'rowspan' => true, 'width' => true, 'height' => true ),
			'div'    => array( 'class' => true, 'style' => true, 'id' => true, 'align' => true ),
			'p'      => array( 'class' => true, 'style' => true, 'id' => true, 'align' => true ),
			'span'   => array( 'class' => true, 'style' => true, 'id' => true ),
			'a'      => array( 'class' => true, 'style' => true, 'href' => true, 'target' => true, 'rel' => true, 'title' => true ),
			'img'    => array( 'class' => true, 'style' => true, 'src' => true, 'alt' => true, 'width' => true, 'height' => true, 'loading' => true ),
			'br'     => array(),
			'hr'     => array( 'class' => true, 'style' => true ),
			'strong' => array( 'class' => true, 'style' => true ),
			'em'     => array( 'class' => true, 'style' => true ),
			'b'      => array( 'class' => true, 'style' => true ),
			'i'      => array( 'class' => true, 'style' => true ),
			'ul'     => array( 'class' => true, 'style' => true ),
			'ol'     => array( 'class' => true, 'style' => true ),
			'li'     => array( 'class' => true, 'style' => true ),
			'h1'     => array( 'class' => true, 'style' => true ),
			'h2'     => array( 'class' => true, 'style' => true ),
			'h3'     => array( 'class' => true, 'style' => true ),
			'h4'     => array( 'class' => true, 'style' => true ),
			'h5'     => array( 'class' => true, 'style' => true ),
			'h6'     => array( 'class' => true, 'style' => true ),
		);

		$sanitized = wp_kses( $protected, $allowed_html );

		return str_replace( array_values( $placeholders ), array_keys( $placeholders ), $sanitized );
	}

	public static function get_default_template(): string {
		return '<table width="100%" cellpadding="0" cellspacing="0" style="background:#f9f9f9;padding:32px;font-family:sans-serif;">
  <tr>
    <td align="center">
      {logo}
      <div style="background:#fff;padding:24px;border-radius:6px;text-align:left;max-width:600px;margin:auto;">
        {message}
      </div>
      <p style="margin-top:24px;color:#888;font-size:12px;">{footer}</p>
    </td>
  </tr>
</table>';
	}

	protected function is_enabled(): bool {
		$s = $this->settings();
		return $s['enabled'] === '1';
	}

	public function from_name( $name ) {
		if ( ! $this->is_enabled() ) {
			return $name;
		}

		$s = $this->settings();

		return ! empty( $s['from_name'] ) ? $s['from_name'] : $name;
	}

	public function from_email( $email ) {
		if ( ! $this->is_enabled() ) {
			return $email;
		}

		$s = $this->settings();

		return ! empty( $s['from_email'] ) ? $s['from_email'] : $email;
	}

	public function brand_html( $args ) {
		if ( ! $this->is_enabled() || empty( $args['message'] ) ) {
			return $args;
		}

		if ( false !== strpos( (string) $args['message'], self::WOOCOMMERCE_BRANDING_MARKER ) ) {
			$args['message'] = str_replace( self::WOOCOMMERCE_BRANDING_MARKER, '', (string) $args['message'] );
			return $args;
		}

		$s        = $this->settings();
		$template = self::sanitize_template_html( (string) $s['template'] );
		if ( empty( $template ) || false === stripos( $template, '{message}' ) ) {
			return $args;
		}

		$logo_url = '';
		if ( function_exists( 'yootheme_config' ) ) {
			$config   = yootheme_config();
			$logo_url = $config->get( '~theme.logo.image.src' ) ?? '';
		}
		if ( empty( $logo_url ) ) {
			$logo_url = $s['logo_url'];
		}
		$logo_url = self::sanitize_logo_url( (string) $logo_url );

		$logo_html = '';
		if ( ! empty( $logo_url ) ) {
			$logo_html = '<div style="text-align:center;margin-bottom:16px;"><img src="' . esc_url( $logo_url ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '" style="' . esc_attr( self::get_logo_style( (int) $s['logo_width'], (string) $s['logo_width_unit'] ) ) . '" /></div>';
		}

		$footer_html = ! empty( $s['footer_html'] )
			? $s['footer_html']
			: '<div style="margin-top:24px;color:#777;font-size:12px;">' . esc_html__( 'This is your email footer.', 'nnax-admin' ) . '</div>';

		$template = self::normalize_logo_placeholder_markup( $template );

		$args['message'] = str_replace(
			array( '{logo}', '{message}', '{footer}' ),
			array( $logo_html, wpautop( $args['message'] ), $footer_html ),
			$template
		);

		$headers  = (array) ( $args['headers'] ?? array() );
		$has_html = false;
		foreach ( $headers as $header ) {
			if ( false !== stripos( $header, 'Content-Type:' ) && false !== stripos( $header, 'text/html' ) ) {
				$has_html = true;
				break;
			}
		}

		if ( ! $has_html ) {
			$headers[] = 'Content-Type: text/html; charset=UTF-8';
		}

		$args['headers'] = $headers;

		return $args;
	}

	public static function get_woocommerce_branding_marker(): string {
		return self::WOOCOMMERCE_BRANDING_MARKER;
	}

	public function handle_save_template(): void {
		if ( ! Access::current_user_can_edit() || ! check_admin_referer( 'nnaxadmin_save_email_template' ) ) {
			wp_die( esc_html__( 'No access.', 'nnax-admin' ) );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nested template payload is unslashed here and sanitized field-by-field below.
		$template_data = isset( $_POST['nnaxadmin_email_template'] ) ? wp_unslash( $_POST['nnaxadmin_email_template'] ) : array();
		$template_data = is_array( $template_data ) ? $template_data : array();
		$intent        = isset( $_POST['nnaxadmin_email_template_intent'] ) ? sanitize_key( wp_unslash( (string) $_POST['nnaxadmin_email_template_intent'] ) ) : 'save';

		if ( 'send_test' === $intent ) {
			$this->handle_send_test_template( $template_data );
			return;
		}

		update_option(
			self::OPTION_KEY,
			$this->sanitize_template_settings_payload( $template_data )
		);

		$this->redirect_to_page( __( 'Template was saved.', 'nnax-admin' ), 'success' );
	}

	public function handle_reset_template(): void {
		if ( ! Access::current_user_can_manage() || ! check_admin_referer( 'nnaxadmin_reset_email_template' ) ) {
			wp_die( esc_html__( 'No access.', 'nnax-admin' ) );
		}

		$existing = get_option( self::OPTION_KEY, array() );
		$reset    = array(
				'template'        => self::sanitize_template_html( self::get_default_template() ),
				'logo_url'        => '',
				'logo_width'      => 180,
				'logo_width_unit' => 'px',
				'enabled'         => '1',
				'from_name'       => '',
				'from_email'      => '',
				'footer_html'     => '',
			);
		update_option( self::OPTION_KEY, array_merge( is_array( $existing ) ? $existing : array(), $reset ) );

		$this->redirect_to_page( __( 'Template was reset to default.', 'nnax-admin' ), 'success' );
	}

	private function sanitize_template_settings_payload( array $template_data ): array {
		$existing = get_option( self::OPTION_KEY, array() );
		$out      = is_array( $existing ) ? $existing : array();
		$out = array_merge( $out, array(
			'template'        => self::sanitize_template_html( (string) ( $template_data['template'] ?? '' ) ),
			'logo_url'        => self::sanitize_logo_url( (string) ( $template_data['logo_url'] ?? '' ) ),
			'logo_width'      => self::sanitize_logo_width( $template_data['logo_width'] ?? 180 ),
			'logo_width_unit' => self::sanitize_logo_width_unit( (string) ( $template_data['logo_width_unit'] ?? 'px' ) ),
			'enabled'         => empty( $template_data['enabled'] ) ? '0' : '1',
			'from_name'       => sanitize_text_field( (string) ( $template_data['from_name'] ?? '' ) ),
			'from_email'      => sanitize_email( (string) ( $template_data['from_email'] ?? '' ) ),
			'footer_html'     => wp_kses_post( (string) ( $template_data['footer_html'] ?? '' ) ),
		) );
		return $out;
	}

	private function handle_send_test_template( array $template_data ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- protected by the same form nonce validated by handle_save_template().
		$recipient = isset( $_POST['nnaxadmin_test_email'] ) ? sanitize_email( wp_unslash( (string) $_POST['nnaxadmin_test_email'] ) ) : '';
		if ( '' === $recipient || ! is_email( $recipient ) ) {
			$this->redirect_to_page( __( 'Please enter a valid email address for the test email.', 'nnax-admin' ), 'error' );
			return;
		}

		$this->runtime_settings_override = $this->build_settings_from_template_data(
			$this->sanitize_template_settings_payload( $template_data )
		);

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WordPress filter hook triggered to retrieve the processed from address.
		$effective_from = apply_filters( 'wp_mail_from', get_option( 'admin_email' ) );
		if ( ! is_email( $effective_from ) ) {
			$this->runtime_settings_override = null;
			$this->redirect_to_page(
				sprintf(
					/* translators: %s: the invalid from-email address. */
					__( 'The sender email address "%s" is invalid. Please enter a valid sender address or leave the field empty.', 'nnax-admin' ),
					esc_html( $effective_from )
				),
				'error'
			);
			return;
		}

		$subject = __( 'nnax Admin test email', 'nnax-admin' );
		$message = '<p>' . esc_html__( 'This is a test email with your branding.', 'nnax-admin' ) . '</p>';
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		// --- Diagnostic state (closures avoid any object-identity issues) ---
		$captured_wp_error   = null;
		$phpmailer_reached   = false;
		$phpmailer_mailer    = '';

		// Capture wp_mail_failed via closure (not instance method) for reliability.
		$on_mail_failed = static function ( $error ) use ( &$captured_wp_error ) {
			$captured_wp_error = $error;
		};
		add_action( 'wp_mail_failed', $on_mail_failed );

		// Capture phpmailer_init to know whether WordPress even gets to PHPMailer setup.
		$on_phpmailer_init = static function ( $phpmailer ) use ( &$phpmailer_reached, &$phpmailer_mailer ) {
			$phpmailer_reached = true;
			$phpmailer_mailer  = $phpmailer->Mailer ?? '';
		};
		add_action( 'phpmailer_init', $on_phpmailer_init, 0 );

		// FluentSMTP-specific failure action.
		$captured_fluent_error = '';
		$on_fluent_failed = static function ( $response ) use ( &$captured_fluent_error ) {
			if ( isset( $response['error'] ) ) {
				$captured_fluent_error = (string) $response['error'];
			} elseif ( is_string( $response ) ) {
				$captured_fluent_error = $response;
			}
		};
		add_action( 'fluentmail_email_failed', $on_fluent_failed, 10, 1 );

		$sent      = false;
		$throwable = null;

		try {
			$sent = wp_mail( $recipient, $subject, $message, $headers );
		} catch ( \Throwable $e ) {
			$throwable = $e;
			$sent      = false;
		} finally {
			remove_action( 'wp_mail_failed', $on_mail_failed );
			remove_action( 'phpmailer_init', $on_phpmailer_init, 0 );
			remove_action( 'fluentmail_email_failed', $on_fluent_failed );
			$this->runtime_settings_override = null;
		}

		if ( $sent ) {
			/* translators: %s: recipient email address. */
			$this->redirect_to_page( sprintf( __( 'Test email was sent to %s.', 'nnax-admin' ), $recipient ), 'success' );
			return;
		}

		// --- Collect error from all sources ---
		$raw_error = '';
		if ( $throwable instanceof \Throwable ) {
			$raw_error = $throwable->getMessage();
		} elseif ( $captured_wp_error && is_wp_error( $captured_wp_error ) ) {
			$messages  = $captured_wp_error->get_error_messages();
			$raw_error = implode( ' ', array_filter( $messages ) );
		} elseif ( '' !== $captured_fluent_error ) {
			$raw_error = $captured_fluent_error;
		}

		// If phpmailer_init was never reached, there is a pre-PHPMailer failure.
		if ( ! $phpmailer_reached && '' === $raw_error ) {
			$raw_error = 'pre-phpmailer-failure';
		}

		// Log for WP_DEBUG_LOG.
		if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( sprintf(
				'[nnax Admin] Test-E-Mail: sent=%s, phpmailer_reached=%s, mailer=%s, raw_error=%s',
				$sent ? 'true' : 'false',
				$phpmailer_reached ? 'true' : 'false',
				$phpmailer_mailer,
				$raw_error
			) );
		}

		// --- Translate raw error to German ---
		$error_msg = __( 'The test email could not be sent.', 'nnax-admin' );

		if ( 'pre-phpmailer-failure' === $raw_error ) {
			// WordPress failed before PHPMailer was even set up — almost always
			// means no valid recipient or a filter returned corrupt mail args.
			$error_msg .= ' ' . __( 'The email could not be prepared internally. Please check the sender address and email settings.', 'nnax-admin' );
		} elseif ( '' !== $raw_error ) {
			$translations = array(
				'Could not instantiate mail function.'                  => __( 'The PHP mail function is not available on this server. An SMTP plugin is required.', 'nnax-admin' ),
				'SMTP connect() failed.'                                => __( 'SMTP connection failed. Please check the SMTP settings.', 'nnax-admin' ),
				'Could not connect to SMTP host.'                       => __( 'Connection to the SMTP server failed.', 'nnax-admin' ),
				'SMTP Error: Could not connect to SMTP host.'           => __( 'SMTP error: connection to the SMTP server is not possible.', 'nnax-admin' ),
				'SMTP Error: Could not authenticate.'                   => __( 'SMTP error: authentication failed. Check the username or password.', 'nnax-admin' ),
				'Invalid address:'                                      => __( 'An invalid sender email address was provided.', 'nnax-admin' ),
				'Message body empty'                                    => __( 'The email message is empty.', 'nnax-admin' ),
				'You must provide at least one recipient email address.' => __( 'At least one recipient email address is required.', 'nnax-admin' ),
				'Mailer Error:'                                         => __( 'Mailer error: the email could not be sent.', 'nnax-admin' ),
				'The following From address failed:'                    => __( 'The specified sender address was rejected by the server.', 'nnax-admin' ),
				'Recipients list is empty'                              => __( 'The recipient list is empty.', 'nnax-admin' ),
				'Connection: opening to'                                => __( 'Opening the SMTP connection failed.', 'nnax-admin' ),
				'not connected'                                         => __( 'There is no connection to the SMTP server.', 'nnax-admin' ),
			);

			$detail = null;
			foreach ( $translations as $english => $german ) {
				if ( false !== stripos( $raw_error, $english ) ) {
					$detail = $german;
					break;
				}
			}

			$error_msg .= ' ' . ( null !== $detail ? $detail : esc_html( $raw_error ) );
		} else {
			$error_msg .= ' ' . __( 'Please check the email settings. An SMTP plugin is required for local server environments.', 'nnax-admin' );
		}

		$this->redirect_to_page( $error_msg, 'error' );
	}

	private function redirect_to_page( string $message, string $type ): void {
		$args = array_merge(
			$this->get_redirect_context_args(),
			array(
				'page'               => 'nnaxadmin-email',
				'nnaxadmin_msg'      => rawurlencode( $message ),
				'nnaxadmin_msg_type' => sanitize_key( $type ),
			)
		);

		wp_safe_redirect(
			add_query_arg(
				$args,
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	private function get_redirect_context_args(): array {
		$query = array();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- only used to preserve safe locale context during post-save redirect.
		$referer = isset( $_POST['_wp_http_referer'] ) ? esc_url_raw( wp_unslash( (string) $_POST['_wp_http_referer'] ) ) : '';
		if ( '' !== $referer ) {
			$referer_query = wp_parse_url( $referer, PHP_URL_QUERY );
			if ( is_string( $referer_query ) && '' !== $referer_query ) {
				parse_str( $referer_query, $query );
			}
		}

		$context_args = array();
		foreach ( array( '_locale', 'lang', 'locale', 'wp_lang' ) as $key ) {
			if ( empty( $query[ $key ] ) ) {
				continue;
			}

			$context_args[ $key ] = sanitize_text_field( (string) $query[ $key ] );
		}

		return $context_args;
	}
}
