<?php
/**
 * OWBN Core — AccessSchema visibility for Elementor.
 *
 * Adds an "AccessSchema Visibility" section to the Advanced tab of every widget, container, section and column. A
 * restricted element is sent only to signed-in visitors holding a role that matches one of its patterns; the
 * Elementor editor and its preview always show it. Restricted elements always render fresh under Elementor's element
 * cache and stay out of the plain-text copy Elementor writes into post_content.
 */

defined( 'ABSPATH' ) || exit;

class OWC_Elementor_ASC_Visibility {

	const SWITCH_KEY   = 'owc_asc_restrict';
	const PATTERNS_KEY = 'owc_asc_visible_to';

	/** Control stacks that receive the section: widget Advanced tabs, then layout elements. */
	const CONTROL_STACKS = array( 'common', 'common-optimized', 'container', 'section', 'column' );

	/** Element types whose front-end render is filtered. */
	const ELEMENT_TYPES = array( 'widget', 'container', 'section', 'column' );

	/** @var bool Set while Elementor is about to write a document's plain-text copy. */
	private static $plain_text_pending = false;

	public static function init(): void {
		if ( did_action( 'elementor/loaded' ) ) {
			self::register_hooks();
		} else {
			add_action( 'elementor/loaded', array( __CLASS__, 'register_hooks' ) );
		}
	}

