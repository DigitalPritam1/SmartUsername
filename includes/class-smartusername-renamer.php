<?php
/**
 * Validation and database update for username changes.
 *
 * @package SmartUsername
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renames users. All checks live here so the form and the live check agree.
 */
class SmartUsername_Renamer {

	/**
	 * Length of the user_login column.
	 */
	const MAX_LENGTH = 60;

	/**
	 * Length of the user_nicename column.
	 */
	const SLUG_MAX_LENGTH = 50;

	/**
	 * Capability needed to use the plugin. Usernames are network wide on multisite.
	 *
	 * @return string
	 */
	public static function capability() {
		return is_multisite() ? 'manage_network_users' : 'manage_options';
	}

	/**
	 * Whether the current user may rename the given user.
	 *
	 * @param WP_User $user Target user.
	 * @return true|WP_Error
	 */
	public static function can_rename( $user ) {
		if ( ! current_user_can( self::capability() ) ) {
			return new WP_Error( 'smartusername_cap', __( 'You are not allowed to change usernames.', 'smartusername' ) );
		}
		if ( ! current_user_can( 'edit_user', $user->ID ) ) {
			return new WP_Error( 'smartusername_edit_user', __( 'You are not allowed to edit this user.', 'smartusername' ) );
		}
		if ( is_multisite() && is_super_admin( $user->ID ) ) {
			return new WP_Error( 'smartusername_super_admin', __( 'Network super admin usernames cannot be changed with this tool.', 'smartusername' ) );
		}
		return true;
	}

