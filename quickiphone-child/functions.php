<?php
/**
 * Quickiphone Child theme functions.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'qi-fonts', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=DM+Serif+Display:ital@0;1&display=swap', array(), null );
	wp_enqueue_style( 'divi-parent', get_template_directory_uri() . '/style.css' );
	wp_enqueue_style( 'qi-child', get_stylesheet_uri(), array( 'divi-parent', 'qi-fonts' ), filemtime( get_stylesheet_directory() . '/style.css' ) );
	wp_enqueue_script( 'qi-app', get_stylesheet_directory_uri() . '/app.js', array(), filemtime( get_stylesheet_directory() . '/app.js' ), true );
	if ( is_page_template( 'template-destinations.php' ) ) {
		$dir = get_stylesheet_directory();
		wp_enqueue_style( 'qi-dest', get_stylesheet_directory_uri() . '/assets/dest.css', array( 'qi-child' ), filemtime( $dir . '/assets/dest.css' ) );
		wp_enqueue_script( 'qi-dest', get_stylesheet_directory_uri() . '/assets/dest.js', array(), filemtime( $dir . '/assets/dest.js' ), true );
	}
	if ( is_page_template( 'template-quickcomplete.php' ) ) {
		wp_enqueue_style( 'qi-qc', get_stylesheet_directory_uri() . '/assets/qc.css', array( 'qi-child' ), filemtime( get_stylesheet_directory() . '/assets/qc.css' ) );
	}
	if ( is_page_template( 'template-faq.php' ) ) {
		wp_enqueue_style( 'qi-faq', get_stylesheet_directory_uri() . '/assets/faq.css', array( 'qi-child' ), filemtime( get_stylesheet_directory() . '/assets/faq.css' ) );
	}
	if ( is_page_template( 'template-support.php' ) ) {
		wp_enqueue_style( 'qi-support', get_stylesheet_directory_uri() . '/assets/support.css', array( 'qi-child' ), filemtime( get_stylesheet_directory() . '/assets/support.css' ) );
	}
	if ( is_page_template( array( 'template-legal.php', 'template-woo.php', 'template-about.php' ) ) ) {
		wp_enqueue_style( 'qi-pages', get_stylesheet_directory_uri() . '/assets/pages.css', array( 'qi-child' ), filemtime( get_stylesheet_directory() . '/assets/pages.css' ) );
	}
}, 20 );

add_filter( 'body_class', function ( $c ) {
	$c[] = 'qi';
	return $c;
} );

/* Handle the support form (no plugin needed). */
add_action( 'admin_post_nopriv_qi_support', 'qi_handle_support' );
add_action( 'admin_post_qi_support', 'qi_handle_support' );
function qi_handle_support() {
	// No nonce: the Support page is cached, so a nonce would go stale. A hidden trap field stops basic bots.
	if ( ! empty( $_POST['website'] ) ) {
		wp_die( 'Invalid request.' );
	}
	$name    = sanitize_text_field( $_POST['name'] ?? '' );
	$email   = sanitize_email( $_POST['email'] ?? '' );
	$topic   = sanitize_text_field( $_POST['topic'] ?? '' );
	$order   = sanitize_text_field( $_POST['order'] ?? '' );
	$subject = sanitize_text_field( $_POST['subject'] ?? '' );
	$message = sanitize_textarea_field( $_POST['message'] ?? '' );
	$ok = false;
	if ( $name && is_email( $email ) && $message ) {
		$body = "Name: $name\nEmail: $email\nTopic: $topic\nOrder: $order\n\n$message";
		$ok = wp_mail( 'support@quickiphone.com', '[Ticket] ' . $subject, $body, array( 'Reply-To: ' . $email ) );
	}
	wp_safe_redirect( add_query_arg( 'sent', $ok ? '1' : '0', wp_get_referer() ?: home_url( '/support/' ) ) );
	exit;
}

/* URL of a file in this theme's assets folder. */
function qi_asset( $path ) {
	return esc_url( get_stylesheet_directory_uri() . '/assets/' . ltrim( $path, '/' ) );
}

/* Shared data used by several templates. */
function qi_destinations() {
	return array(
		array( '🇯🇵', 'Japan', '1 GB – 20 GB · 4G/5G', '$4.50' ),
		array( '🇺🇸', 'United States', '1 GB – Unlimited · 4G/5G', '$3.90' ),
		array( '🇹🇷', 'Türkiye', '1 GB – 20 GB · 4G/5G', '$3.50' ),
		array( '🇹🇭', 'Thailand', '1 GB – Unlimited · 4G/5G', '$3.90' ),
	);
}

