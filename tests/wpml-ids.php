<?php
/**
 * Standalone checks: php tests/wpml-ids.php
 * WPML review (2026-11-30) F1-F4: rules saved with one language's term/post IDs match the
 * translations, and the Pro Custom HTML fallback goes through String Translation.
 */
define( 'ABSPATH', __DIR__ );
define( 'ICL_SITEPRESS_VERSION', '5.4.1' );

class WP_Error {}
class WP_Term {
	public $term_id;
	public $taxonomy;
	public function __construct( $id, $taxonomy ) { $this->term_id = $id; $this->taxonomy = $taxonomy; }
}
// EN (default) => FR. Category "CHAI Members" 5 => 6, Uncategorized 1 => 2, parent 7 => 8 of 5/6.
// Pages: EN 39 => FR 40; child pages EN 47 => FR 48 (parents 39 / 40).
$GLOBALS['wpml_lang']   = 'fr';
$GLOBALS['to_default']  = array( 6 => 5, 2 => 1, 8 => 7, 40 => 39, 48 => 47, 51 => 50 );
$GLOBALS['terms']       = array( 1 => 'category', 2 => 'category', 5 => 'category', 6 => 'category', 7 => 'category', 8 => 'category' );
$GLOBALS['post_terms']  = array( 59 => array( 1 ), 60 => array( 2 ), 62 => array( 5 ), 64 => array( 6 ) );
$GLOBALS['term_parent'] = array( 5 => 7, 6 => 8 );
$GLOBALS['hooks']       = array();
$GLOBALS['strings']     = array();
$GLOBALS['meta']        = array();

function __( $s, $d = '' ) { return $s; }
function taxonomy_exists( $t ) { return true; }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function has_filter( $name ) { return ! empty( $GLOBALS['hooks'][ $name ] ); }
function get_post_type( $id ) { return in_array( (int) $id, array( 39, 40, 47, 48 ), true ) ? 'page' : 'post'; }
function get_term( $id ) { return isset( $GLOBALS['terms'][ $id ] ) ? new WP_Term( (int) $id, $GLOBALS['terms'][ $id ] ) : null; }
function wp_get_object_terms( $id, $taxonomies ) {
	return array_map( function ( $t ) { return new WP_Term( $t, 'category' ); }, $GLOBALS['post_terms'][ $id ] ?? array() );
}
function get_ancestors( $id, $tax, $type ) { return isset( $GLOBALS['term_parent'][ $id ] ) ? array( $GLOBALS['term_parent'][ $id ] ) : array(); }
function apply_filters( $hook, $value, ...$args ) {
	switch ( $hook ) {
		case 'wpml_default_language':
			return 'en';
		case 'wpml_object_id':
			return 'en' === ( $args[2] ?? null ) ? ( $GLOBALS['to_default'][ $value ] ?? $value ) : $value;
		case 'wpml_translate_single_string':
			return $GLOBALS['strings'][ $args[0] ][ $args[1] ][ $GLOBALS['wpml_lang'] ] ?? $value;
	}
	return $value;
}
function do_action( $hook, ...$args ) {
	if ( 'wpml_register_single_string' === $hook ) {
		$GLOBALS['registered'][ $args[0] ][ $args[1] ] = $args[2];
	}
}
function absint( $n ) { return abs( (int) $n ); }
function current_user_can( $c ) { return true; }
function wp_kses_post( $s ) { return $s; }
function wp_slash( $v ) { return $v; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['meta'][ $id ][ $k ] = $v; }
function delete_post_meta( $id, $k ) { unset( $GLOBALS['meta'][ $id ][ $k ] ); }
function get_post_meta( $id, $k, $single ) { return $GLOBALS['meta'][ $id ][ $k ] ?? ''; }
function do_shortcode( $s ) { return $s; }
function check( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }

require __DIR__ . '/../includes/class-engine.php';

$in_terms = function ( $post, $op, $ids ) {
	return Visigate_Engine::with_subject( $post, function () use ( $op, $ids ) {
		return Visigate_Engine::post_terms( $op, $ids, array( 'category', 'post_tag' ) );
	} );
};

// F1: Categories / tags.
check( $in_terms( 59, 'is_none', array( 5 ) ), 'F1: EN post outside CHAI Members shows for "is none of"' );
check( $in_terms( 60, 'is_none', array( 5 ) ), 'F1: FR translation outside CHAI Members shows for "is none of" (was hidden)' );
check( $in_terms( 62, 'is_any', array( 5 ) ), 'F1: EN post in CHAI Members matches "is any of"' );
check( $in_terms( 64, 'is_any', array( 5 ) ), 'F1: FR post in the translated term matches "is any of" (was hidden)' );
check( $in_terms( 62, 'is_any', array( 6 ) ), 'F1: a rule saved with the FR term matches the EN post' );
check( $in_terms( 62, 'is_any', array( 5, 6 ) ) && $in_terms( 59, 'is_none', array( 5, 6 ) ), 'F1: selecting both language terms works in EN (was hidden)' );
check( ! $in_terms( 64, 'is_none', array( 5 ) ), 'F1: FR post in the translated term is excluded by "is none of"' );
check( $in_terms( 64, 'is_any', array( 7 ) ), 'F1: parent term matches the translated child term' );
check( ! $in_terms( 60, 'is_none', array( 999 ) ), 'F1: an unknown term still fails closed' );

// F2: Specific Page or Post / ancestors / terms share the same mapping.
$posts = function ( $a, $b ) {
	return (bool) array_intersect( Visigate_Engine::language_neutral_post_ids( $a ), Visigate_Engine::language_neutral_post_ids( $b ) );
};
check( $posts( array( 40 ), array( 39 ) ), 'F2: FR page matches "Specific Page or Post is any of [EN page]"' );
check( $posts( array( 39 ), array( 40 ) ), 'F2: a rule saved with the FR page matches the EN page' );
check( ! $posts( array( 48 ), array( 39 ) ), 'F2: a different page does not match' );
check( $posts( array( 40 ) /* ancestors of FR page 48 */, array( 39 ) ), 'F2: Post ancestor [EN page] matches the FR child page' );
check( array( 6, 5 ) === Visigate_Engine::language_neutral_term_ids( array( 6 => 'category' ) ), 'F2: term IDs map to the default language' );

// F3: Custom HTML fallback through WPML String Translation.
class Visigate_Ruleset { const CPT = 'visigate_set'; }
require __DIR__ . '/../../visigate-pro/includes/class-fallback.php';
Visigate_Pro_Fallback::set( 53, array( 'html' => '<p>Members only.</p>' ) );
check( '<p>Members only.</p>' === ( $GLOBALS['registered']['Visigate Pro']['Rule set 53 - fallback HTML'] ?? null ), 'F3: saving registers the Custom HTML in String Translation' );
check( '<p>Members only.</p>' === Visigate_Pro_Fallback::for_set( 53 ), 'F3: untranslated HTML falls back to the saved text' );
$GLOBALS['strings']['Visigate Pro']['Rule set 53 - fallback HTML']['fr'] = '<p>Réservé aux membres.</p>';
check( '<p>Réservé aux membres.</p>' === Visigate_Pro_Fallback::for_set( 53 ), 'F3: French visitors see the translated HTML' );

echo "PASS: WPML term/post ID mapping (F1, F2) and translatable Custom HTML fallback (F3).\n";
