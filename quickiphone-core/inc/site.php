<?php
/**
 * Site-wide behaviour: scripts, currencies, support tickets, newsletter, WooCommerce tweaks, favicon, live chat.
 * Moved unchanged from the old Divi child theme (functions.php) unless noted.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* URL of a file in this plugin's assets folder. */
function qi_asset( $path ) {
	return esc_url( QI_CORE_URL . 'assets/' . ltrim( $path, '/' ) );
}

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_script( 'qi-app', QI_CORE_URL . 'assets/app.js', array(), filemtime( QI_CORE_DIR . 'assets/app.js' ), true );
	wp_register_script( 'qi-dest', QI_CORE_URL . 'assets/dest.js', array(), filemtime( QI_CORE_DIR . 'assets/dest.js' ), true ); // printed by the destination finder block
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

/* Support form (block "Support form"). */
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
		$body   = "Ticket: $ticket\nName: $name\nEmail: $email\nTopic: $topic\nOrder: $order\n\n$message";
		$ok     = wp_mail( 'support@quickiphone.com', '[' . $ticket . '] ' . $subject, $body, array( 'Reply-To: ' . $email ) );
	}
	// Confirmation to the customer: fixed text only (nothing the visitor typed), and rate limited
	// per address, per IP and globally so the form cannot be used to mail strangers.
	if ( $ok ) {
		$ip       = qi_ip();
		$k_e      = 'qi_conf_' . md5( strtolower( $email ) );
		$k_ip     = 'qi_confip_' . md5( $ip );
		$sent_ip  = (int) get_transient( $k_ip );
		$sent_all = (int) get_transient( 'qi_conf_hour' );
		if ( ! get_transient( $k_e ) && $sent_ip < 3 && $sent_all < 60 ) {
			set_transient( $k_e, 1, 10 * MINUTE_IN_SECONDS );
			set_transient( $k_ip, $sent_ip + 1, HOUR_IN_SECONDS );
			set_transient( 'qi_conf_hour', $sent_all + 1, HOUR_IN_SECONDS );
			wp_mail(
				$email,
				'We received your ticket ' . $ticket,
				"Thanks for contacting Quickiphone. Your ticket number: $ticket\n\nOur support team will reply by email soon. Please quote this number if you write to us again.\n\nQuickiphone Support\nsupport@quickiphone.com",
				array( 'Reply-To: support@quickiphone.com' )
			);
		}
	}
	wp_safe_redirect( add_query_arg( array( 'sent' => $ok ? '1' : '0', 'ticket' => $ok ? $ticket : false ), wp_get_referer() ?: home_url( '/support/' ) ) );
	exit;
}

/* Newsletter signup (block "Newsletter signup"). Stores the address and emails the team. */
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
	$d = qi_catalog();
	$o = '';
	foreach ( array_merge( $d['countries'], $d['regions'] ) as $r ) {
		$o .= '<option value="' . esc_attr( $r['name'] ) . '">';
	}
	return '<datalist id="qi-countries">' . $o . '</datalist>';
}
add_action( 'wp_footer', function () { echo qi_country_datalist(); } ); // shared by every search box on the page

/* Cart/checkout thumbnails: use the brand mark when a product has no image. */
add_filter( 'woocommerce_placeholder_img_src', function () {
	return QI_CORE_URL . 'assets/quickiphone-symbol.png';
} );

/* Send "Return to shop" to the destinations page. */
add_filter( 'woocommerce_return_to_shop_redirect', function () {
	return home_url( '/destinations/' );
} );

/* Buying a plan goes straight to checkout; the cart is still reachable from the header icon. */
add_filter( 'woocommerce_add_to_cart_redirect', function ( $url ) {
	return function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : $url;
} );

/* Favicon (brand symbol) on every page, including the login screen, unless a Site Icon is set in Settings → General. */
function qi_favicon() {
	if ( has_site_icon() ) { return; }
	echo '<link rel="icon" type="image/png" sizes="32x32" href="' . qi_asset( 'favicon-32.png' ) . '">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . qi_asset( 'favicon-180.png' ) . '">' . "\n";
}
add_action( 'wp_head', 'qi_favicon', 1 );
add_action( 'login_head', 'qi_favicon' );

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
	$saved = get_option( 'qi_currency_list' ); // edited in wp-admin > Destinations
	if ( is_array( $saved ) && $saved ) { return $saved; }
	$t = qi_currency_table();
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
	echo '<script>window.QI_CUR=' . wp_json_encode( qi_currencies() ) . ";</script>\n";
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
	if ( 'local' === wp_get_environment_type() ) { return; } // no chat on the local test copy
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

// Google Translate mounts here; [qi_year] keeps the footer copyright current.
add_action( 'wp_body_open', function () { echo '<div id="qi-gt" hidden></div>'; } );
add_shortcode( 'qi_year', function () { return gmdate( 'Y' ); } );
// The footer's "© [qi_year]" lives in a template part, where shortcodes are not run.
add_filter( 'render_block_core/template-part', function ( $html ) { return str_replace( '[qi_year]', gmdate( 'Y' ), $html ); } );
