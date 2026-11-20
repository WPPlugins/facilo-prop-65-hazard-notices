<?php
/**
 * Works out which warnings apply to a product.
 *
 * @package P65W
 */

namespace P65W;

defined( 'ABSPATH' ) || exit;

/**
 * Product rules first, then the product's categories and their parents.
 */
class Resolver {

	/**
	 * Results for this request.
	 *
	 * @var array
	 */
	private static $memo = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'update_option_p65w_gen', array( __CLASS__, 'flush' ) );
	}

	/**
	 * Forgets results for this request.
	 */
	public static function flush() {
		self::$memo = array();
	}

	/**
	 * Warning IDs for a product, and for a variation when Pro handles them.
	 *
	 * @param int $product_id   Product ID.
	 * @param int $variation_id Variation ID, or 0.
	 * @return int[]
	 */
	public static function ids( $product_id, $variation_id = 0 ) {
		$product_id   = (int) $product_id;
		$variation_id = (int) $variation_id;
		if ( ! $variation_id && 'product_variation' === get_post_type( $product_id ) ) {
			$variation_id = $product_id;
			$product_id   = (int) wp_get_post_parent_id( $product_id );
		}
		$key = Repository::gen() . ':' . $product_id . ':' . $variation_id;
		if ( isset( self::$memo[ $key ] ) ) {
			return self::$memo[ $key ];
		}
		$ids = wp_cache_get( $key, 'p65w' );
		if ( ! is_array( $ids ) ) {
			$ids = self::compute( $product_id, $variation_id );
			wp_cache_set( $key, $ids, 'p65w', DAY_IN_SECONDS );
		}
		self::$memo[ $key ] = $ids;
		return $ids;
	}

	/**
	 * The rules.
	 *
	 * @param int $product_id   Product ID.
	 * @param int $variation_id Variation ID, or 0.
	 * @return int[]
	 */
	private static function compute( $product_id, $variation_id ) {
		if ( $variation_id ) {
			$own = apply_filters( 'p65w_variation_ids', null, $variation_id, $product_id );
			if ( is_array( $own ) ) {
				return self::existing( $own );
			}
		}
		$mode = Repository::product_mode( $product_id );
		if ( 'none' === $mode ) {
			return array();
		}
		if ( 'custom' === $mode ) {
			return self::existing( Repository::product_ids( $product_id ) );
		}
		$ids   = array();
		$terms = wc_get_product_term_ids( $product_id, 'product_cat' );
		foreach ( $terms as $term_id ) {
			$chain = array_merge( array( (int) $term_id ), array_map( 'intval', get_ancestors( $term_id, 'product_cat', 'taxonomy' ) ) );
			foreach ( $chain as $tid ) {
				$ids = array_merge( $ids, Repository::term_ids( $tid ) );
			}
		}
		$ids = array_values( array_unique( $ids ) );
		sort( $ids );
		return self::existing( $ids );
	}

	/**
	 * Drops IDs of warnings that no longer exist.
	 *
	 * @param int[] $ids Warning IDs.
	 * @return int[]
	 */
	private static function existing( $ids ) {
		$out = array();
		foreach ( array_unique( array_map( 'intval', $ids ) ) as $id ) {
			if ( $id && Repository::get( $id ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	/**
	 * Built warnings for a product, ready to show.
	 *
	 * @param int $product_id   Product ID.
	 * @param int $variation_id Variation ID, or 0.
	 * @return array[] Each with id, rev, warning settings and built text.
	 */
	public static function warnings( $product_id, $variation_id = 0 ) {
		$out = array();
		foreach ( self::ids( $product_id, $variation_id ) as $id ) {
			$w = Repository::get( $id );
			if ( ! $w ) {
				continue;
			}
			$built = Wording::build( $w );
			if ( $built['error'] ) {
				continue;
			}
			$out[] = array(
				'id'      => $id,
				'rev'     => $w['rev'],
				'warning' => $w,
				'built'   => $built,
			);
		}
		return $out;
	}

	/**
	 * Every product a warning reaches, and those excluded from it.
	 *
	 * @param int[] $term_ids    Categories the warning is on.
	 * @param int[] $product_ids Products that list it as their own.
	 * @param int   $warning_id  Warning ID, or 0 for an unsaved warning.
	 * @return array {covered: int[], excluded: int[]}
	 */
	public static function reach( $term_ids, $product_ids, $warning_id = 0 ) {
		$covered  = array();
		$excluded = array();
		if ( $term_ids ) {
			$in_cats = get_posts(
				array(
					'post_type'     => 'product',
					'post_status'   => 'publish',
					'numberposts'   => -1,
					'fields'        => 'ids',
					'no_found_rows' => true,
					'tax_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- admin only.
						array(
							'taxonomy'         => 'product_cat',
							'terms'            => array_map( 'intval', $term_ids ),
							'include_children' => true,
						),
					),
				)
			);
			update_meta_cache( 'post', $in_cats );
			foreach ( $in_cats as $pid ) {
				$mode = Repository::product_mode( $pid );
				if ( 'inherit' === $mode ) {
					$covered[] = (int) $pid;
				} elseif ( 'none' === $mode || ! in_array( (int) $warning_id, Repository::product_ids( $pid ), true ) ) {
					$excluded[] = (int) $pid;
				}
			}
		}
		foreach ( $product_ids as $pid ) {
			if ( 'publish' === get_post_status( $pid ) ) {
				$covered[] = (int) $pid;
			}
		}
		$covered  = array_values( array_unique( $covered ) );
		$excluded = array_values( array_diff( array_unique( $excluded ), $covered ) );
		return array(
			'covered'  => $covered,
			'excluded' => $excluded,
		);
	}
}