	public static function register_hooks(): void {
		foreach ( self::CONTROL_STACKS as $stack ) {
			add_action( "elementor/element/{$stack}/_section_responsive/after_section_end", array( __CLASS__, 'add_controls' ), 10, 1 );
		}
		foreach ( self::ELEMENT_TYPES as $type ) {
			add_filter( "elementor/frontend/{$type}/should_render", array( __CLASS__, 'should_render' ), 10, 2 );
		}
		add_filter( 'elementor/frontend/builder_content_data', array( __CLASS__, 'render_restricted_fresh' ), 10, 1 );
		add_filter( 'elementor/element/is_dynamic_content', array( __CLASS__, 'is_dynamic_content' ), 10, 2 );
		add_action( 'elementor/db/before_save', array( __CLASS__, 'expect_plain_text' ), 10, 0 );
		add_action( 'elementor/document/after_save', array( __CLASS__, 'forget_plain_text' ), 10, 0 );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'strip_restricted_plain_text' ), 10, 2 );
	}

	/**
	 * @param \Elementor\Controls_Stack $element Element whose Advanced tab is being built.
	 */
	public static function add_controls( $element ): void {
		$element->start_controls_section(
			'owc_asc_visibility_section',
			array(
				'label' => __( 'AccessSchema Visibility', 'owbn-core' ),
				'tab'   => \Elementor\Controls_Manager::TAB_ADVANCED,
			)
		);

		$element->add_control(
			self::SWITCH_KEY,
			array(
				'label'        => __( 'Restrict by AccessSchema', 'owbn-core' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'owbn-core' ),
				'label_off'    => __( 'No', 'owbn-core' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$element->add_control(
			self::PATTERNS_KEY,
			array(
				'label'       => __( 'Visible to', 'owbn-core' ),
				'type'        => \Elementor\Controls_Manager::TEXTAREA,
				'rows'        => 4,
				'placeholder' => "chronicle/*/hst\ncoordinator/**",
				'description' => __( 'One role per line. * stands for one part of the path, ** for any number of parts: chronicle/*/hst is the HST of any chronicle, chronicle/kony/** is anyone with a role in KONY, coordinator/** is anyone with a coordinator role. Paths are singular: chronicle, coordinator, exec. Signed-out visitors and anyone without a matching role get nothing, and an empty list hides it from everyone. The editor always shows it.', 'owbn-core' ),
				'ai'          => array( 'active' => false ),
				'dynamic'     => array( 'active' => false ),
				'condition'   => array( self::SWITCH_KEY => 'yes' ),
			)
		);

		$element->end_controls_section();
	}

	/**
	 * Whether element data has the restriction switched on.
	 *
	 * @param mixed $element_data Raw element data as Elementor stores it.
	 */
	public static function is_restricted_data( $element_data ): bool {
		return is_array( $element_data )
			&& isset( $element_data['settings'] )
			&& is_array( $element_data['settings'] )
			&& 'yes' === ( $element_data['settings'][ self::SWITCH_KEY ] ?? '' );
	}

	/**
	 * Whether the current request is the Elementor editor or its preview frame, for someone allowed to edit.
	 */
	public static function is_editor_view(): bool {
		$plugin = \Elementor\Plugin::$instance;
		if ( isset( $plugin->preview ) && $plugin->preview->is_preview_mode() ) {
			return true;
		}
		return isset( $plugin->editor ) && $plugin->editor->is_edit_mode();
	}

	/**
	 * @param bool                  $should_render Elementor's own answer.
	 * @param \Elementor\Element_Base $element     Element being rendered.
	 */
	public static function should_render( $should_render, $element ) {
		if ( ! $should_render || ! $element instanceof \Elementor\Element_Base ) {
			return $should_render;
		}

		$settings = $element->get_data( 'settings' );
		if ( ! is_array( $settings ) || 'yes' !== ( $settings[ self::SWITCH_KEY ] ?? '' ) ) {
			return $should_render;
		}

		if ( self::is_editor_view() ) {
			return $should_render;
		}

		if ( ! is_user_logged_in() ) {
			return false;
		}

		return owc_asc_user_matches_any( get_current_user_id(), (string) ( $settings[ self::PATTERNS_KEY ] ?? '' ) );
	}

	/**
	 * Marks every restricted element "render on each request" so the element cache never stores its output.
	 *
	 * @param mixed $data Elements tree about to be rendered.
	 * @return mixed
	 */
	public static function render_restricted_fresh( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}
		foreach ( $data as $index => $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( self::is_restricted_data( $element ) ) {
				$data[ $index ]['settings']['_element_cache'] = 'yes';
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$data[ $index ]['elements'] = self::render_restricted_fresh( $element['elements'] );
			}
		}
		return $data;
	}

	/**
	 * @param bool  $is_dynamic Elementor's own answer.
	 * @param mixed $raw_data   Element data.
	 */
	public static function is_dynamic_content( $is_dynamic, $raw_data = array() ) {
		return $is_dynamic || self::is_restricted_data( $raw_data );
	}

	/**
	 * Whether an elements tree holds a restricted element anywhere.
	 *
	 * @param mixed $elements Elements tree.
	 */
	public static function has_restricted( $elements ): bool {
		if ( ! is_array( $elements ) ) {
			return false;
		}
		foreach ( $elements as $element ) {
			if ( self::is_restricted_data( $element ) ) {
				return true;
			}
			if ( is_array( $element ) && ! empty( $element['elements'] ) && self::has_restricted( $element['elements'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The elements tree with every restricted element, and everything inside it, removed.
	 *
	 * @param mixed $elements Elements tree.
	 * @return array
	 */
	public static function without_restricted( $elements ): array {
		$kept = array();
		if ( ! is_array( $elements ) ) {
			return $kept;
		}
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) || self::is_restricted_data( $element ) ) {
				continue;
			}
			if ( ! empty( $element['elements'] ) ) {
				$element['elements'] = self::without_restricted( $element['elements'] );
			}
			$kept[] = $element;
		}
		return $kept;
	}

	public static function expect_plain_text(): void {
		self::$plain_text_pending = true;
	}

	public static function forget_plain_text(): void {
		self::$plain_text_pending = false;
	}

	/**
	 * Rebuilds the plain-text copy Elementor is saving into post_content without restricted elements.
	 *
	 * @param array $data    Slashed post data about to be written.
	 * @param array $postarr Post data as passed in.
	 * @return array
	 */
	public static function strip_restricted_plain_text( $data, $postarr ) {
		if ( ! self::$plain_text_pending ) {
			return $data;
		}
		self::$plain_text_pending = false;

		$post_id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
		if ( $post_id <= 0 ) {
			return $data;
		}

		$plugin   = \Elementor\Plugin::$instance;
		$document = $plugin->documents->get( $post_id, false );
		if ( ! $document ) {
			return $data;
		}

		$elements = $document->get_elements_data();
		if ( ! self::has_restricted( $elements ) ) {
			return $data;
		}

		$plain                = $plugin->db->get_plain_text_from_data( self::without_restricted( $elements ) );
		$data['post_content'] = apply_filters( 'content_save_pre', wp_slash( $plain ) );
		return $data;
	}
}

OWC_Elementor_ASC_Visibility::init();
