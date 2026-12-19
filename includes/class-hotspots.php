<?php
/**
 * Root element: the image and its hotspots.
 *
 * @package WOWStudio\Hotspots
 */

namespace WOWStudio\Hotspots;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Image_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Toggle_Control;
use Elementor\Modules\AtomicWidgets\Elements\Base\Atomic_Element_Base;
use Elementor\Modules\AtomicWidgets\Elements\Base\Has_Element_Template;
use Elementor\Modules\AtomicWidgets\Elements\Base\Html_Tag_Computer;
use Elementor\Modules\AtomicWidgets\PropTypes\Attributes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Image_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Size_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;
use Elementor\Modules\AtomicWidgets\Utils\Image\Placeholder_Image;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Hotspots extends Atomic_Element_Base {
	use Has_Element_Template;

	const TYPE           = 'wow-hotspots';
	const BASE_STYLE_KEY = 'base';

	public static $widget_description = 'An image with interactive hotspots. Structure: wow-hotspots contains wow-hotspot elements; each hotspot is positioned by x/y percentages and contains a wow-hotspot-pin (the button) and a wow-hotspot-card (a popover that accepts any element).';

	public function __construct( $data = [], $args = null ) {
		parent::__construct( $data, $args );
		$this->meta( 'is_container', true );
	}

	public static function get_type() {
		return self::TYPE;
	}

	public static function get_element_type(): string {
		return self::TYPE;
	}

	public function get_title() {
		return esc_html__( 'Image Hotspots', 'wowstudio-hotspots' );
	}

	public function get_keywords() {
		return [ 'ato', 'atom', 'atomic', 'hotspot', 'hotspots', 'image', 'tour', 'pin', 'marker', 'tooltip', 'wowstudio' ];
	}

	public function get_icon() {
		return 'eicon-image-hotspot';
	}

	public static function get_computed_html_tag( array $settings ): string {
		return Html_Tag_Computer::compute( $settings, 'div' );
	}

	protected static function define_props_schema(): array {
		return [
			'classes'          => Classes_Prop_Type::make()->default( [] ),
			'attributes'       => Attributes_Prop_Type::make(),
			'image'            => Image_Prop_Type::make()
				->default_url( Placeholder_Image::get_placeholder_image() )
				->default_size( 'full' ),
			'alt'              => String_Prop_Type::make()->default( '' )
				->description( 'Alternative text for the image. Leave empty to use the alt text from the media library.' ),
			'trigger'          => String_Prop_Type::make()
				->enum( [ 'click', 'hover' ] )
				->default( 'click' )
				->description( 'How a card opens: click (or tap / Enter) or hover. Keyboard and touch always work.' ),
			'numbered'         => Boolean_Prop_Type::make()->default( true )
				->description( 'Pins without their own text show their number (1, 2, 3…).' ),
			'pulse'            => Boolean_Prop_Type::make()->default( true )
				->description( 'A soft pulse ring on pins. Turned off automatically for visitors who prefer reduced motion.' ),
			'tour'             => Boolean_Prop_Type::make()->default( false )
				->description( 'Adds Back / Next buttons to the cards so visitors can step through the hotspots in order.' ),
			'mobile_mode'      => String_Prop_Type::make()
				->enum( [ 'sheet', 'popover' ] )
				->default( 'sheet' )
				->description( 'On phones, show cards as a bottom sheet or as a popover next to the pin.' ),
			'editor_open_all'  => Boolean_Prop_Type::make()->default( false )
				->description( 'Editor only: keep every card open while you edit.' ),
		];
	}

	protected function define_atomic_controls(): array {
		return [
			Section::make()
				->set_label( __( 'Content', 'wowstudio-hotspots' ) )
				->set_id( 'content' )
				->set_items( [
					Image_Control::bind_to( 'image' )
						->set_label( __( 'Image', 'wowstudio-hotspots' ) ),
					Text_Control::bind_to( 'alt' )
						->set_label( __( 'Alt text', 'wowstudio-hotspots' ) )
						->set_placeholder( __( 'From media library', 'wowstudio-hotspots' ) ),
				] ),
			Section::make()
				->set_label( __( 'Behavior', 'wowstudio-hotspots' ) )
				->set_id( 'behavior' )
				->set_items( [
					Toggle_Control::bind_to( 'trigger' )
						->set_label( __( 'Open on', 'wowstudio-hotspots' ) )
						->add_options( [
							'click' => [ 'title' => __( 'Click', 'wowstudio-hotspots' ) ],
							'hover' => [ 'title' => __( 'Hover', 'wowstudio-hotspots' ) ],
						] )
						->set_exclusive( true )
						->set_convert_options( true )
						->set_size( 'tiny' )
						->set_full_width( true ),
					Switch_Control::bind_to( 'numbered' )
						->set_label( __( 'Number the pins', 'wowstudio-hotspots' ) ),
					Switch_Control::bind_to( 'pulse' )
						->set_label( __( 'Pulse animation', 'wowstudio-hotspots' ) ),
					Switch_Control::bind_to( 'tour' )
						->set_label( __( 'Step-by-step tour', 'wowstudio-hotspots' ) ),
					Toggle_Control::bind_to( 'mobile_mode' )
						->set_label( __( 'On phones', 'wowstudio-hotspots' ) )
						->add_options( [
							'sheet'   => [ 'title' => __( 'Bottom sheet', 'wowstudio-hotspots' ) ],
							'popover' => [ 'title' => __( 'Popover', 'wowstudio-hotspots' ) ],
						] )
						->set_exclusive( true )
						->set_convert_options( true )
						->set_size( 'tiny' )
						->set_full_width( true ),
				] ),
			Section::make()
				->set_label( __( 'Settings', 'wowstudio-hotspots' ) )
				->set_id( 'settings' )
				->set_items( [
					Switch_Control::bind_to( 'editor_open_all' )
						->set_label( __( 'Show all cards in editor', 'wowstudio-hotspots' ) ),
					Text_Control::bind_to( '_cssid' )
						->set_label( __( 'ID', 'wowstudio-hotspots' ) )
						->set_meta( $this->get_css_id_control_meta() ),
				] ),
		];
	}

	protected function define_base_styles(): array {
		return [
			static::BASE_STYLE_KEY => Style_Definition::make()
				->add_variant(
					Style_Variant::make()
						->add_props( [
							'display'  => String_Prop_Type::generate( 'block' ),
							'position' => String_Prop_Type::generate( 'relative' ),
							// `.e-con` gives every atomic element 10px padding; the pins are positioned
							// against this box, so it must hug the image.
							'padding'  => Size_Prop_Type::generate( [
								'size' => 0,
								'unit' => 'px',
							] ),
						] )
				),
		];
	}

	protected function define_allowed_child_types() {
		return [ Hotspot::TYPE ];
	}

	protected function define_default_children() {
		$spots = [
			[ 24, 38, __( 'Start here', 'wowstudio-hotspots' ), __( 'Every card is a container: add a heading, text, an image or a button.', 'wowstudio-hotspots' ) ],
			[ 58, 62, __( 'Drag me', 'wowstudio-hotspots' ), __( 'In the editor, drag a pin to move it. Double-click the image to add a new hotspot.', 'wowstudio-hotspots' ) ],
			[ 80, 28, __( 'Style everything', 'wowstudio-hotspots' ), __( 'Select the pin or the card and use the Style tab, including the Selected state.', 'wowstudio-hotspots' ) ],
		];

		$items = [];

		foreach ( $spots as $index => $spot ) {
			$items[] = Hotspot::build( $spot[0], $spot[1], $spot[2], $spot[3], $index + 1 );
		}

		return $items;
	}

	public function get_style_depends(): array {
		return [ 'wowstudio-hotspots' ];
	}

	public function get_script_depends() {
		return array_merge( parent::get_script_depends(), [ 'wowstudio-hotspots' ] );
	}

	protected function get_templates(): array {
		return [
			'wowstudio/hotspots' => WOWSTUDIO_HOTSPOTS_DIR . 'templates/hotspots.html.twig',
		];
	}

	public function render_markdown(): string {
		$parts = [];

		foreach ( $this->get_children() as $index => $child ) {
			$text = trim( $child->render_markdown() );

			if ( '' !== $text ) {
				$parts[] = ( $index + 1 ) . '. ' . $text;
			}
		}

		return implode( "\n\n", $parts );
	}
}
