<?php
/**
 * Provides editable example content for new map widgets.
 *
 * @package KodloHotelLocationMapForElementor
 */

namespace Kodlo\HotelLocationMap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Default_Data {
	public const HOTEL_LATITUDE = '51.5080';
	public const HOTEL_LONGITUDE = '-0.1281';

	/** @return array<int, array<string, string>> */
	public static function categories(): array {
		return array(
			array( 'category_id' => 'category_1', 'category_label' => __( 'Culture', 'kodlo-hotel-location-map-for-elementor' ) ),
			array( 'category_id' => 'category_2', 'category_label' => __( 'Food and drink', 'kodlo-hotel-location-map-for-elementor' ) ),
			array( 'category_id' => 'category_3', 'category_label' => __( 'Parks', 'kodlo-hotel-location-map-for-elementor' ) ),
			array( 'category_id' => 'category_4', 'category_label' => __( 'Transport', 'kodlo-hotel-location-map-for-elementor' ) ),
		);
	}

	/** @return array<int, array<string, string>> */
	public static function locations(): array {
		return array(
			self::location(
				__( 'City Museum', 'kodlo-hotel-location-map-for-elementor' ),
				'category_1',
				'51.5089',
				'-0.1293',
				__( 'A museum with exhibitions about the city.', 'kodlo-hotel-location-map-for-elementor' ),
				__( '5 min walk', 'kodlo-hotel-location-map-for-elementor' ),
				'350 m',
				'walking',
				true
			),
			self::location(
				__( 'Central Gardens', 'kodlo-hotel-location-map-for-elementor' ),
				'category_3',
				'51.5068',
				'-0.1320',
				__( 'An open green space with walking paths.', 'kodlo-hotel-location-map-for-elementor' ),
				__( '8 min walk', 'kodlo-hotel-location-map-for-elementor' ),
				'600 m',
				'walking',
				true
			),
			self::location(
				__( 'Central Station', 'kodlo-hotel-location-map-for-elementor' ),
				'category_4',
				'51.5093',
				'-0.1234',
				__( 'Connections to local and regional transport.', 'kodlo-hotel-location-map-for-elementor' ),
				__( '12 min walk', 'kodlo-hotel-location-map-for-elementor' ),
				'900 m',
				'walking',
				false
			),
		);
	}

	/**
	 * Build an example location for the repeater.
	 *
	 * @return array<string, string>
	 */
	private static function location( string $name, string $category, string $latitude, string $longitude, string $description, string $primary, string $secondary, string $travel_mode, bool $near ): array {
		return array(
			'location_name'             => $name,
			'location_category'         => $category,
			'location_latitude'         => $latitude,
			'location_longitude'        => $longitude,
			'location_description'      => $description,
			'location_primary_distance' => $primary,
			'location_secondary_distance' => $secondary,
			'location_travel_mode'      => $travel_mode,
			'location_near'             => $near ? 'yes' : '',
			'location_show_route'       => 'yes',
			'location_custom_route_url' => '',
			'location_accessible_label' => '',
		);
	}
}
