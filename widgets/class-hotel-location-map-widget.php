<?php
/**
 * Owns Elementor controls and accessible widget output for Kodlo Hotel Location Map for Elementor.
 *
 * @package KodloHotelLocationMapForElementor
 */

namespace Kodlo\HotelLocationMap\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Widget_Base;
use Kodlo\HotelLocationMap\Default_Data;
use Kodlo\HotelLocationMap\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Hotel_Location_Map_Widget extends Widget_Base {
	private const CARTO_TILE_URL = 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png';
	private const OSM_TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
	private const CARTO_ATTRIBUTION = '© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>, © <a href="https://carto.com/attributions" target="_blank" rel="noopener noreferrer">CARTO</a>';
	private const OSM_ATTRIBUTION = '© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors';
	private const LEGACY_PRIVACY_DESCRIPTION = 'Beim Laden der Karte wird eine Verbindung zu den Servern von OpenStreetMap hergestellt. Dabei können Ihre IP-Adresse und die Adresse dieser Seite übertragen werden.';

	/**
	 * Convert the removed fixed category controls before Elementor builds the editor model.
	 *
	 * @param array      $data Widget data.
	 * @param array|null $args Widget arguments.
	 */
	public function __construct( $data = array(), $args = null ) {
		if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
			if ( ! array_key_exists( 'tile_provider', $data['settings'] ) ) {
				$legacy_tile_url = trim( (string) ( $data['settings']['tile_url'] ?? '' ) );
				$data['settings']['tile_provider'] = '' !== $legacy_tile_url && ! in_array( $legacy_tile_url, array( self::OSM_TILE_URL, self::CARTO_TILE_URL ), true )
					? 'custom'
					: 'carto_light';
			}

			if ( self::LEGACY_PRIVACY_DESCRIPTION === ( $data['settings']['privacy_description'] ?? '' ) ) {
				$data['settings']['privacy_description'] = __( 'Loading the map connects to the map provider. The provider may receive your IP address and the address of this page.', 'kodlo-hotel-location-map-for-elementor' );
			}
		}

		if ( isset( $data['settings'] ) && is_array( $data['settings'] ) && ! array_key_exists( 'categories', $data['settings'] ) && $this->has_legacy_category_settings( $data['settings'] ) ) {
			$data['settings']['categories'] = array();
			foreach ( $this->get_legacy_categories( $data['settings'] ) as $category_id => $category_label ) {
				$data['settings']['categories'][] = array(
					'category_id'    => $category_id,
					'category_label' => $category_label,
				);
			}
		}

		parent::__construct( $data, $args );
	}

	public function get_name(): string {
		// Elementor stores this type in existing documents and WPML translations.
		return 'hlme_hotel_location_map';
	}

	public function get_title(): string {
		return esc_html__( 'Kodlo Hotel Location Map', 'kodlo-hotel-location-map-for-elementor' );
	}

	public function get_icon(): string {
		return 'eicon-google-maps';
	}

	/** @return array<int, string> */
	public function get_categories(): array {
		return array( 'kodlo-hotel-tools' );
	}

	/** @return array<int, string> */
	public function get_keywords(): array {
		return array( 'hotel', 'map', 'location', 'leaflet', 'poi' );
	}

	/** @return array<int, string> */
	public function get_script_depends(): array {
		return array( 'kodlo-hlme-leaflet', 'kodlo-hlme-map' );
	}

	/** @return array<int, string> */
	public function get_style_depends(): array {
		return array( 'kodlo-hlme-leaflet', 'kodlo-hlme-map' );
	}

	protected function register_controls(): void {
		$this->register_hotel_controls();
		$this->register_category_controls();
		$this->register_location_controls();
		$this->register_label_controls();
		$this->register_behaviour_controls();
		$this->register_privacy_controls();
		$this->register_advanced_controls();
		$this->start_controls_section( 'hlme_transfer_section', array( 'label' => esc_html__( 'Import / Export', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$this->add_control( 'hlme_settings_transfer', array( 'type' => 'hlme_settings_transfer' ) );
		$this->end_controls_section();
		$this->register_layout_style_controls();
		$this->register_map_breakout_style_controls();
		$this->register_color_style_controls();
		$this->register_privacy_placeholder_style_controls();
		$this->register_privacy_button_style_controls();
		$this->register_hotel_marker_style_controls();
		$this->register_button_style_controls();
		$this->register_scrollbar_style_controls();
		$this->register_popup_style_controls();
		$this->register_typography_style_controls();
	}

	private function register_hotel_controls(): void {
		$this->start_controls_section( 'hotel_section', array( 'label' => esc_html__( 'Hotel', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$this->add_control( 'show_hotel_header', $this->switcher( 'Show hotel header', 'yes' ) );
		$this->add_control( 'hotel_full_name', array( 'label' => esc_html__( 'Full hotel name', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Example Hotel', 'kodlo-hotel-location-map-for-elementor' ), 'label_block' => true, 'condition' => array( 'show_hotel_header' => 'yes' ) ) );
		$this->add_control(
			'heading_tag',
			array(
				'label'   => esc_html__( 'Heading HTML tag', 'kodlo-hotel-location-map-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options'   => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div' ),
				'condition' => array( 'show_hotel_header' => 'yes' ),
			)
		);
		$this->add_control( 'show_address', $this->switcher( 'Show address', 'yes' ) );
		$this->add_control( 'hotel_address', array( 'label' => esc_html__( 'Address', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'default' => '', 'label_block' => true, 'condition' => array( 'show_address' => 'yes' ) ) );
		$this->add_control( 'hotel_short_name', array( 'label' => esc_html__( 'Short hotel name', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Example Hotel', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$this->add_control( 'hotel_marker_label', array( 'label' => esc_html__( 'Marker label', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'default' => esc_html__( 'Hotel', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$this->add_control( 'hotel_latitude', array( 'label' => esc_html__( 'Latitude', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'default' => Default_Data::HOTEL_LATITUDE, 'label_block' => true ) );
		$this->add_control( 'hotel_longitude', array( 'label' => esc_html__( 'Longitude', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'default' => Default_Data::HOTEL_LONGITUDE, 'label_block' => true ) );
		$this->end_controls_section();
	}

	private function register_category_controls(): void {
		$this->start_controls_section( 'categories_section', array( 'label' => esc_html__( 'Categories', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$repeater = new Repeater();
		$repeater->add_control(
			'category_id',
			array(
				'label'       => esc_html__( 'Category ID', 'kodlo-hotel-location-map-for-elementor' ),
				'description' => esc_html__( 'Use the same ID in each matching location.', 'kodlo-hotel-location-map-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'category_1',
				'label_block' => true,
			)
		);
		$repeater->add_control( 'category_label', array( 'label' => esc_html__( 'Category label', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'default' => 'Kategorie', 'label_block' => true ) );
		$this->add_control(
			'categories',
			array(
				'label'       => esc_html__( 'Category items', 'kodlo-hotel-location-map-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => Default_Data::categories(),
				'title_field' => '{{{ category_label }}}',
			)
		);
		$this->end_controls_section();
	}

	private function register_location_controls(): void {
		$this->start_controls_section( 'locations_section', array( 'label' => esc_html__( 'Locations', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$repeater = new Repeater();
		$repeater->add_control( 'location_name', array( 'label' => esc_html__( 'Name', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'default' => 'Ort', 'label_block' => true ) );
		$repeater->add_control(
			'location_category',
			array(
				'label'       => esc_html__( 'Category ID', 'kodlo-hotel-location-map-for-elementor' ),
				'description' => esc_html__( 'Enter an ID from the Categories section.', 'kodlo-hotel-location-map-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'category_1',
				'label_block' => true,
			)
		);
		$repeater->add_control( 'location_latitude', array( 'label' => esc_html__( 'Latitude', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$repeater->add_control( 'location_longitude', array( 'label' => esc_html__( 'Longitude', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$repeater->add_control( 'location_description', array( 'label' => esc_html__( 'Description', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXTAREA, 'rows' => 3 ) );
		$repeater->add_control( 'location_primary_distance', array( 'label' => esc_html__( 'Primary distance/time', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$repeater->add_control( 'location_secondary_distance', array( 'label' => esc_html__( 'Secondary distance/time', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$repeater->add_control( 'location_near', $this->switcher( 'Include in center view', 'yes' ) );
		$repeater->add_control( 'location_show_route', $this->switcher( 'Show route link', 'yes' ) );
		$repeater->add_control( 'location_travel_mode', array( 'label' => esc_html__( 'Travel mode', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SELECT, 'default' => 'walking', 'options' => array( 'walking' => esc_html__( 'Walking', 'kodlo-hotel-location-map-for-elementor' ), 'transit' => esc_html__( 'Transit', 'kodlo-hotel-location-map-for-elementor' ) ), 'condition' => array( 'location_show_route' => 'yes' ) ) );
		$repeater->add_control( 'location_custom_route_url', array( 'label' => esc_html__( 'Custom route URL', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::URL, 'placeholder' => 'https://', 'options' => array( 'url', 'is_external' ), 'condition' => array( 'location_show_route' => 'yes' ) ) );
		$repeater->add_control( 'location_accessible_label', array( 'label' => esc_html__( 'Accessible label override', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'label_block' => true ) );
		$this->add_control(
			'locations',
			array(
				'label'       => esc_html__( 'Points of interest', 'kodlo-hotel-location-map-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => Default_Data::locations(),
				'title_field' => '{{{ location_name }}}',
			)
		);
		$this->end_controls_section();
	}

	private function register_label_controls(): void {
		$this->start_controls_section( 'labels_section', array( 'label' => esc_html__( 'Labels and messages', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$controls = array(
			'all_filter_label'       => array( __( 'All', 'kodlo-hotel-location-map-for-elementor' ), 'All filter label' ),
			'center_view_label'      => array( __( 'Center', 'kodlo-hotel-location-map-for-elementor' ), 'Center view label' ),
			'whole_city_view_label'  => array( __( 'Whole city', 'kodlo-hotel-location-map-for-elementor' ), 'Whole city view label' ),
			'open_route_label'       => array( __( 'Open route', 'kodlo-hotel-location-map-for-elementor' ), 'Open route label' ),
			'distance_note'          => array( __( 'Distances from {hotel} are approximate.', 'kodlo-hotel-location-map-for-elementor' ), 'Distance note' ),
			'map_accessible_label'   => array( __( 'Map of the hotel and nearby places', 'kodlo-hotel-location-map-for-elementor' ), 'Map accessible label' ),
			'filter_group_label'     => array( __( 'Filter locations', 'kodlo-hotel-location-map-for-elementor' ), 'Filter group accessible label' ),
			'view_group_label'       => array( __( 'Map view', 'kodlo-hotel-location-map-for-elementor' ), 'View group accessible label' ),
			'results_updated_text'   => array( __( '{count} locations shown.', 'kodlo-hotel-location-map-for-elementor' ), 'Results updated live-region text' ),
			'map_loading_text'       => array( __( 'Loading map…', 'kodlo-hotel-location-map-for-elementor' ), 'Map loading text' ),
			'map_unavailable_text'   => array( __( 'The map is unavailable. You can still use the list of locations.', 'kodlo-hotel-location-map-for-elementor' ), 'Map unavailable text' ),
			'javascript_unavailable' => array( __( 'The interactive map needs JavaScript. All locations are listed below.', 'kodlo-hotel-location-map-for-elementor' ), 'JavaScript unavailable text' ),
			'skip_map_label'         => array( __( 'Skip to the list of locations', 'kodlo-hotel-location-map-for-elementor' ), 'Skip map link label' ),
		);
		$conditions = array(
			'center_view_label'     => array( 'show_view_controls' => 'yes' ),
			'whole_city_view_label' => array( 'show_view_controls' => 'yes' ),
			'open_route_label'      => array( 'show_route_links' => 'yes' ),
			'distance_note'         => array( 'show_note' => 'yes' ),
			'view_group_label'      => array( 'show_view_controls' => 'yes' ),
		);

		foreach ( $controls as $control_id => $definition ) {
			$control_args = array(
				'label'       => esc_html__( $definition[1], 'kodlo-hotel-location-map-for-elementor' ), // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
				'type'        => 'distance_note' === $control_id || str_contains( $control_id, 'unavailable' ) ? Controls_Manager::TEXTAREA : Controls_Manager::TEXT,
				'default'     => $definition[0],
				'label_block' => true,
			);
			if ( isset( $conditions[ $control_id ] ) ) {
				$control_args['condition'] = $conditions[ $control_id ];
			}
			$this->add_control(
				$control_id,
				$control_args
			);
		}
		$this->end_controls_section();
	}

	private function register_behaviour_controls(): void {
		$this->start_controls_section( 'behaviour_section', array( 'label' => esc_html__( 'Behaviour', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$this->add_control( 'default_category', array( 'label' => esc_html__( 'Default category ID', 'kodlo-hotel-location-map-for-elementor' ), 'description' => esc_html__( 'Use “all” or an ID from the Categories section.', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'default' => 'all', 'label_block' => true ) );
		$this->add_control( 'default_view', array( 'label' => esc_html__( 'Default view', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SELECT, 'default' => 'center', 'options' => array( 'center' => esc_html__( 'Center', 'kodlo-hotel-location-map-for-elementor' ), 'whole_city' => esc_html__( 'Whole city', 'kodlo-hotel-location-map-for-elementor' ) ) ) );
		$this->add_control( 'show_view_controls', $this->switcher( 'Show view controls', 'yes' ) );
		$this->add_control( 'view_controls_position', array( 'label' => esc_html__( 'View controls position', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SELECT, 'default' => 'toolbar', 'options' => array( 'toolbar' => esc_html__( 'Toolbar with labels', 'kodlo-hotel-location-map-for-elementor' ), 'map_top_right' => esc_html__( 'Map top right with icons', 'kodlo-hotel-location-map-for-elementor' ) ), 'condition' => array( 'show_view_controls' => 'yes' ) ) );
		$this->add_control( 'scroll_wheel_zoom', array( 'label' => esc_html__( 'Scroll wheel zoom', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SELECT, 'default' => 'after_interaction', 'options' => array( 'disabled' => esc_html__( 'Disabled', 'kodlo-hotel-location-map-for-elementor' ), 'after_interaction' => esc_html__( 'After interaction', 'kodlo-hotel-location-map-for-elementor' ), 'always' => esc_html__( 'Always', 'kodlo-hotel-location-map-for-elementor' ) ) ) );
		foreach ( array( 'map_dragging' => array( 'Map dragging', 'yes' ), 'keyboard_navigation' => array( 'Keyboard navigation', 'yes' ), 'zoom_control' => array( 'Zoom control', 'yes' ), 'show_descriptions' => array( 'Show descriptions', 'yes' ), 'show_note' => array( 'Show note', 'yes' ), 'show_route_links' => array( 'Show route links in map popups', 'yes' ), 'reduced_motion' => array( 'Enable reduced-motion handling', 'yes' ), 'lazy_initialization' => array( 'Lazy initialization', 'yes' ) ) as $id => $args ) {
			$this->add_control( $id, $this->switcher( $args[0], $args[1] ) );
		}
		$this->add_control( 'fit_bounds_padding', array( 'label' => esc_html__( 'Fit bounds padding', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::NUMBER, 'default' => 36, 'min' => 0, 'max' => 200 ) );
		$this->add_control( 'center_max_zoom', array( 'label' => esc_html__( 'Center view max zoom', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::NUMBER, 'default' => 16, 'min' => 1, 'max' => 22, 'conditions' => $this->view_zoom_conditions( 'center' ) ) );
		$this->add_control( 'whole_city_max_zoom', array( 'label' => esc_html__( 'Whole city max zoom', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::NUMBER, 'default' => 14, 'min' => 1, 'max' => 22, 'conditions' => $this->view_zoom_conditions( 'whole_city' ) ) );
		$this->add_control( 'route_provider', array( 'label' => esc_html__( 'Route provider', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SELECT, 'default' => 'google', 'options' => array( 'google' => esc_html__( 'Google Maps', 'kodlo-hotel-location-map-for-elementor' ), 'openstreetmap' => esc_html__( 'OpenStreetMap', 'kodlo-hotel-location-map-for-elementor' ), 'custom' => esc_html__( 'Custom', 'kodlo-hotel-location-map-for-elementor' ), 'disabled' => esc_html__( 'Disabled', 'kodlo-hotel-location-map-for-elementor' ) ), 'condition' => array( 'show_route_links' => 'yes' ) ) );
		$this->add_control( 'custom_route_template', array( 'label' => esc_html__( 'Custom route URL template', 'kodlo-hotel-location-map-for-elementor' ), 'description' => esc_html__( 'Available placeholders: {hotel_lat}, {hotel_lng}, {poi_lat}, {poi_lng}, {travel_mode}.', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'label_block' => true, 'condition' => array( 'show_route_links' => 'yes', 'route_provider' => 'custom' ) ) );
		$this->end_controls_section();
	}

	private function register_privacy_controls(): void {
		$this->start_controls_section( 'privacy_section', array( 'label' => esc_html__( 'Privacy', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$this->add_control( 'privacy_mode', $this->switcher( 'Privacy mode', 'yes' ) );
		$privacy_condition = array( 'privacy_mode' => 'yes' );
		$this->add_control( 'remember_session', array_merge( $this->switcher( 'Remember choice for browser session', 'yes' ), array( 'condition' => $privacy_condition ) ) );
		$this->add_control(
			'privacy_placeholder_image',
			array(
				'label'       => esc_html__( 'Map placeholder image', 'kodlo-hotel-location-map-for-elementor' ),
				'description' => esc_html__( 'Use a locally hosted image to avoid third-party requests before consent.', 'kodlo-hotel-location-map-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'default'     => array( 'url' => KODLO_HLME_URL . 'assets/images/privacy-map-placeholder.svg' ),
				'dynamic'     => array( 'active' => true ),
				'condition'   => $privacy_condition,
				'selectors'   => array( '{{WRAPPER}} .hlme-widget' => '--hlme-privacy-placeholder-image: url("{{URL}}") !important;' ),
			)
		);
		$this->add_control( 'privacy_title', array( 'label' => esc_html__( 'Privacy title', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Interactive map', 'kodlo-hotel-location-map-for-elementor' ), 'label_block' => true, 'condition' => $privacy_condition ) );
		$this->add_control( 'privacy_description', array( 'label' => esc_html__( 'Privacy description', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXTAREA, 'default' => __( 'Loading the map connects to the map provider. The provider may receive your IP address and the address of this page.', 'kodlo-hotel-location-map-for-elementor' ), 'rows' => 4, 'condition' => $privacy_condition ) );
		$this->add_control( 'load_map_button', array( 'label' => esc_html__( 'Load map button', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Load map', 'kodlo-hotel-location-map-for-elementor' ), 'condition' => $privacy_condition ) );
		$this->add_control( 'privacy_policy_url', array( 'label' => esc_html__( 'Privacy policy URL', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::URL, 'placeholder' => 'https://', 'options' => array( 'url', 'is_external' ), 'condition' => $privacy_condition ) );
		$this->add_control( 'privacy_policy_link_label', array( 'label' => esc_html__( 'Privacy policy link label', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Privacy policy', 'kodlo-hotel-location-map-for-elementor' ), 'label_block' => true, 'condition' => array( 'privacy_mode' => 'yes', 'privacy_policy_url[url]!' => '' ) ) );
		$this->end_controls_section();
	}

	private function register_privacy_placeholder_style_controls(): void {
		$this->start_controls_section(
			'privacy_placeholder_style_section',
			array(
				'label'     => esc_html__( 'Privacy placeholder', 'kodlo-hotel-location-map-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'privacy_mode' => 'yes' ),
			)
		);
		$this->add_control(
			'privacy_text_color',
			array(
				'label'     => esc_html__( 'Text color', 'kodlo-hotel-location-map-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#2B2C2D',
				'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-privacy-text: {{VALUE}} !important;' ),
			)
		);
		$this->add_responsive_control(
			'privacy_placeholder_blur',
			array(
				'label'      => esc_html__( 'Placeholder blur', 'kodlo-hotel-location-map-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'default'    => array( 'size' => 8, 'unit' => 'px' ),
				'selectors'  => array( '{{WRAPPER}} .hlme-widget' => '--hlme-privacy-placeholder-blur: {{SIZE}}{{UNIT}} !important;' ),
			)
		);
		$this->add_control(
			'privacy_placeholder_overlay_opacity',
			array(
				'label'     => esc_html__( 'Overlay opacity', 'kodlo-hotel-location-map-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( '%' => array( 'min' => 0, 'max' => 100 ) ),
				'default'   => array( 'size' => 78, 'unit' => '%' ),
				'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-privacy-overlay-opacity: calc({{SIZE}} / 100) !important;' ),
			)
		);
		$this->add_control(
			'privacy_placeholder_image_fit',
			array(
				'label'     => esc_html__( 'Image fit', 'kodlo-hotel-location-map-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => esc_html__( 'Cover', 'kodlo-hotel-location-map-for-elementor' ),
					'contain' => esc_html__( 'Contain', 'kodlo-hotel-location-map-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-privacy-placeholder-size: {{VALUE}} !important;' ),
			)
		);
		$this->add_control(
			'privacy_placeholder_image_position',
			array(
				'label'     => esc_html__( 'Image position', 'kodlo-hotel-location-map-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'center center',
				'options'   => array(
					'center center' => esc_html__( 'Center', 'kodlo-hotel-location-map-for-elementor' ),
					'center top'    => esc_html__( 'Top', 'kodlo-hotel-location-map-for-elementor' ),
					'center bottom' => esc_html__( 'Bottom', 'kodlo-hotel-location-map-for-elementor' ),
					'left center'   => esc_html__( 'Left', 'kodlo-hotel-location-map-for-elementor' ),
					'right center'  => esc_html__( 'Right', 'kodlo-hotel-location-map-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-privacy-placeholder-position: {{VALUE}} !important;' ),
			)
		);
		$this->end_controls_section();
	}

	private function register_privacy_button_style_controls(): void {
		$button_selector = '{{WRAPPER}} .hlme-widget .hlme-load-map-button';
		$hover_selector  = $button_selector . ':hover, ' . $button_selector . ':focus-visible';

		$this->start_controls_section(
			'privacy_button_style_section',
			array(
				'label'     => esc_html__( 'Load map button', 'kodlo-hotel-location-map-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'privacy_mode' => 'yes' ),
			)
		);
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'privacy_button_typography', 'selector' => $button_selector ) );
		$this->add_responsive_control(
			'privacy_button_padding',
			array(
				'label'      => esc_html__( 'Padding', 'kodlo-hotel-location-map-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'default'    => array( 'top' => 10, 'right' => 20, 'bottom' => 10, 'left' => 20, 'unit' => 'px', 'isLinked' => false ),
				'selectors'  => array( $button_selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;' ),
			)
		);
		$this->add_responsive_control(
			'privacy_button_min_height',
			array(
				'label'     => esc_html__( 'Minimum height', 'kodlo-hotel-location-map-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 32, 'max' => 100 ) ),
				'default'   => array( 'size' => 44, 'unit' => 'px' ),
				'selectors' => array( $button_selector => 'min-height: {{SIZE}}{{UNIT}} !important;' ),
			)
		);
		$this->add_control(
			'privacy_button_border_style',
			array(
				'label'     => esc_html__( 'Border style', 'kodlo-hotel-location-map-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'solid',
				'options'   => array(
					'none'   => esc_html__( 'None', 'kodlo-hotel-location-map-for-elementor' ),
					'solid'  => esc_html__( 'Solid', 'kodlo-hotel-location-map-for-elementor' ),
					'dashed' => esc_html__( 'Dashed', 'kodlo-hotel-location-map-for-elementor' ),
					'dotted' => esc_html__( 'Dotted', 'kodlo-hotel-location-map-for-elementor' ),
					'double' => esc_html__( 'Double', 'kodlo-hotel-location-map-for-elementor' ),
				),
				'selectors' => array( $button_selector => 'border-style: {{VALUE}} !important;' ),
			)
		);
		$this->add_responsive_control(
			'privacy_button_border_width',
			array(
				'label'      => esc_html__( 'Border width', 'kodlo-hotel-location-map-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px' ),
				'default'    => array( 'top' => 2, 'right' => 2, 'bottom' => 2, 'left' => 2, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array( $button_selector => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;' ),
			)
		);
		$this->add_responsive_control(
			'privacy_button_border_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'kodlo-hotel-location-map-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'default'    => array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'isLinked' => true ),
				'selectors'  => array( $button_selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;' ),
			)
		);

		$this->start_controls_tabs( 'privacy_button_style_tabs' );
		$this->start_controls_tab( 'privacy_button_normal_tab', array( 'label' => esc_html__( 'Normal', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$this->add_control( 'privacy_button_text_color', array( 'label' => esc_html__( 'Text color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#FFFFFF', 'selectors' => array( $button_selector => 'color: {{VALUE}} !important;' ) ) );
		$this->add_control( 'privacy_button_background_color', array( 'label' => esc_html__( 'Background color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#1F6E92', 'selectors' => array( $button_selector => 'background-color: {{VALUE}} !important;' ) ) );
		$this->add_control( 'privacy_button_border_color', array( 'label' => esc_html__( 'Border color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#1F6E92', 'selectors' => array( $button_selector => 'border-color: {{VALUE}} !important;' ) ) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => 'privacy_button_box_shadow', 'selector' => $button_selector ) );
		$this->end_controls_tab();

		$this->start_controls_tab( 'privacy_button_hover_tab', array( 'label' => esc_html__( 'Hover', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$this->add_control( 'privacy_button_hover_text_color', array( 'label' => esc_html__( 'Text color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#FFFFFF', 'selectors' => array( $hover_selector => 'color: {{VALUE}} !important;' ) ) );
		$this->add_control( 'privacy_button_hover_background_color', array( 'label' => esc_html__( 'Background color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#17526E', 'selectors' => array( $hover_selector => 'background-color: {{VALUE}} !important;' ) ) );
		$this->add_control( 'privacy_button_hover_border_color', array( 'label' => esc_html__( 'Border color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#17526E', 'selectors' => array( $hover_selector => 'border-color: {{VALUE}} !important;' ) ) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => 'privacy_button_hover_box_shadow', 'selector' => $hover_selector ) );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function register_advanced_controls(): void {
		$this->start_controls_section( 'map_advanced_section', array( 'label' => esc_html__( 'Map provider', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$this->add_control( 'tile_provider', array( 'label' => esc_html__( 'Base map', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SELECT, 'default' => 'carto_light', 'options' => array( 'carto_light' => esc_html__( 'CARTO Light', 'kodlo-hotel-location-map-for-elementor' ), 'openstreetmap' => esc_html__( 'OpenStreetMap Standard', 'kodlo-hotel-location-map-for-elementor' ), 'custom' => esc_html__( 'Custom tile provider', 'kodlo-hotel-location-map-for-elementor' ) ), 'description' => sprintf( /* translators: 1: Link opening tag, 2: Link closing tag. */ esc_html__( 'The CARTO API key is managed in %1$sElementor → Settings → Integrations%2$s.', 'kodlo-hotel-location-map-for-elementor' ), '<a href="' . esc_url( Integrations::get_settings_url() ) . '" target="_blank" rel="noopener noreferrer">', '</a>' ) ) );
		$this->add_control( 'tile_url', array( 'label' => esc_html__( 'Tile URL', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'default' => self::CARTO_TILE_URL, 'label_block' => true, 'condition' => array( 'tile_provider' => 'custom' ) ) );
		$this->add_control( 'tile_attribution', array( 'label' => esc_html__( 'Attribution HTML', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXTAREA, 'default' => self::CARTO_ATTRIBUTION, 'rows' => 3, 'condition' => array( 'tile_provider' => 'custom' ) ) );
		$this->add_control( 'min_zoom', array( 'label' => esc_html__( 'Minimum zoom', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::NUMBER, 'default' => 11, 'min' => 0, 'max' => 22 ) );
		$this->add_control( 'max_zoom', array( 'label' => esc_html__( 'Maximum zoom', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::NUMBER, 'default' => 19, 'min' => 1, 'max' => 22 ) );
		$this->add_control( 'tile_grayscale', $this->slider( 'Tile grayscale', 0, 100, 0, '{{WRAPPER}} .hlme-map .leaflet-tile-pane', 'filter: grayscale({{VALUE}}%) saturate(var(--hlme-tile-saturation)) brightness(var(--hlme-tile-brightness));' ) );
		$this->add_control( 'tile_saturation', $this->slider( 'Tile saturation', 0, 200, 100, '{{WRAPPER}} .hlme-widget', '--hlme-tile-saturation: {{VALUE}}%;' ) );
		$this->add_control( 'tile_brightness', $this->slider( 'Tile brightness', 50, 150, 100, '{{WRAPPER}} .hlme-widget', '--hlme-tile-brightness: {{VALUE}}%;' ) );
		$this->add_control( 'report_map_issue_url', array( 'label' => esc_html__( 'Report a map issue URL', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::URL, 'placeholder' => 'https://www.openstreetmap.org/fixthemap', 'options' => array( 'url', 'is_external' ) ) );
		$this->add_control( 'report_map_issue_label', array( 'label' => esc_html__( 'Report a map issue label', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Report a map issue', 'kodlo-hotel-location-map-for-elementor' ), 'label_block' => true, 'condition' => array( 'report_map_issue_url[url]!' => '' ) ) );
		$this->end_controls_section();
	}

	private function register_layout_style_controls(): void {
		$this->start_controls_section( 'layout_style_section', array( 'label' => esc_html__( 'Layout', 'kodlo-hotel-location-map-for-elementor' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'widget_height', $this->responsive_slider( 'Widget height', 320, 1000, 620, '{{WRAPPER}} .hlme-widget', '--hlme-widget-height: {{SIZE}}{{UNIT}};' ) );
		$this->add_responsive_control( 'map_height', $this->responsive_slider( 'Map height', 280, 900, 560, '{{WRAPPER}} .hlme-widget', '--hlme-map-height: {{SIZE}}{{UNIT}};' ) );
		$this->add_control( 'mobile_layout', array( 'label' => esc_html__( 'Mobile breakpoint behavior', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SELECT, 'default' => 'stack', 'options' => array( 'stack' => esc_html__( 'Stack map and list', 'kodlo-hotel-location-map-for-elementor' ), 'side_by_side' => esc_html__( 'Keep side by side', 'kodlo-hotel-location-map-for-elementor' ) ) ) );
		$this->add_responsive_control( 'mobile_list_height', array_merge( $this->responsive_slider( 'Mobile list height', 200, 800, 460, '{{WRAPPER}} .hlme-widget', '--hlme-mobile-list-height: {{SIZE}}{{UNIT}};' ), array( 'condition' => array( 'mobile_layout' => 'stack' ) ) ) );
		$this->add_control( 'map_list_ratio', $this->slider( 'Map/list ratio', 1, 5, 2, '{{WRAPPER}} .hlme-map-shell', 'flex-grow: {{VALUE}};' ) );
		$this->add_responsive_control( 'sidebar_width', $this->responsive_slider( 'Sidebar width', 260, 700, 372, '{{WRAPPER}} .hlme-list-panel', '--hlme-sidebar-width: {{SIZE}}{{UNIT}};' ) );
		$this->add_responsive_control(
			'header_padding',
			array(
				'label'      => esc_html__( 'Header padding', 'kodlo-hotel-location-map-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'conditions' => $this->hotel_information_conditions(),
				'selectors'  => array( '{{WRAPPER}} .hlme-header' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		foreach ( array( 'toolbar_padding' => array( 'Toolbar padding', '.hlme-toolbar' ), 'location_item_padding' => array( 'Location item padding', '.hlme-location-select' ) ) as $id => $definition ) {
			$control_args = array( 'label' => esc_html__( $definition[0], 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em', '%' ), 'selectors' => array( '{{WRAPPER}} ' . $definition[1] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) );
			$this->add_responsive_control( $id, $control_args );
		}
		$this->add_responsive_control(
			'header_text_alignment',
			array(
				'label'     => esc_html__( 'Hotel header alignment', 'kodlo-hotel-location-map-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => esc_html__( 'Left', 'kodlo-hotel-location-map-for-elementor' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => esc_html__( 'Center', 'kodlo-hotel-location-map-for-elementor' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => esc_html__( 'Right', 'kodlo-hotel-location-map-for-elementor' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'left',
				'toggle'    => false,
				'conditions' => $this->hotel_information_conditions(),
				'selectors' => array( '{{WRAPPER}} .hlme-header' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->add_control( 'layout_gap', $this->slider( 'Gap', 0, 80, 0, '{{WRAPPER}} .hlme-content', 'gap: {{VALUE}}px;' ) );
		$this->add_control( 'border_width', $this->slider( 'Border width', 0, 10, 1, '{{WRAPPER}} .hlme-widget', '--hlme-border-width: {{VALUE}}px;' ) );
		$this->end_controls_section();
	}

	private function register_map_breakout_style_controls(): void {
		$this->start_controls_section( 'map_breakout_style_section', array( 'label' => esc_html__( 'Map breakout', 'kodlo-hotel-location-map-for-elementor' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control(
			'map_breakout_direction',
			array(
				'label'       => esc_html__( 'Breakout direction', 'kodlo-hotel-location-map-for-elementor' ),
				'description' => esc_html__( 'Choose one side or two adjacent sides. The parent Elementor container must allow visible overflow.', 'kodlo-hotel-location-map-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'none',
				'options'     => array(
					'none'         => esc_html__( 'None', 'kodlo-hotel-location-map-for-elementor' ),
					'left'         => esc_html__( 'Left', 'kodlo-hotel-location-map-for-elementor' ),
					'right'        => esc_html__( 'Right', 'kodlo-hotel-location-map-for-elementor' ),
					'top'          => esc_html__( 'Top', 'kodlo-hotel-location-map-for-elementor' ),
					'bottom'       => esc_html__( 'Bottom', 'kodlo-hotel-location-map-for-elementor' ),
					'top-left'     => esc_html__( 'Top left', 'kodlo-hotel-location-map-for-elementor' ),
					'top-right'    => esc_html__( 'Top right', 'kodlo-hotel-location-map-for-elementor' ),
					'bottom-left'  => esc_html__( 'Bottom left', 'kodlo-hotel-location-map-for-elementor' ),
					'bottom-right' => esc_html__( 'Bottom right', 'kodlo-hotel-location-map-for-elementor' ),
				),
				'render_type' => 'template',
			)
		);
		$this->add_responsive_control(
			'map_breakout_amount',
			array(
				'label'      => esc_html__( 'Horizontal breakout amount', 'kodlo-hotel-location-map-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw', 'vh', 'em', 'rem' ),
				'range'      => array(
					'px'  => array( 'min' => 0, 'max' => 800 ),
					'%'   => array( 'min' => 0, 'max' => 100 ),
					'vw'  => array( 'min' => 0, 'max' => 50 ),
					'vh'  => array( 'min' => 0, 'max' => 50 ),
					'em'  => array( 'min' => 0, 'max' => 50 ),
					'rem' => array( 'min' => 0, 'max' => 50 ),
				),
				'default'   => array( 'size' => 0, 'unit' => 'px' ),
				'condition' => array( 'map_breakout_direction' => array( 'left', 'right', 'top-left', 'top-right', 'bottom-left', 'bottom-right' ) ),
				'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-map-breakout-x: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'map_breakout_vertical_amount',
			array(
				'label'      => esc_html__( 'Vertical breakout amount', 'kodlo-hotel-location-map-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw', 'vh', 'em', 'rem' ),
				'range'      => array(
					'px'  => array( 'min' => 0, 'max' => 800 ),
					'%'   => array( 'min' => 0, 'max' => 100 ),
					'vw'  => array( 'min' => 0, 'max' => 50 ),
					'vh'  => array( 'min' => 0, 'max' => 50 ),
					'em'  => array( 'min' => 0, 'max' => 50 ),
					'rem' => array( 'min' => 0, 'max' => 50 ),
				),
				'default'   => array( 'size' => 0, 'unit' => 'px' ),
				'condition' => array( 'map_breakout_direction' => array( 'top', 'bottom', 'top-left', 'top-right', 'bottom-left', 'bottom-right' ) ),
				'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-map-breakout-y: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	private function register_color_style_controls(): void {
		$this->start_controls_section( 'color_style_section', array( 'label' => esc_html__( 'Colors', 'kodlo-hotel-location-map-for-elementor' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$colors = array(
			'outer_background' => array( 'Outer background', '#FFFFFF', '--hlme-outer-bg' ),
			'surface_background' => array( 'Surface background', '#FFFFFF', '--hlme-surface' ),
			'map_placeholder_background' => array( 'Map placeholder background', '#F2F2F1', '--hlme-map-placeholder' ),
			'text_color' => array( 'Text', '#2B2C2D', '--hlme-text' ),
			'secondary_text_color' => array( 'Secondary text', '#565758', '--hlme-secondary' ),
			'muted_text_color' => array( 'Muted text', '#757677', '--hlme-muted' ),
			'location_number_color' => array( 'Location number color', '#757677', '--hlme-location-number-color' ),
			'hairline_color' => array( 'Hairline/border', '#E7E7E7', '--hlme-border' ),
			'accent_color' => array( 'Accent', '#75B7D6', '--hlme-accent' ),
			'dark_accent_color' => array( 'Dark/contrast accent', '#1F6E92', '--hlme-accent-dark' ),
			'accent_tint_color' => array( 'Accent tint', '#EDF6FA', '--hlme-accent-tint' ),
			'active_item_background' => array( 'Active item background', '#EDF6FA', '--hlme-active-bg' ),
			'focus_color' => array( 'Focus color', '#1F6E92', '--hlme-focus' ),
			'privacy_background' => array( 'Privacy placeholder background', '#F2F2F1', '--hlme-privacy-bg' ),
		);
		$privacy_colors = array( 'privacy_background' );
		foreach ( $colors as $id => $definition ) {
			$control_args = array( 'label' => esc_html__( $definition[0], 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => $definition[1], 'selectors' => array( '{{WRAPPER}} .hlme-widget' => $definition[2] . ': {{VALUE}};' ) );
			if ( in_array( $id, $privacy_colors, true ) ) {
				$control_args['condition'] = array( 'privacy_mode' => 'yes' );
			}
			$this->add_control( $id, $control_args );
		}
		$this->add_control( 'marker_text_mode', array( 'label' => esc_html__( 'Marker text color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SELECT, 'default' => 'auto', 'options' => array( 'auto' => esc_html__( 'Auto', 'kodlo-hotel-location-map-for-elementor' ), 'custom' => esc_html__( 'Custom', 'kodlo-hotel-location-map-for-elementor' ) ) ) );
		$this->add_control( 'marker_text_color', array( 'label' => esc_html__( 'Custom marker text', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#000000', 'condition' => array( 'marker_text_mode' => 'custom' ), 'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-marker-text: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	private function register_hotel_marker_style_controls(): void {
		$this->start_controls_section( 'hotel_marker_style_section', array( 'label' => esc_html__( 'Hotel marker', 'kodlo-hotel-location-map-for-elementor' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'hotel_marker_shape', array( 'label' => esc_html__( 'Shape', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SELECT, 'default' => 'circle', 'options' => array( 'circle' => esc_html__( 'Circle', 'kodlo-hotel-location-map-for-elementor' ), 'rounded' => esc_html__( 'Rounded square', 'kodlo-hotel-location-map-for-elementor' ), 'square' => esc_html__( 'Square', 'kodlo-hotel-location-map-for-elementor' ), 'diamond' => esc_html__( 'Diamond', 'kodlo-hotel-location-map-for-elementor' ) ), 'prefix_class' => 'hlme-hotel-marker-shape-' ) );
		$this->add_control( 'hotel_marker_size', array( 'label' => esc_html__( 'Marker size', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 12, 'max' => 80 ) ), 'default' => array( 'size' => 16, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-hotel-marker-size: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'hotel_marker_fill_color', array( 'label' => esc_html__( 'Fill color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#75B7D6', 'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-hotel-marker-fill: {{VALUE}};' ) ) );
		$this->add_control( 'hotel_marker_border_color', array( 'label' => esc_html__( 'Border color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#FFFFFF', 'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-hotel-marker-border: {{VALUE}};' ) ) );
		$this->add_control( 'hotel_marker_border_width', array( 'label' => esc_html__( 'Border width', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 12, 'step' => 0.5 ) ), 'default' => array( 'size' => 2.5, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-hotel-marker-border-width: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => 'hotel_marker_box_shadow', 'selector' => '{{WRAPPER}} .hlme-hotel-marker-dot' ) );
		$this->add_control( 'hotel_marker_label_background', array( 'label' => esc_html__( 'Label background color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => 'rgba(255,255,255,0)', 'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-hotel-marker-label-bg: {{VALUE}};' ) ) );
		$this->add_control( 'hotel_marker_label_color', array( 'label' => esc_html__( 'Label text color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#202122', 'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-hotel-marker-label-color: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	private function register_button_style_controls(): void {
		$this->register_button_style_section(
			'category_buttons_style_section',
			'Category buttons',
			'category_button',
			'{{WRAPPER}} .hlme-filters',
			'{{WRAPPER}} .hlme-filters .hlme-filter-button',
			'filters_typography',
			false
		);
		$this->register_button_style_section(
			'view_buttons_style_section',
			'View buttons',
			'view_button',
			'{{WRAPPER}} .hlme-view-controls',
			'{{WRAPPER}} .hlme-view-controls .hlme-view-button',
			'view_typography',
			true
		);
	}

	private function register_scrollbar_style_controls(): void {
		$this->start_controls_section( 'sidebar_scrollbar_style_section', array( 'label' => esc_html__( 'Sidebar scrollbar', 'kodlo-hotel-location-map-for-elementor' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'sidebar_scrollbar_size', array( 'label' => esc_html__( 'Scrollbar size', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 4, 'max' => 24 ) ), 'default' => array( 'size' => 8, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-scrollbar-size: {{SIZE}}{{UNIT}} !important;' ) ) );
		$this->add_control( 'sidebar_scrollbar_track_color', array( 'label' => esc_html__( 'Track color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#F2F2F1', 'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-scrollbar-track: {{VALUE}} !important;' ) ) );
		$this->add_control( 'sidebar_scrollbar_thumb_color', array( 'label' => esc_html__( 'Thumb color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#B9BBBC', 'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-scrollbar-thumb: {{VALUE}} !important;' ) ) );
		$this->add_control( 'sidebar_scrollbar_thumb_hover_color', array( 'label' => esc_html__( 'Thumb hover color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#757677', 'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-scrollbar-thumb-hover: {{VALUE}} !important;' ) ) );
		$this->add_responsive_control( 'sidebar_scrollbar_radius', array( 'label' => esc_html__( 'Scrollbar radius', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 30 ) ), 'default' => array( 'size' => 8, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-scrollbar-radius: {{SIZE}}{{UNIT}} !important;' ) ) );
		$this->add_responsive_control( 'sidebar_scrollbar_thumb_spacing', array( 'label' => esc_html__( 'Thumb spacing', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 6 ) ), 'default' => array( 'size' => 2, 'unit' => 'px' ), 'selectors' => array( '{{WRAPPER}} .hlme-widget' => '--hlme-scrollbar-thumb-spacing: {{SIZE}}{{UNIT}} !important;' ) ) );
		$this->end_controls_section();
	}

	private function register_button_style_section( string $section_id, string $section_label, string $prefix, string $container_selector, string $button_selector, string $typography_name, bool $has_icon_controls ): void {
		$is_view_button_section = 'view_button' === $prefix;
		$section_args = array( 'label' => esc_html__( $section_label, 'kodlo-hotel-location-map-for-elementor' ), 'tab' => Controls_Manager::TAB_STYLE ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		if ( $is_view_button_section ) {
			$section_args['condition'] = array( 'show_view_controls' => 'yes' );
		}
		$this->start_controls_section( $section_id, $section_args );
		$alignment_control = array(
			'label'     => esc_html__( 'Alignment', 'kodlo-hotel-location-map-for-elementor' ),
			'type'      => Controls_Manager::CHOOSE,
			'options'   => array(
				'flex-start' => array( 'title' => esc_html__( 'Left', 'kodlo-hotel-location-map-for-elementor' ), 'icon' => 'eicon-text-align-left' ),
				'center'     => array( 'title' => esc_html__( 'Center', 'kodlo-hotel-location-map-for-elementor' ), 'icon' => 'eicon-text-align-center' ),
				'flex-end'   => array( 'title' => esc_html__( 'Right', 'kodlo-hotel-location-map-for-elementor' ), 'icon' => 'eicon-text-align-right' ),
			),
			'toggle'    => true,
			'selectors' => array( $container_selector => 'flex-grow: 1; justify-content: {{VALUE}};' ),
		);
		if ( $is_view_button_section ) {
			$alignment_control['condition'] = array( 'view_controls_position' => 'toolbar' );
		}
		$this->add_responsive_control(
			$prefix . '_alignment',
			$alignment_control
		);
		$this->add_responsive_control(
			$prefix . '_spacing',
			array(
				'label'     => esc_html__( 'Button spacing', 'kodlo-hotel-location-map-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors' => array( $container_selector => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => $typography_name, 'label' => esc_html__( 'Typography', 'kodlo-hotel-location-map-for-elementor' ), 'selector' => $button_selector ) );
		$this->add_responsive_control( $prefix . '_padding', array( 'label' => esc_html__( 'Padding', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em' ), 'selectors' => array( $button_selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( $prefix . '_minimum_height', array( 'label' => esc_html__( 'Minimum height', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 0, 'max' => 100 ) ), 'selectors' => array( $button_selector => 'min-height: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_group_control( Group_Control_Border::get_type(), array( 'name' => $prefix . '_border', 'selector' => $button_selector ) );
		$this->add_responsive_control( $prefix . '_border_radius', array( 'label' => esc_html__( 'Border radius', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'selectors' => array( $button_selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => $prefix . '_box_shadow', 'selector' => $button_selector ) );

		if ( $has_icon_controls ) {
			$icon_condition = array( 'view_controls_position' => 'map_top_right' );
			$this->add_responsive_control( 'view_icon_button_size', array( 'label' => esc_html__( 'Icon button size', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 28, 'max' => 96 ) ), 'condition' => $icon_condition, 'selectors' => array( '{{WRAPPER}} .hlme-view-controls--overlay .hlme-view-button--icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; min-height: {{SIZE}}{{UNIT}};' ) ) );
			$this->add_responsive_control( 'view_button_icon_size', array( 'label' => esc_html__( 'Icon size', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 10, 'max' => 60 ) ), 'condition' => $icon_condition, 'selectors' => array( '{{WRAPPER}} .hlme-view-button-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ) ) );
		}

		$this->start_controls_tabs( $prefix . '_state_tabs' );
		$this->start_controls_tab( $prefix . '_normal_tab', array( 'label' => esc_html__( 'Normal', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$this->add_control( $prefix . '_text_color', array( 'label' => esc_html__( 'Text color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $button_selector => 'color: {{VALUE}};' ) ) );
		$this->add_control( $prefix . '_background_color', array( 'label' => esc_html__( 'Background color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $button_selector => 'background-color: {{VALUE}};' ) ) );
		$this->end_controls_tab();

		$this->start_controls_tab( $prefix . '_hover_tab', array( 'label' => esc_html__( 'Hover', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$this->add_control( $prefix . '_hover_text_color', array( 'label' => esc_html__( 'Text color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $button_selector . ':hover, ' . $button_selector . ':focus-visible' => 'color: {{VALUE}};' ) ) );
		$this->add_control( $prefix . '_hover_background_color', array( 'label' => esc_html__( 'Background color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $button_selector . ':hover, ' . $button_selector . ':focus-visible' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( $prefix . '_hover_border_color', array( 'label' => esc_html__( 'Border color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $button_selector . ':hover, ' . $button_selector . ':focus-visible' => 'border-color: {{VALUE}};' ) ) );
		$this->end_controls_tab();

		$this->start_controls_tab( $prefix . '_active_tab', array( 'label' => esc_html__( 'Active', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$this->add_control( $prefix . '_active_text_color', array( 'label' => esc_html__( 'Text color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $button_selector . '[aria-pressed="true"]' => 'color: {{VALUE}};' ) ) );
		$this->add_control( $prefix . '_active_background_color', array( 'label' => esc_html__( 'Background color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $button_selector . '[aria-pressed="true"]' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( $prefix . '_active_border_color', array( 'label' => esc_html__( 'Border color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $button_selector . '[aria-pressed="true"]' => 'border-color: {{VALUE}};' ) ) );
		$text_decoration_condition = $is_view_button_section ? array( 'view_controls_position' => 'toolbar' ) : array( 'category_button_active_underline' => 'show' );
		$this->add_control( $prefix . '_active_text_decoration', array( 'label' => esc_html__( 'Text decoration', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SELECT, 'default' => 'category_button' === $prefix ? 'none' : 'underline', 'options' => array( 'none' => esc_html__( 'None', 'kodlo-hotel-location-map-for-elementor' ), 'underline' => esc_html__( 'Underline', 'kodlo-hotel-location-map-for-elementor' ) ), 'condition' => $text_decoration_condition, 'selectors' => array( $button_selector . '[aria-pressed="true"]' => 'text-decoration: {{VALUE}};' ) ) );
		if ( 'category_button' === $prefix ) {
			$this->add_control(
				'category_button_active_underline',
				array(
					'label'                => esc_html__( 'Active underline', 'kodlo-hotel-location-map-for-elementor' ),
					'type'                 => Controls_Manager::SELECT,
					'default'              => 'show',
					'options'              => array( 'show' => esc_html__( 'Show', 'kodlo-hotel-location-map-for-elementor' ), 'hide' => esc_html__( 'Hide', 'kodlo-hotel-location-map-for-elementor' ) ),
					'prefix_class'         => 'hlme-category-underline-',
				)
			);
		}
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function register_popup_style_controls(): void {
		$this->start_controls_section( 'popup_style_section', array( 'label' => esc_html__( 'Map popup', 'kodlo-hotel-location-map-for-elementor' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'popup_background_color', array( 'label' => esc_html__( 'Background color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#FFFFFF', 'selectors' => array( '{{WRAPPER}} .hlme-map .leaflet-popup-content-wrapper, {{WRAPPER}} .hlme-map .leaflet-popup-tip' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control( 'popup_text_color', array( 'label' => esc_html__( 'Text color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'default' => '#2B2C2D', 'selectors' => array( '{{WRAPPER}} .hlme-map .leaflet-popup-content-wrapper' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'popup_title_color', array( 'label' => esc_html__( 'Title color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .hlme-popup-title' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'popup_meta_color', array( 'label' => esc_html__( 'Meta color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .hlme-popup-meta' => 'color: {{VALUE}};' ) ) );
		$route_link_condition = array( 'show_route_links' => 'yes' );
		$this->add_control( 'popup_link_color', array( 'label' => esc_html__( 'Link color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'condition' => $route_link_condition, 'selectors' => array( '{{WRAPPER}} .hlme-popup-route' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'popup_link_hover_color', array( 'label' => esc_html__( 'Link hover color', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::COLOR, 'condition' => $route_link_condition, 'selectors' => array( '{{WRAPPER}} .hlme-popup-route:hover, {{WRAPPER}} .hlme-popup-route:focus-visible' => 'color: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'popup_padding', array( 'label' => esc_html__( 'Content padding', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em' ), 'selectors' => array( '{{WRAPPER}} .hlme-map .leaflet-popup-content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_responsive_control( 'popup_minimum_width', array( 'label' => esc_html__( 'Minimum width', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => 100, 'max' => 420 ) ), 'selectors' => array( '{{WRAPPER}} .hlme-map .leaflet-popup-content' => 'min-width: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_group_control( Group_Control_Border::get_type(), array( 'name' => 'popup_border', 'selector' => '{{WRAPPER}} .hlme-map .leaflet-popup-content-wrapper' ) );
		$this->add_responsive_control( 'popup_border_radius', array( 'label' => esc_html__( 'Border radius', 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', '%' ), 'default' => array( 'top' => 2, 'right' => 2, 'bottom' => 2, 'left' => 2, 'unit' => 'px', 'isLinked' => true ), 'selectors' => array( '{{WRAPPER}} .hlme-map .leaflet-popup-content-wrapper' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_group_control( Group_Control_Box_Shadow::get_type(), array( 'name' => 'popup_box_shadow', 'selector' => '{{WRAPPER}} .hlme-map .leaflet-popup-content-wrapper' ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'popup_title_typography', 'label' => esc_html__( 'Title typography', 'kodlo-hotel-location-map-for-elementor' ), 'selector' => '{{WRAPPER}} .hlme-popup-title' ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'popup_meta_typography', 'label' => esc_html__( 'Meta typography', 'kodlo-hotel-location-map-for-elementor' ), 'selector' => '{{WRAPPER}} .hlme-popup-meta' ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'popup_link_typography', 'label' => esc_html__( 'Link typography', 'kodlo-hotel-location-map-for-elementor' ), 'selector' => '{{WRAPPER}} .hlme-popup-route', 'condition' => $route_link_condition ) );
		$this->end_controls_section();
	}

	private function register_typography_style_controls(): void {
		$this->start_controls_section( 'typography_style_section', array( 'label' => esc_html__( 'Typography', 'kodlo-hotel-location-map-for-elementor' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$groups = array(
			'hotel_heading_typography'   => array( 'Hotel heading', '.hlme-title', array( 'show_hotel_header' => 'yes' ) ),
			'address_typography'         => array( 'Address', '.hlme-address', array( 'show_address' => 'yes' ) ),
			'poi_title_typography'       => array( 'POI title', '.hlme-location-title', array() ),
			'poi_meta_typography'        => array( 'POI meta', '.hlme-location-meta', array() ),
			'poi_description_typography' => array( 'POI description', '.hlme-location-description', array( 'show_descriptions' => 'yes' ) ),
		);
		foreach ( $groups as $id => $definition ) {
			$control_args = array( 'name' => $id, 'label' => esc_html__( $definition[0], 'kodlo-hotel-location-map-for-elementor' ), 'selector' => '{{WRAPPER}} ' . $definition[1] );
			if ( array() !== $definition[2] ) {
				$control_args['condition'] = $definition[2];
			}
			$this->add_group_control( Group_Control_Typography::get_type(), $control_args );
		}
		$this->end_controls_section();
	}

	/** @return array<string, mixed> */
	private function view_zoom_conditions( string $view ): array {
		return array(
			'relation' => 'or',
			'terms'    => array(
				array( 'name' => 'show_view_controls', 'operator' => '===', 'value' => 'yes' ),
				array( 'name' => 'default_view', 'operator' => '===', 'value' => $view ),
			),
		);
	}

	/** @return array<string, mixed> */
	private function hotel_information_conditions(): array {
		return array(
			'relation' => 'or',
			'terms'    => array(
				array( 'name' => 'show_hotel_header', 'operator' => '===', 'value' => 'yes' ),
				array( 'name' => 'show_address', 'operator' => '===', 'value' => 'yes' ),
			),
		);
	}

	/** @return array<string, mixed> */
	private function switcher( string $label, string $default ): array {
		return array( 'label' => esc_html__( $label, 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => $default ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
	}

	/** @return array<string, mixed> */
	private function slider( string $label, int $min, int $max, int $default, string $selector, string $css ): array {
		return array( 'label' => esc_html__( $label, 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SLIDER, 'range' => array( 'px' => array( 'min' => $min, 'max' => $max ) ), 'default' => array( 'size' => $default, 'unit' => 'px' ), 'selectors' => array( $selector => str_replace( '{{VALUE}}', '{{SIZE}}', $css ) ) ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
	}

	/** @return array<string, mixed> */
	private function responsive_slider( string $label, int $min, int $max, int $default, string $selector, string $css ): array {
		return array( 'label' => esc_html__( $label, 'kodlo-hotel-location-map-for-elementor' ), 'type' => Controls_Manager::SLIDER, 'size_units' => array( 'px', 'vh' ), 'range' => array( 'px' => array( 'min' => $min, 'max' => $max ), 'vh' => array( 'min' => 20, 'max' => 100 ) ), 'default' => array( 'size' => $default, 'unit' => 'px' ), 'selectors' => array( $selector => $css ) ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
	}

	protected function render(): void {
		$settings   = $this->get_settings_for_display();
		$categories = $this->get_enabled_categories( $settings );
		$hotel      = array(
			'name'    => sanitize_text_field( (string) $settings['hotel_full_name'] ),
			'short'   => sanitize_text_field( (string) $settings['hotel_short_name'] ),
			'label'   => sanitize_text_field( (string) $settings['hotel_marker_label'] ),
			'address' => sanitize_text_field( (string) $settings['hotel_address'] ),
			'lat'     => $this->coordinate( $settings['hotel_latitude'], -90, 90, (float) Default_Data::HOTEL_LATITUDE ),
			'lng'     => $this->coordinate( $settings['hotel_longitude'], -180, 180, (float) Default_Data::HOTEL_LONGITUDE ),
		);
		$locations  = $this->prepare_locations( is_array( $settings['locations'] ) ? $settings['locations'] : array(), $categories, $hotel, $settings );
		$widget_id  = 'hlme-' . sanitize_html_class( $this->get_id() );
		$list_id    = $widget_id . '-locations';
		$map_id     = $widget_id . '-map';
		$heading_tag = in_array( $settings['heading_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div' ), true ) ? $settings['heading_tag'] : 'h2';
		$requested_default_category = sanitize_key( (string) ( $settings['default_category'] ?? 'all' ) );
		$default_category = isset( $categories[ $requested_default_category ] ) ? $requested_default_category : 'all';
		$config = $this->build_client_config( $settings, $hotel, $locations, $default_category );
		$privacy_url = $this->url_value( $settings['privacy_policy_url'] ?? array() );
		$report_url  = $this->url_value( $settings['report_map_issue_url'] ?? array() );
		$view_controls_position = 'map_top_right' === ( $settings['view_controls_position'] ?? '' ) ? 'map_top_right' : 'toolbar';
		$map_breakout_direction = in_array( $settings['map_breakout_direction'] ?? '', array( 'left', 'right', 'top', 'bottom', 'top-left', 'top-right', 'bottom-left', 'bottom-right' ), true ) ? (string) $settings['map_breakout_direction'] : 'none';
		$widget_classes = 'hlme-widget hlme-mobile-' . ( 'side_by_side' === $settings['mobile_layout'] ? 'side' : 'stack' ) . ' hlme-map-breakout-' . $map_breakout_direction;
		$show_hotel_title = 'yes' === ( $settings['show_hotel_header'] ?? 'no' ) && '' !== $hotel['name'];
		$show_hotel_address = 'yes' === ( $settings['show_address'] ?? 'no' ) && '' !== $hotel['address'];
		?>
		<section id="<?php echo esc_attr( $widget_id ); ?>" class="<?php echo esc_attr( $widget_classes ); ?>" data-hlme-config="<?php echo esc_attr( (string) wp_json_encode( $config ) ); ?>">
			<?php if ( $show_hotel_title || $show_hotel_address ) : ?>
				<header class="hlme-header">
					<?php if ( $show_hotel_title ) : ?><<?php echo tag_escape( $heading_tag ); ?> class="hlme-title"><?php echo esc_html( $hotel['name'] ); ?></<?php echo tag_escape( $heading_tag ); ?>><?php endif; ?>
					<?php if ( $show_hotel_address ) : ?><p class="hlme-address"><?php echo esc_html( $hotel['address'] ); ?></p><?php endif; ?>
				</header>
			<?php endif; ?>

			<div class="hlme-toolbar hlme-enhancement" hidden>
				<div class="hlme-filters" role="group" aria-label="<?php echo esc_attr( (string) $settings['filter_group_label'] ); ?>">
					<button type="button" class="hlme-filter-button" data-category="all" aria-pressed="<?php echo 'all' === $default_category ? 'true' : 'false'; ?>"><?php echo esc_html( (string) $settings['all_filter_label'] ); ?></button>
					<?php foreach ( $categories as $category_id => $category_label ) : ?>
						<button type="button" class="hlme-filter-button" data-category="<?php echo esc_attr( $category_id ); ?>" aria-pressed="<?php echo $category_id === $default_category ? 'true' : 'false'; ?>"><?php echo esc_html( $category_label ); ?></button>
					<?php endforeach; ?>
				</div>
				<?php if ( 'yes' === $settings['show_view_controls'] && 'toolbar' === $view_controls_position ) : ?>
					<?php $this->render_view_controls( $settings, false ); ?>
				<?php endif; ?>
			</div>

			<div class="hlme-content">
				<div class="hlme-map-shell" role="region" aria-label="<?php echo esc_attr( (string) $settings['map_accessible_label'] ); ?>">
					<a class="hlme-skip-link" href="#<?php echo esc_attr( $list_id ); ?>"><?php echo esc_html( (string) $settings['skip_map_label'] ); ?></a>
					<div id="<?php echo esc_attr( $map_id ); ?>" class="hlme-map" aria-hidden="true"></div>
					<?php if ( 'yes' === $settings['show_view_controls'] && 'map_top_right' === $view_controls_position ) : ?>
						<?php $this->render_view_controls( $settings, true ); ?>
					<?php endif; ?>
					<div class="hlme-map-loading" role="status"><?php echo esc_html( (string) $settings['map_loading_text'] ); ?></div>
					<?php if ( 'yes' === $settings['privacy_mode'] ) : ?>
						<div class="hlme-privacy-gate">
							<strong class="hlme-privacy-title"><?php echo esc_html( (string) $settings['privacy_title'] ); ?></strong>
							<p><?php echo esc_html( (string) $settings['privacy_description'] ); ?></p>
							<div class="hlme-privacy-actions">
								<button type="button" class="hlme-load-map-button"><?php echo esc_html( (string) $settings['load_map_button'] ); ?></button>
								<?php if ( $privacy_url ) : ?><a href="<?php echo esc_url( $privacy_url ); ?>"><?php echo esc_html( (string) $settings['privacy_policy_link_label'] ); ?></a><?php endif; ?>
							</div>
						</div>
					<?php endif; ?>
					<p class="hlme-map-error" role="status" hidden><?php echo esc_html( (string) $settings['map_unavailable_text'] ); ?></p>
					<?php if ( $report_url ) : ?><a class="hlme-report-link" href="<?php echo esc_url( $report_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( (string) $settings['report_map_issue_label'] ); ?></a><?php endif; ?>
				</div>

				<div class="hlme-list-panel">
					<p class="hlme-live-region hlme-visually-hidden" aria-live="polite" aria-atomic="true"></p>
					<ol id="<?php echo esc_attr( $list_id ); ?>" class="hlme-location-list">
						<?php foreach ( $locations as $location ) : ?>
							<li class="hlme-location-row" data-location-index="<?php echo esc_attr( (string) $location['index'] ); ?>" data-category="<?php echo esc_attr( $location['category'] ); ?>">
								<button type="button" class="hlme-location-select" aria-label="<?php echo esc_attr( $location['accessible_label'] ); ?>" aria-pressed="false">
									<span class="hlme-location-number" aria-hidden="true"><?php echo esc_html( (string) $location['index'] ); ?></span>
									<span class="hlme-location-copy">
										<strong class="hlme-location-title"><?php echo esc_html( $location['name'] ); ?></strong>
										<span class="hlme-location-category"><?php echo esc_html( $categories[ $location['category'] ] ); ?></span>
										<span class="hlme-location-meta"><?php echo esc_html( $location['primary'] ); ?><?php if ( '' !== $location['secondary'] ) : ?> <span aria-hidden="true">·</span> <?php echo esc_html( $location['secondary'] ); ?><?php endif; ?></span>
										<?php if ( 'yes' === $settings['show_descriptions'] && '' !== $location['description'] ) : ?><span class="hlme-location-description"><?php echo esc_html( $location['description'] ); ?></span><?php endif; ?>
									</span>
								</button>
							</li>
						<?php endforeach; ?>
					</ol>
					<?php if ( 'yes' === $settings['show_note'] ) : ?><p class="hlme-note"><?php echo esc_html( str_replace( '{hotel}', $hotel['short'], (string) $settings['distance_note'] ) ); ?></p><?php endif; ?>
					<noscript><p class="hlme-noscript"><?php echo esc_html( (string) $settings['javascript_unavailable'] ); ?></p></noscript>
				</div>
			</div>
		</section>
		<?php
	}

	private function render_view_controls( array $settings, bool $icon_mode ): void {
		$center_label = sanitize_text_field( (string) ( $settings['center_view_label'] ?? __( 'Center', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$whole_city_label = sanitize_text_field( (string) ( $settings['whole_city_view_label'] ?? __( 'Whole city', 'kodlo-hotel-location-map-for-elementor' ) ) );
		$classes = 'hlme-view-controls';
		if ( $icon_mode ) {
			$classes .= ' hlme-view-controls--overlay hlme-enhancement';
		}
		?>
		<div class="<?php echo esc_attr( $classes ); ?>" role="group" aria-label="<?php echo esc_attr( (string) ( $settings['view_group_label'] ?? __( 'Map view', 'kodlo-hotel-location-map-for-elementor' ) ) ); ?>"<?php echo $icon_mode ? ' hidden' : ''; ?>>
			<?php foreach ( array( 'center' => $center_label, 'whole_city' => $whole_city_label ) as $view => $label ) : ?>
				<button type="button" class="hlme-view-button<?php echo $icon_mode ? ' hlme-view-button--icon' : ''; ?>" data-view="<?php echo esc_attr( $view ); ?>" aria-pressed="<?php echo $view === ( $settings['default_view'] ?? 'center' ) ? 'true' : 'false'; ?>"<?php if ( $icon_mode ) : ?> aria-label="<?php echo esc_attr( $label ); ?>" data-tooltip="<?php echo esc_attr( $label ); ?>"<?php endif; ?>>
					<?php if ( $icon_mode ) : ?>
						<span class="hlme-view-button-icon" aria-hidden="true"><?php echo $this->view_icon( $view ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG generated below. ?></span>
						<span class="hlme-visually-hidden"><?php echo esc_html( $label ); ?></span>
					<?php else : ?>
						<?php echo esc_html( $label ); ?>
					<?php endif; ?>
				</button>
			<?php endforeach; ?>
		</div>
		<?php
	}

	private function view_icon( string $view ): string {
		if ( 'center' === $view ) {
			return '<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v3M12 19v3M2 12h3M19 12h3"></path></svg>';
		}

		return '<svg viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5"></path></svg>';
	}

	/** @return array<string, string> */
	private function get_enabled_categories( array $settings ): array {
		$stored_settings = $this->get_data( 'settings' );
		$stored_settings = is_array( $stored_settings ) ? $stored_settings : array();
		$has_new_repeater = array_key_exists( 'categories', $stored_settings );
		$has_legacy_categories = $this->has_legacy_category_settings( $stored_settings );

		if ( ! $has_new_repeater && $has_legacy_categories ) {
			return $this->get_legacy_categories( $stored_settings );
		}

		$categories = array();
		$raw_categories = isset( $settings['categories'] ) && is_array( $settings['categories'] ) ? $settings['categories'] : array();
		foreach ( $raw_categories as $position => $raw_category ) {
			if ( ! is_array( $raw_category ) ) {
				continue;
			}
			$label = sanitize_text_field( (string) ( $raw_category['category_label'] ?? '' ) );
			$id = sanitize_key( (string) ( $raw_category['category_id'] ?? '' ) );
			if ( '' === $label ) {
				continue;
			}
			if ( '' === $id || 'all' === $id ) {
				$id = 'category_' . ( (int) $position + 1 );
			}
			if ( isset( $categories[ $id ] ) ) {
				continue;
			}
			$categories[ $id ] = $label;
		}

		if ( array() === $categories ) {
			$categories['category_1'] = 'Orte';
		}

		return $categories;
	}

	private function has_legacy_category_settings( array $settings ): bool {
		for ( $index = 1; $index <= 6; $index++ ) {
			if ( array_key_exists( 'category_' . $index . '_enabled', $settings ) || array_key_exists( 'category_' . $index . '_label', $settings ) ) {
				return true;
			}
		}

		return false;
	}

	/** @return array<string, string> */
	private function get_legacy_categories( array $stored_settings ): array {
		$default_labels = array(
			1 => 'Altstadt & Kultur',
			2 => 'Essen & Ausgehen',
			3 => 'Natur & Freizeit',
			4 => 'Anreise & Messe',
			5 => 'Kategorie 5',
			6 => 'Kategorie 6',
		);
		$legacy_default_translations = array(
			'Old Town & Culture' => 'Altstadt & Kultur',
			'Food & Nightlife'    => 'Essen & Ausgehen',
			'Nature & Leisure'    => 'Natur & Freizeit',
			'Arrival & Trade Fair' => 'Anreise & Messe',
			'Category 5'          => 'Kategorie 5',
			'Category 6'          => 'Kategorie 6',
		);
		$categories = array();
		for ( $index = 1; $index <= 6; $index++ ) {
			$id = 'category_' . $index;
			$enabled = array_key_exists( $id . '_enabled', $stored_settings )
				? (string) $stored_settings[ $id . '_enabled' ]
				: ( $index <= 4 ? 'yes' : '' );
			if ( 'yes' !== $enabled ) {
				continue;
			}
			$label = array_key_exists( $id . '_label', $stored_settings )
				? sanitize_text_field( (string) $stored_settings[ $id . '_label' ] )
				: $default_labels[ $index ];
			$label = $legacy_default_translations[ $label ] ?? $label;
			if ( '' !== $label ) {
				$categories[ $id ] = $label;
			}
		}

		return array() === $categories ? array( 'category_1' => 'Orte' ) : $categories;
	}

	/** @return array<int, array<string, mixed>> */
	private function prepare_locations( array $raw_locations, array $categories, array $hotel, array $settings ): array {
		$locations = array();
		$fallback_category = (string) array_key_first( $categories );
		foreach ( $raw_locations as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$latitude  = $this->coordinate( $raw['location_latitude'] ?? null, -90, 90, null );
			$longitude = $this->coordinate( $raw['location_longitude'] ?? null, -180, 180, null );
			$name      = sanitize_text_field( (string) ( $raw['location_name'] ?? '' ) );
			if ( null === $latitude || null === $longitude || '' === $name ) {
				continue;
			}
			$category = isset( $categories[ $raw['location_category'] ?? '' ] ) ? (string) $raw['location_category'] : $fallback_category;
			$index = count( $locations ) + 1;
			$primary = sanitize_text_field( (string) ( $raw['location_primary_distance'] ?? '' ) );
			$secondary = sanitize_text_field( (string) ( $raw['location_secondary_distance'] ?? '' ) );
			$accessible_label = sanitize_text_field( (string) ( $raw['location_accessible_label'] ?? '' ) );
			if ( '' === $accessible_label ) {
				$accessible_label = trim( $name . '. ' . $primary . '. ' . $categories[ $category ] );
			}
			$route_url = '';
			if ( 'yes' === ( $settings['show_route_links'] ?? '' ) && 'yes' === ( $raw['location_show_route'] ?? '' ) ) {
				$route_url = $this->build_route_url( $settings, $raw, $hotel, $latitude, $longitude );
			}
			$locations[] = array(
				'index'            => $index,
				'name'             => $name,
				'category'         => $category,
				'lat'              => $latitude,
				'lng'              => $longitude,
				'description'      => sanitize_textarea_field( (string) ( $raw['location_description'] ?? '' ) ),
				'primary'          => $primary,
				'secondary'        => $secondary,
				'travel_mode'      => 'transit' === ( $raw['location_travel_mode'] ?? '' ) ? 'transit' : 'walking',
				'near'             => 'yes' === ( $raw['location_near'] ?? '' ),
				'route_url'        => $route_url,
				'accessible_label' => $accessible_label,
			);
		}

		return $locations;
	}

	private function build_route_url( array $settings, array $raw, array $hotel, float $poi_lat, float $poi_lng ): string {
		$custom = $this->url_value( $raw['location_custom_route_url'] ?? array() );
		if ( $custom ) {
			return $custom;
		}
		$provider = (string) ( $settings['route_provider'] ?? 'google' );
		$travel_mode = 'transit' === ( $raw['location_travel_mode'] ?? '' ) ? 'transit' : 'walking';
		if ( 'google' === $provider ) {
			return add_query_arg( array( 'api' => '1', 'origin' => $hotel['lat'] . ',' . $hotel['lng'], 'destination' => $poi_lat . ',' . $poi_lng, 'travelmode' => $travel_mode ), 'https://www.google.com/maps/dir/' );
		}
		if ( 'openstreetmap' === $provider ) {
			return add_query_arg( array( 'engine' => 'fossgis_osrm_foot', 'route' => $hotel['lat'] . ',' . $hotel['lng'] . ';' . $poi_lat . ',' . $poi_lng ), 'https://www.openstreetmap.org/directions' );
		}
		if ( 'custom' === $provider ) {
			$template = (string) ( $settings['custom_route_template'] ?? '' );
			$url = strtr( $template, array( '{hotel_lat}' => (string) $hotel['lat'], '{hotel_lng}' => (string) $hotel['lng'], '{poi_lat}' => (string) $poi_lat, '{poi_lng}' => (string) $poi_lng, '{travel_mode}' => $travel_mode ) );
			return esc_url_raw( $url );
		}

		return '';
	}

	/** @return array<string, mixed> */
	private function build_client_config( array $settings, array $hotel, array $locations, string $default_category ): array {
		$tile_provider = $this->get_tile_provider_configuration( $settings );

		return array(
			'hotel'             => $hotel,
			'locations'         => $locations,
			'defaultCategory'   => $default_category,
			'defaultView'       => 'whole_city' === $settings['default_view'] ? 'whole_city' : 'center',
			'scrollWheelZoom'   => in_array( $settings['scroll_wheel_zoom'], array( 'disabled', 'after_interaction', 'always' ), true ) ? $settings['scroll_wheel_zoom'] : 'after_interaction',
			'dragging'          => 'yes' === $settings['map_dragging'],
			'keyboard'          => 'yes' === $settings['keyboard_navigation'],
			'zoomControl'       => 'yes' === $settings['zoom_control'],
			'padding'           => max( 0, min( 200, (int) $settings['fit_bounds_padding'] ) ),
			'centerMaxZoom'     => max( 1, min( 22, (int) $settings['center_max_zoom'] ) ),
			'wholeCityMaxZoom'  => max( 1, min( 22, (int) $settings['whole_city_max_zoom'] ) ),
			'reducedMotion'     => 'yes' === $settings['reduced_motion'],
			'lazy'              => 'yes' === $settings['lazy_initialization'],
			'privacy'           => 'yes' === $settings['privacy_mode'],
			'rememberSession'   => 'yes' === $settings['remember_session'],
			'tileUrl'           => $tile_provider['url'],
			'tileSubdomains'    => $tile_provider['subdomains'],
			'attribution'       => $tile_provider['attribution'],
			'minZoom'           => max( 0, min( 22, (int) $settings['min_zoom'] ) ),
			'maxZoom'           => max( 1, min( 22, (int) $settings['max_zoom'] ) ),
			'accentColor'       => sanitize_hex_color( (string) ( $settings['accent_color'] ?? '' ) ) ?: '#75B7D6',
			'markerTextMode'    => 'custom' === $settings['marker_text_mode'] ? 'custom' : 'auto',
			'markerTextColor'   => sanitize_hex_color( (string) ( $settings['marker_text_color'] ?? '' ) ) ?: '#000000',
			'hotelMarkerSize'   => max( 12, min( 80, (float) ( $settings['hotel_marker_size']['size'] ?? 16 ) ) ),
			'resultsText'       => sanitize_text_field( (string) $settings['results_updated_text'] ),
			'routeLabel'        => sanitize_text_field( (string) $settings['open_route_label'] ),
			'mapUnavailable'    => sanitize_text_field( (string) $settings['map_unavailable_text'] ),
		);
	}

	/** @return array{url: string, subdomains: string, attribution: string} */
	private function get_tile_provider_configuration( array $settings ): array {
		$provider = in_array( $settings['tile_provider'] ?? '', array( 'carto_light', 'openstreetmap', 'custom' ), true )
			? (string) $settings['tile_provider']
			: 'carto_light';

		if ( 'openstreetmap' === $provider ) {
			return array(
				'url'         => self::OSM_TILE_URL,
				'subdomains'  => 'abc',
				'attribution' => self::OSM_ATTRIBUTION,
			);
		}

		if ( 'custom' === $provider ) {
			return array(
				'url'         => $this->with_carto_api_key( $this->sanitize_tile_url( (string) ( $settings['tile_url'] ?? '' ) ) ),
				'subdomains'  => 'abc',
				'attribution' => $this->sanitize_attribution( (string) ( $settings['tile_attribution'] ?? '' ) ),
			);
		}

		return array(
			'url'         => $this->with_carto_api_key( self::CARTO_TILE_URL ),
			'subdomains'  => 'abcd',
			'attribution' => self::CARTO_ATTRIBUTION,
		);
	}

	private function with_carto_api_key( string $url ): string {
		$api_key = Integrations::get_carto_api_key();
		if ( '' === $api_key || '' === $url ) {
			return $url;
		}

		$host = strtolower( (string) wp_parse_url( str_replace( '{s}', 'a', $url ), PHP_URL_HOST ) );
		if ( 'basemaps.cartocdn.com' !== $host && ! str_ends_with( $host, '.basemaps.cartocdn.com' ) ) {
			return $url;
		}

		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query_args );
		if ( isset( $query_args['key'] ) && '' !== $query_args['key'] ) {
			return $url;
		}

		return $url . ( str_contains( $url, '?' ) ? '&' : '?' ) . 'key=' . rawurlencode( $api_key );
	}

	private function sanitize_attribution( string $attribution ): string {
		return wp_kses(
			$attribution,
			array(
				'a' => array(
					'href'   => true,
					'target' => true,
					'rel'    => true,
				),
			)
		);
	}

	private function coordinate( mixed $value, float $min, float $max, ?float $fallback ): ?float {
		if ( ! is_numeric( $value ) ) {
			return $fallback;
		}
		$number = (float) $value;
		return $number >= $min && $number <= $max ? $number : $fallback;
	}

	private function url_value( mixed $control_value ): string {
		if ( is_array( $control_value ) ) {
			return esc_url_raw( (string) ( $control_value['url'] ?? '' ) );
		}

		return esc_url_raw( (string) $control_value );
	}

	private function sanitize_tile_url( string $url ): string {
		$placeholders = array(
			'{z}' => 'KODLO_HLME_Z_PLACEHOLDER',
			'{x}' => 'KODLO_HLME_X_PLACEHOLDER',
			'{y}' => 'KODLO_HLME_Y_PLACEHOLDER',
			'{s}' => 'KODLO_HLME_S_PLACEHOLDER',
			'{r}' => 'KODLO_HLME_R_PLACEHOLDER',
		);
		$protected_url = strtr( trim( wp_strip_all_tags( $url ) ), $placeholders );
		$sanitized_url = esc_url_raw( $protected_url, array( 'http', 'https' ) );

		return strtr( $sanitized_url, array_flip( $placeholders ) );
	}
}
