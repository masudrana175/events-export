<?php
/**
 * Hook registration hub.
 *
 * @package MCC_Event_Calendar_Export
 */

namespace MCC_Event_Calendar_Export;

defined( 'ABSPATH' ) || exit;

/**
 * Instantiates feature classes and attaches their WordPress hooks.
 */
final class Loader {

	/**
	 * Registers all plugin hooks.
	 */
	public function register_hooks(): void {
		$settings = new Settings();
		$settings->register_hooks();

		$admin = new Admin();
		$admin->register_hooks();

		$membership    = new Membership();
		$ics_generator = new ICSGenerator();
		$google        = new GoogleCalendar();
		$export        = new CalendarExport( $membership, $ics_generator, $google );
		$export->register_hooks();

		$event_hooks = new EventHooks( $export );
		$event_hooks->register_hooks();
	}
}
