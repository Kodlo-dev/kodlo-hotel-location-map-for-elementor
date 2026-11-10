<?php
/**
 * Owns bootstrapping and Elementor integration for Kodlo Hotel Location Map for Elementor.
 *
 * @package KodloHotelLocationMapForElementor
 */

namespace Kodlo\HotelLocationMap;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {
	private static ?Plugin $instance = null;

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( $this, 'initialize_elementor' ), 20 );
	}

	public function load_textdomain(): void {
		load_plugin_textdomain(
			'kodlo-hotel-location-map-for-elementor',
			false,
			dirname( plugin_basename( KODLO_HLME_FILE ) ) . '/languages'
		);
	}

	public function initialize_elementor(): void {
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action( 'admin_notices', array( $this, 'render_missing_elementor_notice' ) );
			return;
		}

		require_once KODLO_HLME_PATH . 'includes/class-assets.php';
		require_once KODLO_HLME_PATH . 'includes/class-default-data.php';
		require_once KODLO_HLME_PATH . 'includes/class-integrations.php';

		Assets::register_hooks();
		Integrations::register_hooks();
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_widget_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
		add_action( 'elementor/controls/register', array( $this, 'register_controls' ) );
	}

	public function register_controls( \Elementor\Controls_Manager $controls_manager ): void {
		require_once KODLO_HLME_PATH . 'includes/class-settings-transfer-control.php';
		$controls_manager->register( new Settings_Transfer_Control() );
	}

	public function register_widget_category( \Elementor\Elements_Manager $elements_manager ): void {
		$elements_manager->add_category(
			'kodlo-hotel-tools',
			array(
				'title' => esc_html__( 'Kodlo', 'kodlo-hotel-location-map-for-elementor' ),
				'icon'  => 'eicon-map-pin',
			)
		);
	}

	public function register_widget( \Elementor\Widgets_Manager $widgets_manager ): void {
		require_once KODLO_HLME_PATH . 'widgets/class-hotel-location-map-widget.php';
		$widgets_manager->register( new \Kodlo\HotelLocationMap\Widgets\Hotel_Location_Map_Widget() );
	}

	public function render_missing_elementor_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		?>
		<div class="notice notice-warning"><p>
			<?php echo esc_html__( 'Kodlo Hotel Location Map for Elementor requires the free Elementor plugin to be installed and active.', 'kodlo-hotel-location-map-for-elementor' ); ?>
		</p></div>
		<?php
	}
}
