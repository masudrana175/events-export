<?php
/**
 * Membership access gate.
 *
 * @package MCC_Event_Calendar_Export
 */

namespace MCC_Event_Calendar_Export;

defined( 'ABSPATH' ) || exit;

/**
 * Determines whether the current user may access export features.
 */
class Membership {

	/**
	 * Returns true when the current visitor is logged-in AND holds one of the
	 * configured PRO membership levels (or any active membership when no specific
	 * levels are configured).
	 */
	public function current_user_can_export(): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		if ( ! function_exists( 'pmpro_hasMembershipLevel' ) ) {
			return false;
		}

		$levels = Settings::get_membership_levels();

		if ( empty( $levels ) ) {
			// No specific levels configured — allow any active membership.
			return (bool) pmpro_hasMembershipLevel();
		}

		return (bool) pmpro_hasMembershipLevel( $levels );
	}
}
