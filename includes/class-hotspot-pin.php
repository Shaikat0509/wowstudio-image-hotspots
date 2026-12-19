<?php
/**
 * The pin: a real <button> that opens the card.
 *
 * @package WOWStudio\Hotspots
 */

namespace WOWStudio\Hotspots;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use Elementor\Modules\AtomicWidgets\Elements\Base\Atomic_Element_Base;
use Elementor\Modules\AtomicWidgets\Elements\Base\Has_Element_Template;
use Elementor\Modules\AtomicWidgets\Elements\Base\Html_Tag_Computer;
use Elementor\Modules\AtomicWidgets\PropTypes\Attributes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Background_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Color_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Size_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_States;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Hotspot_Pin extends Atomic_Element_Base {
	use Has_Element_Template;

	const TYPE           = 'wow-hotspot-pin';
	const BASE_STYLE_KEY = 'base';

	public static $widget_description = 'The clickable pin of a hotspot, rendered as a <button>. Shows its text, or the hotspot number when the text is empty. Gets the e--selected class while its card is open.';

	public function __construct( $data = [], $args = null ) {
		parent::__construct( $data, $args );
		$this->meta( 'permanently_locked', true );
	}

	public static function get_type() {
		return self::TYPE;
	}

	public static function get_element_type(): string {
		return self::TYPE;
	}

	public function get_title() {
		return esc_html__( 'Pin', 'wowstudio-hotspots' );
	}

	public function get_icon() {
		return 'eicon-button';
	}

	public function should_show_in_panel() {
		return false;
	}

	public static function get_computed_html_tag( array $settings ): string {
		return Html_Tag_Computer::compute( $settings, 'button' );
	}

	protected static function define_props_schema(): array {
		return [
			'classes'    => Classes_Prop_Type::make()->default( [] ),
			'attributes' => Attributes_Prop_Type::make(),
			'text'       => String_Prop_Type::make()->default( '' )
				->description( 'Short text shown on the pin (one or two characters works best). Empty shows the hotspot number, or a plus sign when numbering is off.' ),
		];
	}

	protected function define_atomic_controls(): array {
		return [
			Section::make()
				->set_label( __( 'Content', 'wowstudio-hotspots' ) )
				->set_id( 'content' )
				->set_items( [
					Text_Control::bind_to( 'text' )
						->set_label( __( 'Pin text', 'wowstudio-hotspots' ) )
						->set_placeholder( __( 'Number or +', 'wowstudio-hotspots' ) ),
				] ),
		];
	}

	/**
	 * Lets the Style tab target the open state ("Selected").
	 */
	protected function define_atomic_style_states(): array {
		return [ Style_States::get_class_states_map()['selected'] ];
	}

	protected function define_base_styles(): array {
		$px = fn( $size ) => Size_Prop_Type::generate( [
			'size' => $size,
			'unit' => 'px',
		] );

		return [
			static::BASE_STYLE_KEY => Style_Definition::make()
				->add_variant(
					Style_Variant::make()
						->add_props( [
							'display'         => String_Prop_Type::generate( 'inline-flex' ),
							'align-items'     => String_Prop_Type::generate( 'center' ),
							'justify-content' => String_Prop_Type::generate( 'center' ),
							'width'           => $px( 34 ),
							'height'          => $px( 34 ),
							'padding'         => $px( 0 ),
							'border-radius'   => $px( 999 ),
							'border-width'    => $px( 0 ),
							'background'      => Background_Prop_Type::generate( [
								'color' => Color_Prop_Type::generate( '#FFFFFF' ),
							] ),
							'color'           => Color_Prop_Type::generate( '#111111' ),
							'font-size'       => $px( 14 ),
							'font-weight'     => String_Prop_Type::generate( '700' ),
							'cursor'          => String_Prop_Type::generate( 'pointer' ),
						] )
				)
				->add_variant(
					Style_Variant::make()
						->set_state( Style_States::SELECTED )
						->add_props( [
							'background' => Background_Prop_Type::generate( [
								'color' => Color_Prop_Type::generate( '#111111' ),
							] ),
							'color'      => Color_Prop_Type::generate( '#FFFFFF' ),
						] )
				),
		];
	}

	/**
	 * Pins hold no elements. An unmatchable type keeps the canvas from accepting drops into them.
	 */
	protected function define_allowed_child_types() {
		return [ 'wow-hotspot-pin-no-children' ];
	}

	protected function get_templates(): array {
		return [
			'wowstudio/hotspot-pin' => WOWSTUDIO_HOTSPOTS_DIR . 'templates/hotspot-pin.html.twig',
		];
	}

	public function render_markdown(): string {
		return '';
	}
}
