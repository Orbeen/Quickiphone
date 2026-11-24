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

/* Allow at most $max hits per $key within $ttl seconds (forms have no nonce, so this is the spam brake). */
function qi_throttle( $key, $max, $ttl ) {
	$k = 'qi_rl_' . md5( $key );
	$n = (int) get_transient( $k );
	if ( $n >= $max ) { return false; }
	set_transient( $k, $n + 1, $ttl );
	return true;
}
function qi_ip() { return isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : ''; }

/* Handle the support form (no plugin needed). */
add_action( 'admin_post_nopriv_qi_support', 'qi_handle_support' );
add_action( 'admin_post_qi_support', 'qi_handle_support' );
function qi_handle_support() {
	// No nonce: the Support page is cached, so a nonce would go stale. A hidden trap field stops basic bots.
	if ( ! empty( $_POST['website'] ) ) {
		wp_die( 'Invalid request.' );
	}
	$in      = wp_unslash( $_POST ); // WordPress adds slashes to form data
	$name    = sanitize_text_field( $in['name'] ?? '' );
	$email   = sanitize_email( $in['email'] ?? '' );
	$topic   = sanitize_text_field( $in['topic'] ?? '' );
	$order   = sanitize_text_field( $in['order'] ?? '' );
	$subject = sanitize_text_field( $in['subject'] ?? '' );
	$message = sanitize_textarea_field( $in['message'] ?? '' );
	$ok     = false;
	$ticket = '';
	if ( $name && is_email( $email ) && $message && qi_throttle( 'support' . qi_ip(), 5, HOUR_IN_SECONDS ) ) {
		// Sequential ticket number, CAS- plus 7 digits (first one is CAS-1000001). LAST_INSERT_ID(expr) adds one
		// and hands back that value for this connection only, so two simultaneous tickets never share a number.
		global $wpdb;
		add_option( 'qi_ticket_seq', 1000000, '', 'no' );
		$wpdb->query( "UPDATE {$wpdb->options} SET option_value = LAST_INSERT_ID( option_value + 1 ) WHERE option_name = 'qi_ticket_seq'" );
		$n = (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' );
		wp_cache_delete( 'qi_ticket_seq', 'options' );
		wp_cache_delete( 'alloptions', 'options' );
		$ticket = 'CAS-' . $n;
		$body   = "Ticket: $ticket
Name: $name
Email: $email
Topic: $topic
Order: $order

$message";
		$ok     = wp_mail( 'support@quickiphone.com', '[' . $ticket . '] ' . $subject, $body, array( 'Reply-To: ' . $email ) );
	}
	// Confirmation to the customer: fixed text only (nothing the visitor typed), and rate limited
	// per address, per IP and globally so the form cannot be used to mail strangers.
	if ( $ok ) {
		$ip   = qi_ip();
		$k_e  = 'qi_conf_' . md5( strtolower( $email ) );
		$k_ip = 'qi_confip_' . md5( $ip );
		$sent_ip = (int) get_transient( $k_ip );
		$sent_all = (int) get_transient( 'qi_conf_hour' );
		if ( ! get_transient( $k_e ) && $sent_ip < 3 && $sent_all < 60 ) {
			set_transient( $k_e, 1, 10 * MINUTE_IN_SECONDS );
			set_transient( $k_ip, $sent_ip + 1, HOUR_IN_SECONDS );
			set_transient( 'qi_conf_hour', $sent_all + 1, HOUR_IN_SECONDS );
			wp_mail(
				$email,
				'We received your ticket ' . $ticket,
				"Thanks for contacting Quickiphone. Your ticket number: $ticket

Our support team will reply by email soon. Please quote this number if you write to us again.

Quickiphone Support
support@quickiphone.com",
				array( 'Reply-To: support@quickiphone.com' )
			);
		}
	}
	wp_safe_redirect( add_query_arg( array( 'sent' => $ok ? '1' : '0', 'ticket' => $ok ? $ticket : false ), wp_get_referer() ?: home_url( '/support/' ) ) );
	exit;
}

/* URL of a file in this theme's assets folder. */
function qi_asset( $path ) {
	return esc_url( get_stylesheet_directory_uri() . '/assets/' . ltrim( $path, '/' ) );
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
	$ok = empty( $_POST['website'] ) && qi_throttle( 'news' . qi_ip(), 10, HOUR_IN_SECONDS ); // trap field + rate limit instead of a nonce (cached pages)
	$e  = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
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

/* Currencies shoppers can view prices in. Rates are units per 1 USD (GBP: 1 GBP = 1.35 USD).
 * One table feeds WooCommerce prices, the header menu and the browser-side price conversion. */
function qi_currencies() {
	$t = qi_currency_table();
	// Optional override without a deploy: wp option update qi_rates '{"eur":0.82,"zar":15.1}' --format=json
	foreach ( (array) get_option( 'qi_rates', array() ) as $c => $r ) {
		if ( isset( $t[ $c ] ) && is_numeric( $r ) && $r > 0 ) { $t[ $c ]['rate'] = (float) $r; }
	}
	return $t;
}
function qi_currency_table() {
	return array(
		'usd' => array( 'rate' => 1, 'symbol' => '$', 'flag' => 'us', 'label' => 'USD' ),
		'gbp' => array( 'rate' => 1 / 1.35, 'symbol' => '£', 'flag' => 'gb', 'label' => 'GBP' ),
		'eur' => array( 'rate' => 0.80, 'symbol' => '€', 'flag' => 'eu', 'label' => 'EUR' ),
		'zar' => array( 'rate' => 14.81, 'symbol' => 'R', 'flag' => 'za', 'label' => 'ZAR' ),
		'cad' => array( 'rate' => 1.38, 'symbol' => 'C$', 'flag' => 'ca', 'label' => 'CAD' ),
		'aud' => array( 'rate' => 1.38, 'symbol' => 'A$', 'flag' => 'au', 'label' => 'AUD' ),
	);
}
function qi_cur() {
	$c = isset( $_COOKIE['qi_cur'] ) ? $_COOKIE['qi_cur'] : 'usd';
	return ( ! ( is_admin() && ! wp_doing_ajax() ) && isset( qi_currencies()[ $c ] ) ) ? $c : 'usd';
}
add_action( 'wp_head', function () {
	echo '<script>window.QI_CUR=' . wp_json_encode( qi_currencies() ) . ';</script>' . "
";
}, 1 );
add_filter( 'woocommerce_currency', function ( $c ) {
	return strtoupper( qi_cur() );
} );
add_filter( 'woocommerce_currency_symbol', function ( $sym, $code ) {
	$all = qi_currencies();
	return isset( $all[ strtolower( $code ) ] ) ? $all[ strtolower( $code ) ]['symbol'] : $sym;
}, 10, 2 );
foreach ( array( 'woocommerce_product_get_price', 'woocommerce_product_get_regular_price', 'woocommerce_product_get_sale_price' ) as $qi_h ) {
	add_filter( $qi_h, function ( $p ) {
		return ( '' === $p || 'usd' === qi_cur() ) ? $p : round( (float) $p * qi_currencies()[ qi_cur() ]['rate'] + 1e-9, 2 ) /* epsilon: PHP 8.4 rounds 13.455 down, app.js rounds it up */;
	} );
}

/* Tawk.to live chat widget (code supplied by the client), loaded before </body> on every page except checkout. */
add_action( 'wp_footer', function () {
	if ( function_exists( 'is_checkout' ) && is_checkout() ) { return; } // keep third-party scripts off the payment page
	?>
<!--Start of Tawk.to Script-->
<script type="text/javascript">
var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
(function(){
var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
s1.async=true;
s1.src='https://embed.tawk.to/6af7d06bb9b3533c44c66024/1k7c0c9lv';
s1.charset='UTF-8';
s1.setAttribute('crossorigin','*');
s0.parentNode.insertBefore(s1,s0);
})();
</script>
<!--End of Tawk.to Script-->
	<?php
}, 99 );

/* Dynamic bits used inside Divi-built pages (shortcodes in text modules). */
add_shortcode( 'qi_compat', function () { ob_start(); get_template_part( 'parts', 'compat' ); return ob_get_clean(); } );

add_shortcode( 'qi_support_notice', function () {
	if ( ! isset( $_GET['sent'] ) ) { return ''; }
	if ( '1' !== $_GET['sent'] ) { return '<div class="qi-notice">Sorry, we could not send your ticket. Please email support@quickiphone.com directly.</div>'; }
	$t = isset( $_GET['ticket'] ) ? sanitize_text_field( wp_unslash( $_GET['ticket'] ) ) : '';
	$n = preg_match( '/^CAS-\d{7}$/', $t ) ? ' Your ticket number is <strong>' . esc_html( $t ) . '</strong>.' : '';
	return '<div class="qi-notice">Thanks! Your ticket was sent.' . $n . " We'll reply by email soon.</div>";
} );

add_shortcode( 'qi_dest_data', function () {
	$data = json_decode( (string) file_get_contents( get_stylesheet_directory() . '/data/destinations.json' ), true );
	if ( ! is_array( $data ) ) { $data = array( 'plans' => array(), 'countries' => array(), 'regions' => array() ); }
	foreach ( array( 'countries', 'regions' ) as $k ) {
		foreach ( $data[ $k ] as &$row ) { $row['imgUrl'] = qi_asset( 'dest/' . $row['img'] . '.jpg' ); }
		unset( $row );
	}
	$data['popular'] = array( 'Japan', 'United States', 'Türkiye', 'Saudi Arabia', 'UAE', 'United Kingdom', 'France', 'Spain' );
	$data['cart']    = home_url( '/cart/' );
	$data['ids']     = get_option( 'qi_product_map', array() );
	$data['start']   = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$data['flags']   = qi_asset( 'flags/' );
	return '<script type="application/json" id="qi-dest-data">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>';
} );
