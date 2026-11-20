<?php
/**
 * Looks for the storefront panel.
 *
 * @package P65W
 */

namespace P65W;

defined( 'ABSPATH' ) || exit;

/**
 * Every look takes its colours from the theme unless a style sets its own.
 */
class Styles {

	/**
	 * Looks the shop can pick. Pro adds more through the filter.
	 *
	 * @return array Key => label.
	 */
	public static function presets() {
		return apply_filters(
			'p65w_presets',
			array(
				'outline' => __( 'Bordered', 'facilo-prop-65-hazard-notices' ),
				'tint'    => __( 'Soft panel', 'facilo-prop-65-hazard-notices' ),
				'rule'    => __( 'Lines above and below', 'facilo-prop-65-hazard-notices' ),
			)
		);
	}

	/**
	 * Text sizes.
	 *
	 * @return array Key => label.
	 */
	public static function sizes() {
		return array(
			'normal' => __( 'Same as the page', 'facilo-prop-65-hazard-notices' ),
			'large'  => __( 'A little larger', 'facilo-prop-65-hazard-notices' ),
		);
	}

	/**
	 * Class and style attributes for the panel.
	 *
	 * @param array $settings Display settings.
	 * @return array {class: string, style: string}
	 */
	public static function attrs( $settings ) {
		$style = isset( $settings['style'] ) ? (string) $settings['style'] : 'outline';
		if ( ! isset( self::presets()[ $style ] ) ) {
			$style = 'outline';
		}
		$size  = isset( $settings['size'] ) && 'large' === $settings['size'] ? 'large' : 'normal';
		$attrs = array(
			'class' => 'p65w p65w--' . sanitize_html_class( $style ) . ' p65w--' . $size,
			'style' => '',
		);
		return apply_filters( 'p65w_panel_attrs', $attrs, $settings );
	}
}
