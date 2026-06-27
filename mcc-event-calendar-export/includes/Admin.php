<?php
/**
 * Admin settings page.
 *
 * @package MCC_Event_Calendar_Export
 */

namespace MCC_Event_Calendar_Export;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the plugin's settings page under Settings → Event Calendar Export.
 */
class Admin {

	/**
	 * Registers WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', [ $this, 'add_settings_page' ] );
		add_filter( 'plugin_action_links_' . MCCEC_PLUGIN_BASENAME, [ $this, 'plugin_action_links' ] );
	}

	/**
	 * Registers the settings menu page.
	 */
	public function add_settings_page(): void {
		add_options_page(
			esc_html__( 'Event Calendar Export Settings', 'mcc-event-calendar-export' ),
			esc_html__( 'Event Calendar Export', 'mcc-event-calendar-export' ),
			'manage_options',
			Settings::PAGE_SLUG,
			[ $this, 'render_settings_page' ]
		);
	}

	/**
	 * Adds a "Settings" link on the Plugins list table row.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public function plugin_action_links( array $links ): array {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=' . Settings::PAGE_SLUG ) ),
			esc_html__( 'Settings', 'mcc-event-calendar-export' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Renders the settings page HTML.
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = Settings::get_all();
		$levels   = $this->get_pmpro_levels();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Event Calendar Export Settings', 'mcc-event-calendar-export' ); ?></h1>

			<form method="post" action="options.php">
				<?php settings_fields( Settings::OPTIONS_GROUP ); ?>

				<table class="form-table" role="presentation">
					<tbody>

					<tr>
						<th scope="row">
							<label for="mccec_enabled">
								<?php esc_html_e( 'Enable Plugin', 'mcc-event-calendar-export' ); ?>
							</label>
						</th>
						<td>
							<input type="checkbox" id="mccec_enabled" name="mccec_enabled" value="1"
								<?php checked( $settings['enabled'] ); ?> />
							<p class="description">
								<?php esc_html_e( 'Uncheck to disable all export functionality site-wide.', 'mcc-event-calendar-export' ); ?>
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<?php esc_html_e( 'Required Membership Level(s)', 'mcc-event-calendar-export' ); ?>
						</th>
						<td>
							<?php if ( ! empty( $levels ) ) : ?>
								<?php foreach ( $levels as $level ) : ?>
									<label>
										<input type="checkbox"
											name="mccec_membership_levels_multi[]"
											value="<?php echo esc_attr( $level->id ); ?>"
											<?php checked( in_array( (int) $level->id, $settings['membership_levels'], true ) ); ?> />
										<?php echo esc_html( $level->name ); ?>
									</label><br />
								<?php endforeach; ?>
								<input type="hidden" id="mccec_membership_levels" name="mccec_membership_levels"
									value="<?php echo esc_attr( implode( ',', $settings['membership_levels'] ) ); ?>" />
								<p class="description">
									<?php esc_html_e( 'Only members with one of these levels can see the export buttons. Leave all unchecked to allow any logged-in member.', 'mcc-event-calendar-export' ); ?>
								</p>
								<script>
								(function(){
									var checks = document.querySelectorAll('input[name="mccec_membership_levels_multi[]"]');
									var hidden = document.getElementById('mccec_membership_levels');
									function sync(){
										hidden.value = Array.from(checks)
											.filter(function(c){return c.checked;})
											.map(function(c){return c.value;})
											.join(',');
									}
									checks.forEach(function(c){ c.addEventListener('change', sync); });
								})();
								</script>
							<?php else : ?>
								<p class="description">
									<?php esc_html_e( 'No membership levels found. Make sure Paid Memberships Pro has at least one level configured.', 'mcc-event-calendar-export' ); ?>
								</p>
								<input type="hidden" name="mccec_membership_levels" value="" />
							<?php endif; ?>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="mccec_button_style">
								<?php esc_html_e( 'Button Style', 'mcc-event-calendar-export' ); ?>
							</label>
						</th>
						<td>
							<select id="mccec_button_style" name="mccec_button_style">
								<option value="dropdown" <?php selected( $settings['button_style'], 'dropdown' ); ?>>
									<?php esc_html_e( 'Dropdown (single button with menu)', 'mcc-event-calendar-export' ); ?>
								</option>
								<option value="buttons" <?php selected( $settings['button_style'], 'buttons' ); ?>>
									<?php esc_html_e( 'Individual buttons', 'mcc-event-calendar-export' ); ?>
								</option>
							</select>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="mccec_button_text">
								<?php esc_html_e( 'Dropdown Button Label', 'mcc-event-calendar-export' ); ?>
							</label>
						</th>
						<td>
							<input type="text" id="mccec_button_text" name="mccec_button_text" class="regular-text"
								value="<?php echo esc_attr( $settings['button_text'] ); ?>" />
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Export Providers', 'mcc-event-calendar-export' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="mccec_enable_google" value="1"
									<?php checked( $settings['enable_google'] ); ?> />
								<?php esc_html_e( 'Google Calendar', 'mcc-event-calendar-export' ); ?>
							</label><br />
							<label>
								<input type="checkbox" name="mccec_enable_apple" value="1"
									<?php checked( $settings['enable_apple'] ); ?> />
								<?php esc_html_e( 'Apple Calendar (.ics)', 'mcc-event-calendar-export' ); ?>
							</label><br />
							<label>
								<input type="checkbox" name="mccec_enable_outlook" value="1"
									<?php checked( $settings['enable_outlook'] ); ?> />
								<?php esc_html_e( 'Microsoft Outlook (.ics)', 'mcc-event-calendar-export' ); ?>
							</label>
						</td>
					</tr>

					</tbody>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Returns all Paid Memberships Pro membership levels.
	 *
	 * @return object[]
	 */
	private function get_pmpro_levels(): array {
		if ( ! function_exists( 'pmpro_getAllLevels' ) ) {
			return [];
		}

		return pmpro_getAllLevels( true ) ?: [];
	}
}
