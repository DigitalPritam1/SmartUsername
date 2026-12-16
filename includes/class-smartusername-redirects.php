<?php
/**
 * Redirects old author archive slugs and adds a login screen message.
 *
 * @package SmartUsername
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front end and login screen hooks.
 */
class SmartUsername_Redirects {

	/**
	 * User meta key holding previous author slugs (one row per slug).
	 */
	const META_KEY = '_smartusername_old_slug';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'redirect_old_author_slug' ), 9 );
		add_filter( 'login_message', array( __CLASS__, 'login_message' ) );
	}

	/**
	 * Send a 301 from an old author archive URL to the current one.
	 */
	public static function redirect_old_author_slug() {
		$slug = sanitize_title( (string) get_query_var( 'author_name' ) );
		if ( '' === $slug || get_user_by( 'slug', $slug ) ) {
			return;
		}

		// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Runs only for author URLs whose slug no longer belongs to a user.
		$user_ids = get_users(
			array(
				'meta_key'   => self::META_KEY,
				'meta_value' => $slug,
				'number'     => 1,
				'fields'     => 'ID',
			)
		);
		// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value

		if ( empty( $user_ids ) ) {
			return;
		}
		wp_safe_redirect( get_author_posts_url( (int) $user_ids[0] ), 301 );
		exit;
	}

	/**
	 * Explain on the login screen why the user was signed out.
	 *
	 * @param string $message Existing login message.
	 * @return string
	 */
	public static function login_message( $message ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only, no action is taken.
		if ( isset( $_GET['smartusername_renamed'] ) ) {
			$message .= '<p class="message">' . esc_html__( 'Your username was changed. Please log in with your new username or your email address.', 'smartusername' ) . '</p>';
		}
		return $message;
	}
}
