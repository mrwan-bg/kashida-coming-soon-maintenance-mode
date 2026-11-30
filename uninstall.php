<?php
/**
 * Removes all plugin data on deletion. Media Library files are never deleted.
 *
 * @package Kashida_Coming_Soon_Maintenance_Mode
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

function kcsmm_uninstall_site() {
	delete_option( 'kcsmm_settings' );
	delete_option( 'kcsmm_access' );
	delete_transient( 'kcsmm_activation_redirect' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $blog_id ) {
		switch_to_blog( $blog_id );
		kcsmm_uninstall_site();
		restore_current_blog();
	}
} else {
	kcsmm_uninstall_site();
}
