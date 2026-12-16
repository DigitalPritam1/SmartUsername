<?php
/**
 * Self-service renames and the link on profile screens.
 *
 * @package SmartUsername
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets chosen roles change their own username, when an administrator allows it.
 */
class SmartUsername_Self_Service {

	const PAGE      = 'smartusername-self';
	const META_LAST = 'smartusername_last_self_rename';

	/**
	 * Screen hook suffix of the self-service page.
	 *
	 * @var string
	 */
	public static $hook = '';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'show_user_profile', array( __CLASS__, 'profile_link' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'profile_link' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_profile_script' ) );
	}

	/**
	 * URL of the self-service page.
	 *
	 * @return string
	 */
	public static function page_url() {
		return add_query_arg( 'page', self::PAGE, admin_url( 'profile.php' ) );
	}

	/**
	 * Whether self-service is switched on and the user's role may use it. Ignores the cooldown.
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	public static function eligible( $user ) {
		$settings = SmartUsername_Settings::get();
		if ( ! $settings['self_service'] || ! $user || ! $user->exists() ) {
			return false;
		}
		if ( is_multisite() && is_super_admin( $user->ID ) ) {
			return false;
		}
		return (bool) array_intersect( (array) $user->roles, (array) $settings['roles'] );
	}

	/**
	 * Time when the user may rename again, or 0 when they may rename now.
	 *
	 * @param WP_User $user User.
	 * @return int Unix timestamp.
	 */
	public static function next_allowed( $user ) {
		$days = (int) SmartUsername_Settings::get()['cooldown'];
		$last = (int) get_user_meta( $user->ID, self::META_LAST, true );
		if ( ! $days || ! $last ) {
			return 0;
		}
		$next = $last + $days * DAY_IN_SECONDS;
		return $next > time() ? $next : 0;
	}

	/**
	 * Permission check used by SmartUsername_Renamer for the "self" context.
	 *
	 * @param WP_User $user Target user.
	 * @return true|WP_Error
	 */
	public static function check( $user ) {
		if ( (int) $user->ID !== get_current_user_id() || ! self::eligible( $user ) ) {
			return new WP_Error( 'smartusername_self_disabled', __( 'You are not allowed to change your username.', 'smartusername' ) );
		}
		$next = self::next_allowed( $user );
		if ( $next ) {
			return new WP_Error(
				'smartusername_cooldown',
				/* translators: %s: date. */
				sprintf( __( 'You changed your username recently. You can change it again on %s.', 'smartusername' ), wp_date( get_option( 'date_format' ), $next ) )
			);
		}
		return true;
	}

