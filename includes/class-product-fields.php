<?php
/**
 * Prop 65 fields on products and categories.
 *
 * @package P65W
 */

namespace P65W;

defined( 'ABSPATH' ) || exit;

/**
 * Product data tab, category field and the Products list column.
 */
class Product_Fields {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_action( 'product_cat_add_form_fields', array( __CLASS__, 'cat_add' ) );
		add_action( 'product_cat_edit_form_fields', array( __CLASS__, 'cat_edit' ) );
		add_action( 'created_product_cat', array( __CLASS__, 'save_cat' ) );
		add_action( 'edited_product_cat', array( __CLASS__, 'save_cat' ) );
		add_filter( 'manage_edit-product_columns', array( __CLASS__, 'column' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'column_value' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Small styles for the product and category screens.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( $screen && in_array( $screen->id, array( 'product', 'edit-product', 'edit-product_cat' ), true ) ) {
			wp_enqueue_style( 'p65w-fields', P65W_URL . 'assets/fields.css', array(), P65W_VERSION );
		}
	}

	/**
	 * Adds the tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tab( $tabs ) {
		$tabs['p65w'] = array(
			'label'    => __( 'Prop 65', 'facilo-prop-65-hazard-notices' ),
			'target'   => 'p65w_product_data',
			'class'    => array(),
			'priority' => 75,
		);
		return $tabs;
	}

	/**
	 * Checkbox list of warnings.
	 *
	 * @param string $name     Field name.
	 * @param int[]  $selected Selected IDs.
	 * @return string
	 */
	private static function checklist( $name, $selected ) {
		$all = Repository::all();
		if ( ! $all ) {
			return '<p class="p65w-f-empty">' . sprintf(
				/* translators: %s: link to the plugin screen */
				esc_html__( 'No warnings yet. %s', 'facilo-prop-65-hazard-notices' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=p65w&tab=warnings&edit=new' ) ) . '">' . esc_html__( 'Add a warning', 'facilo-prop-65-hazard-notices' ) . '</a>'
			) . '</p>';
		}
		$html = '<ul class="p65w-f-list">';
		foreach ( $all as $w ) {
			$html .= '<li><label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . (int) $w['id'] . '"'
				. checked( in_array( (int) $w['id'], $selected, true ), true, false ) . '> ' . esc_html( $w['name'] ) . '</label></li>';
		}
		return $html . '</ul>';
	}

	/**
	 * The product data panel.
	 */
	public static function panel() {
		global $post;
		$pid  = $post ? (int) $post->ID : 0;
		$mode = Repository::product_mode( $pid );
		$cats = array();
		foreach ( wc_get_product_term_ids( $pid, 'product_cat' ) as $tid ) {
			$chain = array_merge( array( (int) $tid ), get_ancestors( $tid, 'product_cat', 'taxonomy' ) );
			foreach ( $chain as $t ) {
				$cats = array_merge( $cats, Repository::term_ids( $t ) );
			}
		}
		$names = array();
		foreach ( array_unique( $cats ) as $id ) {
			$w = Repository::get( $id );
			if ( $w ) {
				$names[] = $w['name'];
			}
		}
		$modes = array(
			'inherit' => __( "Use the category's warnings", 'facilo-prop-65-hazard-notices' ),
			'custom'  => __( 'Use these warnings', 'facilo-prop-65-hazard-notices' ),
			'none'    => __( 'No warning on this product', 'facilo-prop-65-hazard-notices' ),
		);
		echo '<div id="p65w_product_data" class="panel woocommerce_options_panel hidden"><div class="options_group p65w-f">';
		wp_nonce_field( 'p65w_product', 'p65w_product_nonce' );
		foreach ( $modes as $key => $label ) {
			echo '<p class="form-field p65w-f-mode"><label><input type="radio" name="p65w_mode" value="' . esc_attr( $key ) . '"' . checked( $mode, $key, false ) . '> ' . esc_html( $label ) . '</label>';
			if ( 'inherit' === $key ) {
				echo '<span class="description">' . ( $names
					/* translators: %s: warning names */
					? esc_html( sprintf( __( 'From its categories: %s', 'facilo-prop-65-hazard-notices' ), implode( ', ', $names ) ) )
					: esc_html__( 'Its categories have no warning.', 'facilo-prop-65-hazard-notices' ) ) . '</span>';
			}
			echo '</p>';
			if ( 'custom' === $key ) {
				echo wp_kses( self::checklist( 'p65w_ids', Repository::product_ids( $pid ) ), Kses::allowed() );
			}
		}
		echo '<p class="p65w-f-note">' . esc_html__( "You decide which products need a warning. This plugin shows what you set. It isn't legal advice.", 'facilo-prop-65-hazard-notices' ) . '</p>';
		do_action( 'p65w_product_panel', $pid );
		echo '</div></div>';
	}

	/**
	 * Saves the product fields.
	 *
	 * @param \WC_Product $product Product.
	 */
	public static function save_product( $product ) {
		if ( ! isset( $_POST['p65w_product_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['p65w_product_nonce'] ) ), 'p65w_product' ) ) {
			return;
		}
		$mode = isset( $_POST['p65w_mode'] ) ? sanitize_key( wp_unslash( $_POST['p65w_mode'] ) ) : 'inherit';
		$ids  = isset( $_POST['p65w_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['p65w_ids'] ) ) : array();
		Repository::set_product( $product->get_id(), $mode, $ids );
	}

	/**
	 * Category field on the Add form.
	 */
	public static function cat_add() {
		echo '<div class="form-field p65w-f">';
		wp_nonce_field( 'p65w_cat', 'p65w_cat_nonce' );
		echo '<label>' . esc_html__( 'Prop 65 warnings', 'facilo-prop-65-hazard-notices' ) . '</label>';
		echo wp_kses( self::checklist( 'p65w_term_ids', array() ), Kses::allowed() );
		echo '<p class="description">' . esc_html__( 'Products in this category and its subcategories show these warnings.', 'facilo-prop-65-hazard-notices' ) . '</p></div>';
	}

	/**
	 * Category field on the Edit form.
	 *
	 * @param \WP_Term $term Term.
	 */
	public static function cat_edit( $term ) {
		echo '<tr class="form-field p65w-f"><th scope="row">' . esc_html__( 'Prop 65 warnings', 'facilo-prop-65-hazard-notices' ) . '</th><td>';
		wp_nonce_field( 'p65w_cat', 'p65w_cat_nonce' );
		echo wp_kses( self::checklist( 'p65w_term_ids', Repository::term_ids( $term->term_id ) ), Kses::allowed() );
		echo '<p class="description">' . esc_html__( 'Products in this category and its subcategories show these warnings.', 'facilo-prop-65-hazard-notices' ) . '</p></td></tr>';
	}

	/**
	 * Saves the category field.
	 *
	 * @param int $term_id Term ID.
	 */
	public static function save_cat( $term_id ) {
		if ( ! isset( $_POST['p65w_cat_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['p65w_cat_nonce'] ) ), 'p65w_cat' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$ids = isset( $_POST['p65w_term_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['p65w_term_ids'] ) ) : array();
		Repository::set_term_ids( $term_id, $ids );
	}

	/**
	 * Adds the Products list column.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function column( $cols ) {
		$out = array();
		foreach ( $cols as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'product_cat' === $key ) {
				$out['p65w'] = '<span title="' . esc_attr__( 'Prop 65 warnings', 'facilo-prop-65-hazard-notices' ) . '">' . esc_html__( 'Prop 65', 'facilo-prop-65-hazard-notices' ) . '</span>';
			}
		}
		if ( ! isset( $out['p65w'] ) ) {
			$out['p65w'] = esc_html__( 'Prop 65', 'facilo-prop-65-hazard-notices' );
		}
		return $out;
	}

	/**
	 * Column value: symbol and count.
	 *
	 * @param string $col     Column.
	 * @param int    $post_id Product ID.
	 */
	public static function column_value( $col, $post_id ) {
		if ( 'p65w' !== $col ) {
			return;
		}
		$n = count( Resolver::ids( $post_id ) );
		if ( ! $n ) {
			echo '<span class="p65w-col-none" aria-label="' . esc_attr__( 'No warning', 'facilo-prop-65-hazard-notices' ) . '">–</span>';
			return;
		}
		echo wp_kses( '<span class="p65w-col">' . Symbol::svg( 'p65w-col-sym', false ) . ' ' . (int) $n . '</span>', Kses::allowed() );
	}
}
