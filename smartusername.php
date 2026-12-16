<?php
/**
 * Plugin Name:       SmartUsername – Change Username, Admin Username Changer & Login Protection
 * Plugin URI:        https://smartusername.com/
 * Description:       Change any WordPress username, including the admin username, and hide login names from attackers: rename any user, exposure check, login name protection, trap usernames, author slug redirects, self-service and WP-CLI.
 * Version:           1.5.0
 * Requires at least: 5.3
 * Requires PHP:      7.0
 * Author:            Pritam Sonone
 * Author URI:        https://profiles.wordpress.org/digitalpritam/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       smartusername
 * Domain Path:       /languages
 *
 * @package SmartUsername
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'SMARTUSERNAME_VERSION', '1.5.0' );
define( 'SMARTUSERNAME_PATH', plugin_dir_path( __FILE__ ) );
define( 'SMARTUSERNAME_URL', plugin_dir_url( __FILE__ ) );
define( 'SMARTUSERNAME_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Version string for a bundled asset: the plugin version plus the file's change time, so browsers never keep a stale copy.
 *
 * @param string $file Path inside the plugin folder.
 * @return string
 */
function smartusername_asset_ver( $file ) {
	$path = SMARTUSERNAME_PATH . $file;
	$time = file_exists( $path ) ? filemtime( $path ) : 0;
	return SMARTUSERNAME_VERSION . ( $time ? '.' . $time : '' );
}

require_once SMARTUSERNAME_PATH . 'includes/class-smartusername-log.php';
require_once SMARTUSERNAME_PATH . 'includes/class-smartusername-settings.php';
require_once SMARTUSERNAME_PATH . 'includes/class-smartusername-renamer.php';
require_once SMARTUSERNAME_PATH . 'includes/class-smartusername-notifier.php';
require_once SMARTUSERNAME_PATH . 'includes/class-smartusername-redirects.php';
require_once SMARTUSERNAME_PATH . 'includes/class-smartusername-self-service.php';
require_once SMARTUSERNAME_PATH . 'includes/class-smartusername-security.php';
require_once SMARTUSERNAME_PATH . 'includes/class-smartusername-privacy.php';
require_once SMARTUSERNAME_PATH . 'includes/class-smartusername-trap.php';
require_once SMARTUSERNAME_PATH . 'includes/class-smartusername-admin.php';

SmartUsername_Redirects::init();
SmartUsername_Settings::init();
SmartUsername_Privacy::init();
SmartUsername_Trap::init();

if ( is_admin() ) {
	SmartUsername_Admin::init();
	SmartUsername_Self_Service::init();
	SmartUsername_Security::init();
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once SMARTUSERNAME_PATH . 'includes/class-smartusername-cli.php';
	WP_CLI::add_command( 'smartusername', 'SmartUsername_CLI' );
}
