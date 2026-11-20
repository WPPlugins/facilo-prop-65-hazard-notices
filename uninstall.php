<?php
/**
 * Removes settings and warnings, only if the owner asked for it. Order records are never touched.
 *
 * @package P65W
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$p65w_settings = get_option( 'p65w_settings', array() );
if ( empty( $p65w_settings['delete_data'] ) ) {
	return;
}

$p65w_ids = get_posts(
	array(
		'post_type'     => 'p65w_warning',
		'post_status'   => 'any',
		'numberposts'   => -1,
		'fields'        => 'ids',
		'no_found_rows' => true,
	)
);
foreach ( $p65w_ids as $p65w_id ) {
	wp_delete_post( $p65w_id, true );
}
delete_metadata( 'term', 0, '_p65w_ids', '', true );
delete_metadata( 'post', 0, '_p65w_ids', '', true );
delete_metadata( 'post', 0, '_p65w_mode', '', true );
delete_option( 'p65w_settings' );
delete_option( 'p65w_gen' );
