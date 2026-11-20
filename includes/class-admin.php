<?php
/**
 * The plugin's screens under WooCommerce.
 *
 * @package P65W
 */

namespace P65W;

defined( 'ABSPATH' ) || exit;

/**
 * Overview, Warnings, Display, Help and Pro.
 */
class Admin {

	const PAGE    = 'p65w';
	const CAP     = 'manage_woocommerce';
	const PRO_URL = 'https://checkout.freemius.com/plugin/44793/plan/78946/';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_p65w_save_warning', array( __CLASS__, 'save_warning' ) );
		add_action( 'admin_post_p65w_delete_warning', array( __CLASS__, 'delete_warning' ) );
		add_action( 'admin_post_p65w_save_display', array( __CLASS__, 'save_display' ) );
		add_action( 'wp_ajax_p65w_preview', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'wp_ajax_p65w_search', array( __CLASS__, 'ajax_search' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( P65W_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'facilo-prop-65-hazard-notices' ) . '</a>' );
		return $links;
	}

	/**
	 * Adds the menu item.
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Prop 65 Warnings', 'facilo-prop-65-hazard-notices' ),
			__( 'Prop 65 Warnings', 'facilo-prop-65-hazard-notices' ),
			self::CAP,
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * A link to one of the plugin's screens.
	 *
	 * @param string $tab  Tab.
	 * @param array  $args More query args.
	 * @return string
	 */
	public static function url( $tab = 'overview', $args = array() ) {
		return add_query_arg(
			array_merge(
				array(
					'page' => self::PAGE,
					'tab'  => $tab,
				),
				$args
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Tabs, as slug => label. Pro removes 'pro' and adds its own.
	 *
	 * @return array
	 */
	public static function tabs() {
		return apply_filters(
			'p65w_tabs',
			array(
				'overview' => __( 'Overview', 'facilo-prop-65-hazard-notices' ),
				'warnings' => __( 'Warnings', 'facilo-prop-65-hazard-notices' ),
				'display'  => __( 'Display', 'facilo-prop-65-hazard-notices' ),
				'help'     => __( 'Help', 'facilo-prop-65-hazard-notices' ),
				'pro'      => __( 'Pro', 'facilo-prop-65-hazard-notices' ),
			)
		);
	}

	/**
	 * Current tab.
	 *
	 * @return string
	 */
	private static function tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
		return isset( self::tabs()[ $tab ] ) ? $tab : 'overview';
	}

	/**
	 * Loads CSS and JS on the plugin's own screen only.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		if ( 'woocommerce_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'p65w-front', P65W_URL . 'assets/frontend.css', array(), P65W_VERSION );
		wp_enqueue_style( 'p65w-admin', P65W_URL . 'assets/admin.css', array( 'p65w-front' ), P65W_VERSION );
		wp_enqueue_script( 'p65w-front', P65W_URL . 'assets/frontend.js', array(), P65W_VERSION, true );
		wp_enqueue_script( 'p65w-admin', P65W_URL . 'assets/admin.js', array( 'wp-i18n' ), P65W_VERSION, true );
		wp_set_script_translations( 'p65w-admin', 'facilo-prop-65-hazard-notices' );
		wp_localize_script(
			'p65w-admin',
			'p65wAdmin',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'p65w_ajax' ),
			)
		);
		do_action( 'p65w_admin_assets' );
	}

	/**
	 * The screen.
	 */
	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$tab = self::tab();
		echo '<div class="wrap p65w-admin"><div class="p65w-page">';
		echo '<div class="p65w-top"><div><h1>' . esc_html__( 'Prop 65 Warnings', 'facilo-prop-65-hazard-notices' ) . '</h1>';
		echo '<p class="p65w-lead">' . esc_html__( "Show California's warning on the right products, before the sale.", 'facilo-prop-65-hazard-notices' ) . '</p></div>';
		echo '<nav class="p65w-tabs" aria-label="' . esc_attr__( 'Prop 65 Warnings', 'facilo-prop-65-hazard-notices' ) . '">';
		foreach ( self::tabs() as $slug => $label ) {
			echo '<a href="' . esc_url( self::url( $slug ) ) . '"' . ( $slug === $tab ? ' class="cur" aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav></div>';
		echo '<hr class="wp-header-end">';
		self::messages();
		switch ( $tab ) {
			case 'warnings':
				self::warnings_tab();
				break;
			case 'display':
				self::display_tab();
				break;
			case 'help':
				self::help_tab();
				break;
			case 'pro':
				self::pro_tab();
				break;
			case 'overview':
				self::overview_tab();
				break;
			default:
				do_action( 'p65w_tab_' . $tab );
		}
		echo '<p class="p65w-note">' . esc_html__( "You decide which products need a warning. This plugin shows what you set. It isn't legal advice.", 'facilo-prop-65-hazard-notices' ) . '</p>';
		echo '</div></div>';
	}

	/**
	 * Messages after a save, on this screen only.
	 */
	private static function messages() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
		$msg = isset( $_GET['p65w_msg'] ) ? sanitize_key( wp_unslash( $_GET['p65w_msg'] ) ) : '';
		$err = isset( $_GET['p65w_err'] ) ? sanitize_key( wp_unslash( $_GET['p65w_err'] ) ) : '';
		// phpcs:enable
		$texts = array(
			'saved'    => __( 'Warning saved.', 'facilo-prop-65-hazard-notices' ),
			'deleted'  => __( 'Warning deleted.', 'facilo-prop-65-hazard-notices' ),
			'settings' => __( 'Settings saved.', 'facilo-prop-65-hazard-notices' ),
		);
		$texts = apply_filters( 'p65w_messages', $texts );
		if ( isset( $texts[ $msg ] ) ) {
			echo '<div class="p65w-msg" role="status">' . esc_html( $texts[ $msg ] ) . '</div>';
		}
		$errors = array_values( self::errors() );
		if ( '' !== $err && isset( $errors[ (int) substr( $err, 1 ) ] ) ) {
			echo '<div class="p65w-msg p65w-msg--err" role="alert">' . esc_html( $errors[ (int) substr( $err, 1 ) ] ) . '</div>';
		}
	}

	/**
	 * Products and categories a warning covers.
	 *
	 * @param int $id Warning ID.
	 * @return array
	 */
	public static function reach_of( $id ) {
		return Resolver::reach( Repository::category_ids_for( $id ), Repository::product_ids_for( $id ), $id );
	}

	/**
	 * Overview tab.
	 */
	private static function overview_tab() {
		$all = Repository::all();
		if ( ! $all ) {
			echo wp_kses( '<div class="p65w-card p65w-empty">' . Symbol::svg( 'p65w-empty-sym', false ), Kses::allowed() );
			echo '<h2>' . esc_html__( 'Add your first warning.', 'facilo-prop-65-hazard-notices' ) . '</h2>';
			echo '<p>' . esc_html__( "It takes about two minutes. You'll need the name of at least one chemical, which your manufacturer or supplier can give you.", 'facilo-prop-65-hazard-notices' ) . '</p>';
			echo '<a class="p65w-btn" href="' . esc_url( self::url( 'warnings', array( 'edit' => 'new' ) ) ) . '">' . esc_html__( 'Add a warning', 'facilo-prop-65-hazard-notices' ) . '</a></div>';
			do_action( 'p65w_overview_cards', array() );
			return;
		}
		$products = array();
		$cats     = array();
		foreach ( $all as $w ) {
			$r        = self::reach_of( $w['id'] );
			$products = array_merge( $products, $r['covered'] );
			$cats     = array_merge( $cats, Repository::category_ids_for( $w['id'] ) );
		}
		$products = array_values( array_unique( $products ) );
		$cats     = array_unique( $cats );
		echo '<div class="p65w-stats">';
		/* translators: %s: number */
		echo '<span>' . wp_kses_post( sprintf( _n( '<b>%s</b> warning', '<b>%s</b> warnings', count( $all ), 'facilo-prop-65-hazard-notices' ), number_format_i18n( count( $all ) ) ) ) . '</span>';
		/* translators: %s: number */
		echo '<span>' . wp_kses_post( sprintf( _n( '<b>%s</b> product', '<b>%s</b> products', count( $products ), 'facilo-prop-65-hazard-notices' ), number_format_i18n( count( $products ) ) ) ) . '</span>';
		/* translators: %s: number */
		echo '<span>' . wp_kses_post( sprintf( _n( '<b>%s</b> category', '<b>%s</b> categories', count( $cats ), 'facilo-prop-65-hazard-notices' ), number_format_i18n( count( $cats ) ) ) ) . '</span>';
		echo '<a class="p65w-btn p65w-btn--sm" href="' . esc_url( self::url( 'warnings', array( 'edit' => 'new' ) ) ) . '">' . esc_html__( 'Add a warning', 'facilo-prop-65-hazard-notices' ) . '</a></div>';
		do_action( 'p65w_overview_cards', $all );
		self::warning_list( $all );
		echo '<div class="p65w-card"><div class="p65w-wallhead"><h2>' . esc_html__( 'Where your warnings show', 'facilo-prop-65-hazard-notices' ) . '</h2></div>';
		echo wp_kses( self::wall( $products, array(), 0 ), Kses::allowed() );
		echo '</div>';
	}

	/**
	 * Cards for each warning.
	 *
	 * @param array[] $all Warnings.
	 */
	private static function warning_list( $all ) {
		echo '<div class="p65w-list">';
		foreach ( $all as $w ) {
			$built = Wording::build( $w );
			$r     = self::reach_of( $w['id'] );
			$cats  = array();
			foreach ( Repository::category_ids_for( $w['id'] ) as $tid ) {
				$term = get_term( $tid, 'product_cat' );
				if ( $term && ! is_wp_error( $term ) ) {
					$cats[] = $term->name;
				}
			}
			echo '<article class="p65w-wcard"><div class="p65w-wcard-main"><h3><a href="' . esc_url( self::url( 'warnings', array( 'edit' => $w['id'] ) ) ) . '">' . esc_html( $w['name'] ) . '</a></h3>';
			echo '<p class="p65w-wcard-text" lang="en">' . esc_html( wp_strip_all_tags( Wording::html( $built ) ) ) . '</p>';
			echo '<p class="p65w-wcard-meta">';
			/* translators: %s: number of products */
			echo esc_html( sprintf( _n( '%s product', '%s products', count( $r['covered'] ), 'facilo-prop-65-hazard-notices' ), number_format_i18n( count( $r['covered'] ) ) ) );
			if ( $cats ) {
				echo ' · ' . esc_html( implode( ', ', $cats ) );
			}
			echo ' · ' . esc_html( self::source_label( $built['source'] ) ) . '</p></div>';
			echo '<div class="p65w-wcard-act"><a class="p65w-btn p65w-btn--ghost" href="' . esc_url( self::url( 'warnings', array( 'edit' => $w['id'] ) ) ) . '">' . esc_html__( 'Edit', 'facilo-prop-65-hazard-notices' ) . '</a>';
			echo '<a class="p65w-del" href="' . esc_url( self::url( 'warnings', array( 'delete' => $w['id'] ) ) ) . '">' . esc_html__( 'Delete', 'facilo-prop-65-hazard-notices' ) . '</a></div></article>';
		}
		echo '</div>';
	}

	/**
	 * "Wording from 27 CCR § 25603(a)(2)(A)".
	 *
	 * @param string $source Source from Wording::build().
	 * @return string
	 */
	public static function source_label( $source ) {
		if ( 0 !== strpos( $source, '27 CCR ' ) ) {
			return $source;
		}
		/* translators: %s: section, like 25603(a)(2)(A) */
		return sprintf( __( 'Wording from 27 CCR § %s', 'facilo-prop-65-hazard-notices' ), substr( $source, 7 ) );
	}

	/**
	 * Warnings tab: the list, the editor, or a delete check.
	 */
	private static function warnings_tab() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- navigation only.
		$edit   = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : '';
		$delete = isset( $_GET['delete'] ) ? absint( $_GET['delete'] ) : 0;
		// phpcs:enable
		if ( $delete && Repository::get( $delete ) ) {
			self::delete_check( $delete );
			return;
		}
		if ( '' !== $edit ) {
			self::editor( 'new' === $edit ? 0 : absint( $edit ) );
			return;
		}
		$all = Repository::all();
		echo '<div class="p65w-stats"><a class="p65w-btn p65w-btn--sm" href="' . esc_url( self::url( 'warnings', array( 'edit' => 'new' ) ) ) . '">' . esc_html__( 'Add a warning', 'facilo-prop-65-hazard-notices' ) . '</a></div>';
		if ( ! $all ) {
			echo '<div class="p65w-card p65w-empty"><h2>' . esc_html__( 'Add your first warning.', 'facilo-prop-65-hazard-notices' ) . '</h2>';
			echo '<p>' . esc_html__( "It takes about two minutes. You'll need the name of at least one chemical, which your manufacturer or supplier can give you.", 'facilo-prop-65-hazard-notices' ) . '</p></div>';
			return;
		}
		self::warning_list( $all );
	}

	/**
	 * Asks before deleting.
	 *
	 * @param int $id Warning ID.
	 */
	private static function delete_check( $id ) {
		$w = Repository::get( $id );
		$r = self::reach_of( $id );
		echo '<form class="p65w-card p65w-confirm" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		/* translators: %s: warning name */
		echo '<h2>' . esc_html( sprintf( __( 'Delete "%s"?', 'facilo-prop-65-hazard-notices' ), $w['name'] ) ) . '</h2>';
		/* translators: %s: number of products */
		echo '<p>' . esc_html( sprintf( _n( 'It comes off %s product, and its categories.', 'It comes off %s products, and their categories.', count( $r['covered'] ), 'facilo-prop-65-hazard-notices' ), number_format_i18n( count( $r['covered'] ) ) ) ) . '</p>';
		echo '<input type="hidden" name="action" value="p65w_delete_warning"><input type="hidden" name="id" value="' . (int) $id . '">';
		wp_nonce_field( 'p65w_delete_' . $id );
		echo '<button class="p65w-btn p65w-btn--danger" type="submit">' . esc_html__( 'Delete warning', 'facilo-prop-65-hazard-notices' ) . '</button> ';
		echo '<a class="p65w-btn p65w-btn--ghost" href="' . esc_url( self::url( 'warnings' ) ) . '">' . esc_html__( 'Keep it', 'facilo-prop-65-hazard-notices' ) . '</a></form>';
	}

	/**
	 * A radio card.
	 *
	 * @param string $name    Field name.
	 * @param string $value   Value.
	 * @param string $current Current value.
	 * @param string $title   Bold title.
	 * @param string $text    Help line.
	 * @param string $attrs   Extra attributes for the wrapper, already escaped.
	 * @return string
	 */
	private static function opt( $name, $value, $current, $title, $text = '', $attrs = '' ) {
		return '<label class="p65w-opt' . ( '' === $text ? ' tight' : '' ) . '"' . $attrs . '><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . checked( (string) $current, (string) $value, false ) . '>'
			. '<span><b>' . esc_html( $title ) . '</b>' . ( '' !== $text ? '<span>' . esc_html( $text ) . '</span>' : '' ) . '</span></label>';
	}

	/**
	 * The warning editor with its live preview.
	 *
	 * @param int $id Warning ID, or 0 for a new one.
	 */
	private static function editor( $id ) {
		$w = $id ? Repository::get( $id ) : null;
		if ( ! $w ) {
			$id = 0;
			$w  = array_merge( Wording::defaults(), array( 'name' => '' ) );
		}
		$terms    = $id ? Repository::category_ids_for( $id ) : array();
		$products = $id ? Repository::product_ids_for( $id ) : array();
		$reach    = $id ? Resolver::reach( $terms, $products, $id ) : array(
			'covered'  => array(),
			'excluded' => array(),
		);
		$f        = 'w';
		$name     = function ( $key ) use ( $f ) {
			return $f . '[' . $key . ']';
		};

		echo '<form class="p65w-grid" id="p65w-editor" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="p65w_save_warning"><input type="hidden" name="id" value="' . (int) $id . '">';
		wp_nonce_field( 'p65w_save_warning' );
		echo '<div class="p65w-form">';
		echo '<h2>' . esc_html( $id ? __( 'Edit warning', 'facilo-prop-65-hazard-notices' ) : __( 'New warning', 'facilo-prop-65-hazard-notices' ) ) . '</h2>';

		echo '<div class="p65w-f"><label for="p65w-name">' . esc_html__( 'Name (only you see this)', 'facilo-prop-65-hazard-notices' ) . '</label>';
		echo '<input type="text" id="p65w-name" name="name" value="' . esc_attr( $w['name'] ) . '" placeholder="' . esc_attr__( 'Brass fittings', 'facilo-prop-65-hazard-notices' ) . '"></div>';

		echo '<fieldset class="p65w-f"><legend class="l">' . esc_html__( 'What is it?', 'facilo-prop-65-hazard-notices' ) . '</legend><div class="p65w-seg">';
		foreach ( array(
			'consumer' => __( 'A product', 'facilo-prop-65-hazard-notices' ),
			'food'     => __( 'A food or dietary supplement', 'facilo-prop-65-hazard-notices' ),
		) as $value => $label ) {
			echo '<label><input type="radio" name="' . esc_attr( $name( 'kind' ) ) . '" value="' . esc_attr( $value ) . '"' . checked( $w['kind'], $value, false ) . '><span>' . esc_html( $label ) . '</span></label>';
		}
		echo '</div></fieldset>';

		echo '<fieldset class="p65w-f"><legend class="l">' . esc_html__( 'Which wording?', 'facilo-prop-65-hazard-notices' ) . '</legend>';
		echo wp_kses( self::opt( $name( 'form' ), 'full', $w['form'], __( 'Full warning (recommended)', 'facilo-prop-65-hazard-notices' ), __( 'Works for any product. It names the chemical.', 'facilo-prop-65-hazard-notices' ) ), Kses::allowed() );
		echo wp_kses( self::opt( $name( 'form' ), 'short', $w['form'], __( 'Short form, same as my label', 'facilo-prop-65-hazard-notices' ), __( 'Only if your product label uses this short form.', 'facilo-prop-65-hazard-notices' ) ), Kses::allowed() );
		echo wp_kses( self::opt( $name( 'form' ), 'legacy', $w['form'], __( 'Old short form, made before 2028', 'facilo-prop-65-hazard-notices' ), __( 'Only for products made and labeled before January 1, 2028.', 'facilo-prop-65-hazard-notices' ), ' data-show="kind=consumer"' ), Kses::allowed() );
		echo wp_kses( self::opt( $name( 'form' ), 'exact', $w['form'], __( 'Exact text from my supplier or lawyer', 'facilo-prop-65-hazard-notices' ), __( 'Paste it exactly as you received it.', 'facilo-prop-65-hazard-notices' ) ), Kses::allowed() );
		echo '</fieldset>';

		echo '<fieldset class="p65w-f" data-show="form!=exact"><legend class="l">' . esc_html__( 'What can it expose people to?', 'facilo-prop-65-hazard-notices' ) . '</legend>';
		foreach ( array(
			'cancer'   => __( 'Cancer', 'facilo-prop-65-hazard-notices' ),
			'repro'    => __( 'Birth defects or other reproductive harm', 'facilo-prop-65-hazard-notices' ),
			'both_two' => __( 'Both, from different chemicals', 'facilo-prop-65-hazard-notices' ),
			'both_one' => __( 'Both, from one chemical', 'facilo-prop-65-hazard-notices' ),
		) as $value => $label ) {
			echo wp_kses( self::opt( $name( 'hazard' ), $value, $w['hazard'], $label ), Kses::allowed() );
		}
		echo '</fieldset>';

		$chem_help = __( "Use the name on the Prop 65 list. Ask your manufacturer or supplier if you're not sure.", 'facilo-prop-65-hazard-notices' );
		echo '<div class="p65w-f" data-show="form!=exact,form!=legacy,hazard!=repro"><label for="p65w-chem-c" data-label-two="' . esc_attr__( 'Chemical linked to cancer', 'facilo-prop-65-hazard-notices' ) . '" data-label-one="' . esc_attr__( 'Chemical name', 'facilo-prop-65-hazard-notices' ) . '">' . esc_html( 'both_two' === $w['hazard'] ? __( 'Chemical linked to cancer', 'facilo-prop-65-hazard-notices' ) : __( 'Chemical name', 'facilo-prop-65-hazard-notices' ) ) . '</label>';
		echo '<input type="text" id="p65w-chem-c" name="' . esc_attr( $name( 'chem_cancer' ) ) . '" value="' . esc_attr( implode( ', ', $w['chem_cancer'] ) ) . '" placeholder="' . esc_attr__( 'Lead', 'facilo-prop-65-hazard-notices' ) . '" list="p65w-chemicals" autocomplete="off"><small>' . esc_html( $chem_help ) . ' ' . esc_html__( 'Separate two or more with commas.', 'facilo-prop-65-hazard-notices' ) . '</small></div>';
		echo '<div class="p65w-f" data-show="form!=exact,form!=legacy,hazard=repro|both_two"><label for="p65w-chem-r" data-label-two="' . esc_attr__( 'Chemical linked to reproductive harm', 'facilo-prop-65-hazard-notices' ) . '" data-label-one="' . esc_attr__( 'Chemical name', 'facilo-prop-65-hazard-notices' ) . '">' . esc_html( 'both_two' === $w['hazard'] ? __( 'Chemical linked to reproductive harm', 'facilo-prop-65-hazard-notices' ) : __( 'Chemical name', 'facilo-prop-65-hazard-notices' ) ) . '</label>';
		echo '<input type="text" id="p65w-chem-r" name="' . esc_attr( $name( 'chem_repro' ) ) . '" value="' . esc_attr( implode( ', ', $w['chem_repro'] ) ) . '" placeholder="' . esc_attr__( 'Bisphenol A (BPA)', 'facilo-prop-65-hazard-notices' ) . '" list="p65w-chemicals" autocomplete="off"><small>' . esc_html( $chem_help ) . '</small></div>';
		do_action( 'p65w_editor_chemicals' );

		echo '<fieldset class="p65w-f" data-show="form=short"><legend class="l">' . esc_html__( 'Which short wording does your label use?', 'facilo-prop-65-hazard-notices' ) . '</legend>';
		echo wp_kses( self::opt( $name( 'short_style' ), '1', $w['short_style'], __( 'Cancer risk from exposure to…', 'facilo-prop-65-hazard-notices' ) ), Kses::allowed() );
		echo wp_kses( self::opt( $name( 'short_style' ), '2', $w['short_style'], __( 'Can expose you to…, a carcinogen.', 'facilo-prop-65-hazard-notices' ) ), Kses::allowed() );
		echo '<small>' . esc_html__( 'Wording follows the hazard.', 'facilo-prop-65-hazard-notices' ) . '</small></fieldset>';

		echo '<div class="p65w-f" data-show="form=exact"><label for="p65w-exact">' . esc_html__( 'Warning text', 'facilo-prop-65-hazard-notices' ) . '</label>';
		echo '<textarea id="p65w-exact" rows="5" name="' . esc_attr( $name( 'exact_text' ) ) . '">' . esc_textarea( $w['exact_text'] ) . '</textarea>';
		echo '<small>' . esc_html__( "We show this text as you pasted it, and we don't check it.", 'facilo-prop-65-hazard-notices' ) . '</small>';
		echo '<label class="p65w-check" data-show="kind=consumer"><input type="checkbox" name="' . esc_attr( $name( 'exact_symbol' ) ) . '" value="1"' . checked( (bool) $w['exact_symbol'], true, false ) . '> ' . esc_html__( 'Show the warning symbol next to it', 'facilo-prop-65-hazard-notices' ) . '</label></div>';

		echo '<div class="p65w-f" data-show="form!=exact,form!=legacy"><label for="p65w-signal">' . esc_html__( 'Opening words', 'facilo-prop-65-hazard-notices' ) . '</label><select id="p65w-signal" name="' . esc_attr( $name( 'signal' ) ) . '">';
		foreach ( array( 'WARNING', 'CA WARNING', 'CALIFORNIA WARNING' ) as $signal ) {
			echo '<option value="' . esc_attr( $signal ) . '"' . selected( $w['signal'], $signal, false ) . '>' . esc_html( $signal ) . ':</option>';
		}
		echo '</select></div>';

		echo '<details class="p65w-f p65w-more"' . ( '' !== $w['extra_lang_text'] ? ' open' : '' ) . '><summary>' . esc_html__( 'Add the same warning in another language', 'facilo-prop-65-hazard-notices' ) . '</summary>';
		echo '<textarea rows="4" name="' . esc_attr( $name( 'extra_lang_text' ) ) . '" aria-label="' . esc_attr__( 'Warning in another language', 'facilo-prop-65-hazard-notices' ) . '">' . esc_textarea( $w['extra_lang_text'] ) . '</textarea>';
		echo '<small>' . esc_html__( "If this product's page is in another language, California's rule asks for the warning in that language too.", 'facilo-prop-65-hazard-notices' ) . '</small></details>';

		self::applies_to( $terms, $products );

		echo '<p class="p65w-error" role="alert" hidden></p>';
		echo '<button type="submit" class="p65w-save">' . esc_html__( 'Save warning', 'facilo-prop-65-hazard-notices' ) . '</button>';
		echo '</div>';

		$pid = $reach['covered'] ? $reach['covered'][0] : self::any_product();
		echo '<div class="p65w-side"><div class="p65w-stage" aria-live="polite">';
		echo '<div class="p65w-stagehead"><b>' . esc_html__( 'Customers will see', 'facilo-prop-65-hazard-notices' ) . '</b>';
		echo '<label class="p65w-picker"><span class="screen-reader-text">' . esc_html__( 'Preview on', 'facilo-prop-65-hazard-notices' ) . '</span>' . esc_html__( 'Preview on', 'facilo-prop-65-hazard-notices' ) . ' <select name="preview_pid">';
		foreach ( self::picker_products( $reach['covered'], $pid ) as $p ) {
			echo '<option value="' . (int) $p->get_id() . '"' . selected( $p->get_id(), $pid, false ) . '>' . esc_html( $p->get_name() ) . '</option>';
		}
		echo '</select></label></div>';
		echo wp_kses( '<div class="p65w-stagebody">' . self::stage( $w, $pid, $reach['covered'] ) . '</div>', Kses::allowed() );
		$built = Wording::build( $w );
		echo '<div class="p65w-source"><span class="p65w-src">' . esc_html( self::source_label( $built['source'] ) ) . '</span></div>';
		echo '</div>';
		echo '<div class="p65w-card p65w-wallcard"><div class="p65w-wallhead"><h2>' . esc_html__( 'Where it shows', 'facilo-prop-65-hazard-notices' ) . '</h2>';
		/* translators: %s: number of products */
		echo '<span class="p65w-count">' . esc_html( sprintf( _n( '%s product', '%s products', count( $reach['covered'] ), 'facilo-prop-65-hazard-notices' ), number_format_i18n( count( $reach['covered'] ) ) ) ) . '</span></div>';
		echo wp_kses( '<div class="p65w-wallbody">' . self::wall( $reach['covered'], $reach['excluded'], 0 ) . '</div></div>', Kses::allowed() );
		echo '</div></form>';
		do_action( 'p65w_editor_after', $id );
	}

	/**
	 * Categories and products the warning applies to.
	 *
	 * @param int[] $terms    Selected category IDs.
	 * @param int[] $products Selected product IDs.
	 */
	private static function applies_to( $terms, $products ) {
		$cats = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => 300,
			)
		);
		echo '<fieldset class="p65w-f"><legend class="l">' . esc_html__( 'Where does it apply?', 'facilo-prop-65-hazard-notices' ) . '</legend>';
		echo '<div class="p65w-sub">' . esc_html__( 'Categories', 'facilo-prop-65-hazard-notices' ) . '</div><div class="p65w-pills">';
		foreach ( is_array( $cats ) ? $cats : array() as $t ) {
			if ( 'uncategorized' === $t->slug && ! $t->count ) {
				continue;
			}
			echo '<label><input type="checkbox" name="terms[]" value="' . (int) $t->term_id . '"' . checked( in_array( (int) $t->term_id, $terms, true ), true, false ) . '><span>' . esc_html( $t->name ) . ' <b>' . (int) $t->count . '</b></span></label>';
		}
		echo '</div>';
		echo '<div class="p65w-sub">' . esc_html__( 'Products', 'facilo-prop-65-hazard-notices' ) . '</div><div class="p65w-tokens">';
		foreach ( $products as $pid ) {
			$p = wc_get_product( $pid );
			if ( $p ) {
				echo wp_kses( self::token( $p ), Kses::allowed() );
			}
		}
		echo '</div><input type="search" class="p65w-search" placeholder="' . esc_attr__( 'Search products to add', 'facilo-prop-65-hazard-notices' ) . '" aria-label="' . esc_attr__( 'Search products to add', 'facilo-prop-65-hazard-notices' ) . '" autocomplete="off"><ul class="p65w-results" hidden></ul>';
		echo '<small>' . esc_html__( 'Products in a category get the warning unless the product says otherwise.', 'facilo-prop-65-hazard-notices' ) . '</small></fieldset>';
	}

	/**
	 * A product token with a remove button.
	 *
	 * @param \WC_Product $p Product.
	 * @return string
	 */
	public static function token( $p ) {
		return '<span class="p65w-token"><input type="hidden" name="products[]" value="' . (int) $p->get_id() . '">' . esc_html( $p->get_name() )
			/* translators: %s: product name */
			. '<button type="button" class="p65w-x" aria-label="' . esc_attr( sprintf( __( 'Remove %s', 'facilo-prop-65-hazard-notices' ), $p->get_name() ) ) . '">×</button></span>';
	}

	/**
	 * A product to preview on when the warning covers none yet.
	 *
	 * @return int
	 */
	private static function any_product() {
		$ids = wc_get_products(
			array(
				'status' => 'publish',
				'limit'  => 1,
				'return' => 'ids',
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Products for the "Preview on" picker: covered ones first.
	 *
	 * @param int[] $covered Covered product IDs.
	 * @param int   $current Current product.
	 * @return \WC_Product[]
	 */
	private static function picker_products( $covered, $current ) {
		$ids  = array_slice( $covered, 0, 30 );
		$more = wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => 30,
				'return'  => 'ids',
				'exclude' => $ids,
			)
		);
		$ids  = array_unique( array_merge( $current ? array( $current ) : array(), $ids, $more ) );
		return array_filter( array_map( 'wc_get_product', array_slice( $ids, 0, 40 ) ) );
	}

	/**
	 * Product image URL.
	 *
	 * @param \WC_Product $p Product.
	 * @return string
	 */
	private static function image( $p ) {
		$img = $p->get_image_id() ? wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' ) : '';
		return $img ? $img : wc_placeholder_img_src( 'woocommerce_thumbnail' );
	}

	/**
	 * The preview: the owner's product page in a browser frame, with related products.
	 *
	 * @param array $w       Warning settings.
	 * @param int   $pid     Product to preview on.
	 * @param int[] $covered Products the warning covers.
	 * @return string
	 */
	public static function stage( $w, $pid, $covered ) {
		$built    = Wording::build( $w );
		$settings = Repository::settings();
		$p        = $pid ? wc_get_product( $pid ) : null;
		$item     = array(
			'id'      => 0,
			'rev'     => 0,
			'warning' => $w,
			'built'   => $built,
		);
		$items    = array( $item );
		$html     = '<div class="p65w-browser"><div class="p65w-chrome"><i></i><i></i><i></i><span>' . esc_html( $p ? wp_parse_url( $p->get_permalink(), PHP_URL_HOST ) . wp_parse_url( $p->get_permalink(), PHP_URL_PATH ) : wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</span></div>';
		$html    .= '<div class="p65w-shopnav"><b>' . esc_html( get_bloginfo( 'name' ) ) . '</b><em>' . esc_html__( 'Shop', 'facilo-prop-65-hazard-notices' ) . '</em></div>';
		$html    .= '<div class="p65w-pdp"><div class="p65w-gallery">' . ( $p ? '<img src="' . esc_url( self::image( $p ) ) . '" alt="">' : '' ) . '</div><div>';
		$html    .= '<h3>' . esc_html( $p ? $p->get_name() : __( 'Your product', 'facilo-prop-65-hazard-notices' ) ) . '</h3>';
		$html    .= '<div class="p65w-price">' . ( $p ? wp_kses_post( $p->get_price_html() ) : '' ) . '</div>';
		$desc     = $p ? wp_trim_words( wp_strip_all_tags( $p->get_short_description() ? $p->get_short_description() : $p->get_description() ), 22 ) : '';
		$html    .= $desc ? '<p class="p65w-desc">' . esc_html( $desc ) . '</p>' : '';
		$warning  = $built['error']
			? '<p class="p65w-pending">' . esc_html( self::error_text( $built['error'] ) ) . '</p>'
			: ( 'link' === $settings['display']
				? '<p class="p65w-linkwrap">' . Frontend::link( $items, '#p65w-prev', 'p65w-prev' ) . '</p>' . Frontend::dialog( $items, 'p65w-prev', $settings )
				: Frontend::panel( $items, $settings ) );
		$buy      = '<div class="p65w-buy"><span class="p65w-qty">1</span><span class="p65w-add">' . esc_html__( 'Add to cart', 'facilo-prop-65-hazard-notices' ) . '</span></div>';
		$html    .= 'below' === $settings['position'] ? $buy . $warning : $warning . $buy;
		$html    .= '</div></div>';
		$others   = array_slice( array_values( array_diff( $covered, array( $pid ) ) ), 0, 4 );
		if ( $others ) {
			$html .= '<div class="p65w-more-row"><b>' . esc_html__( 'Related products', 'facilo-prop-65-hazard-notices' ) . '</b><div class="p65w-cards">';
			foreach ( $others as $oid ) {
				$o = wc_get_product( $oid );
				if ( ! $o ) {
					continue;
				}
				$html .= '<div><img class="p" src="' . esc_url( self::image( $o ) ) . '" alt=""><em>' . esc_html( $o->get_name() ) . '</em><span>' . wp_kses_post( $o->get_price_html() ) . '</span>';
				if ( $settings['grid_link'] && ! $built['error'] ) {
					$html .= '<span class="p65w-linkwrap p65w-linkwrap--grid">' . Frontend::link( $items, '#', 'p65w-prev' ) . '</span>';
				}
				$html .= '</div>';
			}
			$html .= '</div></div>';
		}
		return $html . '</div>';
	}

	/**
	 * The tile wall: up to 12 products in three states.
	 *
	 * @param int[] $covered  Products that show the warning.
	 * @param int[] $excluded Products in a chosen category set to no warning or their own.
	 * @param int   $unused   Reserved.
	 * @return string
	 */
	public static function wall( $covered, $excluded, $unused = 0 ) {
		$tiles = array();
		foreach ( array_slice( $covered, 0, 12 ) as $pid ) {
			$tiles[] = array( $pid, 'on' );
		}
		foreach ( array_slice( $excluded, 0, max( 0, 12 - count( $tiles ) ) ) as $pid ) {
			$tiles[] = array( $pid, 'none' );
		}
		if ( count( $tiles ) < 12 ) {
			$out = wc_get_products(
				array(
					'status'  => 'publish',
					'limit'   => 12 - count( $tiles ),
					'return'  => 'ids',
					'exclude' => array_merge( $covered, $excluded ),
				)
			);
			foreach ( $out as $pid ) {
				$tiles[] = array( $pid, 'out' );
			}
		}
		if ( ! $tiles ) {
			return '<p class="p65w-muted">' . esc_html__( 'Your products show here once you have some.', 'facilo-prop-65-hazard-notices' ) . '</p>';
		}
		$html = '<div class="p65w-wall">';
		foreach ( $tiles as $t ) {
			$p = wc_get_product( $t[0] );
			if ( ! $p ) {
				continue;
			}
			$html .= '<div class="p65w-tile' . ( 'on' === $t[1] ? '' : ' ' . $t[1] ) . '"><img class="p" src="' . esc_url( self::image( $p ) ) . '" alt="">';
			$html .= 'on' === $t[1] ? Symbol::svg( 'p65w-tile-sym', false ) : '';
			$html .= '<em>' . esc_html( $p->get_name() ) . '</em>';
			$html .= 'none' === $t[1] ? '<small>' . esc_html__( 'No warning on this product', 'facilo-prop-65-hazard-notices' ) . '</small>' : '';
			$html .= 'out' === $t[1] ? '<span class="screen-reader-text">' . esc_html__( 'Not covered', 'facilo-prop-65-hazard-notices' ) . '</span>' : '';
			$html .= '</div>';
		}
		$html .= '</div><p class="p65w-legend">' . Symbol::svg( 'p65w-legend-sym', false ) . esc_html__( 'Shows the warning', 'facilo-prop-65-hazard-notices' ) . ' <i class="p65w-key none"></i>' . esc_html__( 'In a chosen category, but set to no warning', 'facilo-prop-65-hazard-notices' ) . ' <i class="p65w-key out"></i>' . esc_html__( 'Not covered', 'facilo-prop-65-hazard-notices' ) . '</p>';
		return $html;
	}

	/**
	 * Warning settings from the posted form, each field sanitized.
	 *
	 * @return array
	 */
	private static function posted_warning() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- callers check the nonce first.
		$w = array();
		foreach ( Repository::META as $key ) {
			if ( ! isset( $_POST['w'][ $key ] ) || is_array( $_POST['w'][ $key ] ) ) {
				continue;
			}
			if ( 'exact_text' === $key ) {
				$w[ $key ] = wp_kses( wp_unslash( $_POST['w'][ $key ] ), Wording::exact_tags() );
			} elseif ( 'extra_lang_text' === $key ) {
				$w[ $key ] = sanitize_textarea_field( wp_unslash( $_POST['w'][ $key ] ) );
			} else {
				$w[ $key ] = sanitize_text_field( wp_unslash( $_POST['w'][ $key ] ) );
			}
		}
		$w['exact_symbol'] = ! empty( $_POST['w']['exact_symbol'] );
		$w['exact_text']   = isset( $w['exact_text'] ) ? $w['exact_text'] : '';
		// phpcs:enable
		return Wording::normalise( $w );
	}

	/**
	 * Live preview.
	 */
	public static function ajax_preview() {
		check_ajax_referer( 'p65w_ajax', 'nonce' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( null, 403 );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked above.
		$w        = self::posted_warning();
		$id       = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$terms    = isset( $_POST['terms'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['terms'] ) ) : array();
		$products = isset( $_POST['products'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['products'] ) ) : array();
		$pid      = isset( $_POST['preview_pid'] ) ? absint( $_POST['preview_pid'] ) : 0;
		// phpcs:enable
		$reach = Resolver::reach( $terms, $products, $id );
		$built = Wording::build( $w );
		wp_send_json_success(
			array(
				'stage'  => self::stage( $w, $pid, $reach['covered'] ),
				'source' => self::source_label( $built['source'] ),
				'error'  => self::error_text( $built['error'] ),
				'wall'   => self::wall( $reach['covered'], $reach['excluded'], 0 ),
				/* translators: %s: number of products */
				'count'  => sprintf( _n( '%s product', '%s products', count( $reach['covered'] ), 'facilo-prop-65-hazard-notices' ), number_format_i18n( count( $reach['covered'] ) ) ),
			)
		);
	}

	/**
	 * Translated message for a Wording::validate() error code.
	 *
	 * @param string $code Error code.
	 * @return string
	 */
	public static function error_text( $code ) {
		$errors = self::errors();
		return isset( $errors[ $code ] ) ? $errors[ $code ] : '';
	}

	/**
	 * Translated wording errors, keyed by the codes Wording::validate() returns.
	 *
	 * @return string[]
	 */
	public static function errors() {
		return array(
			Wording::ERR_CHEM  => __( 'Add the name of at least one chemical.', 'facilo-prop-65-hazard-notices' ),
			Wording::ERR_SHORT => __( 'The short form takes one chemical for each hazard.', 'facilo-prop-65-hazard-notices' ),
			Wording::ERR_EXACT => __( 'Paste the warning text.', 'facilo-prop-65-hazard-notices' ),
		);
	}

	/**
	 * Product search for the token field.
	 */
	public static function ajax_search() {
		check_ajax_referer( 'p65w_ajax', 'nonce' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( null, 403 );
		}
		$q   = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';
		$out = array();
		if ( strlen( $q ) > 1 ) {
			$store = \WC_Data_Store::load( 'product' );
			foreach ( array_slice( $store->search_products( $q, '', false, false, 20 ), 0, 20 ) as $pid ) {
				$p = wc_get_product( $pid );
				if ( $p && 'publish' === $p->get_status() ) {
					$out[] = array(
						'id'    => $p->get_id(),
						'name'  => $p->get_name(),
						'token' => self::token( $p ),
					);
				}
			}
		}
		wp_send_json_success( $out );
	}

	/**
	 * Saves a warning and where it applies.
	 */
	public static function save_warning() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You can’t do that.', 'facilo-prop-65-hazard-notices' ), 403 );
		}
		check_admin_referer( 'p65w_save_warning' );
		$w         = self::posted_warning();
		$w['id']   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$w['name'] = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$terms     = isset( $_POST['terms'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['terms'] ) ) : array();
		$products  = isset( $_POST['products'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['products'] ) ) : array();
		$id        = Repository::save( $w );
		if ( is_wp_error( $id ) ) {
			$back = $w['id'] ? $w['id'] : 'new';
			wp_safe_redirect(
				self::url(
					'warnings',
					array(
						'edit'     => $back,
						'p65w_err' => 'e' . (int) array_search( $id->get_error_message(), array_keys( self::errors() ), true ),
					)
				)
			);
			exit;
		}
		self::assign( $id, $terms, $products );
		wp_safe_redirect(
			self::url(
				'warnings',
				array(
					'edit'     => $id,
					'p65w_msg' => 'saved',
				)
			)
		);
		exit;
	}

	/**
	 * Puts a warning on exactly these categories and products.
	 * A product added here keeps its other warnings and gets this one too.
	 *
	 * @param int   $id       Warning ID.
	 * @param int[] $terms    Category IDs.
	 * @param int[] $products Product IDs.
	 */
	public static function assign( $id, $terms, $products ) {
		$before = Repository::category_ids_for( $id );
		foreach ( array_diff( $before, $terms ) as $tid ) {
			Repository::set_term_ids( $tid, array_diff( Repository::term_ids( $tid ), array( $id ) ) );
		}
		foreach ( array_diff( $terms, $before ) as $tid ) {
			if ( term_exists( (int) $tid, 'product_cat' ) ) {
				Repository::set_term_ids( $tid, array_merge( Repository::term_ids( $tid ), array( $id ) ) );
			}
		}
		$before = Repository::product_ids_for( $id );
		foreach ( array_diff( $before, $products ) as $pid ) {
			$ids = array_diff( Repository::product_ids( $pid ), array( $id ) );
			Repository::set_product( $pid, $ids ? 'custom' : 'inherit', $ids );
		}
		foreach ( array_diff( $products, $before ) as $pid ) {
			if ( ! wc_get_product( $pid ) ) {
				continue;
			}
			$current = 'custom' === Repository::product_mode( $pid ) ? Repository::product_ids( $pid ) : Resolver::ids( $pid );
			Repository::set_product( $pid, 'custom', array_merge( $current, array( $id ) ) );
		}
	}

	/**
	 * Deletes a warning.
	 */
	public static function delete_warning() {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You can’t do that.', 'facilo-prop-65-hazard-notices' ), 403 );
		}
		check_admin_referer( 'p65w_delete_' . $id );
		if ( Repository::get( $id ) ) {
			Repository::delete( $id );
		}
		wp_safe_redirect( self::url( 'warnings', array( 'p65w_msg' => 'deleted' ) ) );
		exit;
	}

	/**
	 * Display tab.
	 */
	private static function display_tab() {
		$s      = Repository::settings();
		$sample = array_merge(
			Wording::defaults(),
			array(
				'chem_cancer' => array( 'Lead' ),
				'hazard'      => 'cancer',
			)
		);
		$all    = Repository::all();
		if ( $all ) {
			$sample = $all[0];
		}
		$items = array(
			array(
				'id'      => 0,
				'rev'     => 0,
				'warning' => $sample,
				'built'   => Wording::build( $sample ),
			),
		);
		echo '<form class="p65w-grid" id="p65w-display" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="p65w_save_display">';
		wp_nonce_field( 'p65w_save_display' );
		echo '<div class="p65w-form"><h2>' . esc_html__( 'Display', 'facilo-prop-65-hazard-notices' ) . '</h2>';

		echo '<fieldset class="p65w-f"><legend class="l">' . esc_html__( 'How should it show on the product page?', 'facilo-prop-65-hazard-notices' ) . '</legend>';
		echo wp_kses( self::opt( 'display', 'full', $s['display'], __( 'Show the full warning (recommended)', 'facilo-prop-65-hazard-notices' ) ), Kses::allowed() );
		echo wp_kses( self::opt( 'display', 'link', $s['display'], __( 'Show a WARNING link that opens it', 'facilo-prop-65-hazard-notices' ) ), Kses::allowed() );
		echo '</fieldset>';

		echo '<fieldset class="p65w-f"><legend class="l">' . esc_html__( 'Where?', 'facilo-prop-65-hazard-notices' ) . '</legend>';
		echo wp_kses( self::opt( 'position', 'above', $s['position'], __( 'Above Add to cart (recommended)', 'facilo-prop-65-hazard-notices' ) ), Kses::allowed() );
		echo wp_kses( self::opt( 'position', 'below', $s['position'], __( 'Below Add to cart', 'facilo-prop-65-hazard-notices' ) ), Kses::allowed() );
		echo wp_kses( self::opt( 'position', 'manual', $s['position'], __( 'Only where I add the block or shortcode', 'facilo-prop-65-hazard-notices' ) ), Kses::allowed() );
		/* translators: %s: the shortcode */
		echo '<small>' . wp_kses( sprintf( __( 'Using a page builder? Add the Prop 65 Warning block, or the shortcode %s.', 'facilo-prop-65-hazard-notices' ), '<code>[prop65_warning]</code>' ), array( 'code' => array() ) ) . '</small></fieldset>';

		echo '<div class="p65w-f"><span class="l">' . esc_html__( 'Shop and category pages', 'facilo-prop-65-hazard-notices' ) . '</span>';
		echo '<label class="p65w-check"><input type="checkbox" name="grid_link" value="1"' . checked( (bool) $s['grid_link'], true, false ) . '> ' . esc_html__( 'Show a small WARNING link under products that have a warning', 'facilo-prop-65-hazard-notices' ) . '</label>';
		echo '<small>' . esc_html__( 'Shoppers can add to cart from these pages without opening the product.', 'facilo-prop-65-hazard-notices' ) . '</small></div>';

		echo '<fieldset class="p65w-f"><legend class="l">' . esc_html__( 'Style', 'facilo-prop-65-hazard-notices' ) . '</legend><div class="p65w-presets">';
		foreach ( Styles::presets() as $key => $label ) {
			echo '<label><input type="radio" name="style" value="' . esc_attr( $key ) . '"' . checked( $s['style'], $key, false ) . '><span><i class="p65w-mini p65w--' . esc_attr( $key ) . '"></i>' . esc_html( $label ) . '</span></label>';
		}
		echo '</div><small>' . esc_html__( "It takes your theme's text colour and font, so it fits any theme.", 'facilo-prop-65-hazard-notices' ) . '</small></fieldset>';

		echo '<fieldset class="p65w-f"><legend class="l">' . esc_html__( 'Text size', 'facilo-prop-65-hazard-notices' ) . '</legend><div class="p65w-seg">';
		foreach ( Styles::sizes() as $key => $label ) {
			echo '<label><input type="radio" name="size" value="' . esc_attr( $key ) . '"' . checked( $s['size'], $key, false ) . '><span>' . esc_html( $label ) . '</span></label>';
		}
		echo '</div></fieldset>';

		do_action( 'p65w_display_fields', $s );

		echo '<div class="p65w-f"><span class="l">' . esc_html__( 'When you delete the plugin', 'facilo-prop-65-hazard-notices' ) . '</span>';
		echo '<label class="p65w-check"><input type="checkbox" name="delete_data" value="1"' . checked( (bool) $s['delete_data'], true, false ) . '> ' . esc_html__( 'Also delete its warnings and settings', 'facilo-prop-65-hazard-notices' ) . '</label></div>';

		echo '<button type="submit" class="p65w-save">' . esc_html__( 'Save settings', 'facilo-prop-65-hazard-notices' ) . '</button></div>';

		echo '<div class="p65w-side"><div class="p65w-stage"><div class="p65w-stagehead"><b>' . esc_html__( 'Customers will see', 'facilo-prop-65-hazard-notices' ) . '</b></div>';
		echo '<div class="p65w-browser"><div class="p65w-chrome"><i></i><i></i><i></i><span>' . esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</span></div><div class="p65w-pdp p65w-pdp--one">';
		echo wp_kses( '<div class="p65w-demo" data-display="full">' . Frontend::panel( $items, $s ) . '</div>', Kses::allowed() );
		echo wp_kses( '<div class="p65w-demo" data-display="link"><p class="p65w-linkwrap">' . Frontend::link( $items, '#p65w-demo-d', 'p65w-demo-d' ) . '</p>' . Frontend::dialog( $items, 'p65w-demo-d', $s ) . '</div>', Kses::allowed() );
		echo '<div class="p65w-buy"><span class="p65w-qty">1</span><span class="p65w-add">' . esc_html__( 'Add to cart', 'facilo-prop-65-hazard-notices' ) . '</span></div>';
		echo '</div></div></div></div></form>';
	}

	/**
	 * Saves display settings.
	 */
	public static function save_display() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You can’t do that.', 'facilo-prop-65-hazard-notices' ), 403 );
		}
		check_admin_referer( 'p65w_save_display' );
		$get    = function ( $key ) {
			return isset( $_POST[ $key ] ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
		};
		$values = array(
			'display'     => 'link' === $get( 'display' ) ? 'link' : 'full',
			'position'    => in_array( $get( 'position' ), array( 'below', 'manual' ), true ) ? $get( 'position' ) : 'above',
			'grid_link'   => '1' === $get( 'grid_link' ) ? 1 : 0,
			'style'       => array_key_exists( $get( 'style' ), Styles::presets() ) ? $get( 'style' ) : 'outline',
			'size'        => array_key_exists( $get( 'size' ), Styles::sizes() ) ? $get( 'size' ) : 'normal',
			'delete_data' => '1' === $get( 'delete_data' ) ? 1 : 0,
		);
		$posted = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked above; every value is sanitized by map_deep().
		Repository::save_settings( apply_filters( 'p65w_save_settings', $values, $posted ) );
		wp_safe_redirect( self::url( 'display', array( 'p65w_msg' => 'settings' ) ) );
		exit;
	}

	/**
	 * Help tab.
	 */
	private static function help_tab() {
		$cornell = 'https://www.law.cornell.edu/regulations/california/27-CCR-';
		$items   = array(
			array( __( 'What this plugin does.', 'facilo-prop-65-hazard-notices' ), __( "It shows the warning you set up. It doesn't check your products, and it isn't legal advice. Ask a lawyer about your own shop.", 'facilo-prop-65-hazard-notices' ) ),
			array( __( 'Who the law covers.', 'facilo-prop-65-hazard-notices' ), __( "The law doesn't apply to a business with fewer than 10 employees (California Health and Safety Code 25249.11). Retailers are responsible only in certain cases, for example when they sell under their own brand, or when a supplier has sent them warning materials (27 CCR 25600.2). Partners and marketplaces can ask for a warning in any case.", 'facilo-prop-65-hazard-notices' ) ),
			array( __( 'Showing it online.', 'facilo-prop-65-hazard-notices' ), __( "The warning can go on the product page, behind a clearly marked WARNING link on that page, or somewhere prominent before the purchase is complete. It doesn't count as prominent if shoppers must search the website for it (27 CCR 25602(b)).", 'facilo-prop-65-hazard-notices' ) ),
			array( __( 'Short form.', 'facilo-prop-65-hazard-notices' ), __( 'Online, you can use the short form if your product label does (27 CCR 25602(b)).', 'facilo-prop-65-hazard-notices' ) ),
			array( __( '2028.', 'facilo-prop-65-hazard-notices' ), __( "The old short form with no chemical name is only for products made and labeled before January 1, 2028, whenever they're sold. Newer short-form labels name the chemical (27 CCR 25603).", 'facilo-prop-65-hazard-notices' ) ),
			array( __( 'Food and dietary supplements.', 'facilo-prop-65-hazard-notices' ), __( 'These have their own wording and web address (27 CCR 25607.2).', 'facilo-prop-65-hazard-notices' ) ),
		);
		echo '<div class="p65w-card p65w-help"><dl>';
		foreach ( $items as $item ) {
			echo '<div><dt>' . esc_html( $item[0] ) . '</dt><dd>' . esc_html( $item[1] ) . '</dd></div>';
		}
		echo '<div><dt>' . esc_html__( 'Sources.', 'facilo-prop-65-hazard-notices' ) . '</dt><dd><ul class="p65w-sources">';
		$links = array(
			'https://leginfo.legislature.ca.gov/faces/codes_displaySection.xhtml?lawCode=HSC&sectionNum=25249.11' => 'Health and Safety Code 25249.11',
			$cornell . '25600.2'              => '27 CCR 25600.2',
			$cornell . '25602'                => '27 CCR 25602',
			$cornell . '25603'                => '27 CCR 25603',
			$cornell . '25607.2'              => '27 CCR 25607.2',
			'https://www.p65warnings.ca.gov/' => 'www.P65Warnings.ca.gov',
		);
		foreach ( $links as $href => $label ) {
			echo '<li><a href="' . esc_url( $href ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a></li>';
		}
		echo '</ul></dd></div></dl></div>';
	}

	/**
	 * Pro tab. The only upsell, and only on this screen.
	 */
	private static function pro_tab() {
		$bullets = array(
			array( __( 'A record for every order.', 'facilo-prop-65-hazard-notices' ), __( 'See which warning applied to each order, with its exact wording and date, and export it in one click.', 'facilo-prop-65-hazard-notices' ) ),
			array( __( 'Less friction for everyone else.', 'facilo-prop-65-hazard-notices' ), __( 'Shoppers outside California see only a small CA WARNING link. California orders get the full warning at checkout.', 'facilo-prop-65-hazard-notices' ) ),
			array( __( 'Confirmation at checkout.', 'facilo-prop-65-hazard-notices' ), __( 'Ask California shoppers to tick a box, and keep the answer with the order.', 'facilo-prop-65-hazard-notices' ) ),
			array( __( 'Your whole catalog in minutes.', 'facilo-prop-65-hazard-notices' ), __( 'Update warnings from one CSV file, with a check before anything changes.', 'facilo-prop-65-hazard-notices' ) ),
			array( __( 'The official chemical list, built in.', 'facilo-prop-65-hazard-notices' ), __( 'Find the right name as you type.', 'facilo-prop-65-hazard-notices' ) ),
			array( __( 'See what the 2028 wording affects.', 'facilo-prop-65-hazard-notices' ), __( 'Know which products still use the old short form.', 'facilo-prop-65-hazard-notices' ) ),
			array( __( 'A warning that looks like your shop.', 'facilo-prop-65-hazard-notices' ), __( 'More styles, your own colours, borders and sizes, a warning for each variation, and saved styles you can reuse.', 'facilo-prop-65-hazard-notices' ) ),
		);
		echo '<div class="p65w-card p65w-pro"><h2>' . esc_html__( 'Have the record to hand if a notice arrives', 'facilo-prop-65-hazard-notices' ) . '</h2>';
		echo '<p class="p65w-pro-line">' . esc_html__( 'Prop 65 Warnings Pro keeps a record of the warning on every order, keeps the full warning box to California orders, and updates your catalog from one file.', 'facilo-prop-65-hazard-notices' ) . '</p><ul>';
		foreach ( $bullets as $b ) {
			echo '<li><b>' . esc_html( $b[0] ) . '</b> ' . esc_html( $b[1] ) . '</li>';
		}
		echo '</ul><p class="p65w-price-line">' . esc_html__( 'USD 59 a year for one site. USD 149 a year for up to five. 14 days to get your money back.', 'facilo-prop-65-hazard-notices' ) . '</p>';
		echo '<a class="p65w-btn" href="' . esc_url( apply_filters( 'p65w_pro_url', self::PRO_URL ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get Pro', 'facilo-prop-65-hazard-notices' ) . '</a></div>';
	}
}
