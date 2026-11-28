<?php
/**
 * Plugin Name:       Facilo Prop 65 Hazard Notices for WooCommerce
 * Plugin URI:        https://facilo.es/proyectos/prop-65-warnings/
 * Description:       Shows California's Proposition 65 warning on the right products, in the official wording, before the sale.
 * Version:           1.0.2
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Facilo
 * Author URI:        https://facilo.es
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       facilo-prop-65-hazard-notices
 * WC requires at least: 9.0
 * WC tested up to:   11.2
 *
 * @package P65W
 */

defined( 'ABSPATH' ) || exit;

define( 'P65W_VERSION', '1.0.2' );
define( 'P65W_FILE', __FILE__ );
define( 'P65W_DIR', plugin_dir_path( __FILE__ ) );
define( 'P65W_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	function ( $class_name ) {
		if ( 0 !== strpos( $class_name, 'P65W\\' ) || 0 === strpos( $class_name, 'P65W\\Pro\\' ) ) {
			return;
		}
		$file = P65W_DIR . 'includes/class-' . strtolower( str_replace( '_', '-', substr( $class_name, 5 ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		P65W\Repository::init();
		P65W\Resolver::init();
		P65W\Frontend::init();
		P65W\Block::init();
		if ( is_admin() ) {
			P65W\Admin::init();
			P65W\Product_Fields::init();
		}
		do_action( 'p65w_loaded' );
	}
);
