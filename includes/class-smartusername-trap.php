<?php
/**
 * Trap usernames: names no real account uses, so every login attempt with them comes from a bot.
 *
 * @package SmartUsername
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts login attempts that use trap names and shows them on the Dashboard.
 */
class SmartUsername_Trap {

	const OPTION_NAMES = 'smartusername_traps';
	const OPTION_STATS = 'smartusername_trap_stats';
	const DAYS         = 30;

	/**
	 * Register hooks.
	 */
	public static function init() {
		if ( ! SmartUsername_Settings::get()['trap'] ) {
			return;
		}
		add_filter( 'authenticate', array( __CLASS__, 'catch_attempt' ), 99, 2 );
		if ( is_admin() ) {
			add_action( 'wp_dashboard_setup', array( __CLASS__, 'add_widget' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_widget_style' ) );
		}
	}

	/**
	 * Old usernames kept as traps after a rename.
	 *
	 * @return string[] Lowercase names.
	 */
	public static function kept_names() {
		$names = get_option( self::OPTION_NAMES, array() );
		return is_array( $names ) ? array_values( array_unique( array_map( 'strtolower', $names ) ) ) : array();
	}

	/**
	 * Keep an old username as a trap.
	 *
	 * @param string $name Old username.
	 */
	public static function keep( $name ) {
		$names   = self::kept_names();
		$names[] = strtolower( $name );
		update_option( self::OPTION_NAMES, array_slice( array_values( array_unique( $names ) ), -50 ), false );
	}

	/**
	 * All trap names: kept names plus the usernames attacks guess first.
	 *
	 * @return string[]
	 */
	public static function names() {
		return array_values( array_unique( array_merge( self::kept_names(), SmartUsername_Security::risky_usernames() ) ) );
	}

	/**
	 * After WordPress has checked a login, count it when the name is a trap that no account uses.
	 *
	 * @param WP_User|WP_Error|null $user     Result so far.
	 * @param string                $username Name that was typed.
	 * @return WP_User|WP_Error|null
	 */
	public static function catch_attempt( $user, $username ) {
		$name = strtolower( trim( (string) $username ) );
		if ( '' === $name || ! is_wp_error( $user ) || ! in_array( $name, self::names(), true ) || username_exists( $name ) ) {
			return $user;
		}
		self::record( $name );
		return new WP_Error( 'smartusername_trap', $user->get_error_message() );
	}

	/**
	 * Add one attempt to the stats.
	 *
	 * @param string $name Trap name.
	 */
	public static function record( $name ) {
		$stats = self::stats();
		$day   = gmdate( 'Y-m-d' );

		$stats['days'][ $day ] = isset( $stats['days'][ $day ] ) ? $stats['days'][ $day ] + 1 : 1;
		$stats['names'][ $name ] = isset( $stats['names'][ $name ] ) ? $stats['names'][ $name ] + 1 : 1;
		++$stats['total'];

		ksort( $stats['days'] );
		$stats['days'] = array_slice( $stats['days'], -self::DAYS, null, true );
		arsort( $stats['names'] );
		$stats['names'] = array_slice( $stats['names'], 0, 10, true );

		update_option( self::OPTION_STATS, $stats, false );
	}

	/**
	 * Stored stats.
	 *
	 * @return array{days: array, names: array, total: int}
	 */
	public static function stats() {
		$stats = get_option( self::OPTION_STATS, array() );
		$stats = is_array( $stats ) ? $stats : array();
		return array(
			'days'  => isset( $stats['days'] ) && is_array( $stats['days'] ) ? $stats['days'] : array(),
			'names' => isset( $stats['names'] ) && is_array( $stats['names'] ) ? $stats['names'] : array(),
			'total' => isset( $stats['total'] ) ? (int) $stats['total'] : 0,
		);
	}

	/**
	 * Attempts in the last 30 days.
	 *
	 * @return int
	 */
	public static function recent_total() {
		$cutoff = gmdate( 'Y-m-d', time() - self::DAYS * DAY_IN_SECONDS );
		$total  = 0;
		foreach ( self::stats()['days'] as $day => $count ) {
			if ( $day > $cutoff ) {
				$total += (int) $count;
			}
		}
		return $total;
	}

	/**
	 * Dashboard widget for users who can rename.
	 */
	public static function add_widget() {
		if ( current_user_can( SmartUsername_Renamer::capability() ) ) {
			wp_add_dashboard_widget( 'smartusername_trap', __( 'Login attacks caught', 'smartusername' ), array( __CLASS__, 'render_widget' ) );
		}
	}

	/**
	 * Small stylesheet for the widget, on the Dashboard only.
	 *
	 * @param string $hook Current admin screen hook.
	 */
	public static function enqueue_widget_style( $hook ) {
		if ( 'index.php' === $hook ) {
			wp_enqueue_style( 'smartusername-dashboard', SMARTUSERNAME_URL . 'assets/css/dashboard.css', array(), smartusername_asset_ver( 'assets/css/dashboard.css' ) );
		}
	}

	/**
	 * Widget output: a 30-day bar chart and the names bots tried.
	 */
	public static function render_widget() {
		$stats  = self::stats();
		$recent = self::recent_total();
		$max    = $stats['days'] ? max( $stats['days'] ) : 0;
		?>
		<div class="smartusername-trap-widget">
			<p class="smartusername-trap-total">
				<strong><?php echo esc_html( number_format_i18n( $recent ) ); ?></strong>
				<span><?php esc_html_e( 'login attempts used a trap username in the last 30 days', 'smartusername' ); ?></span>
			</p>
			<?php if ( $max ) : ?>
				<div class="smartusername-trap-bars" role="img" aria-label="<?php esc_attr_e( 'Attempts per day, last 30 days', 'smartusername' ); ?>">
					<?php
					for ( $i = self::DAYS - 1; $i >= 0; $i-- ) {
						$day    = gmdate( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
						$count  = isset( $stats['days'][ $day ] ) ? (int) $stats['days'][ $day ] : 0;
						$height = $count ? max( 6, (int) round( $count / $max * 100 ) ) : 2;
						printf( '<span style="height:%d%%" title="%s"></span>', (int) $height, esc_attr( $day . ': ' . number_format_i18n( $count ) ) );
					}
					?>
				</div>
			<?php endif; ?>
			<?php if ( $stats['names'] ) : ?>
				<p class="smartusername-trap-label"><?php esc_html_e( 'Usernames bots tried', 'smartusername' ); ?></p>
				<ul class="smartusername-trap-names">
					<?php foreach ( $stats['names'] as $name => $count ) : ?>
						<li><code><?php echo esc_html( $name ); ?></code> <span><?php echo esc_html( number_format_i18n( (int) $count ) ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p><?php esc_html_e( 'No attempts yet. Every login with a trap name such as admin is refused and counted here.', 'smartusername' ); ?></p>
			<?php endif; ?>
			<p class="smartusername-trap-foot">
				<?php
				printf(
					/* translators: %s: total attempts since the trap was switched on. */
					esc_html__( 'All time: %s. No IP addresses are stored.', 'smartusername' ),
					esc_html( number_format_i18n( $stats['total'] ) )
				);
				?>
				<a href="<?php echo esc_url( SmartUsername_Admin::page_url() ); ?>"><?php esc_html_e( 'Exposure check', 'smartusername' ); ?></a>
			</p>
		</div>
		<?php
	}
}
