<?php
/**
 * Builds the warning text from a warning's settings. Pure: no WordPress calls
 * except wp_kses for the exact form, so it can be unit tested on its own.
 *
 * @package P65W
 */

namespace P65W;

defined( 'ABSPATH' ) || exit;

/**
 * Warning wording, as set out in 27 CCR 25603 and 25607.2.
 */
class Wording {

	const URL      = 'www.P65Warnings.ca.gov';
	const URL_FOOD = 'www.P65Warnings.ca.gov/food';

	const ERR_CHEM  = 'Add the name of at least one chemical.';
	const ERR_SHORT = 'The short form takes one chemical for each hazard.';
	const ERR_EXACT = 'Paste the warning text.';

	/**
	 * Default settings for a warning.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'kind'            => 'consumer',
			'form'            => 'full',
			'hazard'          => 'cancer',
			'chem_cancer'     => array(),
			'chem_repro'      => array(),
			'short_style'     => 1,
			'signal'          => 'WARNING',
			'exact_text'      => '',
			'exact_symbol'    => false,
			'extra_lang_text' => '',
		);
	}

	/**
	 * Cleans a list of chemical names.
	 *
	 * @param mixed $list Names as an array or a comma separated string.
	 * @return string[]
	 */
	public static function clean_list( $list ) {
		if ( is_string( $list ) ) {
			$list = explode( ',', $list );
		}
		$out = array();
		foreach ( (array) $list as $name ) {
			$name = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $name ) ) );
			if ( '' !== $name && ! in_array( $name, $out, true ) ) {
				$out[] = $name;
			}
		}
		return $out;
	}

	/**
	 * Joins names as "A", "A and B" or "A, B and C".
	 *
	 * @param string[] $names Names.
	 * @return string
	 */
	public static function join( $names ) {
		$names = array_values( $names );
		$count = count( $names );
		if ( $count < 2 ) {
			return $count ? $names[0] : '…';
		}
		return implode( ', ', array_slice( $names, 0, -1 ) ) . ' and ' . $names[ $count - 1 ];
	}

	/**
	 * Checks a warning and returns the first error, or an empty string.
	 *
	 * @param array $w Warning settings.
	 * @return string
	 */
	public static function validate( $w ) {
		$w = self::normalise( $w );
		if ( 'exact' === $w['form'] ) {
			return '' === trim( wp_strip_all_tags( $w['exact_text'] ) ) ? self::ERR_EXACT : '';
		}
		if ( 'legacy' === $w['form'] ) {
			return '';
		}
		$needs = self::needs( $w['hazard'] );
		foreach ( $needs as $key ) {
			if ( ! $w[ $key ] ) {
				return self::ERR_CHEM;
			}
		}
		if ( 'short' === $w['form'] ) {
			foreach ( $needs as $key ) {
				if ( count( $w[ $key ] ) > 1 ) {
					return self::ERR_SHORT;
				}
			}
		}
		return '';
	}

	/**
	 * Which chemical lists a hazard needs.
	 *
	 * @param string $hazard Hazard key.
	 * @return string[]
	 */
	public static function needs( $hazard ) {
		switch ( $hazard ) {
			case 'repro':
				return array( 'chem_repro' );
			case 'both_two':
				return array( 'chem_cancer', 'chem_repro' );
			default:
				return array( 'chem_cancer' );
		}
	}

	/**
	 * Fills in missing keys and cleans values.
	 *
	 * @param array $w Warning settings.
	 * @return array
	 */
	public static function normalise( $w ) {
		$w = array_merge( self::defaults(), (array) $w );
		if ( ! in_array( $w['kind'], array( 'consumer', 'food' ), true ) ) {
			$w['kind'] = 'consumer';
		}
		if ( ! in_array( $w['form'], array( 'full', 'short', 'legacy', 'exact' ), true ) ) {
			$w['form'] = 'full';
		}
		if ( 'food' === $w['kind'] && 'legacy' === $w['form'] ) {
			$w['form'] = 'full';
		}
		if ( ! in_array( $w['hazard'], array( 'cancer', 'repro', 'both_two', 'both_one' ), true ) ) {
			$w['hazard'] = 'cancer';
		}
		if ( ! in_array( $w['signal'], array( 'WARNING', 'CA WARNING', 'CALIFORNIA WARNING' ), true ) ) {
			$w['signal'] = 'WARNING';
		}
		$w['short_style'] = 2 === (int) $w['short_style'] ? 2 : 1;
		$w['chem_cancer'] = self::clean_list( $w['chem_cancer'] );
		$w['chem_repro']  = self::clean_list( $w['chem_repro'] );
		return $w;
	}

	/**
	 * Builds the warning.
	 *
	 * @param array $w Warning settings.
	 * @return array {symbol: bool, signal: string, body: string, source: string, error: string}
	 */
	public static function build( $w ) {
		$w    = self::normalise( $w );
		$food = 'food' === $w['kind'];
		$out  = array(
			'symbol' => ! $food,
			'signal' => $w['signal'],
			'body'   => '',
			'source' => '',
			'error'  => self::validate( $w ),
		);

		if ( 'exact' === $w['form'] ) {
			$out['symbol'] = $food ? false : (bool) $w['exact_symbol'];
			$out['signal'] = '';
			$out['body']   = trim( wp_kses( $w['exact_text'], self::exact_tags() ) );
			$out['source'] = 'Your own wording, shown as pasted';
			return $out;
		}

		$h = $w['hazard'];
		$x = array(
			'cancer'   => 'A',
			'repro'    => 'B',
			'both_two' => 'C',
			'both_one' => 'D',
		);

		if ( 'legacy' === $w['form'] ) {
			$labels        = array(
				'cancer'   => 'Cancer',
				'repro'    => 'Reproductive Harm',
				'both_two' => 'Cancer and Reproductive Harm',
				'both_one' => 'Cancer and Reproductive Harm',
			);
			$out['signal'] = 'WARNING';
			$out['body']   = $labels[ $h ] . ' -- ' . self::URL . '.';
			$out['source'] = '27 CCR 25603(c)(2)(' . ( 'both_one' === $h ? 'C' : $x[ $h ] ) . ')';
			return $out;
		}

		$c = $w['chem_cancer'];
		$r = $w['chem_repro'];
		$u = $food ? self::URL_FOOD : self::URL;

		if ( 'short' === $w['form'] ) {
			$s1            = array(
				'cancer'   => 'Cancer risk from exposure to {C}. See {U}.',
				'repro'    => 'Risk of reproductive harm from exposure to {R}. See {U}.',
				'both_two' => 'Risk of cancer from exposure to {C} and reproductive harm from exposure to {R}. See {U}.',
				'both_one' => 'Risk of cancer and reproductive harm from exposure to {X}. See {U}.',
			);
			$s2            = array(
				'cancer'   => 'Can expose you to {C}, a carcinogen. See {U}.',
				'repro'    => 'Can expose you to {R}, a reproductive toxicant. See {U}.',
				'both_two' => 'Can expose you to {C}, a carcinogen, and {R}, a reproductive toxicant. See {U}.',
				'both_one' => 'Can expose you to {X}, a carcinogen and reproductive toxicant. See {U}.',
			);
			$tpl           = 2 === $w['short_style'] ? $s2[ $h ] : $s1[ $h ];
			$out['body']   = strtr(
				$tpl,
				array(
					'{C}' => self::first( $c ),
					'{R}' => self::first( $r ),
					'{X}' => self::first( $c ),
					'{U}' => $u,
				)
			);
			$out['source'] = $food
				? '27 CCR 25607.2(b)(2)(' . $x[ $h ] . ')' . $w['short_style']
				: '27 CCR 25603(b)(3)(' . $x[ $h ] . ')' . $w['short_style'];
			return $out;
		}

		$start  = $food ? 'Consuming this product' : 'This product';
		$cancer = 'known to the State of California to cause cancer';
		$repro  = 'known to the State of California to cause birth defects or other reproductive harm';
		$both   = 'known to the State of California to cause cancer and birth defects or other reproductive harm';
		$more   = ' For more information go to ' . $u . '.';

		switch ( $h ) {
			case 'repro':
				$body = $start . ' can expose you to ' . self::inc( $r ) . self::join( $r ) . ', which ' . self::is( $r ) . ' ' . $repro . '.';
				$src  = $food ? '27 CCR 25607.2(a)(3)' : '27 CCR 25603(a)(2)(B)';
				break;
			case 'both_two':
				$body = $start . ' can expose you to chemicals including ' . self::join( $c ) . ', which ' . self::is( $c ) . ' ' . $cancer
					. ( $food ? '' : ',' )
					. ' and ' . self::join( $r ) . ', which ' . self::is( $r ) . ' ' . $repro . '.';
				$src  = $food ? '27 CCR 25607.2(a)(4)' : '27 CCR 25603(a)(2)(C)';
				break;
			case 'both_one':
				$body = $start . ' can expose you to ' . self::inc( $c ) . self::join( $c ) . ', which ' . self::is( $c ) . ' ' . $both . '.';
				$src  = $food ? '27 CCR 25607.2(a)(5)' : '27 CCR 25603(a)(2)(D)';
				break;
			default:
				$body = $start . ' can expose you to ' . self::inc( $c ) . self::join( $c ) . ', which ' . self::is( $c ) . ' ' . $cancer . '.';
				$src  = $food ? '27 CCR 25607.2(a)(2)' : '27 CCR 25603(a)(2)(A)';
		}
		$out['body']   = $body . $more;
		$out['source'] = $src;
		return $out;
	}

	/**
	 * Builds the warning as safe HTML: bold signal word, body, address as a link.
	 *
	 * @param array $built Output of build().
	 * @return string
	 */
	public static function html( $built ) {
		$body = $built['body'];
		if ( '' !== $built['signal'] ) {
			$body = esc_html( $body );
		}
		$body = preg_replace_callback(
			'#(?<![/">\w.])(www\.P65Warnings\.ca\.gov(?:/food)?)#',
			function ( $m ) {
				return '<a href="https://' . esc_attr( $m[1] ) . '" target="_blank" rel="noopener">' . $m[1] . '</a>';
			},
			$body
		);
		if ( '' === $built['signal'] ) {
			return $body;
		}
		return '<strong class="p65w-signal">' . esc_html( $built['signal'] ) . ':</strong> ' . $body;
	}

	/**
	 * Tags allowed in exact text.
	 *
	 * @return array
	 */
	public static function exact_tags() {
		return array(
			'strong' => array(),
			'em'     => array(),
			'br'     => array(),
			'a'      => array( 'href' => array() ),
		);
	}

	/**
	 * First name in a list, or a placeholder.
	 *
	 * @param string[] $names Names.
	 * @return string
	 */
	private static function first( $names ) {
		return $names ? $names[0] : '…';
	}

	/**
	 * "chemicals including " for two or more names.
	 *
	 * @param string[] $names Names.
	 * @return string
	 */
	private static function inc( $names ) {
		return count( $names ) > 1 ? 'chemicals including ' : '';
	}

	/**
	 * "is" or "are".
	 *
	 * @param string[] $names Names.
	 * @return string
	 */
	private static function is( $names ) {
		return count( $names ) > 1 ? 'are' : 'is';
	}
}
