<?php
/**
 * Runs on plugin uninstall: removes all stored options.
 *
 * @package MCC_Event_Calendar_Export
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$option_keys = [
	'mccec_enabled',
	'mccec_membership_levels',
	'mccec_button_style',
	'mccec_button_text',
	'mccec_enable_google',
	'mccec_enable_apple',
	'mccec_enable_outlook',
];

foreach ( $option_keys as $key ) {
	delete_option( $key );
}
