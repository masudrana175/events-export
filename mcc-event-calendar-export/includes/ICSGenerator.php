<?php
/**
 * RFC 5545 iCalendar (.ics) file generator.
 *
 * @package MCC_Event_Calendar_Export
 */

namespace MCC_Event_Calendar_Export;

defined( 'ABSPATH' ) || exit;

/**
 * Generates a valid RFC 5545 VCALENDAR string and streams it as a file download.
 */
class ICSGenerator {

	/** @var string Line ending required by RFC 5545. */
	const CRLF = "\r\n";

	/**
	 * Streams an .ics file to the browser and terminates execution.
	 *
	 * @param array<string, mixed> $event_data Normalised event data from Helpers::get_event_data().
	 * @param string               $client     'apple' or 'outlook' — used to set the filename.
	 */
	public function stream_download( array $event_data, string $client = 'apple' ): void {
		$filename = sanitize_file_name( $event_data['title'] ) . '.ics';
		$content  = $this->build( $event_data );

		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . strlen( $content ) );
		header( 'Cache-Control: no-store, no-cache, must-revalidate' );
		header( 'Pragma: no-cache' );

		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary calendar output.
		exit;
	}

	/**
	 * Builds and returns the full VCALENDAR string.
	 *
	 * @param array<string, mixed> $event_data Normalised event data.
	 * @return string
	 */
	public function build( array $event_data ): string {
		/** @var \DateTimeImmutable $start */
		$start = $event_data['start'];
		/** @var \DateTimeImmutable $end */
		$end = $event_data['end'];

		$uid      = $event_data['id'] . '@' . wp_parse_url( home_url(), PHP_URL_HOST );
		$dtstamp  = gmdate( 'Ymd\THis\Z' );
		$all_day  = (bool) $event_data['all_day'];

		if ( $all_day ) {
			$dtstart = 'DTSTART;VALUE=DATE:' . $start->format( 'Ymd' );
			$dtend   = 'DTEND;VALUE=DATE:' . $end->format( 'Ymd' );
		} else {
			$dtstart = 'DTSTART:' . $start->format( 'Ymd\THis\Z' );
			$dtend   = 'DTEND:' . $end->format( 'Ymd\THis\Z' );
		}

		$lines = [
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//Montreal Camera Club//MCC Event Calendar Export//EN',
			'CALSCALE:GREGORIAN',
			'METHOD:PUBLISH',
			'BEGIN:VEVENT',
			'UID:' . $uid,
			'DTSTAMP:' . $dtstamp,
			$dtstart,
			$dtend,
			$this->fold( 'SUMMARY:' . $this->escape_ics( $event_data['title'] ) ),
		];

		if ( ! empty( $event_data['description'] ) ) {
			$lines[] = $this->fold( 'DESCRIPTION:' . $this->escape_ics( $event_data['description'] ) );
		}

		if ( ! empty( $event_data['venue'] ) ) {
			$lines[] = $this->fold( 'LOCATION:' . $this->escape_ics( $event_data['venue'] ) );
		}

		if ( ! empty( $event_data['url'] ) ) {
			$lines[] = $this->fold( 'URL:' . $event_data['url'] );
		}

		if ( ! empty( $event_data['organizer'] ) ) {
			$lines[] = $this->fold( 'ORGANIZER;CN=' . $this->escape_ics( $event_data['organizer'] ) . ':MAILTO:noreply@' . wp_parse_url( home_url(), PHP_URL_HOST ) );
		}

		$lines[] = 'END:VEVENT';
		$lines[] = 'END:VCALENDAR';

		return implode( self::CRLF, $lines ) . self::CRLF;
	}

	/**
	 * Escapes special characters per RFC 5545 §3.3.11.
	 *
	 * @param string $value Raw text value.
	 * @return string
	 */
	private function escape_ics( string $value ): string {
		$value = str_replace( '\\', '\\\\', $value );
		$value = str_replace( ';', '\;', $value );
		$value = str_replace( ',', '\,', $value );
		$value = str_replace( "\n", '\n', $value );
		$value = str_replace( "\r", '', $value );

		return $value;
	}

	/**
	 * Folds long lines per RFC 5545 §3.1 (max 75 octets).
	 *
	 * @param string $line A single iCal property line.
	 * @return string
	 */
	private function fold( string $line ): string {
		$output  = '';
		$encoded = mb_convert_encoding( $line, 'UTF-8' );
		$bytes   = strlen( $encoded ); // strlen counts bytes, not chars.

		if ( $bytes <= 75 ) {
			return $line;
		}

		$chars  = mb_str_split( $line );
		$current_line = '';
		$current_bytes = 0;
		$first = true;

		foreach ( $chars as $char ) {
			$char_bytes = strlen( $char );

			$limit = $first ? 75 : 74; // Folded lines start with a space (1 byte overhead).

			if ( $current_bytes + $char_bytes > $limit ) {
				$output      .= $current_line . self::CRLF;
				$current_line  = ' ' . $char;
				$current_bytes = 1 + $char_bytes;
				$first         = false;
			} else {
				$current_line  .= $char;
				$current_bytes += $char_bytes;
			}
		}

		return $output . $current_line;
	}
}
