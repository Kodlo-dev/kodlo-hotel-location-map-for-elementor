<?php
/**
 * Owns the editor-only JSON transfer interface.
 *
 * @package KodloHotelLocationMapForElementor
 */

namespace Kodlo\HotelLocationMap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Settings_Transfer_Control extends \Elementor\Base_UI_Control {
	public function get_type(): string {
		return 'hlme_settings_transfer';
	}

	public function enqueue(): void {
		$script_version = KODLO_HLME_VERSION . '.' . (string) filemtime( KODLO_HLME_PATH . 'assets/js/settings-transfer.js' );
		wp_enqueue_script( 'kodlo-hlme-settings-transfer', KODLO_HLME_URL . 'assets/js/settings-transfer.js', array( 'elementor-editor', 'jquery' ), $script_version, true );
		wp_localize_script(
			'kodlo-hlme-settings-transfer',
			'kodloHlmeSettingsTransfer',
			array(
				'version' => KODLO_HLME_VERSION,
				'exported' => __( 'Settings exported.', 'kodlo-hotel-location-map-for-elementor' ),
				'imported' => __( 'Settings imported. Use Update or Publish to save. You can undo this in Elementor History.', 'kodlo-hotel-location-map-for-elementor' ),
				'invalid' => __( 'Invalid or incompatible settings file. Use a JSON export from this widget and matching Elementor controls.', 'kodlo-hotel-location-map-for-elementor' ),
				'tooLarge' => __( 'The settings file exceeds the 2 MB limit.', 'kodlo-hotel-location-map-for-elementor' ),
				'failed' => __( 'The operation could not be completed. Check the widget settings before trying again.', 'kodlo-hotel-location-map-for-elementor' ),
			)
		);
	}

	public function content_template(): void {
		?>
		<div class="elementor-control-field-description">
			<?php echo esc_html__( 'Export the current widget content and styles, including unsaved changes. Import replaces the settings included in the file.', 'kodlo-hotel-location-map-for-elementor' ); ?>
		</div>
		<div class="elementor-control-field-description">
			<?php echo esc_html__( 'Images, dynamic content and global styles remain references to the source site. Check them when importing on another site.', 'kodlo-hotel-location-map-for-elementor' ); ?>
		</div>
		<div class="elementor-control-field-description">
			<button type="button" class="elementor-button elementor-button-default hlme-export-settings"><?php echo esc_html__( 'Export JSON', 'kodlo-hotel-location-map-for-elementor' ); ?></button>
		</div>
		<div class="elementor-control-field-description">
			<label for="hlme-settings-file-{{ data._cid }}" class="elementor-control-title"><?php echo esc_html__( 'Settings file (.json, up to 2 MB)', 'kodlo-hotel-location-map-for-elementor' ); ?></label>
			<input id="hlme-settings-file-{{ data._cid }}" class="hlme-settings-file" type="file" accept=".json,application/json" />
		</div>
		<div class="elementor-control-field-description">
			<button type="button" class="elementor-button elementor-button-default hlme-import-settings" disabled><?php echo esc_html__( 'Import JSON', 'kodlo-hotel-location-map-for-elementor' ); ?></button>
		</div>
		<p class="elementor-control-field-description hlme-transfer-status" role="status" aria-live="polite" aria-atomic="true"></p>
		<?php
	}
}
