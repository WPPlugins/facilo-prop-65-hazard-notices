<?php
/**
 * Shows warnings in the shop.
 *
 * @package P65W
 */

namespace P65W;

defined( 'ABSPATH' ) || exit;

/**
 * Product page, grids, shortcode. Loads its CSS and JS only where a warning shows.
 */
class Frontend {

	/**
	 * Products already shown on this page, by place.
	 *
	 * @var array
	 */
	private static $done = array();

	/**
	 * Grid dialogs to print in the footer.
	 *
	 * @var string[]
	 */
	private static $footer = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ) );
		add_action( 'wp', array( __CLASS__, 'maybe_enqueue' ) );
		add_shortcode( 'prop65_warning', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ) );

		$s = Repository::settings();
		if ( 'manual' !== $s['position'] ) {
			$below = 'below' === $s['position'];
			add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'auto' ), $below ? 31 : 29 );
			add_action( $below ? 'woocommerce_after_add_to_cart_form' : 'woocommerce_before_add_to_cart_form', array( __CLASS__, 'auto' ) );
			add_filter( 'render_block_woocommerce/add-to-cart-form', array( __CLASS__, 'block_auto' ), 10, 3 );
			add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( __CLASS__, 'block_auto' ), 10, 3 );
			$hook = apply_filters( 'p65w_custom_hook', '' );
			if ( $hook ) {
				add_action( $hook[0], array( __CLASS__, 'auto' ), $hook[1] );
			}
		}
		if ( $s['grid_link'] ) {
			add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'grid' ), 6 );
			add_filter( 'render_block_woocommerce/product-button', array( __CLASS__, 'block_grid' ), 10, 3 );
		}
	}

	/**
	 * Registers assets.
	 */
	public static function register() {
		wp_register_style( 'p65w', P65W_URL . 'assets/frontend.css', array(), P65W_VERSION );
		wp_register_script(
			'p65w',
			P65W_URL . 'assets/frontend.js',
			array(),
			P65W_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Loads assets in the head on a product page with a warning.
	 */
	public static function maybe_enqueue() {
		if ( function_exists( 'is_product' ) && is_product() && Resolver::ids( get_queried_object_id() ) ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		}
	}

	/**
	 * Loads assets.
	 */
	public static function enqueue() {
		if ( ! wp_style_is( 'p65w', 'registered' ) ) {
			self::register();
		}
		wp_enqueue_style( 'p65w' );
		wp_enqueue_script( 'p65w' );
		do_action( 'p65w_enqueue' );
	}

	/**
	 * Current product ID from the loop or the queried object.
	 *
	 * @return int
	 */
	private static function current_id() {
		global $product;
		if ( $product instanceof \WC_Product ) {
			return $product->get_id();
		}
		$id = get_the_ID();
		return 'product' === get_post_type( $id ) ? (int) $id : 0;
	}

	/**
	 * Product page hook: shows once per product.
	 */
	public static function auto() {
		echo wp_kses( self::product_page( self::current_id() ), Kses::allowed() );
	}

	/**
	 * Block theme: adds the warning to the add to cart block.
	 *
	 * @param string    $content  Block HTML.
	 * @param array     $block    Parsed block.
	 * @param \WP_Block $instance Block instance.
	 * @return string
	 */
	public static function block_auto( $content, $block, $instance = null ) {
		$id   = $instance && ! empty( $instance->context['postId'] ) ? (int) $instance->context['postId'] : self::current_id();
		$html = self::product_page( $id );
		if ( '' === $html ) {
			return $content;
		}
		return 'below' === Repository::settings()['position'] ? $content . $html : $html . $content;
	}

	/**
	 * The product page warning, once per product.
	 *
	 * @param int $product_id Product ID.
	 * @return string
	 */
	public static function product_page( $product_id ) {
		if ( ! $product_id || isset( self::$done[ 'page' . $product_id ] ) ) {
			return '';
		}
		$html = self::render( $product_id, array( 'place' => 'page' ) );
		if ( '' !== $html ) {
			self::$done[ 'page' . $product_id ] = true;
		}
		return $html;
	}

	/**
	 * Shortcode: [prop65_warning product="123" display="full|link"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'product' => 0,
				'display' => '',
			),
			$atts,
			'prop65_warning'
		);
		$id   = $atts['product'] ? absint( $atts['product'] ) : self::current_id();
		if ( isset( self::$done[ 'page' . $id ] ) ) {
			return '';
		}
		$html = self::render( $id, array( 'display' => $atts['display'] ) );
		if ( '' !== $html ) {
			self::$done[ 'page' . $id ] = true;
		}
		return $html;
	}

	/**
	 * Warning HTML for a product.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $args       display: full or link; place: page or block.
	 * @return string
	 */
	public static function render( $product_id, $args = array() ) {
		$items = $product_id ? Resolver::warnings( $product_id ) : array();
		$items = apply_filters( 'p65w_render_items', $items, $product_id, $args );
		$extra = apply_filters( 'p65w_render_extra', '', $product_id, $args );
		if ( ! $items && '' === $extra ) {
			return '';
		}
		self::enqueue();
		$s       = Repository::settings();
		$display = ! empty( $args['display'] ) ? $args['display'] : $s['display'];
		$display = apply_filters( 'p65w_display', $display, $product_id, $args );
		$anchor  = 'p65w-' . (int) $product_id;
		if ( ! $items ) {
			return $extra;
		}
		if ( 'link' === $display ) {
			return '<p class="p65w-linkwrap">' . self::link( $items, '#' . $anchor, $anchor ) . '</p>'
				. self::dialog( $items, $anchor, $s ) . $extra;
		}
		return self::panel( $items, $s, $anchor ) . $extra;
	}

	/**
	 * The panel with one or more warnings.
	 *
	 * @param array  $items    Resolved warnings.
	 * @param array  $settings Display settings.
	 * @param string $id       Element ID, or empty.
	 * @return string
	 */
	public static function panel( $items, $settings, $id = '' ) {
		$attrs = Styles::attrs( $settings );
		$html  = '<div class="' . esc_attr( $attrs['class'] ) . '"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' )
			. ( $attrs['style'] ? ' style="' . esc_attr( $attrs['style'] ) . '"' : '' ) . ' lang="en" translate="no" data-p65w>';
		foreach ( $items as $item ) {
			$html .= self::item( $item['built'], $item['warning'] );
		}
		return $html . '</div>';
	}

	/**
	 * One warning: symbol, English text, other language text.
	 *
	 * @param array $built Output of Wording::build().
	 * @param array $w     Warning settings.
	 * @return string
	 */
	public static function item( $built, $w ) {
		$tags  = array(
			'strong' => array( 'class' => true ),
			'em'     => array(),
			'br'     => array(),
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
		);
		$text  = wp_kses( Wording::html( $built ), $tags );
		$html  = '<div class="p65w-item' . ( $built['symbol'] ? '' : ' p65w-item--nosym' ) . '">';
		$html .= $built['symbol'] ? Symbol::svg() : '';
		$html .= '<div class="p65w-text"><p lang="en">' . $text . '</p>';
		if ( ! empty( $w['extra_lang_text'] ) ) {
			$html .= '<p class="p65w-extra">' . nl2br( esc_html( $w['extra_lang_text'] ) ) . '</p>';
		}
		return $html . '</div></div>';
	}

	/**
	 * The WARNING link, using the first warning's opening words.
	 *
	 * @param array  $items  Resolved warnings.
	 * @param string $href   Link target.
	 * @param string $dialog Dialog ID the link opens.
	 * @return string
	 */
	public static function link( $items, $href, $dialog ) {
		$signal = apply_filters( 'p65w_link_text', self::signal( $items ), $items );
		return '<a class="p65w-link" href="' . esc_url( $href ) . '" data-p65w-open="' . esc_attr( $dialog ) . '" aria-haspopup="dialog" lang="en" translate="no">'
			. Symbol::svg( 'p65w-sym', false ) . '<span>' . esc_html( $signal ) . '</span></a>';
	}

	/**
	 * Opening words for a link, without the colon.
	 *
	 * @param array $items Resolved warnings.
	 * @return string
	 */
	public static function signal( $items ) {
		foreach ( $items as $item ) {
			$signal = $item['warning']['signal'];
			if ( 'legacy' === $item['warning']['form'] ) {
				$signal = 'WARNING';
			}
			return $signal ? $signal : 'WARNING';
		}
		return 'WARNING';
	}

	/**
	 * The dialog the link opens. Without JavaScript, the link's #target shows it in place.
	 *
	 * @param array  $items    Resolved warnings.
	 * @param string $id       Dialog ID.
	 * @param array  $settings Display settings.
	 * @return string
	 */
	public static function dialog( $items, $id, $settings ) {
		return '<dialog class="p65w-dialog" id="' . esc_attr( $id ) . '" aria-label="' . esc_attr__( 'California Proposition 65 warning', 'facilo-prop-65-hazard-notices' ) . '">'
			. self::panel( $items, $settings )
			. '<p class="p65w-close-row"><a class="p65w-close" href="#" data-p65w-close>' . esc_html__( 'Close', 'facilo-prop-65-hazard-notices' ) . '</a></p></dialog>';
	}

	/**
	 * Classic grid: a small WARNING link under the product.
	 */
	public static function grid() {
		echo wp_kses( self::grid_html( self::current_id() ), Kses::allowed() );
	}

	/**
	 * Product Collection block: the link above the product's button.
	 *
	 * @param string    $content  Block HTML.
	 * @param array     $block    Parsed block.
	 * @param \WP_Block $instance Block instance.
	 * @return string
	 */
	public static function block_grid( $content, $block, $instance = null ) {
		$id = $instance && ! empty( $instance->context['postId'] ) ? (int) $instance->context['postId'] : self::current_id();
		if ( function_exists( 'is_product' ) && is_product() && get_queried_object_id() === $id ) {
			return $content;
		}
		return self::grid_html( $id ) . $content;
	}

	/**
	 * Grid link HTML. Goes to the product page, or opens the warning in place with JavaScript.
	 *
	 * @param int $product_id Product ID.
	 * @return string
	 */
	public static function grid_html( $product_id ) {
		if ( ! $product_id || isset( self::$done[ 'grid' . $product_id ] ) ) {
			return '';
		}
		$items = Resolver::warnings( $product_id );
		$items = apply_filters( 'p65w_grid_items', $items, $product_id );
		if ( ! $items ) {
			return '';
		}
		self::enqueue();
		self::$done[ 'grid' . $product_id ] = true;
		$dialog                             = 'p65w-g-' . (int) $product_id;
		self::$footer[]                     = self::dialog( $items, $dialog, Repository::settings() );
		return '<p class="p65w-linkwrap p65w-linkwrap--grid">' . self::link( $items, get_permalink( $product_id ) . '#p65w-' . (int) $product_id, $dialog ) . '</p>';
	}

	/**
	 * Prints grid dialogs.
	 */
	public static function footer() {
		echo wp_kses( implode( '', self::$footer ), Kses::allowed() );
	}
}
