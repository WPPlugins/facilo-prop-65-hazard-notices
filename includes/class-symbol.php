<?php
/**
 * The warning symbol, as inline SVG.
 *
 * @package P65W
 */

namespace P65W;

defined( 'ABSPATH' ) || exit;

/**
 * Black exclamation point in a yellow equilateral triangle with a bold black outline (25603(a)(1)).
 */
class Symbol {

	/**
	 * SVG markup.
	 *
	 * @param string $css_class Class for the svg.
	 * @param bool   $labelled  Whether screen readers announce it.
	 * @return string
	 */
	public static function svg( $css_class = 'p65w-sym', $labelled = true ) {
		$a11y = $labelled
			? 'role="img" aria-label="' . esc_attr__( 'Warning symbol', 'facilo-prop-65-hazard-notices' ) . '"'
			: 'aria-hidden="true" focusable="false"';
		return '<svg class="' . esc_attr( $css_class ) . '" viewBox="0 0 100 88" ' . $a11y . '><path d="M50 6 95 84H5z" fill="#FFD400" stroke="#000" stroke-width="9" stroke-linejoin="miter"/><rect x="45" y="31" width="10" height="29" fill="#000"/><rect x="45" y="65" width="10" height="10" fill="#000"/></svg>';
	}

	/**
	 * Allowed tags for wp_kses when echoing the SVG.
	 *
	 * @return array
	 */
	public static function kses() {
		$common = array(
			'fill'   => true,
			'stroke' => true,
			'x'      => true,
			'y'      => true,
			'width'  => true,
			'height' => true,
		);
		return array(
			'svg'  => array(
				'class'       => true,
				'viewbox'     => true,
				'role'        => true,
				'aria-label'  => true,
				'aria-hidden' => true,
				'focusable'   => true,
			),
			'path' => array_merge(
				$common,
				array(
					'd'               => true,
					'stroke-width'    => true,
					'stroke-linejoin' => true,
				)
			),
			'rect' => $common,
		);
	}
}
