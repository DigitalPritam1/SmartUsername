<?php
/**
 * Warns about usernames that login attacks try first.
 *
 * @package SmartUsername
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Risky username check and dismissible admin notice.
 */
class SmartUsername_Security {

	const META_DISMISSED = 'smartusername_dismissed_risky';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_post_smartusername_dismiss_risky', array( __CLASS__, 'dismiss' ) );
	}

	/**
	 * Usernames that brute force attacks guess first.
	 *
	 * @return string[] Lowercase usernames.
	 */
	public static function risky_usernames() {
		$names = array( 'admin', 'administrator', 'root', 'test', 'user', 'webmaster', 'wordpress', 'demo' );

		$site = sanitize_user( strtolower( str_replace( ' ', '', get_option( 'blogname' ) ) ), true );
		if ( '' !== $site ) {
			$names[] = $site;
		}
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$host = preg_replace( '/^www\./', '', strtolower( $host ) );
		$part = strtok( $host, '.' );
		if ( $part && ! preg_match( '/^\d+$/', $part ) && 'localhost' !== $part ) {
			$names[] = $part;
		}

		/**
		 * Filters the usernames treated as risky.
		 *
		 * @param string[] $names Lowercase usernames.
		 */
		$names = (array) apply_filters( 'smartusername_risky_usernames', $names );

		return array_values( array_unique( array_filter( array_map( 'strtolower', $names ) ) ) );
	}

	/**
	 * Users on this site whose username is risky.
	 *
	 * @return WP_User[]
	 */
	public static function find() {
		$names = self::risky_usernames();
		if ( ! $names ) {
			return array();
		}
		$users = get_users(
			array(
				'login__in' => $names,
				'number'    => 20,
				'orderby'   => 'ID',
			)
		);
		// login__in follows the database collation; keep exact case-insensitive matches only.
		return array_values(
			array_filter(
				$users,
				function ( $user ) use ( $names ) {
					return in_array( strtolower( $user->user_login ), $names, true );
				}
			)
		);
	}

	/**
	 * Fingerprint of the current findings, so a dismissed notice returns when something new appears.
	 *
	 * @param WP_User[] $users Risky users.
	 * @return string
	 */
	private static function fingerprint( $users ) {
		$parts = array();
		foreach ( $users as $user ) {
			$parts[] = $user->ID . ':' . strtolower( $user->user_login );
		}
		return md5( implode( ',', $parts ) );
	}

	/**
	 * Show the warning on the Dashboard and Users screens.
	 */
	public static function notice() {
		if ( ! current_user_can( SmartUsername_Renamer::capability() ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->base, array( 'dashboard', 'users' ), true ) ) {
			return;
		}
		$users = self::find();
		if ( ! $users || get_user_meta( get_current_user_id(), self::META_DISMISSED, true ) === self::fingerprint( $users ) ) {
			return;
		}

		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=smartusername_dismiss_risky' ), 'smartusername_dismiss_risky' );
		?>
		<div class="notice notice-warning smartusername-risky-notice">
			<p>
				<strong><?php esc_html_e( 'SmartUsername security check:', 'smartusername' ); ?></strong>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: comma separated usernames. */
						_n(
							'This account uses a username that login attacks try first: %s. Renaming it means attackers have to guess the username as well as the password.',
							'These accounts use usernames that login attacks try first: %s. Renaming them means attackers have to guess the username as well as the password.',
							count( $users ),
							'smartusername'
						),
						implode( ', ', wp_list_pluck( $users, 'user_login' ) )
					)
				);
				?>
			</p>
			<p>
				<?php foreach ( array_slice( $users, 0, 3 ) as $user ) : ?>
					<a class="button button-primary" href="<?php echo esc_url( SmartUsername_Admin::page_url( array( 'user_id' => $user->ID ) ) ); ?>">
						<?php
						/* translators: %s: username. */
						echo esc_html( sprintf( __( 'Rename %s', 'smartusername' ), $user->user_login ) );
						?>
					</a>
				<?php endforeach; ?>
				<a class="button" href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss', 'smartusername' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Remember that the current user dismissed the current findings.
	 */
	public static function dismiss() {
		check_admin_referer( 'smartusername_dismiss_risky' );
		if ( ! current_user_can( SmartUsername_Renamer::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to change usernames.', 'smartusername' ), 403 );
		}
		update_user_meta( get_current_user_id(), self::META_DISMISSED, self::fingerprint( self::find() ) );
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url() );
		exit;
	}
}
