<?php
/**
 * Editable catalogue: destinations, plans, prices, currencies and social links, all managed in wp-admin
 * under "Destinations". WooCommerce products are created and updated from these screens, so the price
 * shown on the site is the price charged. Until the first import, data/destinations.json is used as before.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- Reading ---------- */

function qi_json_catalog() {
	$d = json_decode( (string) file_get_contents( get_stylesheet_directory() . '/data/destinations.json' ), true );
	return is_array( $d ) ? $d : array( 'plans' => array(), 'countries' => array(), 'regions' => array() );
}

/* Global plan list: [ id, type (filter name), gb, days, hot ]. Ids are never reused: they tie prices to products. */
function qi_plans() {
	$p = get_option( 'qi_plans' );
	if ( is_array( $p ) ) { return $p; }
	$out = array();
	foreach ( qi_json_catalog()['plans'] as $i => $r ) {
		$out[] = array( 'id' => $i, 'type' => $r[0], 'gb' => $r[1], 'days' => $r[2], 'hot' => ! empty( $r[3] ) );
	}
	return $out;
}

function qi_dest_posts( $status = 'publish' ) {
	return get_posts( array( 'post_type' => 'qi_destination', 'post_status' => $status, 'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ) ) );
}
function qi_dest_meta( $id ) {
	$m = get_post_meta( $id, '_qi', true );
	return array_merge( array( 'type' => 'c', 'code' => '', 'img' => '', 'net' => '', 'tag' => '', 'popular' => false, 'prices' => array(), 'unlimited' => array(), 'ids' => array() ), is_array( $m ) ? $m : array() );
}

/* Same shape the front end already used, plus plan id, image URL, popular list and product ids. */
function qi_catalog() {
	$plans = qi_plans();
	$out   = array( 'plans' => array(), 'countries' => array(), 'regions' => array(), 'popular' => array(), 'ids' => array() );
	foreach ( $plans as $p ) { $out['plans'][] = array( $p['type'], $p['gb'], $p['days'], ! empty( $p['hot'] ), $p['id'] ); }

	if ( ! get_option( 'qi_catalog_imported' ) ) {
		$j = qi_json_catalog();
		foreach ( array( 'countries', 'regions' ) as $k ) {
			foreach ( $j[ $k ] as $row ) {
				$row['imgUrl'] = qi_asset( 'dest/' . $row['img'] . '.jpg' );
				$out[ $k ][]   = $row;
			}
		}
		$out['popular'] = array( 'Japan', 'United States', 'Türkiye', 'Saudi Arabia', 'UAE', 'United Kingdom', 'France', 'Spain' );
		$out['ids']     = get_option( 'qi_product_map', array() );
		return $out;
	}

	foreach ( qi_dest_posts() as $post ) {
		$m      = qi_dest_meta( $post->ID );
		$name   = $post->post_title;
		$prefix = 'r' === $m['type'] ? 'r' : 'c';
		$row    = array(
			'name' => $name, 'code' => $m['code'], 'net' => $m['net'], 'tag' => $m['tag'],
			'imgUrl' => get_the_post_thumbnail_url( $post->ID, 'large' ) ?: qi_asset( $m['img'] ? 'dest/' . $m['img'] . '.jpg' : 'quickiphone-symbol.png' ),
			'prices' => array(),
		);
		foreach ( $plans as $p ) {
			$price           = $m['prices'][ $p['id'] ] ?? null;
			$row['prices'][] = $price;
			if ( null !== $price && ! empty( $m['ids'][ $p['id'] ] ) ) { $out['ids'][ "$prefix|$name|{$p['id']}" ] = $m['ids'][ $p['id'] ]; }
		}
		if ( $m['unlimited'] ) {
			$row['unlimited'] = $m['unlimited'];
			foreach ( $m['unlimited'] as $u ) {
				if ( ! empty( $m['ids'][ 'u' . $u[0] ] ) ) { $out['ids'][ "$prefix|$name|u{$u[0]}" ] = $m['ids'][ 'u' . $u[0] ]; }
			}
		}
		$out[ 'r' === $prefix ? 'regions' : 'countries' ][] = $row;
		if ( $m['popular'] ) { $out['popular'][] = $name; }
	}
	return $out;
}

function qi_social() {
	$s = get_option( 'qi_social' );
	if ( is_array( $s ) ) { return $s; }
	return array( 'instagram' => 'https://www.instagram.com/', 'facebook' => 'https://www.facebook.com/', 'x' => 'https://x.com/', 'linkedin' => 'https://www.linkedin.com/' );
}
function qi_social_labels() {
	return array( 'instagram' => array( 'Instagram', 'IG' ), 'facebook' => array( 'Facebook', 'f' ), 'x' => array( 'X', 'X' ), 'linkedin' => array( 'LinkedIn', 'in' ), 'youtube' => array( 'YouTube', 'YT' ), 'tiktok' => array( 'TikTok', 'TT' ), 'whatsapp' => array( 'WhatsApp', 'WA' ) );
}

/* ---------- WooCommerce products ---------- */

function qi_term_id( $name ) {
	$t = term_exists( $name, 'product_cat' );
	if ( ! $t ) { $t = wp_insert_term( $name, 'product_cat' ); }
	return is_wp_error( $t ) ? 0 : (int) ( is_array( $t ) ? $t['term_id'] : $t );
}

/* Create/update one product per sold plan; hide (draft) the ones no longer sold. Nothing is deleted, so order history stays intact. */
function qi_sync_products( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || ! class_exists( 'WC_Product_Simple' ) ) { return; }
	$m      = qi_dest_meta( $post_id );
	$name   = $post->post_title;
	$region = 'r' === $m['type'];
	$want   = array(); // key => [ product name, price, sku part ]
	if ( 'publish' === $post->post_status ) {
		foreach ( qi_plans() as $p ) {
			if ( isset( $m['prices'][ $p['id'] ] ) ) {
				$want[ (string) $p['id'] ] = array( "$name eSIM - {$p['gb']} GB / {$p['days']} days", $m['prices'][ $p['id'] ], "{$p['gb']}GB-{$p['days']}D-{$p['id']}" );
			}
		}
		foreach ( $m['unlimited'] as $u ) {
			$want[ 'u' . $u[0] ] = array( "$name eSIM - Unlimited / {$u[0]} " . ( 1 === (int) $u[0] ? 'day' : 'days' ), $u[1], "UNL-{$u[0]}D" );
		}
	}
	$cat = qi_term_id( $region ? 'Regional eSIMs' : 'Country eSIMs' );
	foreach ( $want as $key => $w ) {
		$product = ! empty( $m['ids'][ $key ] ) ? wc_get_product( $m['ids'][ $key ] ) : null;
		if ( ! $product ) {
			$product = new WC_Product_Simple();
			$product->set_sku( strtoupper( ( $region ? 'R' : 'C' ) . "-{$m['code']}-$post_id-{$w[2]}" ) );
			$product->set_catalog_visibility( 'hidden' );
			$product->set_virtual( true );
		}
		$product->set_name( $w[0] );
		$product->set_status( 'publish' );
		$product->set_regular_price( number_format( (float) $w[1], 2, '.', '' ) );
		$product->set_short_description( $m['net'] );
		$product->set_category_ids( array( $cat ) );
		try {
			$m['ids'][ $key ] = $product->save();
		} catch ( WC_Data_Exception $e ) {
			error_log( "Quickiphone: could not save product '{$w[0]}': " . $e->getMessage() );
		}
	}
	foreach ( $m['ids'] as $key => $id ) {
		$product = isset( $want[ (string) $key ] ) ? null : wc_get_product( $id );
		if ( $product && 'draft' !== $product->get_status() ) {
			$product->set_status( 'draft' );
			$product->save();
		}
	}
	update_post_meta( $post_id, '_qi', wp_slash( $m ) );
}

function qi_purge_cache() { do_action( 'litespeed_purge_all' ); }

/* ---------- Cleaning input ---------- */

function qi_price( $v ) {
	$v = str_replace( ',', '.', trim( (string) $v ) );
	return ( is_numeric( $v ) && $v > 0 ) ? round( (float) $v, 2 ) : null;
}

function qi_clean_dest( array $in, array $old ) {
	$old['type'] = 'r' === ( $in['type'] ?? '' ) ? 'r' : 'c';
	$old['code'] = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', $in['code'] ?? '' ), 0, 3 ) );
	foreach ( array( 'net', 'tag' ) as $k ) { $old[ $k ] = sanitize_text_field( $in[ $k ] ?? '' ); }
	$old['popular'] = ! empty( $in['popular'] );
	$old['prices']  = array();
	foreach ( (array) ( $in['prices'] ?? array() ) as $id => $v ) {
		if ( null !== qi_price( $v ) ) { $old['prices'][ (int) $id ] = qi_price( $v ); }
	}
	$unl = array();
	foreach ( (array) ( $in['unl_days'] ?? array() ) as $i => $days ) {
		$days  = (int) $days;
		$price = qi_price( $in['unl_price'][ $i ] ?? '' );
		if ( $days > 0 && null !== $price ) { $unl[ $days ] = array( $days, $price ); }
	}
	ksort( $unl );
	$old['unlimited'] = array_values( $unl );
	return $old;
}

/* Rows without a name or sizes are dropped; new rows get the next free id. */
function qi_clean_plans( array $rows, &$next ) {
	$out = array();
	foreach ( $rows as $r ) {
		$type = sanitize_text_field( $r['type'] ?? '' );
		$gb   = (float) ( $r['gb'] ?? 0 );
		$days = (int) ( $r['days'] ?? 0 );
		if ( '' === $type || 'Unlimited' === $type || $gb <= 0 || $days <= 0 ) { continue; }
		$id    = ( isset( $r['id'] ) && '' !== $r['id'] ) ? (int) $r['id'] : $next++;
		$out[] = array( 'id' => $id, 'type' => $type, 'gb' => (int) $gb == $gb ? (int) $gb : $gb, 'days' => $days, 'hot' => ! empty( $r['hot'] ) );
	}
	return $out;
}

/* USD is always present at rate 1. Codes are three letters because prices are also charged in that currency. */
function qi_clean_currencies( array $rows ) {
	$out = array( 'usd' => array( 'rate' => 1, 'symbol' => '$', 'flag' => 'us', 'label' => 'USD' ) );
	foreach ( $rows as $r ) {
		$code = strtolower( trim( $r['code'] ?? '' ) );
		$rate = (float) str_replace( ',', '.', (string) ( $r['rate'] ?? '' ) );
		if ( 'usd' === $code || ! preg_match( '/^[a-z]{3}$/', $code ) || $rate <= 0 ) { continue; }
		$out[ $code ] = array(
			'rate'   => $rate,
			'symbol' => sanitize_text_field( $r['symbol'] ?? '' ) ?: strtoupper( $code ) . ' ',
			'flag'   => preg_replace( '/[^a-z]/', '', strtolower( $r['flag'] ?? '' ) ),
			'label'  => strtoupper( $code ),
		);
	}
	return $out;
}

/* ---------- Admin: destination screen ---------- */

add_action( 'init', function () {
	register_post_type( 'qi_destination', array(
		'labels'          => array( 'name' => 'Destinations', 'singular_name' => 'Destination', 'add_new_item' => 'Add destination', 'edit_item' => 'Edit destination', 'new_item' => 'New destination' ),
		'public'          => false,
		'show_ui'         => true,
		'menu_icon'       => 'dashicons-location-alt',
		'menu_position'   => 56,
		'supports'        => array( 'title', 'thumbnail', 'page-attributes' ),
		'capability_type' => 'product', // shop managers and admins, not editors
		'map_meta_cap'    => true,
	) );
} );
add_action( 'after_setup_theme', function () { add_theme_support( 'post-thumbnails' ); }, 20 );

add_action( 'add_meta_boxes_qi_destination', function () {
	add_meta_box( 'qi_dest', 'Details and prices (US dollars)', 'qi_dest_box', 'qi_destination', 'normal', 'high' );
} );

function qi_unl_row( $days, $price ) {
	echo '<tr><td><input type="number" min="1" name="qi[unl_days][]" value="' . esc_attr( $days ) . '"> days</td><td>$ <input type="text" inputmode="decimal" name="qi[unl_price][]" value="' . esc_attr( $price ) . '"></td><td><button type="button" class="button-link-delete qi-del">Remove</button></td></tr>';
}

function qi_dest_box( $post ) {
	$m = qi_dest_meta( $post->ID );
	wp_nonce_field( 'qi_dest', 'qi_dest_nonce' );
	echo '<table class="form-table"><tr><th><label for="qi-type">Type</label></th><td><select id="qi-type" name="qi[type]"><option value="c"' . selected( $m['type'], 'c', false ) . '>Country</option><option value="r"' . selected( $m['type'], 'r', false ) . '>Region (multiple countries)</option></select></td></tr>';
	$fields = array( 'code' => array( 'Country code', 'Two letters, e.g. JP (EU for Europe)' ), 'net' => array( 'Networks / coverage', 'Shown under the plans and on the product' ), 'tag' => array( 'Description', 'One sentence shown in the large banner' ) );
	foreach ( $fields as $k => $f ) {
		echo '<tr><th><label for="qi-' . $k . '">' . $f[0] . '</label></th><td><input id="qi-' . $k . '" class="large-text" name="qi[' . $k . ']" value="' . esc_attr( $m[ $k ] ) . '"><p class="description">' . $f[1] . '</p></td></tr>';
	}
	echo '<tr><th>Popular</th><td><label><input type="checkbox" name="qi[popular]" value="1"' . checked( $m['popular'], true, false ) . '> Show in "Popular Countries"</label></td></tr></table>';
	echo '<p>The picture is set with "Featured image" (right side). Display order is set with "Order" (lowest first).</p>';

	echo '<h3>Data plans</h3><p>Leave a price empty to not sell that plan here.</p><table class="widefat striped" style="max-width:640px"><thead><tr><th>Category</th><th>Data</th><th>Days</th><th>Price</th></tr></thead><tbody>';
	foreach ( qi_plans() as $p ) {
		echo '<tr><td>' . esc_html( $p['type'] ) . '</td><td>' . esc_html( $p['gb'] ) . ' GB</td><td>' . (int) $p['days'] . '</td><td>$ <input type="text" inputmode="decimal" name="qi[prices][' . (int) $p['id'] . ']" value="' . esc_attr( $m['prices'][ $p['id'] ] ?? '' ) . '"></td></tr>';
	}
	echo '</tbody></table>';

	echo '<h3>Unlimited plans</h3><p>The "Unlimited" filter appears on the site only when there is at least one row here.</p><table class="widefat striped" style="max-width:640px"><tbody id="qi-unl">';
	foreach ( $m['unlimited'] as $u ) { qi_unl_row( $u[0], $u[1] ); }
	echo '</tbody></table><template id="qi-unl-tpl">';
	qi_unl_row( '', '' );
	echo '</template><p><button type="button" class="button" data-qi-add="qi-unl">Add unlimited plan</button></p>';
	qi_rows_script();
}

/* Add/remove table rows: <button data-qi-add="ID"> clones template ID-tpl into tbody ID. */
function qi_rows_script() {
	?>
<script>
document.addEventListener('click', function (e) {
	var add = e.target.closest('[data-qi-add]');
	if (add) {
		var id = add.getAttribute('data-qi-add'), body = document.getElementById(id);
		var html = document.getElementById(id + '-tpl').innerHTML.replace(/__i__/g, 'n' + Date.now());
		body.insertAdjacentHTML('beforeend', html);
	}
	var del = e.target.closest('.qi-del');
	if (del) del.closest('tr').remove();
});
</script>
	<?php
}

add_action( 'save_post_qi_destination', function ( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'auto-draft' === $post->post_status || ! empty( $GLOBALS['qi_importing'] ) ) { return; }
	if ( isset( $_POST['qi_dest_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['qi_dest_nonce'] ), 'qi_dest' ) && current_user_can( 'edit_post', $post_id ) ) {
		update_post_meta( $post_id, '_qi', wp_slash( qi_clean_dest( (array) wp_unslash( $_POST['qi'] ?? array() ), qi_dest_meta( $post_id ) ) ) );
	}
	qi_sync_products( $post_id ); // also runs on publish, unpublish, trash and restore
	qi_purge_cache();
}, 10, 2 );

add_filter( 'manage_qi_destination_posts_columns', function ( $c ) {
	return array( 'cb' => $c['cb'], 'title' => 'Name', 'qi_type' => 'Type', 'qi_from' => 'Price from', 'qi_pop' => 'Popular' );
} );
add_action( 'manage_qi_destination_posts_custom_column', function ( $col, $id ) {
	$m = qi_dest_meta( $id );
	if ( 'qi_type' === $col ) { echo 'r' === $m['type'] ? 'Region' : 'Country'; }
	if ( 'qi_from' === $col ) {
		$all = array_merge( array_values( $m['prices'] ), array_column( $m['unlimited'], 1 ) );
		echo $all ? '$' . esc_html( number_format( min( $all ), 2 ) ) : '—';
	}
	if ( 'qi_pop' === $col ) { echo $m['popular'] ? 'Yes' : ''; }
}, 10, 2 );

// The admin list shows destinations in the same order as the site.
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'qi_destination' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', array( 'menu_order' => 'ASC', 'ID' => 'ASC' ) );
		$q->set( 'order', 'ASC' );
	}
} );

