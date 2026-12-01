<?php
/**
 * OWBN Core — post details in the Elementor editor.
 *
 * Adds Categories and Tags boxes under Title in Elementor's Post Settings panel for any post type that uses them, and
 * lets the editor change the post's title by clicking it on the preview. The category and tag choices are written to
 * the post when Elementor saves it, never on an autosave, and are kept out of Elementor's stored page settings. The boxes
 * open on the post's current categories and tags. On coords.owbn.net, a labelled Title button in the editor's top bar
 * opens Post Settings with the Title box selected.
 */

defined( 'ABSPATH' ) || exit;

class OWC_Elementor_Post_Details {

	const CATEGORIES_KEY = 'owc_post_categories';
	const TAGS_KEY       = 'owc_post_tags';

	/** Option keys: "c" plus the term ID for a category, "t" plus the term ID for an existing tag. */
	const CATEGORY_PREFIX = 'c';
	const TAG_PREFIX      = 't';

	/** Host whose editor shows the Title button in the top bar; the owc_elementor_title_button filter overrides it. */
	const TITLE_BUTTON_HOST = 'coords.owbn.net';

	/** @var array<int, array<string, mixed>> Category and tag choices taken out of a save, by post ID. */
	private static $pending = array();

	public static function init(): void {
		if ( did_action( 'elementor/loaded' ) ) {
			self::register_hooks();
		} else {
			add_action( 'elementor/loaded', array( __CLASS__, 'register_hooks' ) );
		}
	}

	public static function register_hooks(): void {
		add_action( 'elementor/documents/register_controls', array( __CLASS__, 'add_controls' ), 10, 1 );
		add_filter( 'elementor/document/save/data', array( __CLASS__, 'take_terms_from_save' ), 10, 2 );
		add_action( 'elementor/document/after_save', array( __CLASS__, 'save_terms' ), 10, 1 );
		add_action( 'elementor/editor/after_enqueue_scripts', array( __CLASS__, 'enqueue_editor_script' ) );
		add_action( 'elementor/editor/v2/scripts/enqueue', array( __CLASS__, 'enqueue_title_button' ) );
	}

	/**
	 * @param \Elementor\Core\Base\Document $document Document whose Post Settings controls are being built.
	 */
	public static function add_controls( $document ): void {
		if ( ! is_admin() || ! $document instanceof \Elementor\Core\Base\Document || ! $document->get_controls( 'post_title' ) ) {
			return;
		}

		$post = $document->get_main_post();
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		$categories = self::taxonomy_for( $post, 'category' );
		$tags       = self::taxonomy_for( $post, 'post_tag' );
		if ( ! $categories && ! $tags ) {
			return;
		}

		$document->start_injection(
			array(
				'of' => 'post_title',
				'at' => 'after',
			)
		);

		if ( $categories ) {
			$document->add_control(
				self::CATEGORIES_KEY,
				array(
					'label'       => $categories->labels->name,
					'type'        => \Elementor\Controls_Manager::SELECT2,
					'multiple'    => true,
					'label_block' => true,
					'options'     => self::category_options(),
					'default'     => self::current_keys( $post->ID, 'category', self::CATEGORY_PREFIX ),
				)
			);
		}

		if ( $tags ) {
			$may_create = current_user_can( $tags->cap->edit_terms );
			$document->add_control(
				self::TAGS_KEY,
				array(
					'label'          => $tags->labels->name,
					'type'           => \Elementor\Controls_Manager::SELECT2,
					'multiple'       => true,
					'label_block'    => true,
					'options'        => self::tag_options(),
					'default'        => self::current_keys( $post->ID, 'post_tag', self::TAG_PREFIX ),
					'select2options' => $may_create ? array( 'tags' => true ) : array(),
					'description'    => $may_create ? __( 'Type a new tag and press Enter to add it.', 'owbn-core' ) : '',
				)
			);
		}

		$document->end_injection();
	}

