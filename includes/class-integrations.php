<?php
/**
 * Adds map-service API keys to Elementor's Integrations settings tab.
 *
 * @package KodloHotelLocationMapForElementor
 */

namespace Kodlo\HotelLocationMap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Integrations {
	public const CARTO_API_KEY_OPTION = 'hlme_carto_api_key';

	private const SECTION_ID = 'hlme_map_services';

	public static function register_hooks(): void {
		if ( is_admin() ) {
			add_action( 'elementor/admin/after_create_settings/elementor', array( self::class, 'register_settings_section' ), 20 );
		}
	}

	public static function register_settings_section( \Elementor\Settings $settings ): void {
		$settings->add_section(
			\Elementor\Settings::TAB_INTEGRATIONS,
			self::SECTION_ID,
			array(
				'label'    => esc_html__( 'Kodlo Hotel Location Map: map services', 'kodlo-hotel-location-map-for-elementor' ),
				'callback' => static function (): void {
					echo '<hr><p>' . esc_html__( 'API keys for the map services used by the Kodlo Hotel Location Map widget. Keys are added to map tile requests and are therefore visible in the browser.', 'kodlo-hotel-location-map-for-elementor' ) . '</p>';
				},
				'fields'   => array(
					self::CARTO_API_KEY_OPTION => array(
						'label'         => esc_html__( 'CARTO Basemaps API key', 'kodlo-hotel-location-map-for-elementor' ),
						'full_field_id' => self::CARTO_API_KEY_OPTION,
						'field_args'    => array(
							'type'       => 'text',
							'attributes' => array(
								'autocomplete' => 'off',
								'spellcheck'   => 'false',
							),
							'desc'       => sprintf(
								/* translators: 1: Link opening tag, 2: Link closing tag. */
								esc_html__( 'Used for the CARTO Light base map and for custom tile URLs on basemaps.cartocdn.com. Without a key, CARTO shows an "API key required" watermark on raster tiles. %1$sRequest an API key%2$s.', 'kodlo-hotel-location-map-for-elementor' ),
								'<a href="https://carto.com/basemaps/apikey" target="_blank" rel="noopener noreferrer">',
								'</a>'
							),
						),
						'setting_args'  => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => array( self::class, 'sanitize_api_key' ),
						),
					),
				),
			)
		);
	}

	public static function sanitize_api_key( mixed $value ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return (string) preg_replace( '/\s+/', '', sanitize_text_field( (string) $value ) );
	}

	public static function get_carto_api_key(): string {
		$value = get_option( self::CARTO_API_KEY_OPTION, '' );

		return is_string( $value ) ? self::sanitize_api_key( $value ) : '';
	}

	public static function get_settings_url(): string {
		return admin_url( 'admin.php?page=elementor-settings#tab-' . \Elementor\Settings::TAB_INTEGRATIONS );
	}
}
