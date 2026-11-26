<?php
/** Standalone checks: php tests/wpml-compat.php */
define( 'ABSPATH', __DIR__ );
define( 'ICL_SITEPRESS_VERSION', '5.4.1' );

function __( $text, $domain = '' ) { return $text; }
function _n( $s, $p, $n, $d = '' ) { return 1 === (int) $n ? $s : $p; }
function sanitize_text_field( $s ) { return trim( $s ); }
function absint( $n ) { return abs( (int) $n ); }
function is_post_type_viewable( $pt ) { return true; }
function get_post_types( $a = array(), $o = 'names' ) {
	return array( 'page' => (object) array( 'labels' => (object) array( 'singular_name' => 'Page' ) ) );
}
function get_post_type_object( $pt ) {
	return (object) array( 'labels' => (object) array( 'singular_name' => 'Page' ) );
}
function get_post_status_object( $s ) { return (object) array( 'label' => 'Published' ); }
function get_edit_post_link( $id, $c = '' ) { return 'edit-' . $id; }
function get_permalink( $p ) { return 'url-' . $p->ID; }
function current_user_can( $c, ...$a ) { return true; }
function rest_ensure_response( $r ) { return $r; }
function do_blocks( $c ) { return $c; }
function taxonomy_exists( $t ) { return true; }
function get_post( $id ) {
	$map = array(
		33  => (object) array( 'ID' => 33, 'post_title' => 'QA Page', 'post_type' => 'page', 'post_status' => 'publish' ),
		100 => (object) array( 'ID' => 100, 'post_title' => 'EN Pattern', 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_content' => 'EN fallback' ),
		101 => (object) array( 'ID' => 101, 'post_title' => 'FR Pattern', 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_content' => 'FR fallback' ),
	);
	return $map[ $id ] ?? null;
}
function get_posts( $args ) { return array( get_post( 33 ) ); }
function apply_filters( $hook, $value, ...$args ) {
	if ( 'wpml_post_language_details' === $hook && 33 === $args[0] ) {
		return array( 'display_name' => 'French' );
	}
	if ( 'wpml_object_id' === $hook && 100 === $value && 'wp_block' === $args[0] ) {
		return 101;
	}
	return $value;
}
class WP_REST_Request extends ArrayObject {}
function check( $ok, $message ) {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
}

require __DIR__ . '/../includes/class-ruleset.php';
require __DIR__ . '/../includes/class-usage.php';
require __DIR__ . '/../../visigate-pro/includes/class-fallback.php';

$d = Visigate_Usage::describe( array( 'object' => 'post', 'id' => 33, 'how' => array( 'shortcode' => 1 ) ) );
check( 'QA Page (French)' === $d['title'], 'Where used appends WPML language name' );

$rows = Visigate_Ruleset::rest_search( new WP_REST_Request( array( 'type' => 'posts', 'q' => 'QA' ) ) );
check( 'QA Page (Page #33, French)' === $rows[0]['label'], 'Specific Page or Post search includes WPML language name' );

$fb = Visigate_Pro_Fallback::render_pattern( 100 );
check( 'FR fallback' === $fb, 'Pro fallback pattern resolves to translated WPML pattern ID' );

echo "PASS: WPML usage labels, post search labels, and Pro fallback translation.\n";
