<?php
/**
 * Google Calendar URL builder.
 *
 * @package MCC_Event_Calendar_Export
 */

namespace MCC_Event_Calendar_Export;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the Google Calendar "add event" URL for a given event.
 */
class GoogleCalendar {

	/** @var string Google Calendar event-creation endpoint. */
	const GC_URL = 'https://calendar.google.com/calendar/render';

	/**
	 * Returns a fully-formed Google Calendar URL.
	 *
	 * @param array<string, mixed> $event_data Normalised event data from Helpers::get_event_data().
	 * @return string
	 */
	public function build_url( array $event_data ): string {
		/** @var \DateTimeImmutable $start */
		$start = $event_data['start'];
		/** @var \DateTimeImmutable $end */
		$end   = $event_data['end'];

		$all_day = (bool) $event_data['all_day'];

		if ( $all_day ) {
			$dates = $start->format( 'Ymd' ) . '/' . $end->format( 'Ymd' );
		} else {
			$dates = $start->format( 'Ymd\THis\Z' ) . '/' . $end->format( 'Ymd\THis\Z' );
		}

		$details = trim( $event_data['description'] );
		if ( ! empty( $event_data['url'] ) ) {
			$details .= "\n\n" . $event_data['url'];
		}

		$params = [
			'action'   => 'TEMPLATE',
			'text'     => $event_data['title'],
			'dates'    => $dates,
			'details'  => $details,
			'location' => $event_data['venue'],
			'sprop'    => 'website:' . home_url(),
		];

		return add_query_arg( array_map( 'rawurlencode', $params ), self::GC_URL );
	}
}
