<?php
/**
 * Admin screen, form handling and live availability check.
 *
 * @package SmartUsername
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Users > Change Username.
 */
class SmartUsername_Admin {

	const PAGE = 'smartusername';

	/**
	 * Screen hook suffix returned by add_users_page().
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_post_smartusername_hide_pro', array( __CLASS__, 'hide_pro_card' ) );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'plugin_row_meta' ), 10, 2 );
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_post' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_ajax_smartusername_check', array( __CLASS__, 'ajax_check' ) );
		add_filter( 'user_row_actions', array( __CLASS__, 'user_row_action' ), 10, 2 );
		add_filter( 'plugin_action_links_' . SMARTUSERNAME_BASENAME, array( __CLASS__, 'plugin_action_link' ) );
	}

	/**
	 * URL of the plugin screen.
	 *
	 * @param array $args Extra query args.
	 * @return string
	 */
	public static function page_url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'users.php' ) );
	}

	/**
	 * Add the Users submenu page.
	 */
	public static function add_menu() {
		self::$hook = add_users_page(
			__( 'Change Username', 'smartusername' ),
			__( 'Change Username', 'smartusername' ),
			SmartUsername_Renamer::capability(),
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Load styles and scripts on the plugin screen only.
	 *
	 * @param string $hook Current admin screen hook.
	 */
	public static function enqueue_assets( $hook ) {
		if ( '' === $hook || ! in_array( $hook, array( self::$hook, SmartUsername_Self_Service::$hook ), true ) ) {
			return;
		}
		wp_enqueue_style( 'smartusername-admin', SMARTUSERNAME_URL . 'assets/css/admin.css', array(), SMARTUSERNAME_VERSION );
		wp_enqueue_script( 'smartusername-admin', SMARTUSERNAME_URL . 'assets/js/admin.js', array(), SMARTUSERNAME_VERSION, true );
		wp_localize_script(
			'smartusername-admin',
			'smartusernameAdmin',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'nonce'         => wp_create_nonce( 'smartusername_check' ),
				'currentUserId' => get_current_user_id(),
				'maxLength'     => SmartUsername_Renamer::MAX_LENGTH,
				/* translators: 1: number of characters typed, 2: maximum allowed. */
				'counter'       => __( '%1$d / %2$d characters', 'smartusername' ),
				'checking'      => __( 'Checking availability...', 'smartusername' ),
				'checkFailed'   => __( 'Could not check right now. The name will be checked again when you save.', 'smartusername' ),
				'confirmClear'  => __( 'Clear the rename log? This cannot be undone.', 'smartusername' ),
				'renaming'      => __( 'Renaming...', 'smartusername' ),
				'working'       => __( 'Saving...', 'smartusername' ),
			)
		);
	}

	/**
	 * Add a "Change username" link to each row on the Users screen.
	 *
	 * @param string[] $actions Row actions.
	 * @param WP_User  $user    Row user.
	 * @return string[]
	 */
	public static function user_row_action( $actions, $user ) {
		if ( true === SmartUsername_Renamer::can_rename( $user ) ) {
			$actions['smartusername'] = sprintf(
				'<a href="%1$s" aria-label="%2$s">%3$s</a>',
				esc_url( self::page_url( array( 'user_id' => $user->ID ) ) ),
				/* translators: %s: username. */
				esc_attr( sprintf( __( 'Change username of %s', 'smartusername' ), $user->user_login ) ),
				esc_html__( 'Change username', 'smartusername' )
			);
		}
		return $actions;
	}

	/**
	 * Whether SmartUsername Pro is active.
	 *
	 * @return bool
	 */
	public static function pro_active() {
		return defined( 'SUP_VERSION' );
	}

	/**
	 * Pro add-on card, shown only on this screen. Hidden for good once dismissed, or when Pro is active.
	 */
	public static function render_pro_card() {
		if ( self::pro_active() || get_user_meta( get_current_user_id(), 'smartusername_hide_pro_card', true ) ) {
			return;
		}
		$url     = 'https://smartusername.com/pro/?utm_source=plugin&utm_medium=card&utm_campaign=free';
		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=smartusername_hide_pro' ), 'smartusername_hide_pro' );
		$items   = array(
			__( 'Weekly exposure monitor with email alerts', 'smartusername' ),
			__( 'Bulk rename from CSV, with a preview', 'smartusername' ),
			__( 'One-click undo and full history', 'smartusername' ),
			__( 'Client reports and white label', 'smartusername' ),
		);
		?>
		<section class="smartusername-card smartusername-pro-card" aria-labelledby="smartusername-pro-title">
			<a class="smartusername-pro-close" href="<?php echo esc_url( $dismiss ); ?>" aria-label="<?php esc_attr_e( 'Hide this card', 'smartusername' ); ?>">&times;</a>
			<span class="smartusername-pro-tag"><?php esc_html_e( 'Optional add-on', 'smartusername' ); ?></span>
			<h2 class="smartusername-card-title" id="smartusername-pro-title"><?php esc_html_e( 'SmartUsername Pro', 'smartusername' ); ?></h2>
			<p><?php esc_html_e( 'For agencies and busy sites. Everything on this screen stays free.', 'smartusername' ); ?></p>
			<ul>
				<?php foreach ( $items as $item ) : ?>
					<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php echo esc_html( $item ); ?></li>
				<?php endforeach; ?>
			</ul>
			<a class="smartusername-pro-btn" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See Pro features', 'smartusername' ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens smartusername.com in a new tab)', 'smartusername' ); ?></span></a>
		</section>
		<?php
	}

	/**
	 * Hide the Pro card for the current user.
	 */
	public static function hide_pro_card() {
		check_admin_referer( 'smartusername_hide_pro' );
		if ( current_user_can( SmartUsername_Renamer::capability() ) ) {
			update_user_meta( get_current_user_id(), 'smartusername_hide_pro_card', 1 );
		}
		wp_safe_redirect( self::page_url() );
		exit;
	}

	/**
	 * Docs and Pro links in the plugin row on the Plugins screen.
	 *
	 * @param string[] $meta Row meta.
	 * @param string   $file Plugin file.
	 * @return string[]
	 */
	public static function plugin_row_meta( $meta, $file ) {
		if ( SMARTUSERNAME_BASENAME !== $file ) {
			return $meta;
		}
		$meta[] = '<a href="https://smartusername.com/docs/" target="_blank" rel="noopener">' . esc_html__( 'Docs', 'smartusername' ) . '</a>';
		if ( ! self::pro_active() ) {
			$meta[] = '<a href="https://smartusername.com/pro/?utm_source=plugin&amp;utm_medium=plugins-list&amp;utm_campaign=free" target="_blank" rel="noopener">' . esc_html__( 'SmartUsername Pro', 'smartusername' ) . '</a>';
		}
		return $meta;
	}

	/**
	 * Add a link next to "Deactivate" on the Plugins screen.
	 *
	 * @param string[] $links Action links.
	 * @return string[]
	 */
	public static function plugin_action_link( $links ) {
		if ( current_user_can( SmartUsername_Renamer::capability() ) ) {
			$links[] = '<a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Change Username', 'smartusername' ) . '</a>';
		}
		return $links;
	}

	/**
	 * Store a notice for the next page view.
	 *
	 * @param string $type    success, error or info.
	 * @param string $message Plain text message.
	 * @param array  $extra   Form values to restore after an error.
	 * @param int    $ttl     Lifetime in seconds.
	 */
	private static function set_notice( $type, $message, $extra = array(), $ttl = 60 ) {
		set_transient(
			'smartusername_notice_' . get_current_user_id(),
			array_merge( $extra, array( 'type' => $type, 'message' => $message ) ),
			$ttl
		);
	}

	/**
	 * Store a notice and go back to the plugin screen.
	 *
	 * @param string $type    Notice type.
	 * @param string $message Plain text message.
	 * @param array  $args    Query args for the screen URL.
	 * @param array  $extra   Form values to restore.
	 */
	private static function redirect_with_notice( $type, $message, $args = array(), $extra = array() ) {
		self::set_notice( $type, $message, $extra );
		wp_safe_redirect( self::page_url( $args ) );
		exit;
	}

	/**
	 * Handle the rename and clear-log forms.
	 */
	public static function handle_post() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Router only. Each handler verifies its own nonce before doing anything.
		if ( ! isset( $_POST['smartusername_action'] ) ) {
			return;
		}
		$action = sanitize_key( wp_unslash( $_POST['smartusername_action'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( 'rename' === $action ) {
			self::handle_rename();
		} elseif ( 'clear_log' === $action ) {
			self::handle_clear_log();
		} elseif ( 'self_rename' === $action ) {
			SmartUsername_Self_Service::handle_rename();
		} elseif ( 'fix_slugs' === $action ) {
			self::handle_fix_slugs();
		}
	}

	/**
	 * Rename form.
	 */
	private static function handle_rename() {
		check_admin_referer( 'smartusername_change_username', 'smartusername_nonce' );
		if ( ! current_user_can( SmartUsername_Renamer::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to change usernames.', 'smartusername' ), 403 );
		}

		$current_id  = get_current_user_id();
		$user_id     = isset( $_POST['smartusername_user_id'] ) ? absint( $_POST['smartusername_user_id'] ) : $current_id;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Checked by SmartUsername_Renamer::validate(), which rejects anything sanitize_user() would alter.
		$raw         = isset( $_POST['smartusername_new_username'] ) ? trim( (string) wp_unslash( $_POST['smartusername_new_username'] ) ) : '';
		$update_slug = ! empty( $_POST['smartusername_update_slug'] );
		$notify      = ! empty( $_POST['smartusername_notify'] );
		$keep_trap   = ! empty( $_POST['smartusername_keep_trap'] );
		$confirmed   = ! empty( $_POST['smartusername_confirm_logout'] );
		$args        = array( 'user_id' => $user_id );
		$extra       = array(
			'username'    => sanitize_text_field( $raw ),
			'update_slug' => $update_slug,
			'notify'      => $notify,
			'keep_trap'   => $keep_trap,
		);

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			self::redirect_with_notice( 'error', __( 'That user does not exist.', 'smartusername' ), array(), $extra );
		}
		if ( $user_id === $current_id && ! $confirmed ) {
			self::redirect_with_notice( 'error', __( 'You are renaming your own account. Tick the box to confirm that you will be signed out.', 'smartusername' ), $args, $extra );
		}

		$change = SmartUsername_Renamer::rename(
			$user,
			$raw,
			array(
				'update_slug' => $update_slug,
				'keep_trap'   => $keep_trap,
				'notify'      => $notify,
				'context'     => 'admin',
			)
		);
		if ( is_wp_error( $change ) ) {
			self::redirect_with_notice( 'error', $change->get_error_message(), $args, $extra );
		}

		if ( $user_id === $current_id ) {
			self::set_notice(
				'success',
				/* translators: %s: new username. */
				sprintf( __( 'Your username is now %s.', 'smartusername' ), $change['new_login'] ),
				array(),
				10 * MINUTE_IN_SECONDS
			);
			wp_logout();
			wp_safe_redirect( add_query_arg( 'smartusername_renamed', '1', wp_login_url( self::page_url() ) ) );
			exit;
		}

		/* translators: 1: old username, 2: new username. */
		$message = sprintf( __( 'Username changed from %1$s to %2$s. Their open sessions were ended.', 'smartusername' ), $change['old_login'], $change['new_login'] );
		if ( $change['new_slug'] !== $change['old_slug'] ) {
			/* translators: %s: new author slug. */
			$message .= ' ' . sprintf( __( 'Author slug is now %s and the old author URL redirects to it.', 'smartusername' ), $change['new_slug'] );
		}
		if ( $change['trap'] ) {
			/* translators: %s: old username. */
			$message .= ' ' . sprintf( __( '%s is now a trap: logins with it are refused and counted on the Dashboard.', 'smartusername' ), $change['old_login'] );
		}
		if ( true === $change['emailed'] ) {
			$message .= ' ' . __( 'An email with the new username was sent to them.', 'smartusername' );
		} elseif ( false === $change['emailed'] ) {
			$message .= ' ' . __( 'The notification email could not be sent, so please tell them yourself.', 'smartusername' );
		}
		self::redirect_with_notice( 'success', $message, $args );
	}

	/**
	 * Clear-log form.
	 */
	private static function handle_clear_log() {
		check_admin_referer( 'smartusername_clear_log', 'smartusername_log_nonce' );
		if ( ! current_user_can( SmartUsername_Renamer::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to change usernames.', 'smartusername' ), 403 );
		}
		SmartUsername_Log::clear();
		self::redirect_with_notice( 'success', __( 'Rename log cleared.', 'smartusername' ) );
	}

	/**
	 * Give public authors whose slug is their login a new slug.
	 */
	private static function handle_fix_slugs() {
		check_admin_referer( 'smartusername_fix_slugs', 'smartusername_fix_nonce' );
		if ( ! current_user_can( SmartUsername_Renamer::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to change usernames.', 'smartusername' ), 403 );
		}
		$changed = SmartUsername_Renamer::fix_public_slugs();
		self::redirect_with_notice(
			'success',
			/* translators: %d: number of authors. */
			sprintf( _n( '%d author URL no longer shows a login name.', '%d author URLs no longer show a login name.', $changed, 'smartusername' ), $changed )
		);
	}

	/**
	 * Live check used while typing.
	 */
	public static function ajax_check() {
		check_ajax_referer( 'smartusername_check', 'nonce' );

		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$user    = get_userdata( $user_id );
		if ( ! $user ) {
			wp_send_json_error( array( 'message' => __( 'That user does not exist.', 'smartusername' ) ), 400 );
		}
		$allowed = SmartUsername_Renamer::can_rename( $user );
		if ( is_wp_error( $allowed ) && (int) $user->ID === get_current_user_id() && SmartUsername_Self_Service::eligible( $user ) ) {
			$allowed = true;
		}
		if ( is_wp_error( $allowed ) ) {
			wp_send_json_error( array( 'message' => $allowed->get_error_message() ), 403 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated by SmartUsername_Renamer::validate(), only echoed back after sanitize_user().
		$raw    = isset( $_POST['username'] ) ? (string) wp_unslash( $_POST['username'] ) : '';
		$result = SmartUsername_Renamer::validate( $raw, $user );
		$data   = array(
			'currentLogin' => $user->user_login,
			'currentSlug'  => $user->user_nicename,
			'isSelf'       => (int) $user->ID === get_current_user_id(),
			'isRisky'      => in_array( strtolower( $user->user_login ), SmartUsername_Security::risky_usernames(), true ),
		);

		if ( is_wp_error( $result ) ) {
			$data['valid']   = false;
			$data['message'] = $result->get_error_message();
			wp_send_json_success( $data );
		}

		$data['valid'] = true;
		/* translators: %s: username. */
		$data['message'] = sprintf( __( '%s is available.', 'smartusername' ), $result );
		/* translators: %s: author slug. */
		$data['slug'] = sprintf( __( 'New slug: %s', 'smartusername' ), SmartUsername_Renamer::public_slug( $user, $result ) );
		wp_send_json_success( $data );
	}

	/**
	 * Output the screen.
	 */
	public static function render_page() {
		if ( ! current_user_can( SmartUsername_Renamer::capability() ) ) {
			return;
		}

		$current_id = get_current_user_id();
		$notice_key = 'smartusername_notice_' . $current_id;
		$notice     = get_transient( $notice_key );
		if ( $notice ) {
			delete_transient( $notice_key );
		}
		$notice = is_array( $notice ) ? $notice : array();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preselection of the user list.
		$selected_id = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : $current_id;
		$selected    = get_userdata( $selected_id );
		if ( ! $selected ) {
			$selected    = wp_get_current_user();
			$selected_id = $current_id;
		}

		$username    = isset( $notice['username'] ) && 'error' === $notice['type'] ? (string) $notice['username'] : '';
		$update_slug = ! empty( $notice['update_slug'] );
		$notify      = isset( $notice['notify'] ) ? ! empty( $notice['notify'] ) : true;
		$settings    = SmartUsername_Settings::get();
		$risky       = SmartUsername_Security::find();
		$exposure    = SmartUsername_Security::exposure();
		$keep_trap   = isset( $notice['keep_trap'] ) ? ! empty( $notice['keep_trap'] ) : in_array( strtolower( $selected->user_login ), SmartUsername_Security::risky_usernames(), true );
		$is_self     = $selected_id === $current_id;
		$log         = SmartUsername_Log::get();
		?>
		<div class="wrap smartusername-wrap">
			<div class="smartusername-header">
				<img class="smartusername-logo" src="<?php echo esc_url( SMARTUSERNAME_URL . 'assets/img/icon.svg' ); ?>" width="44" height="44" alt="">
				<div class="smartusername-header-text">
					<h1><?php esc_html_e( 'Change Username', 'smartusername' ); ?></h1>
					<p class="smartusername-lede"><?php esc_html_e( 'Rename any account without creating a new one. Posts, comments, roles and passwords stay the same.', 'smartusername' ); ?></p>
				</div>
				<?php if ( self::pro_active() ) : ?>
					<a class="smartusername-head-link" href="<?php echo esc_url( admin_url( 'users.php?page=smartusername-pro' ) ); ?>"><?php esc_html_e( 'Open SmartUsername Pro', 'smartusername' ); ?></a>
				<?php endif; ?>
			</div>
			<hr class="wp-header-end">

			<?php if ( ! empty( $notice['message'] ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( 'success' === $notice['type'] ? 'success' : 'error' ); ?> is-dismissible">
					<p><?php echo esc_html( $notice['message'] ); ?></p>
				</div>
			<?php endif; ?>
			<?php settings_errors(); ?>

			<div class="smartusername-layout">
				<div class="smartusername-main">
					<form method="post" action="<?php echo esc_url( self::page_url() ); ?>" class="smartusername-card smartusername-form" novalidate>
						<h2 class="smartusername-card-title"><?php esc_html_e( 'Rename a user', 'smartusername' ); ?></h2>
						<?php wp_nonce_field( 'smartusername_change_username', 'smartusername_nonce' ); ?>
						<input type="hidden" name="smartusername_action" value="rename">

						<div class="smartusername-field">
							<label for="smartusername_user_id"><?php esc_html_e( 'User', 'smartusername' ); ?></label>
							<?php
							wp_dropdown_users(
								array(
									'name'     => 'smartusername_user_id',
									'id'       => 'smartusername_user_id',
									'selected' => $selected_id,
									'show'     => 'display_name_with_login',
									'orderby'  => 'user_login',
								)
							);
							?>
							<p class="description" id="smartusername-user-help">
								<?php
								printf(
									/* translators: %s: current username. */
									esc_html__( 'Current username: %s', 'smartusername' ),
									'<code id="smartusername-current-login">' . esc_html( $selected->user_login ) . '</code>'
								);
								?>
							</p>
						</div>

						<div class="smartusername-field">
							<label for="smartusername_new_username"><?php esc_html_e( 'New username', 'smartusername' ); ?></label>
							<input type="text" name="smartusername_new_username" id="smartusername_new_username" class="regular-text" value="<?php echo esc_attr( $username ); ?>" maxlength="<?php echo esc_attr( SmartUsername_Renamer::MAX_LENGTH ); ?>" autocomplete="off" autocapitalize="none" spellcheck="false" required aria-describedby="smartusername-rules smartusername-status">
							<p class="description" id="smartusername-rules"><?php esc_html_e( 'Up to 60 characters. Letters, numbers, spaces and . - _ @ only.', 'smartusername' ); ?></p>
							<p class="smartusername-status" id="smartusername-status" role="status" aria-live="polite"></p>
						</div>

						<fieldset class="smartusername-field smartusername-options">
							<legend><?php esc_html_e( 'Options', 'smartusername' ); ?></legend>
							<label class="smartusername-check">
								<input type="checkbox" name="smartusername_update_slug" value="1" <?php checked( $update_slug ); ?> aria-describedby="smartusername-slug-help">
								<span>
									<strong><?php esc_html_e( 'Give the author URL a new slug', 'smartusername' ); ?></strong>
									<span class="description" id="smartusername-slug-help">
										<?php
										printf(
											/* translators: %s: current author slug. */
											esc_html__( 'Current slug: %s. The new slug comes from the display name, never the login, and the old author URL redirects to it with a 301.', 'smartusername' ),
											'<code id="smartusername-current-slug">' . esc_html( $selected->user_nicename ) . '</code>'
										);
										?>
										<span id="smartusername-slug-preview"></span>
									</span>
								</span>
							</label>
							<label class="smartusername-check">
								<input type="checkbox" name="smartusername_keep_trap" value="1" id="smartusername_keep_trap" <?php checked( $keep_trap ); ?>>
								<span>
									<strong><?php esc_html_e( 'Keep the old username as a trap', 'smartusername' ); ?></strong>
									<span class="description"><?php esc_html_e( 'Recommended for names like admin. Nobody will use it again, so every login with it is a bot: it is refused and counted on the Dashboard.', 'smartusername' ); ?></span>
								</span>
							</label>
							<label class="smartusername-check smartusername-self-only" data-self="<?php echo $is_self ? '1' : '0'; ?>">
								<input type="checkbox" name="smartusername_confirm_logout" value="1" id="smartusername_confirm_logout">
								<span>
									<strong><?php esc_html_e( 'I understand I will be signed out', 'smartusername' ); ?></strong>
									<span class="description"><?php esc_html_e( 'Required when you rename your own account. You will log in again with the new username or your email address.', 'smartusername' ); ?></span>
								</span>
							</label>
							<label class="smartusername-check smartusername-others-only">
								<input type="checkbox" name="smartusername_notify" value="1" <?php checked( $notify ); ?>>
								<span>
									<strong><?php esc_html_e( 'Email the user their new username', 'smartusername' ); ?></strong>
									<span class="description"><?php esc_html_e( 'Sends a short message to the account email address with the old and new username and the login link. Not sent when you rename yourself.', 'smartusername' ); ?></span>
								</span>
							</label>
						</fieldset>

						<div class="smartusername-actions">
							<?php submit_button( __( 'Change Username', 'smartusername' ), 'primary large', 'smartusername_submit', false ); ?>
						</div>
					</form>

					<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="smartusername-card" id="smartusername-protection" aria-labelledby="smartusername-protection-title">
						<h2 class="smartusername-card-title" id="smartusername-protection-title"><?php esc_html_e( 'Login name protection', 'smartusername' ); ?></h2>
						<p class="description smartusername-card-intro"><?php esc_html_e( 'WordPress shows author slugs, which usually are login names, in several public places. Close them so attackers have to guess the username as well as the password.', 'smartusername' ); ?></p>
						<?php settings_fields( SmartUsername_Settings::GROUP ); ?>
						<input type="hidden" name="<?php echo esc_attr( SmartUsername_Settings::OPTION ); ?>[_section]" value="protection">
						<fieldset class="smartusername-field smartusername-options">
							<legend class="screen-reader-text"><?php esc_html_e( 'Login name protection', 'smartusername' ); ?></legend>
							<label class="smartusername-check">
								<input type="checkbox" name="<?php echo esc_attr( SmartUsername_Settings::OPTION ); ?>[hide_logins]" value="1" <?php checked( $settings['hide_logins'] ); ?>>
								<span>
									<strong><?php esc_html_e( 'Hide login names from visitors', 'smartusername' ); ?></strong>
									<span class="description"><?php esc_html_e( 'Closes the REST API users list to visitors, sends ?author=1 lookups to the home page, drops the users sitemap, removes the author URL from embeds and shows one login error for any wrong username or password. Logged-in authors and editors keep the block editor tools.', 'smartusername' ); ?></span>
								</span>
							</label>
							<label class="smartusername-check">
								<input type="checkbox" name="<?php echo esc_attr( SmartUsername_Settings::OPTION ); ?>[disable_archives]" value="1" <?php checked( $settings['disable_archives'] ); ?>>
								<span>
									<strong><?php esc_html_e( 'Turn off author archives', 'smartusername' ); ?></strong>
									<span class="description"><?php esc_html_e( 'For sites that do not need author pages. Author links and author pages go to the home page, so no author slug is public at all.', 'smartusername' ); ?></span>
								</span>
							</label>
							<label class="smartusername-check">
								<input type="checkbox" name="<?php echo esc_attr( SmartUsername_Settings::OPTION ); ?>[trap]" value="1" <?php checked( $settings['trap'] ); ?>>
								<span>
									<strong><?php esc_html_e( 'Count login attempts with trap usernames', 'smartusername' ); ?></strong>
									<span class="description"><?php esc_html_e( 'Names nobody uses, like admin, plus old names you kept as traps. Attempts are refused as usual and counted on the Dashboard. No IP addresses are stored.', 'smartusername' ); ?></span>
								</span>
							</label>
						</fieldset>
						<div class="smartusername-actions">
							<?php submit_button( __( 'Save protection', 'smartusername' ), 'secondary', 'submit', false ); ?>
						</div>
					</form>

					<section class="smartusername-card" aria-labelledby="smartusername-log-title">
						<div class="smartusername-card-head">
							<h2 class="smartusername-card-title" id="smartusername-log-title"><?php esc_html_e( 'Recent renames', 'smartusername' ); ?></h2>
							<?php if ( $log ) : ?>
								<form method="post" action="<?php echo esc_url( self::page_url() ); ?>" class="smartusername-clear-log">
									<?php wp_nonce_field( 'smartusername_clear_log', 'smartusername_log_nonce' ); ?>
									<input type="hidden" name="smartusername_action" value="clear_log">
									<button type="submit" class="button-link button-link-delete"><?php esc_html_e( 'Clear log', 'smartusername' ); ?></button>
								</form>
							<?php endif; ?>
						</div>
						<?php if ( ! $log ) : ?>
							<p class="smartusername-empty"><?php esc_html_e( 'No usernames have been changed yet.', 'smartusername' ); ?></p>
						<?php else : ?>
							<div class="smartusername-table-wrap">
								<table class="widefat striped smartusername-log">
									<thead>
										<tr>
											<th scope="col"><?php esc_html_e( 'Date', 'smartusername' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Old username', 'smartusername' ); ?></th>
											<th scope="col"><?php esc_html_e( 'New username', 'smartusername' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Author slug', 'smartusername' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Changed by', 'smartusername' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $log as $entry ) : ?>
											<?php
											$entry = wp_parse_args(
												(array) $entry,
												array(
													'time'      => 0,
													'user_id'   => 0,
													'old_login' => '',
													'new_login' => '',
													'old_slug'  => '',
													'new_slug'  => '',
													'by'        => 0,
													'via'       => 'admin',
													'emailed'   => null,
												)
											);
											$by    = get_userdata( (int) $entry['by'] );
											$actor = $by ? $by->user_login : __( 'Deleted user', 'smartusername' );
											if ( 'cli' === $entry['via'] ) {
												/* translators: %s: username, or empty. */
												$actor = $by ? sprintf( __( 'WP-CLI (%s)', 'smartusername' ), $by->user_login ) : __( 'WP-CLI', 'smartusername' );
											} elseif ( 'self' === $entry['via'] ) {
												$actor = __( 'The user (self-service)', 'smartusername' );
											}
											if ( true === $entry['emailed'] ) {
												$actor .= ', ' . __( 'emailed', 'smartusername' );
											} elseif ( false === $entry['emailed'] ) {
												$actor .= ', ' . __( 'email failed', 'smartusername' );
											}
											?>
											<tr>
												<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $entry['time'] ) ); ?></td>
												<td><code><?php echo esc_html( $entry['old_login'] ); ?></code></td>
												<td>
													<?php if ( get_userdata( (int) $entry['user_id'] ) ) : ?>
														<a href="<?php echo esc_url( get_edit_user_link( (int) $entry['user_id'] ) ); ?>"><code><?php echo esc_html( $entry['new_login'] ); ?></code></a>
													<?php else : ?>
														<code><?php echo esc_html( $entry['new_login'] ); ?></code>
													<?php endif; ?>
												</td>
												<td>
													<?php
													if ( $entry['old_slug'] !== $entry['new_slug'] ) {
														/* translators: 1: old author slug, 2: new author slug. */
														echo esc_html( sprintf( __( '%1$s to %2$s', 'smartusername' ), $entry['old_slug'], $entry['new_slug'] ) );
													} else {
														esc_html_e( 'Unchanged', 'smartusername' );
													}
													?>
												</td>
												<td><?php echo esc_html( $actor ); ?></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
							<p class="description">
								<?php
								/* translators: %d: number of entries kept. */
								echo esc_html( sprintf( _n( 'The log keeps the latest %d change. It is stored on this site only.', 'The log keeps the latest %d changes. It is stored on this site only.', SmartUsername_Log::limit(), 'smartusername' ), SmartUsername_Log::limit() ) );
								?>
							</p>
						<?php endif; ?>
					</section>

					<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="smartusername-card" aria-labelledby="smartusername-self-title">
						<h2 class="smartusername-card-title" id="smartusername-self-title"><?php esc_html_e( 'Self-service renames', 'smartusername' ); ?></h2>
						<p class="description smartusername-card-intro"><?php esc_html_e( 'Let chosen roles change their own username from Profile > Change Username. The same rules and checks apply, and every change appears in the log.', 'smartusername' ); ?></p>
						<?php settings_fields( SmartUsername_Settings::GROUP ); ?>
						<input type="hidden" name="<?php echo esc_attr( SmartUsername_Settings::OPTION ); ?>[_section]" value="self">
						<fieldset class="smartusername-field smartusername-options">
							<legend class="screen-reader-text"><?php esc_html_e( 'Self-service', 'smartusername' ); ?></legend>
							<label class="smartusername-check">
								<input type="checkbox" name="<?php echo esc_attr( SmartUsername_Settings::OPTION ); ?>[self_service]" value="1" <?php checked( $settings['self_service'] ); ?>>
								<span>
									<strong><?php esc_html_e( 'Allow users to change their own username', 'smartusername' ); ?></strong>
									<span class="description"><?php esc_html_e( 'Off by default. Administrators always use this screen instead.', 'smartusername' ); ?></span>
								</span>
							</label>
						</fieldset>
						<fieldset class="smartusername-field">
							<legend><?php esc_html_e( 'Roles that may use it', 'smartusername' ); ?></legend>
							<div class="smartusername-roles">
								<?php foreach ( wp_roles()->get_names() as $role_key => $role_name ) : ?>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( SmartUsername_Settings::OPTION ); ?>[roles][]" value="<?php echo esc_attr( $role_key ); ?>" <?php checked( in_array( $role_key, (array) $settings['roles'], true ) ); ?>>
										<?php echo esc_html( translate_user_role( $role_name ) ); ?>
									</label>
								<?php endforeach; ?>
							</div>
						</fieldset>
						<div class="smartusername-field">
							<label for="smartusername_cooldown"><?php esc_html_e( 'Days between changes', 'smartusername' ); ?></label>
							<input type="number" min="0" max="3650" step="1" class="small-text" id="smartusername_cooldown" name="<?php echo esc_attr( SmartUsername_Settings::OPTION ); ?>[cooldown]" value="<?php echo esc_attr( (int) $settings['cooldown'] ); ?>" aria-describedby="smartusername-cooldown-help">
							<p class="description" id="smartusername-cooldown-help"><?php esc_html_e( 'How long a user must wait before changing their own username again. 0 means no limit. Changes made by administrators do not count.', 'smartusername' ); ?></p>
						</div>
						<div class="smartusername-actions">
							<?php submit_button( __( 'Save settings', 'smartusername' ), 'secondary', 'submit', false ); ?>
						</div>
					</form>
				</div>

				<div class="smartusername-side">
				<?php
				$verdicts = array(
					'hidden'  => array( __( 'Hidden', 'smartusername' ), 'dashicons-shield' ),
					'partial' => array( __( 'Partly hidden', 'smartusername' ), 'dashicons-shield-alt' ),
					'exposed' => array( __( 'Exposed', 'smartusername' ), 'dashicons-warning' ),
				);
				$verdict  = $verdicts[ $exposure['verdict'] ];
				$slug_fix = wp_list_filter( $exposure['checks'], array( 'id' => 'login' ) );
				$slug_fix = $slug_fix ? reset( $slug_fix ) : array();
				?>
				<section class="smartusername-card smartusername-security is-<?php echo esc_attr( $exposure['verdict'] ); ?>" aria-labelledby="smartusername-security-title">
					<h2 class="smartusername-card-title" id="smartusername-security-title">
						<span class="dashicons <?php echo esc_attr( $verdict[1] ); ?>" aria-hidden="true"></span>
						<?php esc_html_e( 'Exposure check', 'smartusername' ); ?>
						<span class="smartusername-verdict"><?php echo esc_html( $verdict[0] ); ?></span>
					</h2>
					<ul class="smartusername-checks">
						<?php foreach ( $exposure['checks'] as $check ) : ?>
							<li class="is-<?php echo esc_attr( $check['status'] ); ?>">
								<span class="dashicons <?php echo esc_attr( 'leak' === $check['status'] ? 'dashicons-dismiss' : ( 'partial' === $check['status'] ? 'dashicons-marker' : 'dashicons-yes-alt' ) ); ?>" aria-hidden="true"></span>
								<span>
									<strong><?php echo esc_html( $check['label'] ); ?></strong>
									<span class="screen-reader-text"><?php echo esc_html( 'leak' === $check['status'] ? __( 'Exposed:', 'smartusername' ) : __( 'OK:', 'smartusername' ) ); ?></span>
									<span class="description"><?php echo esc_html( $check['note'] ); ?></span>
								</span>
							</li>
						<?php endforeach; ?>
					</ul>
					<div class="smartusername-security-actions">
						<?php if ( ! $settings['hide_logins'] ) : ?>
							<a class="button button-primary" href="#smartusername-protection"><?php esc_html_e( 'Turn on protection', 'smartusername' ); ?></a>
						<?php endif; ?>
						<?php if ( ! empty( $slug_fix['users'] ) ) : ?>
							<form method="post" action="<?php echo esc_url( self::page_url() ); ?>">
								<?php wp_nonce_field( 'smartusername_fix_slugs', 'smartusername_fix_nonce' ); ?>
								<input type="hidden" name="smartusername_action" value="fix_slugs">
								<button type="submit" class="button">
									<?php
									/* translators: %d: number of authors. */
									echo esc_html( sprintf( _n( 'Fix %d author slug', 'Fix %d author slugs', count( $slug_fix['users'] ), 'smartusername' ), count( $slug_fix['users'] ) ) );
									?>
								</button>
							</form>
						<?php endif; ?>
						<?php foreach ( $risky as $risky_user ) : ?>
							<a class="button" href="<?php echo esc_url( self::page_url( array( 'user_id' => $risky_user->ID ) ) ); ?>">
								<?php
								/* translators: %s: username. */
								echo esc_html( sprintf( __( 'Rename %s', 'smartusername' ), $risky_user->user_login ) );
								?>
							</a>
						<?php endforeach; ?>
					</div>
					<p class="smartusername-outside">
						<a href="<?php echo esc_url( SmartUsername_Security::outside_scan_url() ); ?>" target="_blank" rel="noopener">
							<?php esc_html_e( 'Check from outside with the free Username Exposure Checker', 'smartusername' ); ?>
							<span class="screen-reader-text"><?php esc_html_e( '(opens digitalpritam.in in a new tab)', 'smartusername' ); ?></span>
							<span class="dashicons dashicons-external" aria-hidden="true"></span>
						</a>
						<span class="description"><?php esc_html_e( 'Opens digitalpritam.in with this site address filled in. Nothing is sent until you click.', 'smartusername' ); ?></span>
					</p>
				</section>
				<?php
				$trap_total = SmartUsername_Trap::recent_total();
				if ( $settings['trap'] && $trap_total ) :
					?>
					<section class="smartusername-card smartusername-trap-card" aria-label="<?php esc_attr_e( 'Login attacks caught', 'smartusername' ); ?>">
						<p class="smartusername-trap-total">
							<strong><?php echo esc_html( number_format_i18n( $trap_total ) ); ?></strong>
							<span><?php esc_html_e( 'login attempts used a trap username in the last 30 days', 'smartusername' ); ?></span>
						</p>
					</section>
				<?php endif; ?>
				<?php self::render_pro_card(); ?>
				<aside class="smartusername-card" aria-labelledby="smartusername-tips-title">
					<h2 class="smartusername-card-title" id="smartusername-tips-title"><?php esc_html_e( 'Good to know', 'smartusername' ); ?></h2>
					<ul class="smartusername-tips">
						<li>
							<span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
							<span><?php esc_html_e( 'Email login still works. WordPress accepts the email address on the login screen, so nobody is locked out by a new username.', 'smartusername' ); ?></span>
						</li>
						<li>
							<span class="dashicons dashicons-lock" aria-hidden="true"></span>
							<span><?php esc_html_e( 'Renamed users are signed out everywhere and log in again with the new name. Passwords do not change.', 'smartusername' ); ?></span>
						</li>
						<li>
							<span class="dashicons dashicons-admin-links" aria-hidden="true"></span>
							<span><?php esc_html_e( 'The author URL uses a separate slug. Update it only if you want the new name in public URLs; the old URL redirects.', 'smartusername' ); ?></span>
						</li>
						<li>
							<span class="dashicons dashicons-admin-users" aria-hidden="true"></span>
							<span><?php esc_html_e( 'The display name is not changed. Edit it on the user profile if needed.', 'smartusername' ); ?></span>
						</li>
					</ul>
				</aside>
				</div>
			</div>
		</div>
		<?php
	}
}