/* ---------- Admin: plans, currencies, social links, import ---------- */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=qi_destination', 'Plans, currencies and links', 'Plans, currencies & links', 'manage_woocommerce', 'qi-settings', 'qi_settings_page' );
} );

function qi_plan_row( $i, $p ) {
	$n = 'plans[' . $i . ']';
	echo '<tr><td><input type="hidden" name="' . $n . '[id]" value="' . esc_attr( $p['id'] ) . '"><input list="qi-types" name="' . $n . '[type]" value="' . esc_attr( $p['type'] ) . '"></td><td><input type="number" step="0.1" min="0.1" name="' . $n . '[gb]" value="' . esc_attr( $p['gb'] ) . '"></td><td><input type="number" min="1" name="' . $n . '[days]" value="' . esc_attr( $p['days'] ) . '"></td><td><input type="checkbox" name="' . $n . '[hot]" value="1"' . checked( ! empty( $p['hot'] ), true, false ) . '></td><td><button type="button" class="button-link-delete qi-del">Remove</button></td></tr>';
}
function qi_cur_row( $i, $code, $c ) {
	$n   = 'cur[' . $i . ']';
	$usd = 'usd' === $code;
	$ro  = $usd ? ' readonly' : '';
	echo '<tr>';
	foreach ( array( 'code' => $code, 'symbol' => $c['symbol'], 'rate' => '' === $c['rate'] ? '' : round( (float) $c['rate'], 6 ), 'flag' => $c['flag'] ) as $k => $v ) {
		echo '<td><input name="' . $n . '[' . $k . ']" value="' . esc_attr( $v ) . '"' . $ro . '></td>';
	}
	echo '<td>' . ( $usd ? 'Base currency' : '<button type="button" class="button-link-delete qi-del">Remove</button>' ) . '</td></tr>';
}