	/**
	 * Removes the category and tag choices from the data Elementor saves and holds them for save_terms.
	 *
	 * @param mixed                              $data     Data Elementor is about to save.
	 * @param \Elementor\Core\Base\Document|null $document Document being saved.
	 * @return mixed
	 */
	public static function take_terms_from_save( $data, $document = null ) {
		if ( ! is_array( $data ) || empty( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			return $data;
		}

		$found = array();
		foreach ( array( self::CATEGORIES_KEY, self::TAGS_KEY ) as $key ) {
			if ( array_key_exists( $key, $data['settings'] ) ) {
				$found[ $key ] = $data['settings'][ $key ];
				unset( $data['settings'][ $key ] );
			}
		}

		if ( ! $found || ! $document instanceof \Elementor\Core\Base\Document ) {
			return $data;
		}

		$autosave = $document->is_autosave()
			|| ( isset( $data['settings']['post_status'] ) && \Elementor\Core\Base\Document::STATUS_AUTOSAVE === $data['settings']['post_status'] );
		if ( ! $autosave ) {
			self::$pending[ (int) $document->get_main_id() ] = $found;
		}

		return $data;
	}

	/**
	 * @param \Elementor\Core\Base\Document $document Document Elementor has just saved.
	 */
	public static function save_terms( $document ): void {
		if ( ! $document instanceof \Elementor\Core\Base\Document || $document->is_autosave() ) {
			return;
		}

		$post_id = (int) $document->get_main_id();
		if ( ! isset( self::$pending[ $post_id ] ) ) {
			return;
		}
		$found = self::$pending[ $post_id ];
		unset( self::$pending[ $post_id ] );

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( array_key_exists( self::CATEGORIES_KEY, $found ) && self::taxonomy_for( $post, 'category' ) ) {
			wp_set_post_categories( $post_id, self::category_ids( $found[ self::CATEGORIES_KEY ] ) );
		}

		$tags = self::taxonomy_for( $post, 'post_tag' );
		if ( array_key_exists( self::TAGS_KEY, $found ) && $tags ) {
			wp_set_object_terms( $post_id, self::tag_ids( $found[ self::TAGS_KEY ], current_user_can( $tags->cap->edit_terms ) ), 'post_tag' );
		}
	}

	public static function enqueue_editor_script(): void {
		wp_enqueue_script(
			'owc-elementor-post-details',
			OWC_CORE_URL . 'assets/js/elementor-post-details.js',
			array( 'elementor-editor' ),
			OWC_CORE_VERSION,
			true
		);
		wp_localize_script(
			'owc-elementor-post-details',
			'owcPostDetails',
			array(
				'hint' => __( 'Click to change the title', 'owbn-core' ),
			)
		);
	}

	/**
	 * The Title button: queued with Elementor's top bar packages, ahead of the script that draws the top bar.
	 */
	public static function enqueue_title_button(): void {
		$on_host = self::TITLE_BUTTON_HOST === wp_parse_url( network_home_url(), PHP_URL_HOST );
		if ( ! apply_filters( 'owc_elementor_title_button', $on_host ) ) {
			return;
		}

		$post = get_post( (int) \Elementor\Plugin::$instance->editor->get_post_id() );
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		wp_enqueue_script(
			'owc-elementor-title-button',
			OWC_CORE_URL . 'assets/js/elementor-title-button.js',
			array( 'react', 'elementor-v2-ui', 'elementor-v2-editor-app-bar' ),
			OWC_CORE_VERSION,
			true
		);
		wp_localize_script(
			'owc-elementor-title-button',
			'owcTitleButton',
			array(
				'label'  => self::taxonomy_for( $post, 'category' ) ? __( 'Title & Categories', 'owbn-core' ) : __( 'Title', 'owbn-core' ),
				'postId' => (int) $post->ID,
			)
		);
	}

	/**
	 * The taxonomy when the post's type uses it and the current user may assign its terms.
	 */
	private static function taxonomy_for( WP_Post $post, string $taxonomy ): ?WP_Taxonomy {
		if ( ! is_object_in_taxonomy( $post->post_type, $taxonomy ) ) {
			return null;
		}
		$object = get_taxonomy( $taxonomy );
		if ( ! $object instanceof WP_Taxonomy || ! current_user_can( $object->cap->assign_terms ) ) {
			return null;
		}
		return $object;
	}

	/**
	 * Every category, labelled with its parents ("Vampire › Camarilla") and sorted by that label.
	 *
	 * @return array<string, string>
	 */
	private static function category_options(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
			)
		);
		if ( ! is_array( $terms ) ) {
			return array();
		}

