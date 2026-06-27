<?php
/**
 * Plugin settings registration and defaults.
 *
 * @package MCC_Event_Calendar_Export
 */

namespace MCC_Event_Calendar_Export;

defined( 'ABSPATH' ) || exit;

/**
 * Manages WordPress options for the plugin.
 */
class Settings {

	/** @var string Options group name. */
	const OPTIONS_GROUP = 'mccec_settings_group';

	/** @var string Settings page slug. */
	const PAGE_SLUG = 'mccec-settings';

	/**
	 * Registers WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'admin_init', [ $this, 'register_settings' ] );
	}

	/**
	 * Registers all plugin settings with WordPress.
	 */
	public function register_settings(): void {
		register_setting(
			self::OPTIONS_GROUP,
			'mccec_enabled',
			[
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => true,
			]
		);

		register_setting(
			self::OPTIONS_GROUP,
			'mccec_membership_levels',
			[
				'type'              => 'string',
				'sanitize_callback' => [ $this, 'sanitize_membership_levels' ],
				'default'           => '',
			]
		);

		register_setting(
			self::OPTIONS_GROUP,
			'mccec_button_style',
			[
				'type'              => 'string',
				'sanitize_callback' => [ $this, 'sanitize_button_style' ],
				'default'           => 'dropdown',
			]
		);

		register_setting(
			self::OPTIONS_GROUP,
			'mccec_button_text',
			[
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => __( 'Add to Calendar', 'mcc-event-calendar-export' ),
			]
		);

		register_setting(
			self::OPTIONS_GROUP,
			'mccec_enable_google',
			[
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => true,
			]
		);

		register_setting(
			self::OPTIONS_GROUP,
			'mccec_enable_apple',
			[
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => true,
			]
		);

		register_setting(
			self::OPTIONS_GROUP,
			'mccec_enable_outlook',
			[
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => true,
			]
		);
	}

	/**
	 * Returns a typed, defaulted settings array.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_all(): array {
		return [
			'enabled'           => (bool) get_option( 'mccec_enabled', true ),
			'membership_levels' => self::get_membership_levels(),
			'button_style'      => get_option( 'mccec_button_style', 'dropdown' ),
			'button_text'       => get_option( 'mccec_button_text', __( 'Add to Calendar', 'mcc-event-calendar-export' ) ),
			'enable_google'     => (bool) get_option( 'mccec_enable_google', true ),
			'enable_apple'      => (bool) get_option( 'mccec_enable_apple', true ),
			'enable_outlook'    => (bool) get_option( 'mccec_enable_outlook', true ),
		];
	}

	/**
	 * Returns the configured membership level IDs as an array of integers.
	 *
	 * @return int[]
	 */
	public static function get_membership_levels(): array {
		$raw = get_option( 'mccec_membership_levels', '' );

		if ( '' === $raw ) {
			return [];
		}

		return array_filter(
			array_map( 'intval', explode( ',', $raw ) ),
			fn( int $id ) => $id > 0
		);
	}

	/**
	 * Sanitizes a comma-separated list of membership level IDs.
	 *
	 * @param mixed $value Raw input.
	 * @return string
	 */
	public function sanitize_membership_levels( mixed $value ): string {
		$raw  = sanitize_text_field( (string) $value );
		$ids  = array_map( 'intval', explode( ',', $raw ) );
		$ids  = array_filter( $ids, fn( int $id ) => $id > 0 );

		return implode( ',', $ids );
	}

	/**
	 * Restricts button style to allowed values.
	 *
	 * @param mixed $value Raw input.
	 * @return string
	 */
	public function sanitize_button_style( mixed $value ): string {
		$allowed = [ 'dropdown', 'buttons' ];
		$value   = sanitize_text_field( (string) $value );

		return in_array( $value, $allowed, true ) ? $value : 'dropdown';
	}
}
