<?php
/**
 * Plugin Name: Kodlo Hotel Location Map for Elementor
 * Description: Accessible, privacy-aware hotel location maps with editable points of interest for Elementor.
 * Version: 1.0.11
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Requires Plugins: elementor
 * Author: Kodlo
 * Author URI: https://kodlo.dev/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: kodlo-hotel-location-map-for-elementor
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KODLO_HLME_VERSION', '1.0.11' );
define( 'KODLO_HLME_FILE', __FILE__ );
define( 'KODLO_HLME_PATH', plugin_dir_path( __FILE__ ) );
define( 'KODLO_HLME_URL', plugin_dir_url( __FILE__ ) );

require_once KODLO_HLME_PATH . 'includes/class-plugin.php';

Kodlo\HotelLocationMap\Plugin::instance();