		$by_id = array();
		foreach ( $terms as $term ) {
			$by_id[ $term->term_id ] = $term;
		}

		$options = array();
		foreach ( $terms as $term ) {
			$names  = array( $term->name );
			$parent = (int) $term->parent;
			$depth  = 0;
			while ( $parent && isset( $by_id[ $parent ] ) && $depth < 20 ) {
				array_unshift( $names, $by_id[ $parent ]->name );
				$parent = (int) $by_id[ $parent ]->parent;
				++$depth;
			}
			$options[ self::CATEGORY_PREFIX . $term->term_id ] = self::plain( implode( ' › ', $names ) );
		}
		uasort( $options, 'strnatcasecmp' );

		return $options;
	}

	/**
	 * Every tag, sorted by name.
	 *
	 * @return array<string, string>
	 */
	private static function tag_options(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => 'post_tag',
				'hide_empty' => false,
			)
		);
		if ( ! is_array( $terms ) ) {
			return array();
		}

		$options = array();
		foreach ( $terms as $term ) {
			$options[ self::TAG_PREFIX . $term->term_id ] = self::plain( $term->name );
		}
		uasort( $options, 'strnatcasecmp' );

		return $options;
	}

	/**
	 * Option keys of the post's current terms in a taxonomy.
	 *
	 * @return string[]
	 */
	private static function current_keys( int $post_id, string $taxonomy, string $prefix ): array {
		$ids = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );
		if ( ! is_array( $ids ) ) {
			return array();
		}
		return array_map(
			static function ( $id ) use ( $prefix ) {
				return $prefix . (int) $id;
			},
			$ids
		);
	}

	/**
	 * Category IDs from submitted option keys; keys of categories that no longer exist are dropped.
	 *
	 * @param mixed $values Submitted value.
	 * @return int[]
	 */
	private static function category_ids( $values ): array {
		$ids = array();
		foreach ( (array) $values as $value ) {
			if ( is_scalar( $value ) && preg_match( '/^' . self::CATEGORY_PREFIX . '(\d+)$/', (string) $value, $match ) ) {
				$term = get_term( (int) $match[1], 'category' );
				if ( $term instanceof WP_Term ) {
					$ids[] = (int) $term->term_id;
				}
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * Tag IDs from submitted values: option keys of existing tags, or names typed in. A typed name matching a tag is
	 * that tag; any other typed name becomes a new tag when $may_create is true and is dropped otherwise. Keys of tags
	 * that no longer exist are dropped.
	 *
	 * @param mixed $values     Submitted value.
	 * @param bool  $may_create Whether the current user may add tags.
	 * @return int[]
	 */
	private static function tag_ids( $values, bool $may_create ): array {
		$ids = array();
		foreach ( (array) $values as $value ) {
			if ( ! is_scalar( $value ) ) {
				continue;
			}
			$value = trim( (string) $value );
			if ( '' === $value ) {
				continue;
			}

			if ( preg_match( '/^' . self::TAG_PREFIX . '(\d+)$/', $value, $match ) ) {
				$term = get_term( (int) $match[1], 'post_tag' );
				if ( $term instanceof WP_Term ) {
					$ids[] = (int) $term->term_id;
				}
				continue;
			}

			$name = sanitize_text_field( $value );
			if ( '' === $name ) {
				continue;
			}
			$term = get_term_by( 'name', $name, 'post_tag' );
			if ( $term instanceof WP_Term ) {
				$ids[] = (int) $term->term_id;
				continue;
			}
			if ( $may_create ) {
				$made = wp_insert_term( $name, 'post_tag' );
				if ( is_array( $made ) ) {
					$ids[] = (int) $made['term_id'];
				}
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * A term name with its HTML entities decoded.
	 */
	private static function plain( string $name ): string {
		return html_entity_decode( $name, ENT_QUOTES, 'UTF-8' );
	}
}

OWC_Elementor_Post_Details::init();
