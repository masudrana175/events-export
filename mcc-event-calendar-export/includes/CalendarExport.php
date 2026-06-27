<?php
/**
 * Core export controller: handles the download request and renders UI.
 *
 * @package MCC_Event_Calendar_Export
 */

namespace MCC_Event_Calendar_Export;

defined( 'ABSPATH' ) || exit;

/**
 * Processes ICS download requests and generates export button HTML.
 */
class CalendarExport {

	/** @var string Query var that triggers an ICS download. */
	const QUERY_VAR = 'mccec_export';

	public function __construct(
		private readonly Membership   $membership,
		private readonly ICSGenerator $ics_generator,
		private readonly GoogleCalendar $google
	) {}

	/**
	 * Registers WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'init', [ $this, 'add_rewrite_rules' ] );
		add_filter( 'query_vars', [ $this, 'add_query_vars' ] );
		add_action( 'template_redirect', [ $this, 'handle_export_request' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	/**
	 * Adds rewrite rules for clean export URLs.
	 */
	public function add_rewrite_rules(): void {
		add_rewrite_rule(
			'^mccec-export/([0-9]+)/(google|apple|outlook)/?$',
			'index.php?' . self::QUERY_VAR . '=$matches[2]&mccec_event_id=$matches[1]',
			'top'
		);
	}

	/**
	 * Registers the custom query vars.
	 *
	 * @param string[] $vars Existing query vars.
	 * @return string[]
	 */
	public function add_query_vars( array $vars ): array {
		$vars[] = self::QUERY_VAR;
		$vars[] = 'mccec_event_id';

		return $vars;
	}

	/**
	 * Intercepts export requests and serves the appropriate response.
	 */
	public function handle_export_request(): void {
		$export_type = get_query_var( self::QUERY_VAR );

		if ( empty( $export_type ) ) {
			return;
		}

		// Validate export type.
		$allowed_types = [ 'google', 'apple', 'outlook' ];
		if ( ! in_array( $export_type, $allowed_types, true ) ) {
			wp_die( esc_html__( 'Invalid export type.', 'mcc-event-calendar-export' ), '', [ 'response' => 400 ] );
		}

		// Validate nonce.
		$nonce = isset( $_GET['mccec_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['mccec_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'mccec_export_' . get_query_var( 'mccec_event_id' ) ) ) {
			wp_die( esc_html__( 'Security check failed.', 'mcc-event-calendar-export' ), '', [ 'response' => 403 ] );
		}

		// Membership gate.
		if ( ! $this->membership->current_user_can_export() ) {
			wp_die( esc_html__( 'You do not have permission to export events.', 'mcc-event-calendar-export' ), '', [ 'response' => 403 ] );
		}

		$event_id = (int) get_query_var( 'mccec_event_id' );
		if ( $event_id <= 0 ) {
			wp_die( esc_html__( 'Invalid event.', 'mcc-event-calendar-export' ), '', [ 'response' => 400 ] );
		}

		$event_data = Helpers::get_event_data( $event_id );
		if ( null === $event_data ) {
			wp_die( esc_html__( 'Event not found.', 'mcc-event-calendar-export' ), '', [ 'response' => 404 ] );
		}

		switch ( $export_type ) {
			case 'google':
				$url = $this->google->build_url( $event_data );
				wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- external Google URL is expected.
				exit;

			case 'apple':
				$this->ics_generator->stream_download( $event_data, 'apple' );
				break;

			case 'outlook':
				$this->ics_generator->stream_download( $event_data, 'outlook' );
				break;
		}
	}

	/**
	 * Enqueues CSS and JS only on event pages.
	 */
	public function enqueue_assets(): void {
		if ( ! function_exists( 'tribe_is_event' ) ) {
			return;
		}

		if ( ! tribe_is_event() && ! tribe_is_events_archive() ) {
			return;
		}

		if ( ! $this->membership->current_user_can_export() ) {
			return;
		}

		wp_enqueue_style(
			'mccec-export',
			MCCEC_PLUGIN_URL . 'assets/css/export.css',
			[],
			MCCEC_VERSION
		);

		wp_enqueue_script(
			'mccec-export',
			MCCEC_PLUGIN_URL . 'assets/js/export.js',
			[],
			MCCEC_VERSION,
			true
		);
	}

