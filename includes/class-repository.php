<?php
/**
 * Stores warnings, assignments and settings.
 *
 * @package P65W
 */

namespace P65W;

defined( 'ABSPATH' ) || exit;

/**
 * Warnings are a private post type. Assignments live in term and product meta.
 */
class Repository {

	const CPT  = 'p65w_warning';
	const META = array( 'kind', 'form', 'hazard', 'chem_cancer', 'chem_repro', 'short_style', 'signal', 'exact_text', 'exact_symbol', 'extra_lang_text' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'save_post_product', array( __CLASS__, 'bump' ) );
		add_action( 'save_post_product_variation', array( __CLASS__, 'bump' ) );
		add_action( 'edited_product_cat', array( __CLASS__, 'bump' ) );
		add_action( 'created_product_cat', array( __CLASS__, 'bump' ) );
		add_action( 'delete_product_cat', array( __CLASS__, 'bump' ) );
		add_action( 'set_object_terms', array( __CLASS__, 'on_terms' ), 10, 4 );
	}

	/**
	 * Registers the post type.
	 */
	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'public'          => false,
				'show_ui'         => false,
				'rewrite'         => false,
				'query_var'       => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array(
					'edit_post'          => 'manage_woocommerce',
					'read_post'          => 'manage_woocommerce',
					'delete_post'        => 'manage_woocommerce',
					'edit_posts'         => 'manage_woocommerce',
					'edit_others_posts'  => 'manage_woocommerce',
					'publish_posts'      => 'manage_woocommerce',
					'read_private_posts' => 'manage_woocommerce',
				),
				'labels'          => array( 'name' => __( 'Prop 65 warnings', 'facilo-prop-65-hazard-notices' ) ),
			)
		);
	}

	/**
	 * Clears cached results when a product's categories change.
	 *
	 * @param int    $object_id Object ID.
	 * @param array  $terms     Terms.
	 * @param array  $tt_ids    Term taxonomy IDs.
	 * @param string $taxonomy  Taxonomy.
	 */
	public static function on_terms( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( 'product_cat' === $taxonomy ) {
			self::bump();
		}
	}

	/**
	 * Raises the cache generation, so every cached result is rebuilt.
	 */
	public static function bump() {
		update_option( 'p65w_gen', (int) get_option( 'p65w_gen', 0 ) + 1, true );
	}

	/**
	 * Current cache generation.
	 *
	 * @return int
	 */
	public static function gen() {
		return (int) get_option( 'p65w_gen', 0 );
	}

	/**
	 * Gets one warning.
	 *
	 * @param int $id Post ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		$post = get_post( (int) $id );
		if ( ! $post || self::CPT !== $post->post_type || 'trash' === $post->post_status ) {
			return null;
		}
		$w = array(
			'id'   => (int) $post->ID,
			'name' => $post->post_title,
			'rev'  => (int) get_post_meta( $post->ID, 'rev', true ),
		);
		foreach ( self::META as $key ) {
			$value = get_post_meta( $post->ID, $key, true );
			if ( '' !== $value ) {
				$w[ $key ] = $value;
			}
		}
		return array_merge( Wording::defaults(), $w );
	}

	/**
	 * All warnings, newest first.
	 *
	 * @return array[]
	 */
	public static function all() {
		$ids = get_posts(
			array(
				'post_type'     => self::CPT,
				'post_status'   => 'publish',
				'numberposts'   => 200,
				'fields'        => 'ids',
				'orderby'       => 'title',
				'order'         => 'ASC',
				'no_found_rows' => true,
			)
		);
		return array_values( array_filter( array_map( array( __CLASS__, 'get' ), $ids ) ) );
	}

	/**
	 * Saves a warning. Returns its ID, or a WP_Error with the wording error.
	 *
	 * @param array $data Warning settings, with id and name.
	 * @return int|\WP_Error
	 */
	public static function save( $data ) {
		$w     = Wording::normalise( $data );
		$error = Wording::validate( $w );
		if ( $error ) {
			return new \WP_Error( 'p65w_invalid', $error );
		}
		$id   = isset( $data['id'] ) ? (int) $data['id'] : 0;
		$name = isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';
		if ( '' === $name ) {
			$name = self::auto_name( $w );
		}
		$post = array(
			'post_type'   => self::CPT,
			'post_status' => 'publish',
			'post_title'  => $name,
		);
		if ( $id && self::get( $id ) ) {
			$post['ID'] = $id;
			$id         = wp_update_post( $post, true );
		} else {
			$id = wp_insert_post( $post, true );
		}
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$w['exact_text']      = wp_kses( (string) $w['exact_text'], Wording::exact_tags() );
		$w['extra_lang_text'] = sanitize_textarea_field( (string) $w['extra_lang_text'] );
		$w['exact_symbol']    = $w['exact_symbol'] ? 1 : 0;
		foreach ( self::META as $key ) {
			update_post_meta( $id, $key, $w[ $key ] );
		}
		update_post_meta( $id, 'rev', (int) get_post_meta( $id, 'rev', true ) + 1 );
		self::bump();
		do_action( 'p65w_warning_saved', $id, self::get( $id ) );
		return $id;
	}

	/**
	 * Deletes a warning and removes it from every category and product.
	 *
	 * @param int $id Post ID.
	 */
	public static function delete( $id ) {
		$id = (int) $id;
		foreach ( self::category_ids_for( $id ) as $term_id ) {
			self::set_term_ids( $term_id, array_diff( self::term_ids( $term_id ), array( $id ) ) );
		}
		foreach ( self::product_ids_for( $id ) as $pid ) {
			$ids  = array_values( array_diff( self::product_ids( $pid ), array( $id ) ) );
			$mode = self::product_mode( $pid );
			self::set_product( $pid, ! $ids && 'custom' === $mode ? 'inherit' : $mode, $ids );
		}
		wp_delete_post( $id, true );
		self::bump();
	}

	/**
	 * A name made from the wording, when the owner leaves it empty.
	 *
	 * @param array $w Warning settings.
	 * @return string
	 */
	private static function auto_name( $w ) {
		$names = array_merge( $w['chem_cancer'], $w['chem_repro'] );
		return $names ? implode( ', ', $names ) : __( 'Warning', 'facilo-prop-65-hazard-notices' );
	}

	/**
	 * Warning IDs on a category.
	 *
	 * @param int $term_id Term ID.
	 * @return int[]
	 */
	public static function term_ids( $term_id ) {
		return array_values( array_filter( array_map( 'intval', (array) get_term_meta( $term_id, '_p65w_ids', true ) ) ) );
	}

	/**
	 * Sets warning IDs on a category.
	 *
	 * @param int   $term_id Term ID.
	 * @param int[] $ids     Warning IDs.
	 */
	public static function set_term_ids( $term_id, $ids ) {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) );
		if ( $ids ) {
			update_term_meta( $term_id, '_p65w_ids', $ids );
		} else {
			delete_term_meta( $term_id, '_p65w_ids' );
		}
		self::bump();
	}

	/**
	 * A product's mode: inherit, custom or none.
	 *
	 * @param int $product_id Product or variation ID.
	 * @return string
	 */
	public static function product_mode( $product_id ) {
		$mode = get_post_meta( $product_id, '_p65w_mode', true );
		return in_array( $mode, array( 'custom', 'none' ), true ) ? $mode : 'inherit';
	}

	/**
	 * A product's own warning IDs.
	 *
	 * @param int $product_id Product or variation ID.
	 * @return int[]
	 */
	public static function product_ids( $product_id ) {
		return array_values( array_filter( array_map( 'intval', (array) get_post_meta( $product_id, '_p65w_ids', true ) ) ) );
	}

	/**
	 * Sets a product's mode and own warnings.
	 *
	 * @param int    $product_id Product or variation ID.
	 * @param string $mode       inherit, custom or none.
	 * @param int[]  $ids        Warning IDs.
	 */
	public static function set_product( $product_id, $mode, $ids ) {
		$mode = in_array( $mode, array( 'custom', 'none' ), true ) ? $mode : 'inherit';
		$ids  = array_values( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) );
		if ( 'inherit' === $mode ) {
			delete_post_meta( $product_id, '_p65w_mode' );
		} else {
			update_post_meta( $product_id, '_p65w_mode', $mode );
		}
		if ( $ids ) {
			update_post_meta( $product_id, '_p65w_ids', $ids );
		} else {
			delete_post_meta( $product_id, '_p65w_ids' );
		}
		self::bump();
	}

	/**
	 * Categories that carry a warning.
	 *
	 * @param int $id Warning ID.
	 * @return int[]
	 */
	public static function category_ids_for( $id ) {
		$out = array();
		foreach ( self::warned_terms() as $term_id => $ids ) {
			if ( in_array( (int) $id, $ids, true ) ) {
				$out[] = $term_id;
			}
		}
		return $out;
	}

	/**
	 * Every category with warnings, as term ID => warning IDs.
	 *
	 * @return array
	 */
	public static function warned_terms() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'fields'     => 'ids',
				'meta_key'   => '_p65w_ids', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small set, only on admin screens.
			)
		);
		$out   = array();
		foreach ( is_array( $terms ) ? $terms : array() as $term_id ) {
			$out[ (int) $term_id ] = self::term_ids( $term_id );
		}
		return $out;
	}

	/**
	 * Products that list a warning as their own.
	 *
	 * @param int $id Warning ID.
	 * @return int[]
	 */
	public static function product_ids_for( $id ) {
		$candidates = get_posts(
			array(
				'post_type'     => array( 'product', 'product_variation' ),
				'post_status'   => 'any',
				'numberposts'   => -1,
				'fields'        => 'ids',
				'no_found_rows' => true,
				'meta_query'    => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin only.
					array(
						'key'     => '_p65w_ids',
						'value'   => 'i:' . (int) $id . ';',
						'compare' => 'LIKE',
					),
				),
			)
		);
		return array_values(
			array_filter(
				array_map( 'intval', $candidates ),
				function ( $pid ) use ( $id ) {
					return in_array( (int) $id, self::product_ids( $pid ), true );
				}
			)
		);
	}

	/**
	 * Display settings, with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		$defaults = array(
			'display'     => 'full',
			'position'    => 'above',
			'grid_link'   => 1,
			'style'       => 'outline',
			'size'        => 'normal',
			'delete_data' => 0,
		);
		$saved    = get_option( 'p65w_settings', array() );
		return apply_filters( 'p65w_settings', array_merge( $defaults, is_array( $saved ) ? $saved : array() ) );
	}

	/**
	 * Saves display settings.
	 *
	 * @param array $values New values.
	 */
	public static function save_settings( $values ) {
		$saved = get_option( 'p65w_settings', array() );
		update_option( 'p65w_settings', array_merge( is_array( $saved ) ? $saved : array(), $values ) );
		self::bump();
	}
}
