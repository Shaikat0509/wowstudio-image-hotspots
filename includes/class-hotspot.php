<?php
/**
 * One hotspot: a position on the image, holding a pin and a card.
 *
 * @package WOWStudio\Hotspots
 */

namespace WOWStudio\Hotspots;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Number_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Select_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use Elementor\Modules\AtomicWidgets\Elements\Atomic_Heading\Atomic_Heading;
use Elementor\Modules\AtomicWidgets\Elements\Atomic_Paragraph\Atomic_Paragraph;
use Elementor\Modules\AtomicWidgets\Elements\Base\Atomic_Element_Base;
use Elementor\Modules\AtomicWidgets\Elements\Base\Element_Builder;
use Elementor\Modules\AtomicWidgets\Elements\Base\Has_Element_Template;
use Elementor\Modules\AtomicWidgets\Elements\Base\Html_Tag_Computer;
use Elementor\Modules\AtomicWidgets\PropDependencies\Manager as Dependency_Manager;
use Elementor\Modules\AtomicWidgets\PropTypes\Attributes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Escaped_Html_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Number_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Size_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Hotspot extends Atomic_Element_Base {
	use Has_Element_Template;

	const TYPE           = 'wow-hotspot';
	const BASE_STYLE_KEY = 'base';

	const MOBILE_ON = [
		'operator' => 'ne',
		'path'     => [ 'mobile_custom' ],
		'value'    => false,
		'effect'   => 'hide',
	];

	public static $widget_description = 'One hotspot inside wow-hotspots. x and y are percentages of the image (0–100). Contains a wow-hotspot-pin and a wow-hotspot-card.';

	public static function get_type() {
		return self::TYPE;
	}

	public static function get_element_type(): string {
		return self::TYPE;
	}

	public function get_title() {
		return esc_html__( 'Hotspot', 'wowstudio-hotspots' );
	}

	public function get_icon() {
		return 'eicon-map-pin';
	}

	public function should_show_in_panel() {
		return false;
	}

	public static function get_computed_html_tag( array $settings ): string {
		return Html_Tag_Computer::compute( $settings, 'div' );
	}

	protected static function define_props_schema(): array {
		$mobile = Dependency_Manager::make()->where( self::MOBILE_ON )->get();

		return [
			'classes'       => Classes_Prop_Type::make()->default( [] ),
			'attributes'    => Attributes_Prop_Type::make(),
			'x'             => Number_Prop_Type::make()->float()->default( 50 )
				->description( 'Horizontal position of the pin centre, as a percentage of the image width (0 = left edge, 100 = right edge).' ),
			'y'             => Number_Prop_Type::make()->float()->default( 50 )
				->description( 'Vertical position of the pin centre, as a percentage of the image height (0 = top, 100 = bottom).' ),
			'label'         => String_Prop_Type::make()->default( '' )
				->description( 'Accessible name of the pin, read by screen readers. Falls back to the first heading in the card.' ),
			'side'          => String_Prop_Type::make()
				->enum( [ 'auto', 'top', 'bottom', 'left', 'right' ] )
				->default( 'auto' )
				->description( 'Where the card opens relative to the pin. auto picks the side with the most room.' ),
			'open_default'  => Boolean_Prop_Type::make()->default( false )
				->description( 'Open this card when the page loads.' ),
			'mobile_custom' => Boolean_Prop_Type::make()->default( false )
				->description( 'Use a different position on phones.' ),
			'x_mobile'      => Number_Prop_Type::make()->float()->default( 50 )->set_dependencies( $mobile ),
			'y_mobile'      => Number_Prop_Type::make()->float()->default( 50 )->set_dependencies( $mobile ),
		];
	}

	protected function define_atomic_controls(): array {
		return [
			Section::make()
				->set_label( __( 'Position', 'wowstudio-hotspots' ) )
				->set_id( 'position' )
				->set_items( [
					Number_Control::bind_to( 'x' )
						->set_label( __( 'Left (%)', 'wowstudio-hotspots' ) )
						->set_description( __( 'Tip: drag the pin on the canvas instead.', 'wowstudio-hotspots' ) )
						->set_min( 0 )
						->set_max( 100 )
						->set_step( 1 ),
					Number_Control::bind_to( 'y' )
						->set_label( __( 'Top (%)', 'wowstudio-hotspots' ) )
						->set_min( 0 )
						->set_max( 100 )
						->set_step( 1 ),
					Switch_Control::bind_to( 'mobile_custom' )
						->set_label( __( 'Different position on phones', 'wowstudio-hotspots' ) ),
					Number_Control::bind_to( 'x_mobile' )
						->set_label( __( 'Phone left (%)', 'wowstudio-hotspots' ) )
						->set_min( 0 )
						->set_max( 100 )
						->set_step( 1 ),
					Number_Control::bind_to( 'y_mobile' )
						->set_label( __( 'Phone top (%)', 'wowstudio-hotspots' ) )
						->set_min( 0 )
						->set_max( 100 )
						->set_step( 1 ),
				] ),
			Section::make()
				->set_label( __( 'Card', 'wowstudio-hotspots' ) )
				->set_id( 'card' )
				->set_items( [
					Select_Control::bind_to( 'side' )
						->set_label( __( 'Open towards', 'wowstudio-hotspots' ) )
						->set_options( [
							[ 'value' => 'auto', 'label' => __( 'Auto (most room)', 'wowstudio-hotspots' ) ],
							[ 'value' => 'top', 'label' => __( 'Top', 'wowstudio-hotspots' ) ],
							[ 'value' => 'bottom', 'label' => __( 'Bottom', 'wowstudio-hotspots' ) ],
							[ 'value' => 'left', 'label' => __( 'Left', 'wowstudio-hotspots' ) ],
							[ 'value' => 'right', 'label' => __( 'Right', 'wowstudio-hotspots' ) ],
						] ),
					Switch_Control::bind_to( 'open_default' )
						->set_label( __( 'Open on page load', 'wowstudio-hotspots' ) ),
					Text_Control::bind_to( 'label' )
						->set_label( __( 'Accessible label', 'wowstudio-hotspots' ) )
						->set_placeholder( __( 'Uses the card heading', 'wowstudio-hotspots' ) ),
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
							'position' => String_Prop_Type::generate( 'absolute' ),
							'padding'  => Size_Prop_Type::generate( [
								'size' => 0,
								'unit' => 'px',
							] ),
						] )
				),
		];
	}

	protected function define_allowed_child_types() {
		return [ Hotspot_Pin::TYPE, Hotspot_Card::TYPE ];
	}

	protected function define_default_children() {
		return self::build_children(
			__( 'New hotspot', 'wowstudio-hotspots' ),
			__( 'Describe this spot. Add images, links or buttons from the elements panel.', 'wowstudio-hotspots' )
		);
	}

	/**
	 * Pin + card with a heading and a paragraph.
	 *
	 * @param string $title Card heading.
	 * @param string $text  Card text.
	 * @return array
	 */
	public static function build_children( string $title, string $text ): array {
		$heading = Atomic_Heading::generate()
			->settings( [
				'title' => Escaped_Html_Prop_Type::generate( $title ),
				'tag'   => String_Prop_Type::generate( 'h3' ),
			] )
			->build();

		$paragraph = Atomic_Paragraph::generate()
			->settings( [
				'paragraph' => Escaped_Html_Prop_Type::generate( $text ),
			] )
			->build();

		return [
			Element_Builder::make( Hotspot_Pin::TYPE )
				->editor_settings( [ 'title' => esc_html__( 'Pin', 'wowstudio-hotspots' ) ] )
				->build(),
			Element_Builder::make( Hotspot_Card::TYPE )
				->editor_settings( [ 'title' => esc_html__( 'Card', 'wowstudio-hotspots' ) ] )
				->children( [ $heading, $paragraph ] )
				->build(),
		];
	}

	/**
	 * A fully built hotspot for the root element's defaults.
	 *
	 * @param float  $x     Left %.
	 * @param float  $y     Top %.
	 * @param string $title Card heading.
	 * @param string $text  Card text.
	 * @param int    $index Position, for the navigator title.
	 * @return array
	 */
	public static function build( $x, $y, string $title, string $text, int $index ): array {
		return Element_Builder::make( self::TYPE )
			->settings( [
				'x' => Number_Prop_Type::generate( $x ),
				'y' => Number_Prop_Type::generate( $y ),
			] )
			->editor_settings( [
				/* translators: %d: hotspot number. */
				'title' => sprintf( esc_html__( 'Hotspot %d', 'wowstudio-hotspots' ), $index ),
			] )
			->children( self::build_children( $title, $text ) )
			->build();
	}

	protected function get_templates(): array {
		return [
			'wowstudio/hotspot' => WOWSTUDIO_HOTSPOTS_DIR . 'templates/hotspot.html.twig',
		];
	}
}
