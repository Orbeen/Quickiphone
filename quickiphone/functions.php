<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'after_setup_theme', function () {
	add_theme_support( 'woocommerce' );
	add_theme_support( 'editor-styles' );
	// The design spaces blocks with its own CSS (as the old site did), not with WordPress's generated block gaps.
	add_theme_support( 'disable-layout-styles' );
	add_editor_style( array( 'assets/base.css', 'assets/blocks.css' ) );
} );

function qi_theme_css() {
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'qi-fonts', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=DM+Serif+Display:ital@0;1&display=swap', array(), null );
	// Page-specific styles (as on the old theme): their rules would clash with other pages.
	$slug  = is_page() ? get_post_field( 'post_name', get_queried_object_id() ) : '';
	$extra = array( 'destinations' => 'dest', 'quickcomplete' => 'qc', 'faq' => 'faq', 'support' => 'support' );
	$files = array( 'base' );
	if ( isset( $extra[ $slug ] ) ) { $files[] = $extra[ $slug ]; }
	if ( in_array( $slug, array( 'privacy', 'terms', 'cookies', 'about-us', 'cart', 'checkout', 'account' ), true ) || ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) ) ) { $files[] = 'pages'; }
	$files[] = 'blocks';
	$deps = array( 'qi-fonts' );
	foreach ( $files as $f ) {
		wp_enqueue_style( 'qi-' . $f, get_theme_file_uri( "assets/$f.css" ), $deps, $v . '.' . filemtime( get_theme_file_path( "assets/$f.css" ) ) );
		$deps = array( 'qi-' . $f );
	}
}
add_action( 'wp_enqueue_scripts', 'qi_theme_css' );
add_action( 'enqueue_block_editor_assets', function () {
	wp_enqueue_style( 'qi-fonts', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=DM+Serif+Display:ital@0;1&display=swap', array(), null );
} );

// All styles key off body.qi (front end and the editor canvas).
add_filter( 'body_class', function ( $c ) { $c[] = 'qi'; return $c; } );
add_filter( 'admin_body_class', function ( $c ) { return $c . ' qi'; } );

// Button looks, picked in the editor's Styles panel.
add_action( 'init', function () {
	foreach ( array( 'qi-yellow' => 'Yellow', 'qi-light' => 'White', 'qi-red' => 'Red' ) as $k => $l ) {
		register_block_style( 'core/button', array( 'name' => $k, 'label' => $l ) );
	}
	register_block_pattern_category( 'quickiphone', array( 'label' => 'Quickiphone' ) );
} );

// WooCommerce adds its own account and mini-cart icons next to every header navigation; the header already has both.
add_filter( 'hooked_block_types', function ( $types ) {
	return array_diff( $types, array( 'woocommerce/customer-account', 'woocommerce/mini-cart' ) );
}, 20 );