	/**
	 * Add Profile > Change Username for eligible users who do not have the admin tool.
	 */
	public static function add_menu() {
		$user = wp_get_current_user();
		if ( current_user_can( SmartUsername_Renamer::capability() ) || ! self::eligible( $user ) ) {
			return;
		}
		self::$hook = (string) add_submenu_page(
			'profile.php',
			__( 'Change Username', 'smartusername' ),
			__( 'Change Username', 'smartusername' ),
			'read',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Handle the self-service form. Called from SmartUsername_Admin::handle_post().
	 */
	public static function handle_rename() {
		check_admin_referer( 'smartusername_self_rename', 'smartusername_nonce' );

		$user = wp_get_current_user();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Checked by SmartUsername_Renamer::validate(), which rejects anything sanitize_user() would alter.
		$raw   = isset( $_POST['smartusername_new_username'] ) ? trim( (string) wp_unslash( $_POST['smartusername_new_username'] ) ) : '';
		$extra = array( 'username' => sanitize_text_field( $raw ) );

		if ( empty( $_POST['smartusername_confirm_logout'] ) ) {
			self::redirect_with_notice( 'error', __( 'Tick the box to confirm that you will be signed out.', 'smartusername' ), $extra );
		}

		$change = SmartUsername_Renamer::rename( $user, $raw, array( 'context' => 'self' ) );
		if ( is_wp_error( $change ) ) {
			self::redirect_with_notice( 'error', $change->get_error_message(), $extra );
		}

		wp_logout();
		wp_safe_redirect( add_query_arg( 'smartusername_renamed', '1', wp_login_url() ) );
		exit;
	}

	/**
	 * Store a notice and return to the self-service page.
	 *
	 * @param string $type    Notice type.
	 * @param string $message Plain text message.
	 * @param array  $extra   Form values to restore.
	 */
	private static function redirect_with_notice( $type, $message, $extra = array() ) {
		set_transient( 'smartusername_notice_' . get_current_user_id(), array_merge( $extra, array( 'type' => $type, 'message' => $message ) ), 60 );
		wp_safe_redirect( self::page_url() );
		exit;
	}

	/**
	 * Output the self-service page.
	 */
	public static function render_page() {
		$user = wp_get_current_user();
		if ( ! self::eligible( $user ) ) {
			return;
		}
		$notice_key = 'smartusername_notice_' . $user->ID;
		$notice     = get_transient( $notice_key );
		if ( $notice ) {
			delete_transient( $notice_key );
		}
		$notice   = is_array( $notice ) ? $notice : array();
		$username = isset( $notice['username'], $notice['type'] ) && 'error' === $notice['type'] ? (string) $notice['username'] : '';
		$next     = self::next_allowed( $user );
		$days     = (int) SmartUsername_Settings::get()['cooldown'];
		?>
		<div class="wrap smartusername-wrap">
			<header class="smartusername-hero">
				<span class="smartusername-mark dashicons dashicons-id-alt" aria-hidden="true"></span>
				<div class="smartusername-hero-text">
					<h1><?php esc_html_e( 'Change Username', 'smartusername' ); ?></h1>
					<p><?php esc_html_e( 'Pick a new username for your account.', 'smartusername' ); ?></p>
				</div>
			</header>
			<hr class="wp-header-end">

			<?php if ( ! empty( $notice['message'] ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( 'success' === $notice['type'] ? 'success' : 'error' ); ?>">
					<p><?php echo esc_html( $notice['message'] ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( $next ) : ?>
				<div class="smartusername-card">
					<p class="smartusername-empty">
						<?php
						/* translators: %s: date. */
						echo esc_html( sprintf( __( 'You changed your username recently. You can change it again on %s.', 'smartusername' ), wp_date( get_option( 'date_format' ), $next ) ) );
						?>
					</p>
				</div>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( self::page_url() ); ?>" class="smartusername-card smartusername-form" novalidate>
					<?php wp_nonce_field( 'smartusername_self_rename', 'smartusername_nonce' ); ?>
					<input type="hidden" name="smartusername_action" value="self_rename">
					<input type="hidden" name="smartusername_user_id" id="smartusername_user_id" value="<?php echo esc_attr( $user->ID ); ?>">

					<div class="smartusername-field">
						<label for="smartusername_new_username"><?php esc_html_e( 'New username', 'smartusername' ); ?></label>
						<div class="smartusername-swap">
							<code id="smartusername-current-login" title="<?php esc_attr_e( 'Current username', 'smartusername' ); ?>"><?php echo esc_html( $user->user_login ); ?></code>
							<span class="smartusername-arrow" aria-hidden="true">&rarr;</span>
							<input type="text" name="smartusername_new_username" id="smartusername_new_username" value="<?php echo esc_attr( $username ); ?>" maxlength="<?php echo esc_attr( SmartUsername_Renamer::MAX_LENGTH ); ?>" autocomplete="off" autocapitalize="none" spellcheck="false" required aria-describedby="smartusername-status smartusername-rules">
						</div>
						<p class="smartusername-status" id="smartusername-status" role="status" aria-live="polite"></p>
						<p class="description" id="smartusername-rules"><?php esc_html_e( 'Letters, numbers, spaces and . - _ @', 'smartusername' ); ?></p>
					</div>

					<label class="smartusername-check smartusername-confirm smartusername-self-only" data-self="1">
						<input type="checkbox" name="smartusername_confirm_logout" value="1" id="smartusername_confirm_logout">
						<span>
							<?php esc_html_e( 'Sign me out after the change. I will log in with the new username or my email.', 'smartusername' ); ?>
							<?php
							if ( $days ) {
								/* translators: %d: number of days. */
								echo esc_html( ' ' . sprintf( _n( 'Next change possible in %d day.', 'Next change possible in %d days.', $days, 'smartusername' ), $days ) );
							}
							?>
						</span>
					</label>

					<div class="smartusername-actions">
						<?php submit_button( __( 'Change username', 'smartusername' ), 'primary large', 'smartusername_submit', false ); ?>
						<span class="description"><?php esc_html_e( 'Password, email and content stay the same.', 'smartusername' ); ?></span>
					</div>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Add a "Change username" link to Profile and Edit User screens.
	 *
	 * @param WP_User $profile_user User being edited.
	 */
	public static function profile_link( $profile_user ) {
		$url = '';
		if ( true === SmartUsername_Renamer::can_rename( $profile_user ) ) {
			$url = SmartUsername_Admin::page_url( array( 'user_id' => $profile_user->ID ) );
		} elseif ( (int) $profile_user->ID === get_current_user_id() && self::eligible( $profile_user ) ) {
			$url = self::page_url();
		}
		if ( ! $url ) {
			return;
		}
		?>
		<h2 id="smartusername-profile-section"><?php esc_html_e( 'Username', 'smartusername' ); ?></h2>
		<table class="form-table" role="presentation" id="smartusername-profile-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Change username', 'smartusername' ); ?></th>
				<td>
					<a class="button" id="smartusername-profile-link" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Change username', 'smartusername' ); ?></a>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * On profile screens, move the link next to the Username field.
	 *
	 * @param string $hook Current admin screen hook.
	 */
	public static function enqueue_profile_script( $hook ) {
		if ( 'profile.php' === $hook || 'user-edit.php' === $hook ) {
			wp_enqueue_script( 'smartusername-profile', SMARTUSERNAME_URL . 'assets/js/profile.js', array(), smartusername_asset_ver( 'assets/js/profile.js' ), true );
		}
	}
}
