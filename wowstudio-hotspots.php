<?php
/**
 * Plugin Name:       WOWStudio Image Hotspots
 * Plugin URI:        https://shariful.wowstudio.dev/
 * Description:       Image hotspots and product tours as Elementor V4 atomic elements. Drag pins on the canvas, style every part with the atomic Style tab, and fill cards with any atomic element.
 * Version:           1.0.2
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Shariful Islam Shaikat
 * Author URI:        https://shariful.wowstudio.dev/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wowstudio-hotspots
 * Elementor tested up to: 4.4.3
 *
 * @package WOWStudio\Hotspots
 */

namespace WOWStudio\Hotspots;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const VERSION = '1.0.2';
const MIN_ELEMENTOR = '4.0.0';

define( 'WOWSTUDIO_HOTSPOTS_FILE', __FILE__ );
define( 'WOWSTUDIO_HOTSPOTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'WOWSTUDIO_HOTSPOTS_URL', plugin_dir_url( __FILE__ ) );

/**
 * Atomic elements need Elementor 4 with the atomic editor (V4) available.
 */
function can_load(): bool {
	if ( ! defined( 'ELEMENTOR_VERSION' ) || version_compare( ELEMENTOR_VERSION, MIN_ELEMENTOR, '<' ) ) {
		return false;
	}

	if ( ! class_exists( '\Elementor\Modules\AtomicWidgets\Elements\Base\Atomic_Element_Base' ) ) {
		return false;
	}

	$experiments = \Elementor\Plugin::$instance->experiments ?? null;

	if ( $experiments && method_exists( $experiments, 'is_feature_active' ) && $experiments->get_features( 'e_atomic_elements' ) ) {
		return (bool) $experiments->is_feature_active( 'e_atomic_elements' );
	}

	return true;
}

/**
 * Admin notice when requirements are missing.
 */
function requirements_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	echo '<div class="notice notice-warning"><p>';
	echo esc_html__( 'WOWStudio Image Hotspots needs Elementor 4 with the V4 (atomic) editor activated: Elementor → Settings → Editor V4.', 'wowstudio-hotspots' );
	echo '</p></div>';
}

add_action(
	'elementor/init',
	function () {
		if ( ! can_load() ) {
			add_action( 'admin_notices', __NAMESPACE__ . '\requirements_notice' );
			return;
		}

		require_once WOWSTUDIO_HOTSPOTS_DIR . 'includes/class-hotspot-pin.php';
		require_once WOWSTUDIO_HOTSPOTS_DIR . 'includes/class-hotspot-card.php';
		require_once WOWSTUDIO_HOTSPOTS_DIR . 'includes/class-hotspot.php';
		require_once WOWSTUDIO_HOTSPOTS_DIR . 'includes/class-hotspots.php';

		add_action( 'elementor/elements/elements_registered', __NAMESPACE__ . '\register_elements' );
		add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\register_assets', 5 );
		add_action( 'elementor/frontend/after_register_scripts', __NAMESPACE__ . '\register_assets' );
		add_action( 'elementor/preview/enqueue_scripts', __NAMESPACE__ . '\enqueue_preview_assets' );
		add_action( 'elementor/preview/enqueue_styles', __NAMESPACE__ . '\enqueue_preview_styles' );
	}
);

/**
 * Register the four atomic element types.
 *
 * @param \Elementor\Elements_Manager $elements_manager Elements manager.
 */
function register_elements( $elements_manager ) {
	$elements_manager->register_element_type( new Hotspots() );
	$elements_manager->register_element_type( new Hotspot() );
	$elements_manager->register_element_type( new Hotspot_Pin() );
	$elements_manager->register_element_type( new Hotspot_Card() );
}

/**
 * Register front-end assets (enqueued on demand through the element's dependencies).
 */
function register_assets() {
	if ( wp_script_is( 'wowstudio-hotspots', 'registered' ) ) {
		return;
	}

	wp_register_style(
		'wowstudio-hotspots',
		WOWSTUDIO_HOTSPOTS_URL . 'assets/hotspots.css',
		[],
		VERSION
	);

	wp_register_script(
		'wowstudio-hotspots',
		WOWSTUDIO_HOTSPOTS_URL . 'assets/hotspots.js',
		[ 'elementor-v2-frontend-handlers' ],
		VERSION,
		true
	);

	wp_localize_script(
		'wowstudio-hotspots',
		'wowHotspotsI18n',
		[
			'close' => __( 'Close', 'wowstudio-hotspots' ),
			'next'  => __( 'Next', 'wowstudio-hotspots' ),
			'back'  => __( 'Back', 'wowstudio-hotspots' ),
			'done'  => __( 'Done', 'wowstudio-hotspots' ),
			/* translators: 1: current step, 2: total steps. */
			'step'  => __( 'Step %1$s of %2$s', 'wowstudio-hotspots' ),
			/* translators: %s: hotspot number. */
			'pin'   => __( 'Hotspot %s', 'wowstudio-hotspots' ),
		]
	);
}

/**
 * Editor canvas: front-end behaviour plus drag-to-place and double-click-to-add.
 */
function enqueue_preview_assets() {
	register_assets();
	wp_enqueue_script( 'wowstudio-hotspots' );

	wp_enqueue_script(
		'wowstudio-hotspots-editor',
		WOWSTUDIO_HOTSPOTS_URL . 'assets/hotspots-editor.js',
		[ 'wowstudio-hotspots' ],
		VERSION,
		true
	);
}

/**
 * Editor canvas styles.
 */
function enqueue_preview_styles() {
	register_assets();
	wp_enqueue_style( 'wowstudio-hotspots' );

	wp_enqueue_style(
		'wowstudio-hotspots-editor',
		WOWSTUDIO_HOTSPOTS_URL . 'assets/hotspots-editor.css',
		[ 'wowstudio-hotspots' ],
		VERSION
	);
}
