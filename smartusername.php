<?php
/**
 * Plugin Name:       SmartUsername – Secure Admin Login Renamer & Username Editor Tool
 * Plugin URI:        https://wordpress.org/plugins/smartusername/
 * Description:       Change WordPress usernames safely and hide login names from attackers: rename any user, exposure check, login name protection, trap usernames, author slug redirects, self-service and WP-CLI.
 * Version:           1.3.0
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

define( 'SMARTUSERNAME_VERSION', '1.3.0' );
define( 'SMARTUSERNAME_PATH', plugin_dir_path( __FILE__ ) );
define( 'SMARTUSERNAME_URL', plugin_dir_url( __FILE__ ) );
define( 'SMARTUSERNAME_BASENAME', plugin_basename( __FILE__ ) );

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
