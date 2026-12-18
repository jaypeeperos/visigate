<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/** Removes Visigate's settings and cached results from the current site. */
function visigate_uninstall_site() {
	global $wpdb;
	delete_option( 'visigate_settings' );
	delete_transient( 'visigate_cache_issues' );
	delete_transient( 'visigate_usage_index' );
	// Cache test results: one per user who ran a test.
	$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( '_transient_visigate_cache_test_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $names as $name ) {
		delete_transient( substr( $name, strlen( '_transient_' ) ) );
	}
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $visigate_site ) {
		switch_to_blog( $visigate_site );
		visigate_uninstall_site();
		restore_current_blog();
	}
} else {
	visigate_uninstall_site();
}
// Rule sets (visigate_set posts) are intentionally kept so reinstalling does not break your pages.
