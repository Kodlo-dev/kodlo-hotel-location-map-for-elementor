<?php
/**
 * Registers frontend assets without globally enqueueing them.
 *
 * @package KodloHotelLocationMapForElementor
 */

namespace Kodlo\HotelLocationMap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Assets {
	public static function register_hooks(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'register' ) );
	}

	public static function register(): void {
		wp_register_style(
			'kodlo-hlme-leaflet',
			KODLO_HLME_URL . 'assets/vendor/leaflet/leaflet.css',
			array(),
			'1.9.4'
		);

		wp_register_style(
			'kodlo-hlme-map',
			KODLO_HLME_URL . 'assets/css/kodlo-hotel-location-map.css',
			array( 'kodlo-hlme-leaflet' ),
			KODLO_HLME_VERSION
		);

		wp_register_script(
			'kodlo-hlme-leaflet',
			KODLO_HLME_URL . 'assets/vendor/leaflet/leaflet.js',
			array(),
			'1.9.4',
			true
		);

		wp_register_script(
			'kodlo-hlme-map',
			KODLO_HLME_URL . 'assets/js/kodlo-hotel-location-map.js',
			array( 'kodlo-hlme-leaflet' ),
			KODLO_HLME_VERSION,
			true
		);
	}
}
