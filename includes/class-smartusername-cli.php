<?php
/**
 * WP-CLI commands.
 *
 * @package SmartUsername
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Change usernames from the command line.
 *
 * ## EXAMPLES
 *
 *     # Rename user 12 and update their author URL slug.
 *     $ wp smartusername rename 12 jane.writer --slug
 *
 *     # Check a name without changing anything.
 *     $ wp smartusername check admin site-owner
 */
class SmartUsername_CLI {

	/**
	 * Find a user by ID, username or email address.
	 *
	 * @param string $value Identifier.
	 * @return WP_User
	 */
	private function find_user( $value ) {
		if ( is_numeric( $value ) ) {
			$user = get_userdata( (int) $value );
		} elseif ( is_email( $value ) ) {
			$user = get_user_by( 'email', $value );
		} else {
			$user = get_user_by( 'login', $value );
		}
		if ( ! $user ) {
			/* translators: %s: user identifier. */
			WP_CLI::error( sprintf( __( 'User not found: %s', 'smartusername' ), $value ) );
		}
		return $user;
	}

	/**
	 * Change a user's username.
	 *
	 * ## OPTIONS
	 *
	 * <user>
	 * : User ID, username or email address.
	 *
	 * <new-username>
	 * : The new username.
	 *
	 * [--slug]
	 * : Also update the author URL slug. The old author URL redirects to the new one.
	 *
	 * [--notify]
	 * : Email the user their new username.
	 *
	 * ## EXAMPLES
	 *
	 *     $ wp smartusername rename admin site-owner --slug --notify
	 *     Success: Username changed from admin to site-owner.
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Flags.
	 */
	public function rename( $args, $assoc_args ) {
		$user   = $this->find_user( $args[0] );
		$change = SmartUsername_Renamer::rename(
			$user,
			$args[1],
			array(
				'update_slug' => (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'slug', false ),
				'notify'      => (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'notify', false ),
				'context'     => 'cli',
			)
		);
		if ( is_wp_error( $change ) ) {
			WP_CLI::error( $change->get_error_message() );
		}
		if ( $change['new_slug'] !== $change['old_slug'] ) {
			/* translators: 1: old author slug, 2: new author slug. */
			WP_CLI::log( sprintf( __( 'Author slug changed from %1$s to %2$s.', 'smartusername' ), $change['old_slug'], $change['new_slug'] ) );
		}
		if ( false === $change['emailed'] ) {
			WP_CLI::warning( __( 'The notification email could not be sent.', 'smartusername' ) );
		}
		/* translators: 1: old username, 2: new username. */
		WP_CLI::success( sprintf( __( 'Username changed from %1$s to %2$s.', 'smartusername' ), $change['old_login'], $change['new_login'] ) );
	}

	/**
	 * Check whether a new username is valid and free for a user. Changes nothing.
	 *
	 * ## OPTIONS
	 *
	 * <user>
	 * : User ID, username or email address.
	 *
	 * <new-username>
	 * : The username to check.
	 *
	 * @param array $args Positional arguments.
	 */
	public function check( $args ) {
		$user   = $this->find_user( $args[0] );
		$result = SmartUsername_Renamer::validate( $args[1], $user );
		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}
		/* translators: %s: username. */
		WP_CLI::success( sprintf( __( '%s is available.', 'smartusername' ), $result ) );
	}

	/**
	 * Show where login names are visible, the same areas the free online checker scans.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 * ---
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Flags.
	 */
	public function exposure( $args, $assoc_args ) {
		$report = SmartUsername_Security::exposure();
		$rows   = array();
		foreach ( $report['checks'] as $check ) {
			$rows[] = array(
				'check'  => $check['label'],
				'status' => $check['status'],
				'note'   => $check['note'],
			);
		}
		if ( 'json' === $assoc_args['format'] ) {
			WP_CLI::line(
				wp_json_encode(
					array(
						'verdict' => $report['verdict'],
						'checks'  => $rows,
					)
				)
			);
			return;
		}
		WP_CLI\Utils\format_items( 'table', $rows, array( 'check', 'status', 'note' ) );
		/* translators: %s: verdict. */
		WP_CLI::log( sprintf( __( 'Verdict: %s', 'smartusername' ), $report['verdict'] ) );
	}

	/**
	 * List recent username changes.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 *   - yaml
	 * ---
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Flags.
	 */
	public function log( $args, $assoc_args ) {
		$rows = array();
		foreach ( SmartUsername_Log::get() as $entry ) {
			$entry  = (array) $entry;
			$rows[] = array(
				'date'      => isset( $entry['time'] ) ? gmdate( 'Y-m-d H:i:s', (int) $entry['time'] ) : '',
				'user_id'   => isset( $entry['user_id'] ) ? (int) $entry['user_id'] : 0,
				'old_login' => isset( $entry['old_login'] ) ? $entry['old_login'] : '',
				'new_login' => isset( $entry['new_login'] ) ? $entry['new_login'] : '',
				'old_slug'  => isset( $entry['old_slug'] ) ? $entry['old_slug'] : '',
				'new_slug'  => isset( $entry['new_slug'] ) ? $entry['new_slug'] : '',
				'via'       => isset( $entry['via'] ) ? $entry['via'] : 'admin',
			);
		}
		WP_CLI\Utils\format_items( $assoc_args['format'], $rows, array( 'date', 'user_id', 'old_login', 'new_login', 'old_slug', 'new_slug', 'via' ) );
	}
}
