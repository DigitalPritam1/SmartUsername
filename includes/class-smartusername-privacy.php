<?php
/**
 * Keeps login names out of public places.
 *
 * @package SmartUsername
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hide login names: author lookups, REST users, users sitemap, oEmbed author and login errors.
 * Optional: turn off author archives so no author slug is public at all.
 */
class SmartUsername_Privacy {

	/**
	 * Register hooks for the options that are switched on.
	 */
	public static function init() {
		$settings = SmartUsername_Settings::get();

		if ( $settings['hide_logins'] ) {
			add_action( 'template_redirect', array( __CLASS__, 'block_author_lookup' ), 1 );
			add_filter( 'rest_pre_dispatch', array( __CLASS__, 'block_rest_users' ), 10, 3 );
			add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'remove_users_sitemap' ), 10, 2 );
			add_filter( 'oembed_response_data', array( __CLASS__, 'clean_oembed' ), 10, 2 );
			add_filter( 'authenticate', array( __CLASS__, 'generic_login_error' ), 100 );
		}

		if ( $settings['disable_archives'] ) {
			add_filter( 'author_link', array( __CLASS__, 'author_link' ) );
			add_action( 'template_redirect', array( __CLASS__, 'redirect_author_archive' ), 2 );
		}
	}

	/**
	 * Send /?author=N lookups to the home page so they cannot reveal an author slug.
	 */
	public static function block_author_lookup() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of a public query var.
		if ( ! isset( $_GET['author'] ) || is_admin() || current_user_can( 'list_users' ) ) {
			return;
		}
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}

	/**
	 * Refuse the REST users routes to visitors who cannot write posts.
	 * Authors, editors and administrators keep the block editor's author tools.
	 *
	 * @param mixed           $result  Response so far.
	 * @param WP_REST_Server  $server  Server.
	 * @param WP_REST_Request $request Request.
	 * @return mixed
	 */
	public static function block_rest_users( $result, $server, $request ) {
		$route = untrailingslashit( (string) $request->get_route() );
		if ( 0 !== strpos( $route, '/wp/v2/users' ) || current_user_can( 'edit_posts' ) ) {
			return $result;
		}
		if ( '/wp/v2/users/me' === $route && is_user_logged_in() ) {
			return $result;
		}
		return new WP_Error( 'smartusername_users_hidden', __( 'Sorry, you are not allowed to list users.', 'smartusername' ), array( 'status' => rest_authorization_required_code() ) );
	}

	/**
	 * Drop the users sitemap.
	 *
	 * @param WP_Sitemaps_Provider $provider Provider.
	 * @param string               $name     Provider name.
	 * @return WP_Sitemaps_Provider|false
	 */
	public static function remove_users_sitemap( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	}

	/**
	 * Remove the author URL from oEmbed data, and the author name when it is the login.
	 *
	 * @param array   $data Response data.
	 * @param WP_Post $post Post.
	 * @return array
	 */
	public static function clean_oembed( $data, $post ) {
		unset( $data['author_url'] );
		$author = $post ? get_userdata( (int) $post->post_author ) : false;
		if ( $author && isset( $data['author_name'] ) && strtolower( (string) $data['author_name'] ) === strtolower( $author->user_login ) ) {
			$data['author_name'] = get_bloginfo( 'name' );
		}
		return $data;
	}

	/**
	 * One message for a wrong username and a wrong password, so the login form cannot confirm usernames.
	 *
	 * @param WP_User|WP_Error|null $user Result so far.
	 * @return WP_User|WP_Error|null
	 */
	public static function generic_login_error( $user ) {
		if ( ! is_wp_error( $user ) ) {
			return $user;
		}
		$codes = array( 'invalid_username', 'incorrect_password', 'invalid_email', 'smartusername_trap' );
		if ( ! array_intersect( $codes, $user->get_error_codes() ) ) {
			return $user;
		}
		return new WP_Error(
			'smartusername_login_failed',
			sprintf(
				/* translators: %s: lost password URL. */
				__( '<strong>Error:</strong> The username, email address or password is incorrect. <a href="%s">Lost your password?</a>', 'smartusername' ),
				esc_url( wp_lostpassword_url() )
			)
		);
	}

	/**
	 * Author links point to the home page when author archives are off.
	 *
	 * @return string
	 */
	public static function author_link() {
		return home_url( '/' );
	}

	/**
	 * Author archives redirect to the home page when they are off.
	 */
	public static function redirect_author_archive() {
		if ( is_author() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
}
