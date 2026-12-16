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
	 * Public authors whose author slug is their login name.
	 *
	 * @return WP_User[]
	 */
	public static function slugs_matching_logins() {
		$users = get_users(
			array(
				'has_published_posts' => true,
				'number'              => 200,
				'fields'              => array( 'ID', 'user_login', 'user_nicename', 'display_name' ),
			)
		);
		return array_values(
			array_filter(
				$users,
				function ( $user ) {
					return sanitize_title( $user->user_login ) === $user->user_nicename;
				}
			)
		);
	}

	/**
	 * Public authors whose display name is their login name.
	 *
	 * @return WP_User[]
	 */
	public static function names_matching_logins() {
		$users = get_users(
			array(
				'has_published_posts' => true,
				'number'              => 200,
				'fields'              => array( 'ID', 'user_login', 'display_name' ),
			)
		);
		return array_values(
			array_filter(
				$users,
				function ( $user ) {
					return strtolower( trim( $user->display_name ) ) === strtolower( $user->user_login );
				}
			)
		);
	}

	/**
	 * Inside-out version of the free online checker: the same areas, read from settings and data.
	 *
	 * @return array{verdict: string, checks: array[]}
	 */
	public static function exposure() {
		$settings = SmartUsername_Settings::get();
		$hide     = (bool) $settings['hide_logins'];
		$archives = ! $settings['disable_archives'];
		$sitemaps = function_exists( 'wp_sitemaps_get_server' ) && wp_sitemaps_get_server()->sitemaps_enabled();
		$slugs    = $archives ? self::slugs_matching_logins() : array();
		$names    = self::names_matching_logins();
		$risky    = self::find();

		$checks = array(
			array(
				'id'     => 'rest',
				'label'  => __( 'REST API users list', 'smartusername' ),
				'status' => $hide ? 'safe' : 'leak',
				'note'   => $hide ? __( 'Closed to visitors.', 'smartusername' ) : __( 'Anyone can read author slugs at /wp-json/wp/v2/users.', 'smartusername' ),
			),
			array(
				'id'     => 'author',
				'label'  => __( 'Author lookups (?author=1)', 'smartusername' ),
				'status' => $hide || ! $archives ? 'safe' : 'leak',
				'note'   => $hide || ! $archives ? __( 'Lookups go to the home page.', 'smartusername' ) : __( 'Each lookup redirects to an author URL that shows the slug.', 'smartusername' ),
			),
			array(
				'id'     => 'sitemap',
				'label'  => __( 'Users sitemap', 'smartusername' ),
				'status' => $hide || ! $sitemaps || ! $archives ? 'safe' : 'leak',
				'note'   => $hide || ! $sitemaps || ! $archives ? __( 'Not published.', 'smartusername' ) : __( 'wp-sitemap-users-1.xml lists every author URL.', 'smartusername' ),
			),
			array(
				'id'     => 'oembed',
				'label'  => __( 'Embeds (oEmbed author)', 'smartusername' ),
				'status' => $hide || ! $archives ? 'safe' : 'leak',
				'note'   => $hide || ! $archives ? __( 'Author URL removed from embeds.', 'smartusername' ) : __( 'Embed data includes the author URL.', 'smartusername' ),
			),
			array(
				'id'     => 'login',
				'label'  => __( 'Public slugs that are logins', 'smartusername' ),
				'status' => $slugs ? 'leak' : 'safe',
				'note'   => $slugs
					/* translators: %d: number of authors. */
					? sprintf( _n( '%d author URL shows the login name.', '%d author URLs show the login name.', count( $slugs ), 'smartusername' ), count( $slugs ) )
					: ( $archives ? __( 'Author URLs are public, but none is a login.', 'smartusername' ) : __( 'Author archives are off.', 'smartusername' ) ),
				'users'  => $slugs,
			),
			array(
				'id'     => 'errors',
				'label'  => __( 'Login error messages', 'smartusername' ),
				'status' => $hide ? 'safe' : 'leak',
				'note'   => $hide ? __( 'One message for any wrong username or password.', 'smartusername' ) : __( 'The login form confirms which usernames exist.', 'smartusername' ),
			),
			array(
				'id'     => 'names',
				'label'  => __( 'Display names that are logins', 'smartusername' ),
				'status' => $names ? 'leak' : 'safe',
				'note'   => $names
					/* translators: %d: number of authors. */
					? sprintf( _n( '%d author shows the login as the public name on posts.', '%d authors show the login as the public name on posts.', count( $names ), 'smartusername' ), count( $names ) )
					: __( 'Bylines show real names.', 'smartusername' ),
				'users'  => $names,
			),
			array(
				'id'     => 'risky',
				'label'  => __( 'Usernames attacks guess first', 'smartusername' ),
				'status' => $risky ? 'leak' : 'safe',
				'note'   => $risky ? implode( ', ', wp_list_pluck( $risky, 'user_login' ) ) : __( 'None in use.', 'smartusername' ),
				'users'  => $risky,
			),
		);

		// Same rule as the online checker: any place that shows a login means Exposed.
		$verdict = wp_list_filter( $checks, array( 'status' => 'leak' ) ) ? 'exposed' : 'hidden';

		return array(
			'verdict' => $verdict,
			'checks'  => $checks,
		);
	}

	/**
	 * Link to the free outside scan on digitalpritam.in, pre-filled with this site.
	 *
	 * @return string
	 */
	public static function outside_scan_url() {
		return add_query_arg( 'site', rawurlencode( home_url( '/' ) ), 'https://www.digitalpritam.in/tools/wordpress-username-checker/' );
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
