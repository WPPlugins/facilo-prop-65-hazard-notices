<?php
/**
 * Allowed HTML for the plugin's own markup, used to escape it on output.
 *
 * @package P65W
 */

namespace P65W;

defined( 'ABSPATH' ) || exit;

/**
 * One allow-list for wp_kses(), covering every tag and attribute the plugin prints.
 */
class Kses {

	/**
	 * Cached allow-list.
	 *
	 * @var array|null
	 */
	private static $allowed = null;

	/**
	 * Tags and attributes the plugin's markup uses.
	 *
	 * @return array
	 */
	public static function allowed() {
		if ( null !== self::$allowed ) {
			return self::$allowed;
		}
		$common = array(
			'class'            => true,
			'id'               => true,
			'style'            => true,
			'title'            => true,
			'role'             => true,
			'lang'             => true,
			'dir'              => true,
			'hidden'           => true,
			'translate'        => true,
			'aria-label'       => true,
			'aria-hidden'      => true,
			'aria-live'        => true,
			'aria-current'     => true,
			'aria-haspopup'    => true,
			'aria-describedby' => true,
			'aria-expanded'    => true,
			'aria-controls'    => true,
			'data-*'           => true,
		);
		$tags   = array( 'a', 'abbr', 'article', 'aside', 'b', 'br', 'button', 'code', 'datalist', 'dd', 'details', 'dialog', 'div', 'dl', 'dt', 'em', 'fieldset', 'figure', 'figcaption', 'form', 'h1', 'h2', 'h3', 'h4', 'hr', 'i', 'img', 'input', 'label', 'legend', 'li', 'nav', 'ol', 'optgroup', 'option', 'p', 'section', 'select', 'small', 'span', 'strong', 'summary', 'table', 'tbody', 'td', 'textarea', 'tfoot', 'th', 'thead', 'tr', 'u', 'ul' );
		$out    = array();
		foreach ( $tags as $tag ) {
			$out[ $tag ] = $common;
		}
		$out['a']        += array(
			'href'   => true,
			'rel'    => true,
			'target' => true,
		);
		$out['button']   += array(
			'type'     => true,
			'name'     => true,
			'value'    => true,
			'disabled' => true,
		);
		$out['dialog']   += array( 'open' => true );
		$out['details']  += array( 'open' => true );
		$out['form']     += array(
			'action' => true,
			'method' => true,
		);
		$out['img']      += array(
			'src'      => true,
			'alt'      => true,
			'width'    => true,
			'height'   => true,
			'loading'  => true,
			'decoding' => true,
		);
		$out['input']    += array(
			'type'         => true,
			'name'         => true,
			'value'        => true,
			'checked'      => true,
			'disabled'     => true,
			'readonly'     => true,
			'placeholder'  => true,
			'autocomplete' => true,
			'list'         => true,
			'min'          => true,
			'max'          => true,
			'step'         => true,
			'size'         => true,
			'maxlength'    => true,
			'required'     => true,
		);
		$out['label']    += array( 'for' => true );
		$out['option']   += array(
			'value'    => true,
			'selected' => true,
			'disabled' => true,
		);
		$out['optgroup'] += array( 'label' => true );
		$out['select']   += array(
			'name'     => true,
			'multiple' => true,
			'disabled' => true,
			'required' => true,
		);
		$out['textarea'] += array(
			'name'        => true,
			'rows'        => true,
			'cols'        => true,
			'placeholder' => true,
			'readonly'    => true,
			'maxlength'   => true,
		);
		$out['td']       += array( 'colspan' => true );
		$out['th']       += array(
			'scope'   => true,
			'colspan' => true,
		);
		$svg_attrs        = array(
			'class'           => true,
			'role'            => true,
			'aria-hidden'     => true,
			'aria-label'      => true,
			'focusable'       => true,
			'viewbox'         => true,
			'width'           => true,
			'height'          => true,
			'xmlns'           => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linejoin' => true,
			'stroke-linecap'  => true,
		);
		$out['svg']       = $svg_attrs;
		$out['g']         = $svg_attrs;
		$out['title']     = array();
		$out['path']      = $svg_attrs + array( 'd' => true );
		$out['rect']      = $svg_attrs + array(
			'x'  => true,
			'y'  => true,
			'rx' => true,
			'ry' => true,
		);
		$out['circle']    = $svg_attrs + array(
			'cx' => true,
			'cy' => true,
			'r'  => true,
		);
		$out['polygon']   = $svg_attrs + array( 'points' => true );
		self::$allowed    = $out;
		return $out;
	}

	/**
	 * Prints plugin markup through the allow-list.
	 *
	 * @param string $html Markup.
	 */
	public static function out( $html ) {
		echo wp_kses( (string) $html, self::allowed() );
	}
}
