<?php
/** Standalone checks: php tests/view-as-pages.php [wpml] */
define( 'ABSPATH', __DIR__ );
$wpml = 'wpml' === ( $argv[1] ?? '' );
if ( $wpml ) {
	define( 'ICL_SITEPRESS_VERSION', '5.4.1' );
}

function __( $text, $domain = '' ) { return $text; }
function home_url( $path ) { return 'https://example.test' . $path; }
function get_pages( $args ) {
	check( ! defined( 'ICL_SITEPRESS_VERSION' ), 'Keep the standard page query without WPML' );
	check( 150 === $args['number'], 'Keep the page list bounded' );
	return array( page_fixture( 1, 'Language QA' ), page_fixture( 4, '' ) );
}
function get_posts( $args ) {
	check( defined( 'ICL_SITEPRESS_VERSION' ), 'Only WPML needs the multilingual query' );
	check( 'all' === $args['lang'] && false === $args['suppress_filters'], 'Let WPML retrieve all languages from the English admin' );
	check( 'page' === $args['post_type'] && 'publish' === $args['post_status'], 'List published pages only' );
	return array( page_fixture( 1, 'Language QA' ), page_fixture( 2, 'Test de langue' ), page_fixture( 3, 'Language QA' ), page_fixture( 4, '' ) );
}
function page_fixture( $id, $title ) { return (object) array( 'ID' => $id, 'post_title' => $title ); }
function get_permalink( $post ) {
	$paths = array( 1 => '/language-qa/', 2 => '/fr/test-de-langue/', 3 => '/es/language-qa/', 4 => '/untitled/', 5 => '/shop/' );
	return home_url( $paths[ is_object( $post ) ? $post->ID : $post ] );
}
function apply_filters( $hook, $value, $arg = null ) {
	if ( 'wpml_active_languages' === $hook ) {
		return array(
			'en' => array( 'code' => 'en', 'translated_name' => 'English' ),
			'fr' => array( 'code' => 'fr', 'translated_name' => 'French' ),
			'es' => array( 'code' => 'es', 'translated_name' => 'Spanish' ),
		);
	}
	if ( 'wpml_permalink' === $hook ) {
		$homes = array( 'en' => '/', 'fr' => '/fr/', 'es' => '/es/' );
		return home_url( $homes[ $arg ] ?? '/' );
	}
	check( 'wpml_post_language_details' === $hook, 'Read the language of each page ID' );
	$languages = array( 1 => array( 'display_name' => 'English' ), 2 => array( 'display_name' => 'French' ), 3 => array( 'display_name' => 'Spanish' ) );
	return $languages[ $arg ] ?? $value;
}
function wc_get_page_id( $key ) { return 'shop' === $key ? 5 : -1; }
function get_the_title( $id ) { return 'Shop'; }
function check( $ok, $message ) {
	if ( ! $ok ) {
		throw new RuntimeException( $message );
	}
}

require __DIR__ . '/../includes/class-view-as.php';
$picker = new ReflectionMethod( Visigate_View_As::class, 'page_choices' );
$picker->setAccessible( true );
$selected = home_url( '/fr/test-de-langue/' );
$choices = $picker->invoke( null, $selected );

check( '(no title)' === $choices[ home_url( '/untitled/' ) ], 'Keep untitled pages selectable' );
check( 'Shop' === $choices[ home_url( '/shop/' ) ], 'Keep WooCommerce shortcuts' );
if ( $wpml ) {
	check( 'Home page (English)' === $choices[ home_url( '/' ) ], 'Label the default language home option' );
	check( 'Home page (French)' === $choices[ home_url( '/fr/' ) ], 'List translated French home page' );
	check( 'Home page (Spanish)' === $choices[ home_url( '/es/' ) ], 'List translated Spanish home page' );
	check( 'Language QA (English)' === $choices[ home_url( '/language-qa/' ) ], 'Label the source language' );
	check( 'Test de langue (French)' === $choices[ $selected ], 'Use the French permalink and title for a preselected translation' );
	check( 'Language QA (Spanish)' === $choices[ home_url( '/es/language-qa/' ) ], 'Distinguish duplicates with identical titles' );
	check( 'Home page (English)' === reset( $choices ), 'Do not add an extra raw URL option for a listed translation' );
} else {
	check( 'Home page' === $choices[ home_url( '/' ) ], 'Keep the home option' );
	check( 'Language QA' === $choices[ home_url( '/language-qa/' ) ], 'Keep ordinary page labels' );
	check( $selected === array_key_first( $choices ) && $selected === $choices[ $selected ], 'Keep the current URL fallback' );
}
echo "PASS: View As page choices.\n";
