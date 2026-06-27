<?php
/**
 * Utility functions for event data retrieval.
 *
 * @package MCC_Event_Calendar_Export
 */

namespace MCC_Event_Calendar_Export;

defined( 'ABSPATH' ) || exit;

/**
 * Static helpers for extracting event data from The Events Calendar.
 */
class Helpers {

	/**
	 * Builds a normalised event data array from a post ID.
	 *
	 * @param int $post_id The Events Calendar event post ID.
	 * @return array<string, mixed>|null Null when the post is not a valid event.
	 */
	public static function get_event_data( int $post_id ): ?array {
		if ( ! function_exists( 'tribe_is_event' ) || ! tribe_is_event( $post_id ) ) {
			return null;
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return null;
		}

		$all_day  = (bool) get_post_meta( $post_id, '_EventAllDay', true );
		$timezone = self::get_event_timezone( $post_id );

		$start_utc = self::get_event_datetime_utc( $post_id, '_EventStartDateUTC', '_EventStartDate', $timezone );
		$end_utc   = self::get_event_datetime_utc( $post_id, '_EventEndDateUTC', '_EventEndDate', $timezone );

		if ( null === $start_utc || null === $end_utc ) {
			return null;
		}

		$venue    = self::get_venue_string( $post_id );
		$organizer = self::get_organizer_string( $post_id );

		return [
			'id'          => $post_id,
			'title'       => get_the_title( $post_id ),
			'start'       => $start_utc,
			'end'         => $end_utc,
			'all_day'     => $all_day,
			'timezone'    => $timezone->getName(),
			'venue'       => $venue,
			'organizer'   => $organizer,
			'description' => self::get_event_description( $post ),
			'url'         => get_permalink( $post_id ),
		];
	}

	/**
	 * Returns the event's \DateTimeZone, falling back to WordPress site timezone.
	 *
	 * @param int $post_id Event post ID.
	 * @return \DateTimeZone
	 */
	private static function get_event_timezone( int $post_id ): \DateTimeZone {
		$tz_string = get_post_meta( $post_id, '_EventTimezone', true );

		if ( empty( $tz_string ) ) {
			$tz_string = wp_timezone_string();
		}

		try {
			return new \DateTimeZone( $tz_string );
		} catch ( \Exception $e ) {
			return new \DateTimeZone( 'UTC' );
		}
	}

	/**
	 * Returns a UTC \DateTimeImmutable for an event, preferring the pre-stored UTC meta.
	 *
	 * @param int          $post_id    Event post ID.
	 * @param string       $utc_key    Meta key for the UTC date string.
	 * @param string       $local_key  Meta key for the local date string (fallback).
	 * @param \DateTimeZone $tz         Event timezone used when only local time is available.
	 * @return \DateTimeImmutable|null
	 */
	private static function get_event_datetime_utc(
		int $post_id,
		string $utc_key,
		string $local_key,
		\DateTimeZone $tz
	): ?\DateTimeImmutable {
		$utc_meta = get_post_meta( $post_id, $utc_key, true );

		if ( ! empty( $utc_meta ) ) {
			try {
				return new \DateTimeImmutable( $utc_meta, new \DateTimeZone( 'UTC' ) );
			} catch ( \Exception $e ) {
				// Fall through to local-time conversion.
			}
		}

		$local_meta = get_post_meta( $post_id, $local_key, true );
		if ( empty( $local_meta ) ) {
			return null;
		}

		try {
			$local = new \DateTimeImmutable( $local_meta, $tz );
			return $local->setTimezone( new \DateTimeZone( 'UTC' ) );
		} catch ( \Exception $e ) {
			return null;
		}
	}

	/**
	 * Builds a human-readable venue string from The Events Calendar venue data.
	 *
	 * @param int $post_id Event post ID.
	 * @return string
	 */
	private static function get_venue_string( int $post_id ): string {
		if ( ! function_exists( 'tribe_get_venue' ) ) {
			return '';
		}

		$parts = [];

		$venue_name = tribe_get_venue( $post_id );
		if ( $venue_name ) {
			$parts[] = $venue_name;
		}

		if ( function_exists( 'tribe_get_address' ) ) {
			$address = tribe_get_address( $post_id );
			if ( $address ) {
				$parts[] = $address;
			}
		}

		if ( function_exists( 'tribe_get_city' ) ) {
			$city = tribe_get_city( $post_id );
			if ( $city ) {
				$parts[] = $city;
			}
		}

		if ( function_exists( 'tribe_get_stateprovince' ) ) {
			$state = tribe_get_stateprovince( $post_id );
			if ( $state ) {
				$parts[] = $state;
			}
		}

		if ( function_exists( 'tribe_get_country' ) ) {
			$country = tribe_get_country( $post_id );
			if ( $country ) {
				$parts[] = $country;
			}
		}

		return implode( ', ', array_filter( $parts ) );
	}

	/**
	 * Returns the organizer name(s) for an event.
	 *
	 * @param int $post_id Event post ID.
	 * @return string
	 */
	private static function get_organizer_string( int $post_id ): string {
		if ( ! function_exists( 'tribe_get_organizer' ) ) {
			return '';
		}

		return (string) tribe_get_organizer( $post_id );
	}

	/**
	 * Returns a clean plain-text description, stripping shortcodes and tags.
	 *
	 * @param \WP_Post $post Event post object.
	 * @return string
	 */
	private static function get_event_description( \WP_Post $post ): string {
		$content = $post->post_content;
		$content = do_shortcode( $content );
		$content = wp_strip_all_tags( $content );
		$content = html_entity_decode( $content, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		return trim( $content );
	}
}
