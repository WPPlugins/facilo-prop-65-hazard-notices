<?php
/**
 * The Prop 65 Warning block.
 *
 * @package P65W
 */

namespace P65W;

defined( 'ABSPATH' ) || exit;

/**
 * Dynamic block, for block themes and page builders.
 */
class Block {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Registers the block.
	 */
	public static function register() {
		register_block_type(
			P65W_DIR . 'blocks/warning',
			array( 'render_callback' => array( __CLASS__, 'render' ) )
		);
		wp_set_script_translations( 'prop-65-warnings-warning-editor-script', 'facilo-prop-65-hazard-notices' );
	}

	/**
	 * Server render.
	 *
	 * @param array     $attributes Block attributes.
	 * @param string    $content    Inner content.
	 * @param \WP_Block $block      Block instance.
	 * @return string
	 */
	public static function render( $attributes, $content = '', $block = null ) {
		$id = ! empty( $attributes['productId'] ) ? (int) $attributes['productId'] : 0;
		if ( ! $id && $block && ! empty( $block->context['postId'] ) && 'product' === get_post_type( (int) $block->context['postId'] ) ) {
			$id = (int) $block->context['postId'];
		}
		if ( ! $id ) {
			global $product;
			$id = $product instanceof \WC_Product ? $product->get_id() : 0;
		}
		$is_rest = defined( 'REST_REQUEST' ) && REST_REQUEST;
		$html    = $is_rest
			? Frontend::render( $id, array( 'display' => isset( $attributes['display'] ) ? $attributes['display'] : '' ) )
			: Frontend::shortcode(
				array(
					'product' => $id,
					'display' => isset( $attributes['display'] ) ? $attributes['display'] : '',
				)
			);
		if ( '' === $html ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}
}
