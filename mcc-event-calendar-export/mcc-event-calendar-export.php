<?php
/**
 * Plugin Name:       MCC Event Calendar Export
 * Plugin URI:        https://montrealcameraclub.com
 * Description:       Allows PRO members to export events from The Events Calendar Pro to Google Calendar, Apple Calendar, and Outlook.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            Montreal Camera Club
 * Author URI:        https://montrealcameraclub.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mcc-event-calendar-export
 * Domain Path:       /languages
 *
 * @package MCC_Event_Calendar_Export
 */

defined( 'ABSPATH' ) || exit;

define( 'MCCEC_VERSION', '1.0.0' );
define( 'MCCEC_PLUGIN_FILE', __FILE__ );
define( 'MCCEC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MCCEC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MCCEC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Autoloader for plugin classes under the MCC_Event_Calendar_Export namespace.
 */
spl_autoload_register( function ( string $class ): void {
	$prefix = 'MCC_Event_Calendar_Export\\';
	$len    = strlen( $prefix );

	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}

	$relative = substr( $class, $len );
	$file     = MCCEC_PLUGIN_DIR . 'includes/' . str_replace( '\\', '/', $relative ) . '.php';

	if ( file_exists( $file ) ) {
		require $file;
	}
} );

/**
 * Bootstraps the plugin after all plugins are loaded so dependency checks work.
 */
function mccec_init(): void {
	load_plugin_textdomain( 'mcc-event-calendar-export', false, dirname( MCCEC_PLUGIN_BASENAME ) . '/languages' );

	$plugin = new MCC_Event_Calendar_Export\Plugin();
	$plugin->run();
}
add_action( 'plugins_loaded', 'mccec_init' );