	/**
	 * Check a new username for the given user.
	 *
	 * @param string  $raw_username Username as typed, unslashed.
	 * @param WP_User $user         Target user.
	 * @return string|WP_Error The clean username, or an error.
	 */
	public static function validate( $raw_username, $user ) {
		$raw_username = trim( (string) $raw_username );
		$new_username = sanitize_user( $raw_username, true );

		if ( '' === $raw_username ) {
			return new WP_Error( 'smartusername_empty', __( 'Please enter a new username.', 'smartusername' ) );
		}
		if ( '' === $new_username ) {
			return new WP_Error( 'smartusername_no_valid_chars', __( 'The new username has no valid characters. Use letters, numbers, spaces and . - _ @ only.', 'smartusername' ) );
		}
		if ( $new_username !== $raw_username || ! validate_username( $new_username ) ) {
			return new WP_Error( 'smartusername_invalid_chars', __( 'The new username contains characters WordPress does not allow. Use letters, numbers, spaces and . - _ @ only.', 'smartusername' ) );
		}
		if ( mb_strlen( $new_username ) > self::MAX_LENGTH ) {
			return new WP_Error(
				'smartusername_too_long',
				/* translators: %d: maximum username length. */
				sprintf( __( 'The new username is too long. It can have at most %d characters.', 'smartusername' ), self::MAX_LENGTH )
			);
		}

		/** This filter is documented in wp-includes/user.php */
		$illegal_logins = (array) apply_filters( 'illegal_user_logins', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter, applied exactly as wp_insert_user() does.
		if ( in_array( strtolower( $new_username ), array_map( 'strtolower', $illegal_logins ), true ) ) {
			return new WP_Error( 'smartusername_illegal', __( 'Sorry, that username is not allowed.', 'smartusername' ) );
		}
		if ( $new_username === $user->user_login ) {
			return new WP_Error( 'smartusername_same', __( 'The new username is the same as the current one.', 'smartusername' ) );
		}
		$existing_id = username_exists( $new_username );
		if ( $existing_id && (int) $existing_id !== (int) $user->ID ) {
			return new WP_Error( 'smartusername_taken', __( 'Username already exists. Please choose a different username.', 'smartusername' ) );
		}
		return $new_username;
	}

	/**
	 * Build a unique author slug (user_nicename) from a username, the way core does.
	 *
	 * @param string $username New username.
	 * @param int    $user_id  User the slug is for.
	 * @return string Empty string when no slug can be built.
	 */
	public static function unique_slug( $username, $user_id ) {
		global $wpdb;

		$base = sanitize_title( mb_substr( $username, 0, self::SLUG_MAX_LENGTH ) );
		$base = mb_substr( $base, 0, self::SLUG_MAX_LENGTH );
		if ( '' === $base ) {
			return '';
		}

		$slug   = $base;
		$suffix = 2;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uniqueness check must read the live table.
		while ( $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE user_nicename = %s AND ID != %d LIMIT 1", $slug, $user_id ) ) ) {
			$tail = '-' . $suffix;
			$slug = mb_substr( $base, 0, self::SLUG_MAX_LENGTH - strlen( $tail ) ) . $tail;
			++$suffix;
		}
		return $slug;
	}

	/**
	 * A public author slug that does not reveal the login: built from the display name,
	 * or a neutral "author-xxxxxx" when the display name is the login.
	 *
	 * @param WP_User $user      User.
	 * @param string  $new_login Login after the rename (empty to use the current one).
	 * @return string
	 */
	public static function public_slug( $user, $new_login = '' ) {
		$logins = array_filter( array( sanitize_title( $user->user_login ), sanitize_title( $new_login ) ) );
		$base   = sanitize_title( (string) $user->display_name );
		if ( '' === $base || in_array( $base, $logins, true ) || 'admin' === $base ) {
			$base = 'author-' . substr( md5( $user->ID . wp_salt( 'auth' ) ), 0, 6 );
		}
		return self::unique_slug( $base, $user->ID );
	}

	/**
	 * Give every public author whose slug is the login a new slug. Old slugs are not redirected,
	 * because a redirect from the login would confirm it.
	 *
	 * @return int Number of authors changed.
	 */
	public static function fix_public_slugs() {
		global $wpdb;
		$changed = 0;
		foreach ( SmartUsername_Security::slugs_matching_logins() as $row ) {
			$user = get_userdata( $row->ID );
			if ( ! $user || true !== self::can_rename( $user ) ) {
				continue;
			}
			$slug = self::public_slug( $user );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cache is cleared right after.
			if ( 1 === $wpdb->update( $wpdb->users, array( 'user_nicename' => $slug ), array( 'ID' => $user->ID ), array( '%s' ), array( '%d' ) ) ) {
				clean_user_cache( $user );
				++$changed;
			}
		}
		return $changed;
	}

	/**
	 * Check who may perform a rename in the given context.
	 *
	 * @param WP_User $user    Target user.
	 * @param string  $context admin, self or cli.
	 * @return true|WP_Error
	 */
	public static function check_permission( $user, $context ) {
		if ( 'cli' === $context ) {
			if ( is_multisite() && is_super_admin( $user->ID ) ) {
				return new WP_Error( 'smartusername_super_admin', __( 'Network super admin usernames cannot be changed with this tool.', 'smartusername' ) );
			}
			return true;
		}
		if ( 'self' === $context ) {
			return SmartUsername_Self_Service::check( $user );
		}
		return self::can_rename( $user );
	}

	/**
	 * Rename a user.
	 *
	 * @param WP_User $user         Target user.
	 * @param string  $raw_username Username as typed, unslashed.
	 * @param array   $args {
	 *     Optional. Rename options.
	 *
	 *     @type bool   $update_slug Give the author URL a new public slug (from the display name). Default false.
	 *     @type bool   $keep_trap   Keep the old username as a trap. Default false.
	 *     @type bool   $notify      Email the user their new username. Default false.
	 *     @type string $context     admin, self or cli. Default admin.
	 * }
	 * @return array|WP_Error Details of the change, or an error.
	 */
	public static function rename( $user, $raw_username, $args = array() ) {
		global $wpdb;

		// 1.1.0 accepted a boolean third argument for the slug option.
		if ( ! is_array( $args ) ) {
			$args = array( 'update_slug' => (bool) $args );
		}
		$args = wp_parse_args(
			$args,
			array(
				'update_slug' => false,
				'keep_trap'   => false,
				'notify'      => false,
				'context'     => 'admin',
			)
		);
		$context = in_array( $args['context'], array( 'admin', 'self', 'cli' ), true ) ? $args['context'] : 'admin';

		$allowed = self::check_permission( $user, $context );
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}
		$new_username = self::validate( $raw_username, $user );
		if ( is_wp_error( $new_username ) ) {
			return $new_username;
		}

		$old_username = $user->user_login;
		$old_slug     = $user->user_nicename;
		$new_slug     = $old_slug;
		$data         = array( 'user_login' => $new_username );

		if ( $args['update_slug'] ) {
			$candidate = self::public_slug( $user, $new_username );
			if ( '' !== $candidate && $candidate !== $old_slug ) {
				$new_slug              = $candidate;
				$data['user_nicename'] = $new_slug;
			}
		}

		// WordPress has no API to change user_login, so the row is updated directly.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cache is cleared right after.
		$result = $wpdb->update( $wpdb->users, $data, array( 'ID' => $user->ID ), array_fill( 0, count( $data ), '%s' ), array( '%d' ) );

		if ( 1 !== $result ) {
			return new WP_Error( 'smartusername_db', __( 'The username could not be saved. Nothing was changed.', 'smartusername' ) );
		}

		clean_user_cache( $user );
		wp_cache_delete( $new_username, 'userlogins' );
		wp_cache_delete( $new_slug, 'userslugs' );

		if ( $new_slug !== $old_slug ) {
			// Remember the old slug for the author archive redirect, and forget the new one if it was old.
			delete_user_meta( $user->ID, SmartUsername_Redirects::META_KEY, $new_slug );
			delete_user_meta( $user->ID, SmartUsername_Redirects::META_KEY, $old_slug );
			add_user_meta( $user->ID, SmartUsername_Redirects::META_KEY, $old_slug );
		}

		$is_actor = (int) $user->ID === get_current_user_id();

		// Existing sessions belong to the old login. End them for anyone but the person acting now.
		if ( 'cli' === $context || ! $is_actor ) {
			WP_Session_Tokens::get_instance( $user->ID )->destroy_all();
		}

		if ( 'self' === $context ) {
			update_user_meta( $user->ID, SmartUsername_Self_Service::META_LAST, time() );
		}

		if ( $args['keep_trap'] && strtolower( $old_username ) !== strtolower( $new_username ) ) {
			SmartUsername_Trap::keep( $old_username );
		}

		$change = array(
			'time'      => time(),
			'user_id'   => (int) $user->ID,
			'old_login' => $old_username,
			'new_login' => $new_username,
			'old_slug'  => $old_slug,
			'new_slug'  => $new_slug,
			'by'        => get_current_user_id(),
			'via'       => $context,
			'emailed'   => null,
			'trap'      => $args['keep_trap'] && strtolower( $old_username ) !== strtolower( $new_username ),
		);

		if ( $args['notify'] && ! $is_actor ) {
			$change['emailed'] = SmartUsername_Notifier::send( get_userdata( $user->ID ), $change );
		}

		SmartUsername_Log::add( $change );

		/**
		 * Fires after a username has been changed.
		 *
		 * @param int    $user_id      User ID.
		 * @param string $old_username Previous username.
		 * @param string $new_username New username.
		 * @param array  $change       Full change details: author slugs, who changed it, context (admin, self or cli).
		 */
		do_action( 'smartusername_username_changed', (int) $user->ID, $old_username, $new_username, $change );

		return $change;
	}
}