	/**
	 * Builds the export button HTML for a given event ID.
	 *
	 * @param int $event_id The Events Calendar event post ID.
	 * @return string HTML output (empty string when user cannot export).
	 */
	public function render_buttons( int $event_id ): string {
		if ( ! $this->membership->current_user_can_export() ) {
			return '';
		}

		$event_data = Helpers::get_event_data( $event_id );
		if ( null === $event_data ) {
			return '';
		}

		$settings = Settings::get_all();
		$nonce    = wp_create_nonce( 'mccec_export_' . $event_id );

		$google_url  = $settings['enable_google']  ? $this->build_export_url( $event_id, 'google', $nonce )  : null;
		$apple_url   = $settings['enable_apple']   ? $this->build_export_url( $event_id, 'apple', $nonce )   : null;
		$outlook_url = $settings['enable_outlook'] ? $this->build_export_url( $event_id, 'outlook', $nonce ) : null;

		$providers = array_filter( [
			'google'  => $google_url  ? [ 'label' => esc_html__( 'Google Calendar', 'mcc-event-calendar-export' ), 'url' => $google_url,  'icon' => 'google'  ] : null,
			'apple'   => $apple_url   ? [ 'label' => esc_html__( 'Apple Calendar',  'mcc-event-calendar-export' ), 'url' => $apple_url,   'icon' => 'apple'   ] : null,
			'outlook' => $outlook_url ? [ 'label' => esc_html__( 'Outlook',         'mcc-event-calendar-export' ), 'url' => $outlook_url, 'icon' => 'outlook' ] : null,
		] );

		if ( empty( $providers ) ) {
			return '';
		}

		if ( 'buttons' === $settings['button_style'] ) {
			return $this->render_individual_buttons( $providers );
		}

		return $this->render_dropdown( $providers, $settings['button_text'] );
	}

	/**
	 * Renders a dropdown "Add to Calendar" widget.
	 *
	 * @param array<string, array<string, string>> $providers Provider data array.
	 * @param string                                $button_text Label for the toggle button.
	 * @return string
	 */
	private function render_dropdown( array $providers, string $button_text ): string {
		$id = 'mccec-dropdown-' . wp_rand( 1000, 9999 );

		$html  = '<div class="mccec-export-wrap mccec-dropdown-wrap">';
		$html .= '<button type="button" class="mccec-export-toggle" aria-haspopup="true" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '">';
		$html .= '<span class="mccec-calendar-icon" aria-hidden="true"></span>';
		$html .= esc_html( $button_text );
		$html .= '<span class="mccec-caret" aria-hidden="true"></span>';
		$html .= '</button>';
		$html .= '<ul id="' . esc_attr( $id ) . '" class="mccec-dropdown-menu" role="menu" hidden>';

		foreach ( $providers as $key => $provider ) {
			$html .= '<li role="none">';
			$target = ( 'google' === $key ) ? ' target="_blank" rel="noopener noreferrer"' : '';
			$html .= '<a href="' . esc_url( $provider['url'] ) . '" class="mccec-provider-link mccec-provider-' . esc_attr( $key ) . '" role="menuitem"' . $target . '>';
			$html .= '<span class="mccec-provider-icon mccec-icon-' . esc_attr( $provider['icon'] ) . '" aria-hidden="true"></span>';
			$html .= esc_html( $provider['label'] );
			$html .= '</a>';
			$html .= '</li>';
		}

		$html .= '</ul>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Renders individual export buttons side by side.
	 *
	 * @param array<string, array<string, string>> $providers Provider data array.
	 * @return string
	 */
	private function render_individual_buttons( array $providers ): string {
		$html = '<div class="mccec-export-wrap mccec-buttons-wrap">';

		foreach ( $providers as $key => $provider ) {
			$target = ( 'google' === $key ) ? ' target="_blank" rel="noopener noreferrer"' : '';
			$html  .= '<a href="' . esc_url( $provider['url'] ) . '" class="mccec-export-btn mccec-btn-' . esc_attr( $key ) . '"' . $target . '>';
			$html  .= '<span class="mccec-provider-icon mccec-icon-' . esc_attr( $provider['icon'] ) . '" aria-hidden="true"></span>';
			$html  .= esc_html( $provider['label'] );
			$html  .= '</a>';
		}

		$html .= '</div>';

		return $html;
	}

	/**
	 * Builds a signed export URL for a given event and type.
	 *
	 * @param int    $event_id    Event post ID.
	 * @param string $export_type 'google', 'apple', or 'outlook'.
	 * @param string $nonce       Pre-generated nonce for this event.
	 * @return string
	 */
	private function build_export_url( int $event_id, string $export_type, string $nonce ): string {
		return add_query_arg(
			[
				self::QUERY_VAR  => rawurlencode( $export_type ),
				'mccec_event_id' => $event_id,
				'mccec_nonce'    => $nonce,
			],
			home_url( '/' )
		);
	}
}
