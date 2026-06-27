<?php
/**
 * Injects export buttons into The Events Calendar template hooks.
 *
 * @package MCC_Event_Calendar_Export
 */

namespace MCC_Event_Calendar_Export;

defined( 'ABSPATH' ) || exit;

/**
 * Attaches export button rendering to TEC output hooks.
 *
 * Hook priorities are chosen to place the buttons below event meta but
 * above comments, without touching any theme template files.
 */
class EventHooks {

	public function __construct(
		private readonly CalendarExport $export
	) {}

	/**
	 * Registers all display hooks.
	 */
	public function register_hooks(): void {
		// Single event page — after the event meta section.
		add_action( 'tribe_events_single_event_after_the_meta', [ $this, 'render_single_event_buttons' ], 20 );

		// Events archive / list view — after each event title.
		add_action( 'tribe_events_after_the_meta', [ $this, 'render_archive_event_buttons' ], 20 );

		// Block editor / Blocks template fallback — filter on event content.
		add_filter( 'the_content', [ $this, 'maybe_append_to_single_content' ], 20 );
	}

	/**
	 * Outputs export buttons on single event pages (classic template hook).
	 */
	public function render_single_event_buttons(): void {
		$event_id = get_the_ID();
		if ( ! $event_id ) {
			return;
		}

		echo $this->export->render_buttons( (int) $event_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_buttons returns pre-escaped HTML.
	}

	/**
	 * Outputs export buttons in the events archive loop (classic template hook).
	 */
	public function render_archive_event_buttons(): void {
		$event_id = get_the_ID();
		if ( ! $event_id ) {
			return;
		}

		// Only on the events archive, not on single pages.
		if ( is_singular() ) {
			return;
		}

		echo $this->export->render_buttons( (int) $event_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Appends export buttons to single event post content when the Blocks
	 * template is active (no classic action hooks available in that case).
	 *
	 * Runs only once per render to avoid double injection.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function maybe_append_to_single_content( string $content ): string {
		if ( ! is_singular() || ! in_the_loop() ) {
			return $content;
		}

		if ( ! function_exists( 'tribe_is_event' ) || ! tribe_is_event() ) {
			return $content;
		}

		// Prevent double-injection: if tribe_events_single_event_after_the_meta
		// fired, it already rendered the buttons via the action hook above.
		if ( did_action( 'tribe_events_single_event_after_the_meta' ) ) {
			return $content;
		}

		$event_id = get_the_ID();
		if ( ! $event_id ) {
			return $content;
		}

		$buttons = $this->export->render_buttons( (int) $event_id );

		return $content . $buttons;
	}
}
