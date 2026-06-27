<?php
/**
 * Core plugin orchestrator.
 *
 * @package MCC_Event_Calendar_Export
 */

namespace MCC_Event_Calendar_Export;

defined( 'ABSPATH' ) || exit;

/**
 * Wires up all subsystems and verifies required dependencies.
 */
final class Plugin {

	/**
	 * Runs once after all plugins are loaded.
	 */
	public function run(): void {
		if ( ! $this->dependencies_active() ) {
			add_action( 'admin_notices', [ $this, 'missing_dependencies_notice' ] );
			return;
		}

		if ( ! (bool) get_option( 'mccec_enabled', true ) ) {
			return;
		}

		$loader = new Loader();
		$loader->register_hooks();
	}

	/**
	 * Checks that The Events Calendar and Paid Memberships Pro are active.
	 */
	private function dependencies_active(): bool {
		return class_exists( 'Tribe__Events__Main' ) && function_exists( 'pmpro_hasMembershipLevel' );
	}

	/**
	 * Renders an admin notice when required plugins are missing.
	 */
	public function missing_dependencies_notice(): void {
		$missing = [];

		if ( ! class_exists( 'Tribe__Events__Main' ) ) {
			$missing[] = 'The Events Calendar (Pro)';
		}

		if ( ! function_exists( 'pmpro_hasMembershipLevel' ) ) {
			$missing[] = 'Paid Memberships Pro';
		}

		$list = implode( ', ', $missing );
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			sprintf(
				/* translators: %s: comma-separated list of missing plugins */
				esc_html__( 'MCC Event Calendar Export requires the following plugin(s) to be active: %s.', 'mcc-event-calendar-export' ),
				esc_html( $list )
			)
		);
	}
}
