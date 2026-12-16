<?php
/**
 * Plugin settings (self-service renames).
 *
 * @package SmartUsername
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores settings in one small option and registers it with the Settings API.
 */
class SmartUsername_Settings {

	const OPTION = 'smartusername_settings';
	const GROUP  = 'smartusername_settings_group';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_filter( 'option_page_capability_' . self::GROUP, array( 'SmartUsername_Renamer', 'capability' ) );
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'self_service'     => false,
			'roles'            => array(),
			'cooldown'         => 30,
			'hide_logins'      => false,
			'disable_archives' => false,
			'trap'             => true,
		);
	}

	/**
	 * Current settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Register the option with the Settings API.
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * @param mixed $input Submitted value.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$current = self::get();
		$section = isset( $input['_section'] ) ? sanitize_key( $input['_section'] ) : 'all';

		// Each settings card saves only its own fields, so the other card keeps its values.
		if ( 'self' === $section || 'all' === $section ) {
			$roles                   = isset( $input['roles'] ) ? array_map( 'sanitize_key', (array) $input['roles'] ) : array();
			$current['self_service'] = ! empty( $input['self_service'] );
			$current['roles']        = array_values( array_intersect( $roles, array_keys( wp_roles()->roles ) ) );
			$current['cooldown']     = isset( $input['cooldown'] ) ? min( 3650, absint( $input['cooldown'] ) ) : 30;
		}
		if ( 'protection' === $section || 'all' === $section ) {
			$current['hide_logins']      = ! empty( $input['hide_logins'] );
			$current['disable_archives'] = ! empty( $input['disable_archives'] );
			$current['trap']             = ! empty( $input['trap'] );
		}

		return array(
			'self_service'     => (bool) $current['self_service'],
			'roles'            => array_values( (array) $current['roles'] ),
			'cooldown'         => (int) $current['cooldown'],
			'hide_logins'      => (bool) $current['hide_logins'],
			'disable_archives' => (bool) $current['disable_archives'],
			'trap'             => (bool) $current['trap'],
		);
	}
}
