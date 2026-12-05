<?php
/**
 * The site's interactive pieces as blocks (category "Quickiphone" in the block inserter). They are rendered on the
 * server from the catalogue and settings, so prices, destinations and social links always match wp-admin.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* name => [ title, icon (dashicon), description, attributes, render callback ] */
function qi_block_list() {
	return array(
		'search'              => array( 'Destination search', 'search', 'Search box with country suggestions; opens the Destinations page.', array( 'placeholder' => array( 'type' => 'string', 'default' => 'Where are you traveling?' ) ), 'qi_render_search' ),
		'header-actions'      => array( 'Header buttons', 'admin-users', 'Search, account, language, currency and cart buttons for the header.', array(), 'qi_render_header_actions' ),
		'destination-cards'   => array( 'Popular destination cards', 'location', 'Cards for the destinations ticked "Popular" in Destinations, with their lowest price.', array( 'count' => array( 'type' => 'number', 'default' => 4 ) ), 'qi_render_dest_cards' ),
		'region-cards'        => array( 'Regional plan cards', 'admin-site-alt3', 'Row of the multi-country (region) destinations with their lowest price.', array( 'count' => array( 'type' => 'number', 'default' => 3 ) ), 'qi_render_region_cards' ),
		'destination-finder'  => array( 'Destination finder', 'location-alt', 'Country picker and plan list of the Destinations page.', array(), 'qi_render_finder' ),
		'compat'              => array( 'eSIM compatibility checker', 'smartphone', 'Phone brand and model check.', array(), 'qi_render_compat' ),
		'support-form'        => array( 'Support form', 'email', 'Ticket form; tickets go to support@quickiphone.com with a CAS- number.', array(), 'qi_render_support_form' ),
		'newsletter'          => array( 'Newsletter signup', 'email-alt', 'Email box for special offers.', array(), 'qi_render_newsletter' ),
		'social'              => array( 'Social links', 'share', 'Icons for the links set in Destinations → Plans, currencies & links.', array(), 'qi_render_social' ),
		'faq-search'          => array( 'FAQ search', 'search', 'Filters the FAQ (Details blocks with the class qi-faq-item) as the visitor types.', array( 'placeholder' => array( 'type' => 'string', 'default' => 'Search eSIM questions' ) ), 'qi_render_faq_search' ),
		'howto'               => array( 'How eSIM works', 'list-view', 'Three-step guide shown on product pages.', array(), 'qi_render_howto' ),
	);
}