function qi_settings_page() {
	echo '<div class="wrap"><h1>Plans, currencies and links</h1>';
	if ( isset( $_GET['saved'] ) ) { echo '<div class="notice notice-success"><p>Saved.</p></div>'; }
	if ( ! get_option( 'qi_catalog_imported' ) ) {
		echo '<div class="notice notice-warning"><p>The site is still reading destinations from the theme file. Import them once to edit them here.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="qi_import">';
		wp_nonce_field( 'qi_import' );
		submit_button( 'Import current destinations', 'secondary' );
		echo '</form></div></div>';
		return;
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="qi_save">';
	wp_nonce_field( 'qi_save' );

	echo '<h2>Data plans</h2><p>"Category" creates the filter buttons on the Destinations page. After adding a plan, set its price on each destination.</p><datalist id="qi-types">';
	foreach ( array_unique( array_column( qi_plans(), 'type' ) ) as $t ) { echo '<option value="' . esc_attr( $t ) . '">'; }
	echo '</datalist><table class="widefat striped" style="max-width:820px"><thead><tr><th>Category</th><th>Data (GB)</th><th>Days</th><th>"Popular" badge</th><th></th></tr></thead><tbody id="qi-plans">';
	foreach ( qi_plans() as $i => $p ) { qi_plan_row( $i, $p ); }
	echo '</tbody></table><template id="qi-plans-tpl">';
	qi_plan_row( '__i__', array( 'id' => '', 'type' => '', 'gb' => '', 'days' => '', 'hot' => false ) );
	echo '</template><p><button type="button" class="button" data-qi-add="qi-plans">Add plan</button></p>';

	echo '<h2>Currencies</h2><p>Rate = how much of that currency equals 1 US dollar. Check that your payment provider accepts a currency before adding it. Flag = two-letter code of a flag file in the theme (may be empty).</p><table class="widefat striped" style="max-width:820px"><thead><tr><th>Code</th><th>Symbol</th><th>Rate</th><th>Flag</th><th></th></tr></thead><tbody id="qi-curs">';
	$i = 0;
	foreach ( qi_currencies() as $code => $c ) { qi_cur_row( $i++, $code, $c ); }
	echo '</tbody></table><template id="qi-curs-tpl">';
	qi_cur_row( '__i__', '', array( 'symbol' => '', 'rate' => '', 'flag' => '' ) );
	echo '</template><p><button type="button" class="button" data-qi-add="qi-curs">Add currency</button></p>';

	echo '<h2>Social media links</h2><p>Leave empty to hide an icon.</p><table class="form-table">';
	$social = qi_social();
	foreach ( qi_social_labels() as $k => $l ) {
		echo '<tr><th><label for="qi-s-' . $k . '">' . $l[0] . '</label></th><td><input type="url" id="qi-s-' . $k . '" class="regular-text" name="social[' . $k . ']" value="' . esc_attr( $social[ $k ] ?? '' ) . '"></td></tr>';
	}
	echo '</table>';
	submit_button( 'Save changes' );
	echo '</form></div>';
	qi_rows_script();
}

add_action( 'admin_post_qi_save', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( 'Not allowed.' ); }
	check_admin_referer( 'qi_save' );
	$in = wp_unslash( $_POST );

	$old   = qi_plans();
	$next  = max( (int) get_option( 'qi_plan_next', 0 ), $old ? max( array_column( $old, 'id' ) ) + 1 : 0 );
	$plans = qi_clean_plans( (array) ( $in['plans'] ?? array() ), $next );
	if ( $plans ) { // never wipe the whole plan list by accident
		update_option( 'qi_plans', $plans, false );
		update_option( 'qi_plan_next', $next, false );
	}
	update_option( 'qi_currency_list', qi_clean_currencies( (array) ( $in['cur'] ?? array() ) ) );
	$social = array();
	foreach ( array_keys( qi_social_labels() ) as $k ) { $social[ $k ] = esc_url_raw( trim( $in['social'][ $k ] ?? '' ), array( 'http', 'https' ) ); }
	update_option( 'qi_social', $social );

	// Plan sizes appear in product names, so products are rewritten only when those changed.
	$sig = function ( $list ) { return wp_json_encode( array_map( function ( $p ) { return array( $p['id'], (float) $p['gb'], $p['days'] ); }, $list ) ); };
	if ( $plans && $sig( $plans ) !== $sig( $old ) ) {
		set_time_limit( 300 ); // shortcut: syncs every destination in one request; queue it if the catalogue grows past a few hundred products
		foreach ( qi_dest_posts( 'any' ) as $post ) { qi_sync_products( $post->ID ); }
	}
	qi_purge_cache();
	wp_safe_redirect( admin_url( 'edit.php?post_type=qi_destination&page=qi-settings&saved=1' ) );
	exit;
} );