/* Cart count badge, refreshed by WooCommerce's cart fragments after add-to-cart. */
function qi_cart_badge() {
	$n = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	return '<span class="qi-badge"' . ( $n ? '' : ' hidden' ) . '>' . (int) $n . '</span>';
}
add_filter( 'woocommerce_add_to_cart_fragments', function ( $f ) {
	$f['span.qi-badge'] = qi_cart_badge();
	return $f;
} );

/* Country suggestions for the search boxes. */
function qi_country_datalist() {
	$d = json_decode( (string) file_get_contents( get_stylesheet_directory() . '/data/destinations.json' ), true );
	$o = '';
	foreach ( array_merge( (array) ( $d['countries'] ?? array() ), (array) ( $d['regions'] ?? array() ) ) as $r ) {
		$o .= '<option value="' . esc_attr( $r['name'] ) . '">';
	}
	return '<datalist id="qi-countries">' . $o . '</datalist>';
}

/* Cart/checkout thumbnails: use the brand mark when a product has no image. */
add_filter( 'woocommerce_placeholder_img_src', function () {
	return get_stylesheet_directory_uri() . '/assets/quickiphone-symbol.png';
} );

/* "How eSIM works" guide on every product page. */
add_action( 'woocommerce_after_single_product', function () {
	echo '<section class="qi-howto"><h2>How eSIM works</h2><ol><li><b>Buy your plan.</b> Pick a plan and check out. Your QR code arrives by email.</li><li><b>Install over Wi-Fi.</b> Scan the QR code in your phone settings before you travel.</li><li><b>Connect on arrival.</b> Switch on the eSIM when you land and you are online.</li></ol></section>';
} );

/* Newsletter signup (footer). Stores the address and emails the team. */
add_action( 'admin_post_nopriv_qi_news', 'qi_handle_news' );
add_action( 'admin_post_qi_news', 'qi_handle_news' );
function qi_handle_news() {
	$ok = empty( $_POST['website'] ); // trap field instead of a nonce (cached pages)
	$e  = sanitize_email( $_POST['email'] ?? '' );
	if ( $ok && is_email( $e ) ) {
		$list = get_option( 'qi_newsletter', array() );
		if ( ! in_array( $e, $list, true ) ) {
			$list[] = $e;
			update_option( 'qi_newsletter', $list, false );
			wp_mail( get_option( 'admin_email' ), 'New newsletter signup', $e );
		}
	}
	wp_safe_redirect( add_query_arg( 'joined', $ok ? '1' : '0', wp_get_referer() ?: home_url( '/' ) ) );
	exit;
}

/* Send "Return to shop" to the destinations page. */
add_filter( 'woocommerce_return_to_shop_redirect', function () {
	return home_url( '/destinations/' );
} );

/* Favicon (brand symbol) on every page, including the login screen. */
function qi_favicon() {
	$u = get_stylesheet_directory_uri() . '/assets/';
	echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url( $u . 'favicon-32.png' ) . '">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . esc_url( $u . 'favicon-180.png' ) . '">' . "\n";
}
add_action( 'wp_head', 'qi_favicon', 1 );
add_action( 'login_head', 'qi_favicon' );
add_filter( 'get_site_icon_url', '__return_false' );

/* Buying a plan goes straight to checkout; the cart is still reachable from the header icon. */
add_filter( 'woocommerce_add_to_cart_redirect', function ( $url ) {
	return function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : $url;
} );

/* Home page title is just "Quickiphone" (no tagline, no trailing separator). */
add_filter( 'document_title_parts', function ( $t ) {
	unset( $t['tagline'] );
	return $t;
} );
add_filter( 'pre_get_document_title', function ( $t ) {
	return is_front_page() ? get_bloginfo( 'name' ) : $t;
}, 99 );

/* Dual currency: shoppers can view prices in USD or GBP (1 GBP = 1.35 USD).
 * The choice lives in the qi_cur cookie; static pages are converted in app.js, WooCommerce here. */
define( 'QI_GBP_RATE', 1.35 );
function qi_is_gbp() {
	return ! ( is_admin() && ! wp_doing_ajax() ) && isset( $_COOKIE['qi_cur'] ) && 'gbp' === $_COOKIE['qi_cur'];
}
add_filter( 'woocommerce_currency', function ( $c ) {
	return qi_is_gbp() ? 'GBP' : $c;
} );
foreach ( array( 'woocommerce_product_get_price', 'woocommerce_product_get_regular_price', 'woocommerce_product_get_sale_price' ) as $qi_h ) {
	add_filter( $qi_h, function ( $p ) {
		return ( '' === $p || ! qi_is_gbp() ) ? $p : round( (float) $p / QI_GBP_RATE, 2 );
	} );
}
