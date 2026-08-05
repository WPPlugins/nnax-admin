<?php
/**
 * nnax admin file.
 *
 * @package NnaxAdmin
 */
// phpcs:ignoreFile Squiz.Commenting.FileComment.Missing
// phpcs:ignoreFile WordPress.Files.FileName.InvalidClassFileName
// phpcs:disable Squiz.Commenting.FileComment.SpacingAfterComment,Squiz.Commenting.FileComment.Missing
// phpcs:disable Squiz.Commenting,Generic.Commenting.DocComment,WordPress.PHP.YodaConditions,Universal.Operators.DisallowShortTernary
namespace NnaxAdmin;

defined( 'ABSPATH' ) || exit;

class My_Profile_Page {

	private $settings;
	private $page_slug;

	public function __construct() {
		$this->settings = get_option(
			'nnaxadmin_userprofile_settings',
			array(
				'enabled' => 0,
				'roles'   => array(),
				'slug'    => 'nnax-my-profile',
			)
		);

		if ( empty( $this->settings['enabled'] ) ) {
			return;
		}

		$this->page_slug = ! empty( $this->settings['slug'] ) ? $this->settings['slug'] : 'nnax-my-profile';

		add_action( 'admin_menu', array( $this, 'register_menu' ), 99 );
		add_action( 'admin_init', array( $this, 'maybe_redirect_core_profile' ), 1 );
		add_action( 'admin_init', array( $this, 'handle_form_submit' ), 5 );
		add_action( 'admin_init', array( $this, 'maybe_hide_core_profile_menu' ), 99 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Rollen, die diese "Mein Profil"-Seite nutzen sollen.
	 */
	public function get_allowed_roles(): array {
		$roles = ! empty( $this->settings['roles'] ) ? (array) $this->settings['roles'] : array();
		$roles = apply_filters( 'nnax_my_profile_allowed_roles', $roles );

		// Normalize / unique
		$roles = array_filter( array_map( 'sanitize_key', (array) $roles ) );
		return array_values( array_unique( $roles ) );
	}

	public function current_user_is_allowed(): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$user = wp_get_current_user();
		if ( ! $user || empty( $user->roles ) ) {
			return false;
		}

		$allowed = $this->get_allowed_roles();

		// If no roles selected, maybe it's disabled but check for intersect
		if ( empty( $allowed ) ) {
			return false;
		}

		return (bool) array_intersect( $user->roles, $allowed );
	}

	public function register_menu(): void {
		if ( ! $this->current_user_is_allowed() ) {
			return;
		}

		$parent = current_user_can( 'edit_users' ) ? 'users.php' : 'profile.php';

		add_submenu_page(
			$parent,
			__( 'My profile', 'nnax-admin' ),
			__( 'My profile', 'nnax-admin' ),
			'read',
			$this->page_slug,
			array( $this, 'render_page' )
		);
	}

	public function maybe_hide_core_profile_menu(): void {
		if ( ! $this->current_user_is_allowed() ) {
			return;
		}

		// Falls "Benutzer" Menü existiert (Admins etc.)
		remove_submenu_page( 'users.php', 'profile.php' );

		// Falls WP das eigene Hauptmenü "Profil" benutzt
		remove_submenu_page( 'profile.php', 'profile.php' );

		// Fallback: WP hängt "Profil" manchmal als erstes Submenu rein
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- intentional menu mutation for profile submenu cleanup.
		global $submenu;
		if ( ! empty( $submenu['profile.php'] ) && isset( $submenu['profile.php'][0][2] ) && $submenu['profile.php'][0][2] === 'profile.php' ) {
			unset( $submenu['profile.php'][0] );
			$submenu['profile.php'] = array_values( $submenu['profile.php'] ); // Indizes neu sortieren
		}
	}


	public function maybe_redirect_core_profile(): void {
		if ( ! $this->current_user_is_allowed() ) {
			return;
		}

		global $pagenow;

		// Wenn wir schon auf unserer Seite sind: NICHT redirecten (sonst Loop)
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';
		if ( '' !== $page && $page === $this->page_slug ) {
			return;
		}

		// Nur die echte Core-Profilseite abfangen (ohne page=...)
		if ( $pagenow === 'profile.php' ) {

			$target = current_user_can( 'edit_users' )
				? admin_url( 'users.php?page=' . $this->page_slug )
				: admin_url( 'profile.php?page=' . $this->page_slug );

			wp_safe_redirect( $target );
			exit;
		}
	}

	public function handle_form_submit(): void {
		if ( ! $this->current_user_is_allowed() ) {
			return;
		}

		$action = isset( $_POST['nnax_my_profile_action'] ) ? sanitize_key( wp_unslash( (string) $_POST['nnax_my_profile_action'] ) ) : '';
		if ( '' === $action ) {
			return;
		}

		if ( ! current_user_can( 'read' ) ) {
			return;
		}

		check_admin_referer( 'nnax_my_profile_save', 'nnax_my_profile_nonce' );

		$user_id = get_current_user_id();
		$action  = sanitize_key( wp_unslash( $action_param ) );

		if ( $action === 'logout_everywhere' ) {
			// Alle anderen Sessions beenden, aktuelle bleibt aktiv
			if ( function_exists( 'wp_destroy_other_sessions' ) ) {
				wp_destroy_other_sessions();
			} elseif ( class_exists( 'WP_Session_Tokens' ) ) {
				// Fallback
				$manager = \WP_Session_Tokens::get_instance( $user_id );
				$manager->destroy_others( wp_get_session_token() );
			}

			wp_safe_redirect(
				add_query_arg(
					array(
						'page' => $this->page_slug,
						'hmsg' => 'sessions',
					),
					admin_url( 'users.php' )
				)
			);
			exit;
		}

		if ( $action !== 'save_profile' ) {
			return;
		}

		$errors = new \WP_Error();

		// Farbschema (admin_color)
		if ( isset( $_POST['admin_color'] ) ) {
			$admin_color = sanitize_key( wp_unslash( (string) $_POST['admin_color'] ) );
			// WP validiert intern auch, aber wir halten’s sauber
			update_user_meta( $user_id, 'admin_color', $admin_color );
		}

		// Vor-/Nachname
		$first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['first_name'] ) ) : '';
		$last_name  = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['last_name'] ) ) : '';

		// E-Mail
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		if ( $email && ! is_email( $email ) ) {
			$errors->add( 'email_invalid', __( 'Please enter a valid email address.', 'nnax-admin' ) );
		} else {
			$existing = email_exists( $email );
			if ( $email && $existing && (int) $existing !== (int) $user_id ) {
				$errors->add( 'email_exists', __( 'This email address is already in use.', 'nnax-admin' ) );
			}
		}

		// Passwort
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- raw password input must not be text-sanitized before validation.
		$pass1 = isset( $_POST['pass1'] ) ? wp_unslash( (string) $_POST['pass1'] ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- raw password input must not be text-sanitized before validation.
		$pass2 = isset( $_POST['pass2'] ) ? wp_unslash( (string) $_POST['pass2'] ) : '';

		$set_password = false;

		if ( $pass1 !== '' ) {
			if ( $pass1 !== $pass2 ) {
				$errors->add( 'pass_mismatch', __( 'The passwords do not match.', 'nnax-admin' ) );
			} elseif ( strlen( $pass1 ) < 8 ) {
				$errors->add( 'pass_short', __( 'The password should have at least 8 characters.', 'nnax-admin' ) );
			} else {
				$set_password = true;
			}
		}

		if ( $errors->has_errors() ) {
			// Fehler in URL serialisieren (kurz halten)
			wp_safe_redirect(
				add_query_arg(
					array(
						'page' => $this->page_slug,
						'herr' => rawurlencode( implode( ' | ', $errors->get_error_messages() ) ),
					),
					admin_url( 'users.php' )
				)
			);
			exit;
		}

		// Update user
		$userdata = array(
			'ID'         => $user_id,
			'first_name' => $first_name,
			'last_name'  => $last_name,
		);

		if ( $email ) {
			$userdata['user_email'] = $email;
		}

		$result = wp_update_user( $userdata );

		if ( is_wp_error( $result ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page' => $this->page_slug,
						'herr' => rawurlencode( $result->get_error_message() ),
					),
					admin_url( 'users.php' )
				)
			);
			exit;
		}

		if ( $set_password ) {
			// wp_update_user akzeptiert user_pass
			$pw_result = wp_update_user(
				array(
					'ID'        => $user_id,
					'user_pass' => $pass1,
				)
			);

			if ( is_wp_error( $pw_result ) ) {
				wp_safe_redirect(
					add_query_arg(
						array(
							'page' => $this->page_slug,
							'herr' => rawurlencode( $pw_result->get_error_message() ),
						),
						admin_url( 'users.php' )
					)
				);
				exit;
			}

			// Nach Passwortänderung bleibt man üblicherweise eingeloggt, WP setzt Cookies neu.
			wp_safe_redirect(
				add_query_arg(
					array(
						'page' => $this->page_slug,
						'hmsg' => 'saved_pw',
					),
					admin_url( 'users.php' )
				)
			);
			exit;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page' => $this->page_slug,
					'hmsg' => 'saved',
				),
				admin_url( 'users.php' )
			)
		);
		exit;
	}

	public function render_page(): void {
		if ( ! $this->current_user_is_allowed() ) {
			wp_die( esc_html__( 'No access.', 'nnax-admin' ) );
		}

		$user = wp_get_current_user();

		ob_start();
		?>

		<div class="wrap">
			<h1><?php echo esc_html__( 'My profile', 'nnax-admin' ); ?></h1>

			<?php
			// Notices
			$herr_param = isset( $_GET['herr'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['herr'] ) ) : '';
			$hmsg_param = isset( $_GET['hmsg'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['hmsg'] ) ) : '';
			if ( ! empty( $herr_param ) ) :
				?>
				<div class="nnax-grid nnax-grid-1">
					<div class="nnax-card nnax-feedback nnax-feedback--error">
						<strong><?php esc_html_e( 'Error', 'nnax-admin' ); ?></strong>
						<p class="nnax-card__muted"><?php echo esc_html( (string) wp_unslash( $herr_param ) ); ?></p>
					</div>
				</div>
				<?php
			elseif ( ! empty( $hmsg_param ) ) :
				$msg = sanitize_key( $hmsg_param );
				$map = array(
					'saved'    => __( 'Profile saved.', 'nnax-admin' ),
					'saved_pw' => __( 'Profile saved. Password was changed.', 'nnax-admin' ),
					'sessions' => __( 'All other sessions were logged out.', 'nnax-admin' ),
				);

				if ( isset( $map[ $msg ] ) ) :
					?>
					<div class="nnax-grid nnax-grid-1">
						<div class="nnax-card nnax-feedback nnax-feedback--success">
							<strong><?php esc_html_e( 'Success', 'nnax-admin' ); ?></strong>
							<p class="nnax-card__muted"><?php echo esc_html( $map[ $msg ] ); ?></p>
						</div>
					</div>
					<?php
				endif;
			endif;
			?>

			<form method="post" action="">
				<?php wp_nonce_field( 'nnax_my_profile_save', 'nnax_my_profile_nonce' ); ?>

				<table class="form-table" role="presentation">
					<tbody>

						<tr>
							<th scope="row"><?php echo esc_html__( 'Color scheme', 'nnax-admin' ); ?></th>
							<td>
								<?php
								if ( function_exists( 'admin_color_scheme_picker' ) ) {
									admin_color_scheme_picker( $user->ID );
								} else {
									echo '<em>' . esc_html__( 'Color scheme selection is not available.', 'nnax-admin' ) . '</em>';
								}
								?>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php echo esc_html__( 'Username', 'nnax-admin' ); ?></th>
							<td><code><?php echo esc_html( $user->user_login ); ?></code></td>
						</tr>

						<tr>
							<th scope="row">
								<label for="first_name"><?php echo esc_html__( 'First name', 'nnax-admin' ); ?></label>
							</th>
							<td>
								<input type="text"
									id="first_name"
									name="first_name"
									class="regular-text"
									value="<?php echo esc_attr( $user->first_name ); ?>">
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="last_name"><?php echo esc_html__( 'Last name', 'nnax-admin' ); ?></label>
							</th>
							<td>
								<input type="text"
									id="last_name"
									name="last_name"
									class="regular-text"
									value="<?php echo esc_attr( $user->last_name ); ?>">
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="email"><?php echo esc_html__( 'Email', 'nnax-admin' ); ?></label>
							</th>
							<td>
								<input type="email"
									id="email"
									name="email"
									class="regular-text"
									value="<?php echo esc_attr( $user->user_email ); ?>">
							</td>
						</tr>

						<tr class="user-pass1-wrap" id="password">
							<th scope="row"><?php echo esc_html__( 'New password', 'nnax-admin' ); ?></th>
							<td>
								<input class="hidden" value=" " /><!-- #24364 workaround -->

								<button type="button" class="button wp-generate-pw hide-if-no-js">
									<?php echo esc_html__( 'Generate new password', 'nnax-admin' ); ?>
								</button>

								<div class="wp-pwd hide-if-js">
									<span class="password-input-wrapper">
										<input
											type="password"
											name="pass1"
											id="pass1"
											class="regular-text"
											value=""
											autocomplete="new-password"
											data-pw="<?php echo esc_attr( wp_generate_password( 24, true, true ) ); ?>"
											aria-describedby="pass-strength-result" />
									</span>

									<button type="button" class="button wp-hide-pw hide-if-no-js" data-toggle="0"
										aria-label="<?php echo esc_attr__( 'Show password', 'nnax-admin' ); ?>">
										<span class="dashicons dashicons-hidden"></span>
										<span class="text"><?php echo esc_html__( 'Show', 'nnax-admin' ); ?></span>
									</button>

									<button type="button" class="button wp-cancel-pw hide-if-no-js" data-toggle="0"
										aria-label="<?php echo esc_attr__( 'Cancel password change', 'nnax-admin' ); ?>">
										<span class="text"><?php echo esc_html__( 'Cancel', 'nnax-admin' ); ?></span>
									</button>

									<div class="nnax-hidden" id="pass-strength-result" aria-live="polite"></div>
								</div>

								<input type="hidden" name="pass2" id="pass2" value="" />

								<p class="description">
									<?php echo esc_html__( 'Leave empty if the password should stay unchanged.', 'nnax-admin' ); ?>
								</p>
							</td>
						</tr>
					</tbody>
				</table>

				<p class="submit">
					<button type="submit"
						class="button button-primary"
						name="nnax_my_profile_action"
						value="save_profile">
						<?php echo esc_html__( 'Save', 'nnax-admin' ); ?>
					</button>
				</p>
			</form>

			<hr>

			<h2><?php echo esc_html__( 'Sessions', 'nnax-admin' ); ?></h2>

			<form method="post" action="">
				<?php wp_nonce_field( 'nnax_my_profile_save', 'nnax_my_profile_nonce' ); ?>

				<p class="description">
					<?php echo esc_html__( 'Logs you out on all other devices/browsers. This session stays active.', 'nnax-admin' ); ?>
				</p>

				<p>
					<button type="submit"
						class="button"
						name="nnax_my_profile_action"
						value="logout_everywhere">
						<?php echo esc_html__( 'Log out everywhere', 'nnax-admin' ); ?>
					</button>
				</p>
			</form>
		</div>

		<?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- buffered markup is generated in this method with escaped output.
		echo ob_get_clean();
	}


	// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- hook signature defined by WordPress action.
	public function enqueue_assets( string $hook ): void {
		if ( ! $this->current_user_is_allowed() ) {
			return;
		}

		// auf users.php?page=... oder profile.php?page=...
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';
		if ( $page !== $this->page_slug ) {
			return;
		}

		// Lädt WP-Core Passwort-Generator + Stärkeindikator + UI
		wp_enqueue_script( 'user-profile' );
		wp_enqueue_script( 'password-strength-meter' );
	}
}
