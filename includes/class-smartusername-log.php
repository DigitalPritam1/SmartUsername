<?php
/**
 * Small capped log of recent username changes.
 *
 * @package SmartUsername
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores the most recent renames in a single non-autoloaded option.
 */
class SmartUsername_Log {

	const OPTION = 'smartusername_rename_log';

	/**
	 * Maximum number of entries kept.
	 *
	 * @return int
	 */
	public static function limit() {
		/**
		 * Filters how many renames the log keeps.
		 *
		 * @param int $limit Number of entries. Default 50.
		 */
		return max( 1, (int) apply_filters( 'smartusername_log_limit', 50 ) );
	}

	/**
	 * All entries, newest first.
	 *
	 * @return array[]
	 */
	public static function get() {
		$log = get_option( self::OPTION, array() );
		return is_array( $log ) ? $log : array();
	}

	/**
	 * Add an entry and trim the log to the limit.
	 *
	 * @param array $entry Entry with time, user_id, old_login, new_login, old_slug, new_slug, by.
	 */
	public static function add( array $entry ) {
		$log = self::get();
		array_unshift( $log, $entry );
		update_option( self::OPTION, array_slice( $log, 0, self::limit() ), false );
	}

	/**
	 * Remove every entry.
	 */
	public static function clear() {
		delete_option( self::OPTION );
	}
}