/* One-time move from data/destinations.json into editable entries, re-using the existing products. */
function qi_import() {
	if ( get_option( 'qi_catalog_imported' ) ) { return 0; }
	$GLOBALS['qi_importing'] = true; // products are synced once, after each entry has its details
	set_time_limit( 300 );
	$data = qi_catalog(); // still reading the file at this point
	update_option( 'qi_plans', qi_plans(), false );
	update_option( 'qi_plan_next', count( $data['plans'] ), false );
	$order = 0;
	$made  = array();
	foreach ( array( 'countries' => 'c', 'regions' => 'r' ) as $group => $prefix ) {
		foreach ( $data[ $group ] as $row ) {
			$have = get_posts( array( 'post_type' => 'qi_destination', 'post_status' => 'any', 'title' => $row['name'], 'numberposts' => 1 ) );
			$id   = $have ? $have[0]->ID : wp_insert_post( array( 'post_type' => 'qi_destination', 'post_status' => 'publish', 'post_title' => wp_slash( $row['name'] ), 'menu_order' => $order ) );
			$order++;
			$ids  = array();
			$keys = array_merge( array_keys( $row['prices'] ), array_map( function ( $u ) { return 'u' . $u[0]; }, $row['unlimited'] ?? array() ) );
			foreach ( $keys as $key ) {
				if ( ! empty( $data['ids'][ "$prefix|{$row['name']}|$key" ] ) ) { $ids[ $key ] = $data['ids'][ "$prefix|{$row['name']}|$key" ]; }
			}
			update_post_meta( $id, '_qi', wp_slash( array(
				'type' => $prefix, 'code' => $row['code'], 'img' => $row['img'], 'net' => $row['net'], 'tag' => $row['tag'],
				'popular' => in_array( $row['name'], $data['popular'], true ), 'prices' => $row['prices'], 'unlimited' => $row['unlimited'] ?? array(), 'ids' => $ids,
			) ) );
			$made[] = $id;
		}
	}
	foreach ( $made as $id ) { qi_sync_products( $id ); }
	$GLOBALS['qi_importing'] = false;
	update_option( 'qi_catalog_imported', 1 );
	qi_purge_cache();
	return count( $made );
}
add_action( 'admin_post_qi_import', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( 'Not allowed.' ); }
	check_admin_referer( 'qi_import' );
	qi_import();
	wp_safe_redirect( admin_url( 'edit.php?post_type=qi_destination' ) );
	exit;
} );
