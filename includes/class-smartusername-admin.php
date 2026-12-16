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
 * SmartUsername > Change Username.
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
		add_action( 'admin_post_smartusername_hide_review', array( __CLASS__, 'hide_review' ) );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'plugin_row_meta' ), 10, 2 );
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'submenu_file' ) );
		add_action( 'admin_init', array( __CLASS__, 'redirect_old_url' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'menu_style' ) );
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
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Own menu: SmartUsername, with one entry per section and the Pro add-on at the end.
	 */
	public static function add_menu() {
		$cap        = SmartUsername_Renamer::capability();
		$icon       = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" fill-rule="evenodd" d="M4 3h12a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zm3 3.5a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM4.5 14c.4-1.6 1.3-2.4 2.5-2.4s2.1.8 2.5 2.4h-5zM11 7h5v1.5h-5zm0 3h5v1.5h-5zm0 3h3.5v1.5H11z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Menu icon data URI, the format WordPress expects.
		self::$hook = add_menu_page(
			__( 'SmartUsername', 'smartusername' ),
			__( 'SmartUsername', 'smartusername' ),
			$cap,
			self::PAGE,
			array( __CLASS__, 'render_page' ),
			$icon,
			71
		);
		add_action( 'load-' . self::$hook, array( __CLASS__, 'add_help' ) );

		$tabs = self::tabs();
		add_submenu_page( self::PAGE, __( 'Change Username', 'smartusername' ), __( 'Change Username', 'smartusername' ), $cap, self::PAGE, array( __CLASS__, 'render_page' ) );
		foreach ( array( 'protection', 'history', 'settings' ) as $slug ) {
			add_submenu_page( self::PAGE, $tabs[ $slug ], $tabs[ $slug ], $cap, self::PAGE . '&tab=' . $slug, '__return_null' );
		}
		if ( self::pro_active() ) {
			add_submenu_page( self::PAGE, __( 'SmartUsername Pro', 'smartusername' ), __( 'Pro', 'smartusername' ) . ' <span class="smartusername-menu-badge is-on">' . esc_html__( 'Active', 'smartusername' ) . '</span>', $cap, 'users.php?page=smartusername-pro' );
		} elseif ( self::show_pro_items() ) {
			add_submenu_page( self::PAGE, __( 'SmartUsername Pro', 'smartusername' ), __( 'Pro add-on', 'smartusername' ), $cap, self::PAGE . '&tab=pro', '__return_null' );
		}
	}

	/**
	 * Keep the right submenu item highlighted for the current section.
	 *
	 * @param string|null $file Submenu file.
	 * @return string|null
	 */
	public static function submenu_file( $file ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only menu highlight.
		if ( isset( $_GET['page'] ) && self::PAGE === $_GET['page'] ) {
			$tab = self::current_tab();
			return 'rename' === $tab ? self::PAGE : self::PAGE . '&tab=' . $tab;
		}
		return $file;
	}

	/**
	 * Links saved before 1.5.0 point to Users > Change Username. Send them to the new menu.
	 */
	public static function redirect_old_url() {
		global $pagenow;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect of an old screen address.
		if ( 'users.php' === $pagenow && isset( $_GET['page'] ) && self::PAGE === $_GET['page'] ) {
			$args = array();
			foreach ( array( 'tab', 'user_id' ) as $key ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect.
				if ( isset( $_GET[ $key ] ) ) {
					$args[ $key ] = sanitize_key( wp_unslash( $_GET[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				}
			}
			wp_safe_redirect( self::page_url( $args ) );
			exit;
		}
	}

	/**
	 * Menu badge style, small enough to inline on every admin screen.
	 */
	public static function menu_style() {
		wp_add_inline_style( 'admin-menu', '#adminmenu .smartusername-menu-badge{display:inline-block;margin-left:4px;padding:0 7px;border-radius:9px;font-size:11px;font-weight:600;line-height:18px;color:#fff;background:#2e7d32;vertical-align:1px}' );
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
		wp_enqueue_style( 'smartusername-admin', SMARTUSERNAME_URL . 'assets/css/admin.css', array(), smartusername_asset_ver( 'assets/css/admin.css' ) );
		wp_enqueue_script( 'smartusername-admin', SMARTUSERNAME_URL . 'assets/js/admin.js', array(), smartusername_asset_ver( 'assets/js/admin.js' ), true );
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
	 * Hide the review line for the current user.
	 */
	public static function hide_review() {
		check_admin_referer( 'smartusername_hide_review' );
		update_user_meta( get_current_user_id(), 'smartusername_hide_review', 1 );
		wp_safe_redirect( self::page_url() );
		exit;
	}

	/**
	 * Hide the Pro items for the current user.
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
		self::redirect_with_notice( 'success', $message, $args, array( 'renamed' => 1 ) );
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
		self::redirect_with_notice( 'success', __( 'Rename log cleared.', 'smartusername' ), array( 'tab' => 'history' ) );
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
			sprintf( _n( '%d author URL no longer shows a login name.', '%d author URLs no longer show a login name.', $changed, 'smartusername' ), $changed ),
			array( 'tab' => 'protection' )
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
	 * Tabs on the screen: slug => label.
	 *
	 * @return string[]
	 */
	private static function tabs() {
		return array(
			'rename'     => __( 'Rename', 'smartusername' ),
			'protection' => __( 'Protection', 'smartusername' ),
			'history'    => __( 'History', 'smartusername' ),
			'settings'   => __( 'Settings', 'smartusername' ),
			'pro'        => __( 'SmartUsername Pro', 'smartusername' ),
		);
	}

	/**
	 * Icon and one-line intro for each tab.
	 *
	 * @return array[]
	 */
	private static function tab_meta() {
		return array(
			'rename'     => array( 'swap', __( 'Pick a user, type the new name, done. Posts, roles and password stay the same.', 'smartusername' ) ),
			'protection' => array( 'shield', __( 'Where visitors can see login names, and the switches that hide them.', 'smartusername' ) ),
			'history'    => array( 'history', __( 'Every username change on this site.', 'smartusername' ) ),
			'settings'   => array( 'settings', __( 'Let chosen roles change their own username.', 'smartusername' ) ),
			'pro'        => array( 'spark', __( 'An optional add-on. Everything in the free plugin stays free.', 'smartusername' ) ),
		);
	}

	/**
	 * Pro add-on features, shown as locked items until Pro is active.
	 *
	 * @return array[] slug => array( icon, label, description ).
	 */
	private static function pro_features() {
		return array(
			'bulk'    => array( 'bulk', __( 'Bulk rename', 'smartusername' ), __( 'Rename many users from a CSV, with a preview before anything changes.', 'smartusername' ) ),
			'undo'    => array( 'undo', __( 'Undo', 'smartusername' ), __( 'Reverse any rename in one click, with full searchable history.', 'smartusername' ) ),
			'monitor' => array( 'monitor', __( 'Monitor', 'smartusername' ), __( 'Your site is checked from outside every week and after updates, with email alerts.', 'smartusername' ) ),
			'lockout' => array( 'lockout', __( 'Lockout', 'smartusername' ), __( 'Block addresses that keep trying trap usernames.', 'smartusername' ) ),
			'reports' => array( 'reports', __( 'Reports', 'smartusername' ), __( 'A monthly attack report by email, and a PDF for clients.', 'smartusername' ) ),
			'label'   => array( 'label', __( 'White label', 'smartusername' ), __( 'Your agency brand on client sites.', 'smartusername' ) ),
		);
	}

	/**
	 * Line icon, same set as the Pro add-on.
	 *
	 * @param string $name Icon name.
	 */
	private static function icon( $name ) {
		$p = array(
			'swap'     => '<path d="M4 8h13"/><path d="m13 4 4 4-4 4"/><path d="M20 16H7"/><path d="m11 12-4 4 4 4"/>',
			'shield'   => '<path d="M12 3 4 6v6c0 5 3.4 8.4 8 9 4.6-.6 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
			'history'  => '<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 8v4l3 2"/>',
			'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
			'bulk'     => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 14h6"/><path d="M9 17h4"/>',
			'undo'     => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/>',
			'monitor'  => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
			'lockout'  => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
			'reports'  => '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>',
			'label'    => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
			'spark'    => '<path d="M12 3v4"/><path d="M12 17v4"/><path d="M3 12h4"/><path d="M17 12h4"/><path d="m6 6 2.5 2.5"/><path d="m15.5 15.5 2.5 2.5"/><path d="m18 6-2.5 2.5"/><path d="m8.5 15.5-2.5 2.5"/>',
			'check'    => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
			'arrow'    => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
			'alert'    => '<path d="M12 3 2 20h20z"/><path d="M12 10v4"/><path d="M12 17.5v.5"/>',
		);
		if ( ! isset( $p[ $name ] ) ) {
			return;
		}
		echo wp_kses(
			'<svg class="smartusername-i" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p[ $name ] . '</svg>',
			array(
				'svg'    => array( 'class' => true, 'width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true ),
				'path'   => array( 'd' => true ),
				'circle' => array( 'cx' => true, 'cy' => true, 'r' => true ),
				'rect'   => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true ),
			)
		);
	}

	/**
	 * Whether to list the locked Pro items. Hidden once dismissed, and replaced by real links when Pro is active.
	 *
	 * @return bool
	 */
	private static function show_pro_items() {
		return self::pro_active() || ! get_user_meta( get_current_user_id(), 'smartusername_hide_pro_card', true );
	}

	/**
	 * Current tab.
	 *
	 * @return string
	 */
	private static function current_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view switch.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'rename';
		return isset( self::tabs()[ $tab ] ) ? $tab : 'rename';
	}

	/**
	 * Short help in the screen's Help tab, so the screen itself stays short.
	 */
	public static function add_help() {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$screen->add_help_tab(
			array(
				'id'      => 'smartusername-basics',
				'title'   => __( 'Renaming', 'smartusername' ),
				'content' => '<ul>'
					. '<li>' . esc_html__( 'Posts, comments, roles and passwords stay the same. Only the login name changes.', 'smartusername' ) . '</li>'
					. '<li>' . esc_html__( 'The user is signed out everywhere and logs in again with the new name. Logging in with the email address always works.', 'smartusername' ) . '</li>'
					. '<li>' . esc_html__( 'The author URL has its own slug. Update it only if you want the new name in public URLs; the old URL redirects with a 301.', 'smartusername' ) . '</li>'
					. '<li>' . esc_html__( 'The display name is not changed. Edit it on the user profile if needed.', 'smartusername' ) . '</li>'
					. '</ul>',
			)
		);
		$screen->add_help_tab(
			array(
				'id'      => 'smartusername-protection',
				'title'   => __( 'Protection', 'smartusername' ),
				'content' => '<p>' . esc_html__( 'Hiding login names closes the REST API users list to visitors, sends ?author=1 lookups to the home page, drops the users sitemap, removes the author URL from embeds and shows one login error for any wrong username or password. Logged-in authors and editors keep the block editor tools.', 'smartusername' ) . '</p>'
					. '<p>' . esc_html__( 'Trap usernames are names nobody uses, like admin, plus old names you kept. Every login with one is refused and counted. No IP addresses are stored.', 'smartusername' ) . '</p>',
			)
		);
		$screen->set_help_sidebar( '<p><a href="https://smartusername.com/docs/" target="_blank" rel="noopener">' . esc_html__( 'Documentation', 'smartusername' ) . '</a></p>' );
	}

	/**
	 * Output the screen.
	 */
	public static function render_page() {
		if ( ! current_user_can( SmartUsername_Renamer::capability() ) ) {
			return;
		}

		$notice_key = 'smartusername_notice_' . get_current_user_id();
		$notice     = get_transient( $notice_key );
		if ( $notice ) {
			delete_transient( $notice_key );
		}
		$notice   = is_array( $notice ) ? $notice : array();
		$tab      = self::current_tab();
		$exposure = SmartUsername_Security::exposure();
		$leaks    = count( wp_list_filter( $exposure['checks'], array( 'status' => 'leak' ) ) );
		$log      = SmartUsername_Log::get();
		?>
		<div class="wrap smartusername-wrap">
			<header class="smartusername-hero">
				<img class="smartusername-logo" src="<?php echo esc_url( SMARTUSERNAME_URL . 'assets/img/icon.svg' ); ?>" width="44" height="44" alt="">
				<div class="smartusername-hero-text">
					<h1><?php esc_html_e( 'SmartUsername', 'smartusername' ); ?> <span class="smartusername-chip"><?php echo self::pro_active() ? esc_html__( 'Pro', 'smartusername' ) : esc_html__( 'Free', 'smartusername' ); ?></span></h1>
					<p><?php esc_html_e( 'Rename any user safely and keep login names private.', 'smartusername' ); ?></p>
				</div>
				<div class="smartusername-hero-actions">
					<a class="smartusername-pill is-<?php echo esc_attr( $leaks ? 'bad' : 'ok' ); ?>" href="<?php echo esc_url( self::page_url( array( 'tab' => 'protection' ) ) ); ?>">
						<i aria-hidden="true"></i>
						<?php
						if ( $leaks ) {
							/* translators: %d: number of places where login names show. */
							echo esc_html( sprintf( _n( 'Exposed in %d place', 'Exposed in %d places', $leaks, 'smartusername' ), $leaks ) );
						} else {
							esc_html_e( 'Login names hidden', 'smartusername' );
						}
						?>
					</a>
				</div>
			</header>
			<hr class="wp-header-end">

			<?php
			$tabs = self::tabs();
			$meta = self::tab_meta();
			?>
			<div class="smartusername-shell">
				<nav class="smartusername-side" aria-label="<?php esc_attr_e( 'SmartUsername sections', 'smartusername' ); ?>">
					<?php foreach ( array( 'rename', 'protection', 'history', 'settings' ) as $slug ) : ?>
						<a href="<?php echo esc_url( self::page_url( 'rename' === $slug ? array() : array( 'tab' => $slug ) ) ); ?>" class="<?php echo $tab === $slug ? 'is-on' : ''; ?>"<?php echo $tab === $slug ? ' aria-current="page"' : ''; ?>>
							<?php self::icon( $meta[ $slug ][0] ); ?>
							<span><?php echo esc_html( $tabs[ $slug ] ); ?></span>
							<?php if ( 'protection' === $slug && $leaks ) : ?>
								<em class="smartusername-badge is-bad"><?php echo esc_html( number_format_i18n( $leaks ) ); ?><span class="screen-reader-text"> <?php esc_html_e( 'issues', 'smartusername' ); ?></span></em>
							<?php elseif ( 'history' === $slug && $log ) : ?>
								<em class="smartusername-badge"><?php echo esc_html( number_format_i18n( count( $log ) ) ); ?></em>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
					<?php if ( self::show_pro_items() ) : ?>
						<p class="smartusername-side-label"><?php esc_html_e( 'Pro add-on', 'smartusername' ); ?></p>
						<?php foreach ( self::pro_features() as $slug => $f ) : ?>
							<?php
							$href = self::pro_active()
								? admin_url( 'users.php?page=smartusername-pro&tab=' . ( 'undo' === $slug ? 'history' : $slug ) )
								: self::page_url( array( 'tab' => 'pro', 'feature' => $slug ) );
							$on   = 'pro' === $tab && isset( $_GET['feature'] ) && sanitize_key( wp_unslash( $_GET['feature'] ) ) === $slug; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only highlight.
							?>
							<a href="<?php echo esc_url( $href ); ?>" class="<?php echo $on ? 'is-on' : ''; ?><?php echo self::pro_active() ? '' : ' is-locked'; ?>"<?php echo $on ? ' aria-current="page"' : ''; ?>>
								<?php self::icon( $f[0] ); ?>
								<span><?php echo esc_html( $f[1] ); ?></span>
								<?php if ( ! self::pro_active() ) : ?>
									<span class="screen-reader-text"><?php esc_html_e( '(Pro add-on)', 'smartusername' ); ?></span>
								<?php endif; ?>
							</a>
						<?php endforeach; ?>
					<?php endif; ?>
					<div class="smartusername-side-foot">
						<a href="https://smartusername.com/docs/" target="_blank" rel="noopener"><?php esc_html_e( 'Docs', 'smartusername' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'smartusername' ); ?></span></a>
						<?php if ( ! self::pro_active() && self::show_pro_items() ) : ?>
							<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=smartusername_hide_pro' ), 'smartusername_hide_pro' ) ); ?>"><?php esc_html_e( 'Hide Pro items', 'smartusername' ); ?></a>
						<?php endif; ?>
						<span>v<?php echo esc_html( SMARTUSERNAME_VERSION ); ?></span>
					</div>
				</nav>

				<main class="smartusername-main">
					<div class="smartusername-page-head">
						<h2><?php echo esc_html( $tabs[ $tab ] ); ?></h2>
						<p><?php echo esc_html( $meta[ $tab ][1] ); ?></p>
					</div>

					<?php if ( ! empty( $notice['message'] ) ) : ?>
						<div class="notice notice-<?php echo esc_attr( 'success' === $notice['type'] ? 'success' : 'error' ); ?> is-dismissible">
							<p><?php echo esc_html( $notice['message'] ); ?></p>
						</div>
						<?php if ( 'success' === $notice['type'] && ! empty( $notice['renamed'] ) && ! get_user_meta( get_current_user_id(), 'smartusername_hide_review', true ) ) : ?>
							<p class="smartusername-review">
								<?php esc_html_e( 'Did this save you time?', 'smartusername' ); ?>
								<a href="https://wordpress.org/support/plugin/smartusername/reviews/#new-post" target="_blank" rel="noopener"><?php esc_html_e( 'Leave a quick review', 'smartusername' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens wordpress.org in a new tab)', 'smartusername' ); ?></span></a>
								<a class="smartusername-review-hide" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=smartusername_hide_review' ), 'smartusername_hide_review' ) ); ?>"><?php esc_html_e( 'Do not ask again', 'smartusername' ); ?></a>
							</p>
						<?php endif; ?>
					<?php endif; ?>
					<?php settings_errors(); ?>

					<div class="smartusername-body">
						<?php
						if ( 'protection' === $tab ) {
							self::tab_protection( $exposure );
						} elseif ( 'history' === $tab ) {
							self::tab_history( $log );
						} elseif ( 'settings' === $tab ) {
							self::tab_settings();
						} elseif ( 'pro' === $tab ) {
							self::tab_pro();
						} else {
							self::tab_rename( $notice, $leaks );
						}
						?>
					</div>
				</main>
			</div>
		</div>
		<?php
	}

	/**
	 * Rename tab: one user, one new name, one button.
	 *
	 * @param array $notice Notice with form values to restore.
	 * @param int   $leaks  Places where login names show.
	 */
	private static function tab_rename( $notice, $leaks ) {
		$current_id = get_current_user_id();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preselection of the user list.
		$selected_id = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : $current_id;
		$selected    = get_userdata( $selected_id );
		if ( ! $selected ) {
			$selected    = wp_get_current_user();
			$selected_id = $current_id;
		}
		$error       = isset( $notice['type'] ) && 'error' === $notice['type'];
		$username    = $error && isset( $notice['username'] ) ? (string) $notice['username'] : '';
		$update_slug = ! empty( $notice['update_slug'] );
		$notify      = isset( $notice['notify'] ) ? ! empty( $notice['notify'] ) : true;
		$risky       = SmartUsername_Security::find();
		$keep_trap   = isset( $notice['keep_trap'] ) ? ! empty( $notice['keep_trap'] ) : in_array( strtolower( $selected->user_login ), SmartUsername_Security::risky_usernames(), true );
		$is_self     = $selected_id === $current_id;
		?>
		<?php if ( $risky || $leaks ) : ?>
			<div class="smartusername-alert" role="note">
				<span class="dashicons dashicons-warning" aria-hidden="true"></span>
				<p>
					<?php
					if ( $risky ) {
						echo esc_html(
							sprintf(
								/* translators: %s: comma separated usernames. */
								_n( '%s is the first username bots try. Rename it.', '%s are the first usernames bots try. Rename them.', count( $risky ), 'smartusername' ),
								implode( ', ', wp_list_pluck( $risky, 'user_login' ) )
							)
						);
					} else {
						esc_html_e( 'Visitors can still see your login names.', 'smartusername' );
					}
					?>
				</p>
				<?php foreach ( array_slice( $risky, 0, 2 ) as $risky_user ) : ?>
					<?php if ( (int) $risky_user->ID !== $selected_id ) : ?>
						<a class="button button-small" href="<?php echo esc_url( self::page_url( array( 'user_id' => $risky_user->ID ) ) ); ?>">
							<?php
							/* translators: %s: username. */
							echo esc_html( sprintf( __( 'Rename %s', 'smartusername' ), $risky_user->user_login ) );
							?>
						</a>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php if ( $leaks ) : ?>
					<a class="button button-small" href="<?php echo esc_url( self::page_url( array( 'tab' => 'protection' ) ) ); ?>"><?php esc_html_e( 'Fix exposure', 'smartusername' ); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( self::page_url() ); ?>" class="smartusername-card smartusername-form" novalidate>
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
			</div>

			<div class="smartusername-field">
				<label for="smartusername_new_username"><?php esc_html_e( 'New username', 'smartusername' ); ?></label>
				<div class="smartusername-swap">
					<code id="smartusername-current-login" title="<?php esc_attr_e( 'Current username', 'smartusername' ); ?>"><?php echo esc_html( $selected->user_login ); ?></code>
					<span class="smartusername-arrow" aria-hidden="true">&rarr;</span>
					<input type="text" name="smartusername_new_username" id="smartusername_new_username" value="<?php echo esc_attr( $username ); ?>" maxlength="<?php echo esc_attr( SmartUsername_Renamer::MAX_LENGTH ); ?>" autocomplete="off" autocapitalize="none" spellcheck="false" required aria-describedby="smartusername-status smartusername-rules">
				</div>
				<p class="smartusername-status" id="smartusername-status" role="status" aria-live="polite"></p>
				<p class="description" id="smartusername-rules"><?php esc_html_e( 'Letters, numbers, spaces and . - _ @', 'smartusername' ); ?></p>
			</div>

			<label class="smartusername-check smartusername-confirm smartusername-self-only" data-self="<?php echo $is_self ? '1' : '0'; ?>">
				<input type="checkbox" name="smartusername_confirm_logout" value="1" id="smartusername_confirm_logout">
				<span><?php esc_html_e( 'This is my own account. Sign me out after the change.', 'smartusername' ); ?></span>
			</label>

			<details class="smartusername-more"<?php echo $update_slug || ( $error && ! $notify ) ? ' open' : ''; ?>>
				<summary><?php esc_html_e( 'Options', 'smartusername' ); ?></summary>
				<label class="smartusername-check">
					<input type="checkbox" name="smartusername_update_slug" value="1" <?php checked( $update_slug ); ?>>
					<span>
						<strong><?php esc_html_e( 'Update the author URL', 'smartusername' ); ?></strong>
						<span class="description">
							<?php
							printf(
								/* translators: %s: current author slug. */
								esc_html__( 'Now %s. The old URL redirects.', 'smartusername' ),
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
						<strong><?php esc_html_e( 'Block the old username', 'smartusername' ); ?></strong>
						<span class="description"><?php esc_html_e( 'Logins with it are refused and counted as bots.', 'smartusername' ); ?></span>
					</span>
				</label>
				<label class="smartusername-check smartusername-others-only">
					<input type="checkbox" name="smartusername_notify" value="1" <?php checked( $notify ); ?>>
					<span>
						<strong><?php esc_html_e( 'Email the user their new username', 'smartusername' ); ?></strong>
					</span>
				</label>
			</details>

			<div class="smartusername-actions">
				<?php submit_button( __( 'Change username', 'smartusername' ), 'primary large', 'smartusername_submit', false ); ?>
				<span class="description"><?php esc_html_e( 'Posts, roles and password stay the same.', 'smartusername' ); ?></span>
			</div>
		</form>
		<?php
	}

	/**
	 * Protection tab: where login names show, and the switches that hide them.
	 *
	 * @param array $exposure Result of SmartUsername_Security::exposure().
	 */
	private static function tab_protection( $exposure ) {
		$settings = SmartUsername_Settings::get();
		$leaks    = wp_list_filter( $exposure['checks'], array( 'status' => 'leak' ) );
		$slug_fix = wp_list_filter( $exposure['checks'], array( 'id' => 'login' ) );
		$slug_fix = $slug_fix ? reset( $slug_fix ) : array();
		$names    = wp_list_filter( $exposure['checks'], array( 'id' => 'names' ) );
		$names    = $names ? reset( $names ) : array();
		$trap     = $settings['trap'] ? SmartUsername_Trap::recent_total() : 0;
		$opt      = SmartUsername_Settings::OPTION;
		?>
		<section class="smartusername-card smartusername-status-card is-<?php echo esc_attr( $exposure['verdict'] ); ?>" aria-labelledby="smartusername-verdict">
			<div class="smartusername-verdict-row">
				<span class="dashicons <?php echo esc_attr( $leaks ? 'dashicons-warning' : 'dashicons-shield' ); ?>" aria-hidden="true"></span>
				<div>
					<h2 id="smartusername-verdict">
						<?php
						if ( $leaks ) {
							/* translators: %d: number of places. */
							echo esc_html( sprintf( _n( 'Login names are visible in %d place', 'Login names are visible in %d places', count( $leaks ), 'smartusername' ), count( $leaks ) ) );
						} else {
							esc_html_e( 'Login names are hidden', 'smartusername' );
						}
						?>
					</h2>
					<?php $total = count( $exposure['checks'] ); ?>
					<div class="smartusername-meter" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: places hidden, 2: places checked. */ __( '%1$d of %2$d places hidden', 'smartusername' ), $total - count( $leaks ), $total ) ); ?>">
						<span style="width:<?php echo esc_attr( (string) round( 100 * ( $total - count( $leaks ) ) / max( 1, $total ) ) ); ?>%"></span>
					</div>
					<p class="smartusername-meter-label">
						<?php
						/* translators: 1: places hidden, 2: places checked. */
						echo esc_html( sprintf( __( '%1$d of %2$d places hidden', 'smartusername' ), $total - count( $leaks ), $total ) );
						?>
					</p>
					<?php if ( ! $settings['hide_logins'] ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="smartusername-quickfix">
							<?php settings_fields( SmartUsername_Settings::GROUP ); ?>
							<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[_section]" value="protection">
							<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[hide_logins]" value="1">
							<?php if ( $settings['disable_archives'] ) : ?>
								<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[disable_archives]" value="1">
							<?php endif; ?>
							<?php if ( $settings['trap'] ) : ?>
								<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[trap]" value="1">
							<?php endif; ?>
							<?php submit_button( __( 'Hide login names now', 'smartusername' ), 'primary', 'submit', false ); ?>
						</form>
					<?php endif; ?>
					<?php if ( $trap ) : ?>
						<p>
							<?php
							/* translators: %s: number of attempts. */
							echo esc_html( sprintf( _n( '%s bot login with a blocked username in the last 30 days.', '%s bot logins with a blocked username in the last 30 days.', $trap, 'smartusername' ), number_format_i18n( $trap ) ) );
							?>
						</p>
					<?php endif; ?>
				</div>
			</div>
			<ul class="smartusername-checks">
				<?php foreach ( $exposure['checks'] as $check ) : ?>
					<li class="is-<?php echo esc_attr( $check['status'] ); ?>">
						<span class="dashicons <?php echo esc_attr( 'leak' === $check['status'] ? 'dashicons-dismiss' : 'dashicons-yes-alt' ); ?>" aria-hidden="true"></span>
						<strong><?php echo esc_html( $check['label'] ); ?></strong>
						<span class="screen-reader-text"><?php echo esc_html( 'leak' === $check['status'] ? __( 'Visible:', 'smartusername' ) : __( 'Hidden:', 'smartusername' ) ); ?></span>
						<?php if ( 'login' === $check['id'] && ! empty( $slug_fix['users'] ) ) : ?>
							<form method="post" action="<?php echo esc_url( self::page_url( array( 'tab' => 'protection' ) ) ); ?>" class="smartusername-inline">
								<?php wp_nonce_field( 'smartusername_fix_slugs', 'smartusername_fix_nonce' ); ?>
								<input type="hidden" name="smartusername_action" value="fix_slugs">
								<button type="submit" class="button button-small"><?php esc_html_e( 'Fix', 'smartusername' ); ?></button>
							</form>
						<?php elseif ( 'risky' === $check['id'] && ! empty( $check['users'] ) ) : ?>
							<a class="button button-small" href="<?php echo esc_url( self::page_url( array( 'user_id' => $check['users'][0]->ID ) ) ); ?>"><?php esc_html_e( 'Rename', 'smartusername' ); ?></a>
						<?php elseif ( 'names' === $check['id'] && ! empty( $names['users'] ) ) : ?>
							<a class="button button-small" href="<?php echo esc_url( get_edit_user_link( $names['users'][0]->ID ) . '#display_name' ); ?>"><?php esc_html_e( 'Edit name', 'smartusername' ); ?></a>
						<?php endif; ?>
						<?php if ( 'leak' === $check['status'] ) : ?>
							<span class="description"><?php echo esc_html( $check['note'] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>

		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="smartusername-card" aria-labelledby="smartusername-switches">
			<h2 class="smartusername-card-title" id="smartusername-switches"><?php esc_html_e( 'Protection', 'smartusername' ); ?></h2>
			<?php settings_fields( SmartUsername_Settings::GROUP ); ?>
			<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[_section]" value="protection">
			<label class="smartusername-check smartusername-toggle">
				<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[hide_logins]" value="1" <?php checked( $settings['hide_logins'] ); ?>>
				<span>
					<strong><?php esc_html_e( 'Hide login names from visitors', 'smartusername' ); ?></strong>
					<span class="description"><?php esc_html_e( 'Closes the user list, author lookups, users sitemap and login hints. Recommended.', 'smartusername' ); ?></span>
				</span>
			</label>
			<label class="smartusername-check smartusername-toggle">
				<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[disable_archives]" value="1" <?php checked( $settings['disable_archives'] ); ?>>
				<span>
					<strong><?php esc_html_e( 'Turn off author pages', 'smartusername' ); ?></strong>
					<span class="description"><?php esc_html_e( 'For sites that do not need them. Author links go to the home page.', 'smartusername' ); ?></span>
				</span>
			</label>
			<label class="smartusername-check smartusername-toggle">
				<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[trap]" value="1" <?php checked( $settings['trap'] ); ?>>
				<span>
					<strong><?php esc_html_e( 'Count bot logins', 'smartusername' ); ?></strong>
					<span class="description"><?php esc_html_e( 'Logins with admin or a blocked old name are refused and counted. No IP addresses are stored.', 'smartusername' ); ?></span>
				</span>
			</label>
			<div class="smartusername-actions">
				<?php submit_button( __( 'Save', 'smartusername' ), 'primary', 'submit', false ); ?>
				<a class="smartusername-outside" href="<?php echo esc_url( SmartUsername_Security::outside_scan_url() ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'Test from outside', 'smartusername' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens the free Username Exposure Checker on digitalpritam.in in a new tab; nothing is sent until you click)', 'smartusername' ); ?></span>
					<span class="dashicons dashicons-external" aria-hidden="true"></span>
				</a>
			</div>
		</form>
		<?php
	}

	/**
	 * History tab: the rename log.
	 *
	 * @param array $log Log entries, newest first.
	 */
	private static function tab_history( $log ) {
		?>
		<section class="smartusername-card" aria-labelledby="smartusername-log-title">
			<div class="smartusername-card-head">
				<h2 class="smartusername-card-title" id="smartusername-log-title"><?php esc_html_e( 'Recent renames', 'smartusername' ); ?></h2>
				<?php if ( $log ) : ?>
					<form method="post" action="<?php echo esc_url( self::page_url( array( 'tab' => 'history' ) ) ); ?>" class="smartusername-clear-log">
						<?php wp_nonce_field( 'smartusername_clear_log', 'smartusername_log_nonce' ); ?>
						<input type="hidden" name="smartusername_action" value="clear_log">
						<button type="submit" class="button-link button-link-delete"><?php esc_html_e( 'Clear', 'smartusername' ); ?></button>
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
								<th scope="col"><?php esc_html_e( 'Change', 'smartusername' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Author URL', 'smartusername' ); ?></th>
								<th scope="col"><?php esc_html_e( 'By', 'smartusername' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Date', 'smartusername' ); ?></th>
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
									$actor = __( 'WP-CLI', 'smartusername' );
								} elseif ( 'self' === $entry['via'] ) {
									$actor = __( 'The user', 'smartusername' );
								}
								?>
								<tr>
									<td>
										<code><?php echo esc_html( $entry['old_login'] ); ?></code> &rarr;
										<?php if ( get_userdata( (int) $entry['user_id'] ) ) : ?>
											<a href="<?php echo esc_url( get_edit_user_link( (int) $entry['user_id'] ) ); ?>"><code><?php echo esc_html( $entry['new_login'] ); ?></code></a>
										<?php else : ?>
											<code><?php echo esc_html( $entry['new_login'] ); ?></code>
										<?php endif; ?>
									</td>
									<td><?php echo $entry['old_slug'] !== $entry['new_slug'] ? esc_html( $entry['new_slug'] ) : '<span class="description">' . esc_html__( 'Unchanged', 'smartusername' ) . '</span>'; ?></td>
									<td>
										<?php echo esc_html( $actor ); ?>
										<?php if ( false === $entry['emailed'] ) : ?>
											<span class="description"><?php esc_html_e( '(email failed)', 'smartusername' ); ?></span>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( wp_date( get_option( 'date_format' ), (int) $entry['time'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<p class="description">
					<?php
					/* translators: %d: number of entries kept. */
					echo esc_html( sprintf( _n( 'Keeps the latest %d change, on this site only.', 'Keeps the latest %d changes, on this site only.', SmartUsername_Log::limit(), 'smartusername' ), SmartUsername_Log::limit() ) );
					?>
				</p>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * What the optional Pro add-on adds. Information only: nothing here is locked code.
	 */
	private static function tab_pro() {
		$features = self::pro_features();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only highlight.
		$pick = isset( $_GET['feature'] ) ? sanitize_key( wp_unslash( $_GET['feature'] ) ) : '';
		$pick = isset( $features[ $pick ] ) ? $pick : 'bulk';
		$url  = 'https://smartusername.com/pro/?utm_source=plugin&utm_medium=sidebar&utm_campaign=free&utm_content=' . $pick;
		?>
		<section class="smartusername-locked">
			<div>
				<span class="smartusername-eyebrow"><?php self::icon( $features[ $pick ][0] ); ?><?php echo esc_html( $features[ $pick ][1] ); ?></span>
				<h3><?php echo esc_html( $features[ $pick ][2] ); ?></h3>
				<p><?php esc_html_e( 'Part of SmartUsername Pro, a separate paid add-on for agencies and busy sites. This free plugin keeps every feature it has today.', 'smartusername' ); ?></p>
				<a class="smartusername-btn-gold" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See Pro plans', 'smartusername' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens smartusername.com in a new tab)', 'smartusername' ); ?></span><?php self::icon( 'arrow' ); ?></a>
			</div>
			<ul>
				<?php foreach ( $features as $slug => $f ) : ?>
					<li class="<?php echo $slug === $pick ? 'is-on' : ''; ?>"><?php self::icon( $f[0] ); ?><?php echo esc_html( $f[1] ); ?></li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
	}

	/**
	 * Settings tab: self-service renames.
	 */
	private static function tab_settings() {
		$settings = SmartUsername_Settings::get();
		$opt      = SmartUsername_Settings::OPTION;
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="smartusername-card" aria-labelledby="smartusername-self-title">
			<h2 class="smartusername-card-title" id="smartusername-self-title"><?php esc_html_e( 'Let users rename themselves', 'smartusername' ); ?></h2>
			<?php settings_fields( SmartUsername_Settings::GROUP ); ?>
			<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[_section]" value="self">
			<label class="smartusername-check smartusername-toggle">
				<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[self_service]" value="1" <?php checked( $settings['self_service'] ); ?>>
				<span>
					<strong><?php esc_html_e( 'Allow it', 'smartusername' ); ?></strong>
					<span class="description"><?php esc_html_e( 'Adds Profile > Change Username for the roles below. Off by default.', 'smartusername' ); ?></span>
				</span>
			</label>
			<fieldset class="smartusername-field">
				<legend><?php esc_html_e( 'Roles', 'smartusername' ); ?></legend>
				<div class="smartusername-roles">
					<?php foreach ( wp_roles()->get_names() as $role_key => $role_name ) : ?>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[roles][]" value="<?php echo esc_attr( $role_key ); ?>" <?php checked( in_array( $role_key, (array) $settings['roles'], true ) ); ?>>
							<?php echo esc_html( translate_user_role( $role_name ) ); ?>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
			<div class="smartusername-field">
				<label for="smartusername_cooldown"><?php esc_html_e( 'Days between changes', 'smartusername' ); ?></label>
				<input type="number" min="0" max="3650" step="1" class="small-text" id="smartusername_cooldown" name="<?php echo esc_attr( $opt ); ?>[cooldown]" value="<?php echo esc_attr( (int) $settings['cooldown'] ); ?>" aria-describedby="smartusername-cooldown-help">
				<span class="description" id="smartusername-cooldown-help"><?php esc_html_e( '0 means no limit.', 'smartusername' ); ?></span>
			</div>
			<div class="smartusername-actions">
				<?php submit_button( __( 'Save', 'smartusername' ), 'primary', 'submit', false ); ?>
			</div>
		</form>
		<?php
	}
}