add_action( 'init', function () {
	wp_register_script( 'qi-blocks-editor', QI_CORE_URL . 'blocks/editor.js', array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-components' ), filemtime( QI_CORE_DIR . 'blocks/editor.js' ), true );
	$list = array();
	foreach ( qi_block_list() as $slug => $b ) {
		register_block_type( 'quickiphone/' . $slug, array(
			'api_version'     => 3,
			'title'           => $b[0],
			'category'        => 'quickiphone',
			'icon'            => $b[1],
			'description'     => $b[2],
			'attributes'      => $b[3] + array( 'className' => array( 'type' => 'string' ) ),
			'supports'        => array( 'html' => false, 'customClassName' => true ),
			'render_callback' => $b[4],
			'editor_script'   => 'qi-blocks-editor',
		) );
		$list[] = array( 'name' => 'quickiphone/' . $slug, 'title' => $b[0], 'icon' => $b[1], 'attributes' => $b[3] );
	}
	wp_add_inline_script( 'qi-blocks-editor', 'window.QI_BLOCKS=' . wp_json_encode( $list ) . ';', 'before' );
} );

add_filter( 'block_categories_all', function ( $cats ) {
	array_unshift( $cats, array( 'slug' => 'quickiphone', 'title' => 'Quickiphone' ) );
	return $cats;
} );

/* Extra classes typed in the block's "Additional CSS class" field. */
function qi_cls( $a, $base ) {
	return esc_attr( trim( $base . ' ' . ( $a['className'] ?? '' ) ) );
}

/* Lowest price and data range of one catalogue row (prices are USD; app.js converts them for the visitor). */
function qi_row_summary( $row, $plans ) {
	$min = null; $lo = null; $hi = null;
	foreach ( $row['prices'] as $i => $p ) {
		if ( null === $p ) { continue; }
		$min = null === $min ? $p : min( $min, $p );
		$gb  = $plans[ $i ][1];
		$lo  = null === $lo ? $gb : min( $lo, $gb );
		$hi  = null === $hi ? $gb : max( $hi, $gb );
	}
	foreach ( $row['unlimited'] ?? array() as $u ) { $min = null === $min ? $u[1] : min( $min, $u[1] ); }
	$range = null === $lo ? '' : $lo . ' GB – ' . ( ! empty( $row['unlimited'] ) ? 'Unlimited' : $hi . ' GB' );
	return array( $min, $range );
}

function qi_render_search( $a ) {
	return '<form class="' . qi_cls( $a, 'qi-search' ) . '" action="' . esc_url( home_url( '/destinations/' ) ) . '" method="get" role="search"><input type="text" name="q" list="qi-countries" autocomplete="off" placeholder="' . esc_attr( $a['placeholder'] ) . '" aria-label="Search destinations"><button type="submit" aria-label="Search">→</button></form>';
}

function qi_render_header_actions( $a ) {
	$flags = QI_CORE_URL . 'assets/flags/';
	$langs = array( 'en' => 'English', 'es' => 'Español', 'fr' => 'Français', 'de' => 'Deutsch', 'ar' => 'العربية' );
	ob_start();
	?>
<div class="<?php echo qi_cls( $a, 'qi-actions' ); ?>">
	<form class="qi-hsearch" action="<?php echo esc_url( home_url( '/destinations/' ) ); ?>" method="get" role="search">
		<input type="search" name="q" list="qi-countries" placeholder="Search destinations" aria-label="Search destinations" autocomplete="off">
		<button type="submit" aria-label="Search">&#128269;</button>
	</form>
	<a class="qi-pill qi-ico qi-acct" href="<?php echo esc_url( home_url( '/account/' ) ); ?>" aria-label="My account" title="My account"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg></a>
	<div class="qi-curwrap" translate="no">
		<button type="button" class="qi-pill qi-langbtn" data-qi-langbtn aria-haspopup="true" aria-label="Change language">&#127760; <span data-qi-langlabel translate="no">EN</span> &#9662;</button>
		<div class="qi-curmenu" hidden>
			<?php foreach ( $langs as $k => $l ) : ?><button type="button" data-qi-lang="<?php echo esc_attr( $k ); ?>" translate="no"><?php echo esc_html( $l ); ?></button><?php endforeach; ?>
		</div>
	</div>
	<div class="qi-curwrap" translate="no">
		<button type="button" class="qi-pill qi-lang" data-qi-curbtn aria-haspopup="true" aria-label="Change currency"><img src="<?php echo esc_url( $flags . 'us.svg' ); ?>" alt="" width="22" height="16" data-flag-base="<?php echo esc_url( $flags ); ?>"> <span data-qi-curlabel>USD</span> &#9662;</button>
		<div class="qi-curmenu" hidden>
			<?php foreach ( qi_currencies() as $k => $c ) : ?>
			<button type="button" data-qi-cur="<?php echo esc_attr( $k ); ?>"><?php if ( $c['flag'] && file_exists( QI_CORE_DIR . 'assets/flags/' . $c['flag'] . '.svg' ) ) : ?><img src="<?php echo esc_url( $flags . $c['flag'] . '.svg' ); ?>" alt="" width="22" height="16"> <?php endif; ?><?php echo esc_html( $c['label'] ); ?></button>
			<?php endforeach; ?>
		</div>
	</div>
	<a class="qi-pill qi-ico qi-cart" href="<?php echo esc_url( home_url( '/cart/' ) ); ?>" aria-label="Cart"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a1 1 0 0 0 1 .8h8.9a1 1 0 0 0 1-.8L20.6 8H6"/></svg><?php echo qi_cart_badge(); ?></a>
</div>
	<?php
	return ob_get_clean();
}

function qi_render_dest_cards( $a ) {
	$d    = qi_catalog();
	$rows = array();
	foreach ( $d['countries'] as $r ) { $rows[ $r['name'] ] = $r; }
	$out = '';
	foreach ( array_slice( array_values( array_filter( array_map( function ( $n ) use ( $rows ) { return $rows[ $n ] ?? null; }, $d['popular'] ) ) ), 0, max( 1, (int) $a['count'] ) ) as $r ) {
		list( $min, $range ) = qi_row_summary( $r, $d['plans'] );
		$speed = false !== strpos( $r['net'], '5G' ) ? '4G/5G' : '4G';
		$out  .= '<a class="qi-card qi-dest" href="' . esc_url( home_url( '/destinations/?q=' . rawurlencode( $r['name'] ) ) ) . '" aria-label="' . esc_attr( 'See plans for ' . $r['name'] ) . '">'
			. '<div class="img" style="background-image:url(\'' . esc_url( $r['imgUrl'] ) . '\')"><span class="code">' . esc_html( $r['code'] ) . '</span></div>'
			. '<div class="body"><h3>' . esc_html( $r['name'] ) . '</h3><small>' . esc_html( trim( $range . ' · ' . $speed, ' ·' ) ) . '</small>'
			. '<div class="foot"><span><small>FROM</small><b class="price">' . ( null === $min ? '' : '$' . number_format( $min, 2 ) ) . '</b></span><i class="go">&rarr;</i></div></div></a>';
	}
	return '<div class="' . qi_cls( $a, 'qi-grid qi-grid--4' ) . '">' . $out . '</div>';
}

function qi_render_region_cards( $a ) {
	$d   = qi_catalog();
	$out = '';
	foreach ( array_slice( $d['regions'], 0, max( 1, (int) $a['count'] ) ) as $r ) {
		list( $min ) = qi_row_summary( $r, $d['plans'] );
		$cover       = preg_match( '/(\d+\+?\s+countries)/i', $r['net'], $m ) ? $m[1] : '';
		$out        .= '<a href="' . esc_url( home_url( '/destinations/?q=' . rawurlencode( $r['name'] ) ) ) . '"><i class="ic">' . esc_html( $r['code'] ) . '</i><span><b>' . esc_html( $r['name'] ) . '</b><small>' . esc_html( $cover ) . '</small></span>'
			. '<em class="from"><small>From</small><b class="price">' . ( null === $min ? '' : '$' . number_format( $min, 2 ) ) . '</b></em></a>';
	}
	return '<div class="' . qi_cls( $a, 'qi-regions' ) . '">' . $out . '</div>';
}

function qi_render_finder( $a ) {
	wp_enqueue_script( 'qi-dest' );
	$data          = qi_catalog();
	$data['cart']  = home_url( '/cart/' );
	$data['start'] = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$data['flags'] = qi_asset( 'flags/' );
	$filters = '<button type="button" class="on" data-f="">All plans</button>';
	foreach ( array_unique( array_column( qi_plans(), 'type' ) ) as $t ) { $filters .= '<button type="button" data-f="' . esc_attr( $t ) . '">' . esc_html( $t ) . '</button>'; }
	return '<div class="' . qi_cls( $a, 'qi-finder' ) . '"><div class="qi-dband"><div class="qi-wrap qi-dest-top"><a class="qi-back" href="' . esc_url( home_url( '/' ) ) . '">&larr; Back to home</a><div class="qi-seg" role="tablist"><button type="button" class="on" data-mode="countries">Popular Countries</button><button type="button" data-mode="regions">Multiple Countries</button></div><div class="qi-tiles" data-tiles></div></div>'
		. '<section class="qi-dhero" data-hero><div class="qi-wrap qi-dhero-in"><div><span class="qi-eyebrow qi-eyebrow--yellow" data-kicker>Local eSIM plans</span><h1 data-title>Explore.</h1><p class="tag" data-tag></p><p class="sub">Reliable prepaid travel data with transparent pricing, instant QR delivery, and no roaming surprises.</p></div><div class="qi-pick"><label for="qi-country" data-pick-label>Select your country</label><div><span class="code" data-code></span><select id="qi-country" data-select></select></div></div></div></section></div>'
		. '<section class="qi-section qi-plans"><div class="qi-wrap"><p class="qi-kicker" data-avail>Available packages for</p><h2 data-name></h2><p class="qi-lead" data-net></p><div class="qi-chipsbar" data-filters>' . $filters . '</div><div class="qi-plangrid" data-plans></div></div></section>'
		. '<script type="application/json" id="qi-dest-data">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script></div>';
}

function qi_render_compat( $a ) {
	$phones = array(
		'Apple'    => array( 'iPhone XR', 'iPhone XS', 'iPhone XS Max', 'iPhone 11', 'iPhone 11 Pro', 'iPhone 11 Pro Max', 'iPhone SE (2020)', 'iPhone 12 mini', 'iPhone 12', 'iPhone 12 Pro', 'iPhone 12 Pro Max', 'iPhone 13 mini', 'iPhone 13', 'iPhone 13 Pro', 'iPhone 13 Pro Max', 'iPhone SE (2022)', 'iPhone 14', 'iPhone 14 Plus', 'iPhone 14 Pro', 'iPhone 14 Pro Max', 'iPhone 15', 'iPhone 15 Plus', 'iPhone 15 Pro', 'iPhone 15 Pro Max', 'iPhone 16', 'iPhone 16 Plus', 'iPhone 16 Pro', 'iPhone 16 Pro Max' ),
		'Samsung'  => array( 'Galaxy S20', 'Galaxy S20+', 'Galaxy S20 Ultra', 'Galaxy S21', 'Galaxy S21+', 'Galaxy S21 Ultra', 'Galaxy S22', 'Galaxy S22+', 'Galaxy S22 Ultra', 'Galaxy S23', 'Galaxy S23+', 'Galaxy S23 Ultra', 'Galaxy S24', 'Galaxy S24+', 'Galaxy S24 Ultra', 'Galaxy S25', 'Galaxy Note 20', 'Galaxy Note 20 Ultra', 'Galaxy Z Flip', 'Galaxy Z Flip3', 'Galaxy Z Flip4', 'Galaxy Z Flip5', 'Galaxy Z Fold2', 'Galaxy Z Fold3', 'Galaxy Z Fold4', 'Galaxy Z Fold5' ),
		'Google'   => array( 'Pixel 3', 'Pixel 3 XL', 'Pixel 3a', 'Pixel 3a XL', 'Pixel 4', 'Pixel 4 XL', 'Pixel 4a', 'Pixel 5', 'Pixel 5a', 'Pixel 6', 'Pixel 6 Pro', 'Pixel 6a', 'Pixel 7', 'Pixel 7 Pro', 'Pixel 7a', 'Pixel 8', 'Pixel 8 Pro', 'Pixel 8a', 'Pixel 9', 'Pixel 9 Pro', 'Pixel 9 Pro XL', 'Pixel Fold' ),
		'Huawei'   => array( 'P40', 'P40 Pro', 'Mate 40 Pro', 'Pura 70 Pro' ),
		'Xiaomi'   => array( '12T Pro', '13', '13 Lite', '13T', '13T Pro', '14', '14T', '14T Pro' ),
		'Oppo'     => array( 'Find X3 Pro', 'Find X5', 'Find X5 Pro', 'Reno 5A', 'Reno 6 Pro 5G', 'Find N2 Flip' ),
		'Motorola' => array( 'Razr (2019)', 'Razr 5G', 'Razr 40', 'Razr 40 Ultra', 'Edge 40 Pro' ),
		'Sony'     => array( 'Xperia 10 III Lite', 'Xperia 10 IV', 'Xperia 1 IV', 'Xperia 5 IV' ),
	);
	$opts = '';
	foreach ( array_keys( $phones ) as $b ) { $opts .= '<option>' . esc_html( $b ) . '</option>'; }
	ob_start();
	?>
<section class="<?php echo qi_cls( $a, 'qi-section qi-compat' ); ?>">
	<div class="qi-wrap">
		<h2>eSIM Compatibility?</h2>
		<div class="qi-compat-card">
			<span class="qi-kicker">Check your phone</span>
			<h3>Check Your Phone Compatibility</h3>
			<p>Select your phone brand and model to confirm your device supports eSIM. Get set for instant, effortless connectivity.</p>
			<select class="qi-brand" aria-label="Phone brand"><option value="">Choose your brand</option><?php echo $opts; ?></select>
			<select class="qi-model" aria-label="Phone model" disabled><option value="">Choose your device</option></select>
			<div class="res" role="status"></div>
			<small>Not listed? Dial *#06# on your phone: if an EID number appears, it supports eSIM. Carrier-locked phones may need unlocking first.</small>
		</div>
	</div>
	<script type="application/json" class="qi-phones"><?php echo wp_json_encode( $phones ); ?></script>
</section>
	<?php
	return ob_get_clean();
}

function qi_render_support_form( $a ) {
	$notice = '';
	if ( isset( $_GET['sent'] ) ) {
		if ( '1' !== $_GET['sent'] ) {
			$notice = '<div class="qi-notice">Sorry, we could not send your ticket. Please email support@quickiphone.com directly.</div>';
		} else {
			$t      = isset( $_GET['ticket'] ) ? sanitize_text_field( wp_unslash( $_GET['ticket'] ) ) : '';
			$n      = preg_match( '/^CAS-\d{7}$/', $t ) ? ' Your ticket number is <strong>' . esc_html( $t ) . '</strong>.' : '';
			$notice = '<div class="qi-notice">Thanks! Your ticket was sent.' . $n . " We'll reply by email soon.</div>";
		}
	}
	return $notice . '<form class="' . qi_cls( $a, 'qi-form' ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="qi_support"><input type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">'
		. '<label>Full name<input type="text" name="name" placeholder="Your name" required></label><label>Email address<input type="email" name="email" placeholder="you@example.com" required></label>'
		. '<label>What can we help with? <select name="topic"><option>eSIM installation</option><option>Activation or connection</option><option>Order or payment</option><option>Coverage or data speed</option><option>Refund request</option><option>Something else</option></select></label>'
		. '<label>Order number (optional)<input type="text" name="order" placeholder="QI-000000"></label><label>Subject<input type="text" name="subject" placeholder="A short summary of the issue" required></label>'
		. '<label>Message<textarea name="message" placeholder="Tell us what happened, which device you use, and what you have already tried." required></textarea></label><button class="qi-btn" type="submit">Submit ticket</button></form>';
}

function qi_render_newsletter( $a ) {
	$msg = isset( $_GET['joined'] ) ? '<p class="qi-joined">' . ( '1' === $_GET['joined'] ? 'Thanks, you are on the list.' : 'Sorry, please try again later.' ) . '</p>' : '';
	return '<form class="' . qi_cls( $a, 'qi-sub' ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="qi_news"><input type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px"><input type="email" name="email" required placeholder="Email address" aria-label="Email address for special offers"><button class="qi-btn qi-btn--yellow" type="submit">Join</button></form>' . $msg;
}

function qi_render_social( $a ) {
	$s   = qi_social();
	$out = '';
	foreach ( qi_social_labels() as $k => $l ) {
		if ( ! empty( $s[ $k ] ) ) { $out .= '<a href="' . esc_url( $s[ $k ] ) . '" aria-label="' . esc_attr( $l[0] ) . '">' . esc_html( $l[1] ) . '</a>'; }
	}
	return '<p class="' . qi_cls( $a, 'qi-social' ) . '">' . $out . '</p>';
}

function qi_render_faq_search( $a ) {
	return '<div class="' . qi_cls( $a, 'qi-search' ) . '"><input type="text" data-qi-faq-search placeholder="' . esc_attr( $a['placeholder'] ) . '" aria-label="Search frequently asked questions"></div>';
}

function qi_render_howto( $a ) {
	return '<section class="' . qi_cls( $a, 'qi-howto' ) . '"><h2>How eSIM works</h2><ol><li><b>Buy your plan.</b> Pick a plan and check out. Your QR code arrives by email.</li><li><b>Install over Wi-Fi.</b> Scan the QR code in your phone settings before you travel.</li><li><b>Connect on arrival.</b> Switch on the eSIM when you land and you are online.</li></ol></section>';
}
