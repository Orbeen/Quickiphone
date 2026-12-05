<?php
// Checks the editable catalogue on a LOCAL copy of the site (it changes data).
// Run: wp eval-file tests/catalog-check.php
if ( false === strpos( home_url(), 'localhost' ) ) { WP_CLI::error( 'Refusing to run on a non-local site.' ); }

$fail = 0;
$ok   = function ( $cond, $what ) use ( &$fail ) { echo ( $cond ? 'ok   ' : 'FAIL ' ) . $what . "\n"; if ( ! $cond ) { $fail++; } };
$find = function ( $name ) { $d = qi_catalog(); foreach ( array_merge( $d['countries'], $d['regions'] ) as $r ) { if ( $r['name'] === $name ) { return $r; } } return null; };

$before = qi_catalog();
$had    = (bool) get_option( 'qi_catalog_imported' );
$count  = function () { return (int) wp_count_posts( 'product' )->publish; };
$n0     = $count();
$made   = qi_import();
$after  = qi_catalog();
if ( ! $had ) {
	$unl = array_sum( array_map( function ( $r ) { return count( $r['unlimited'] ?? array() ); }, $before['countries'] ) );
	$ok( $made === count( $before['countries'] ) + count( $before['regions'] ), "imported $made destinations" );
	$ok( array_column( $before['countries'], 'name' ) === array_column( $after['countries'], 'name' ), 'same countries, same order' );
	$ok( array_column( $before['countries'], 'prices' ) == array_column( $after['countries'], 'prices' ), 'same prices' );
	$ok( $before['popular'] == array_values( array_intersect( $before['popular'], $after['popular'] ) ) && count( $before['popular'] ) === count( $after['popular'] ), 'same popular list' );
	$kept = array_diff_assoc( array_intersect_key( $before['ids'], array_flip( preg_grep( '/^[cr]\|/', array_keys( $before['ids'] ) ) ) ), $after['ids'] );
	$ok( ! $kept, 'existing product ids re-used' );
	$ok( $count() === $n0 + $unl, "only $unl unlimited products were added (" . $n0 . ' -> ' . $count() . ')' );
}

// New destination -> appears, products created with the shown price.
$id = wp_insert_post( array( 'post_type' => 'qi_destination', 'post_status' => 'draft', 'post_title' => 'Testland' ) );
update_post_meta( $id, '_qi', qi_clean_dest( array( 'type' => 'c', 'code' => 'tl', 'net' => 'Test net', 'prices' => array( 0 => '4,50', 1 => '', 2 => '-3' ), 'unl_days' => array( '3', '' ), 'unl_price' => array( '9.99', '5' ) ), qi_dest_meta( $id ) ) );
wp_publish_post( $id );
$row = $find( 'Testland' );
$ids = qi_catalog()['ids'];
$ok( $row && 4.5 === $row['prices'][0] && null === $row['prices'][1] && null === $row['prices'][2], 'comma price accepted; empty and negative not sold' );
$ok( $row && array( array( 3, 9.99 ) ) === $row['unlimited'], 'unlimited row saved, blank row dropped' );
$p = wc_get_product( $ids['c|Testland|0'] ?? 0 );
$u = wc_get_product( $ids['c|Testland|u3'] ?? 0 );
$ok( $p && '4.50' === $p->get_regular_price( 'edit' ) && $u && '9.99' === $u->get_regular_price( 'edit' ), 'products charge the shown price' );
$ok( ! isset( $ids['c|Testland|1'] ), 'no product for an unsold plan' );

// Remove a price -> product hidden, not deleted.
$m = qi_dest_meta( $id ); unset( $m['prices'][0] ); update_post_meta( $id, '_qi', $m ); qi_sync_products( $id );
$ok( ! isset( qi_catalog()['ids']['c|Testland|0'] ) && 'draft' === wc_get_product( $p->get_id() )->get_status(), 'unsold product is drafted' );
wp_trash_post( $id );
$ok( null === $find( 'Testland' ) && 'draft' === wc_get_product( $u->get_id() )->get_status(), 'trashing a destination removes it and drafts its products' );

// Plans: ids are stable, junk rows dropped.
$next  = 12;
$plans = qi_clean_plans( array( array( 'id' => '0', 'type' => 'Short trip', 'gb' => '1', 'days' => '7' ), array( 'id' => '', 'type' => 'Long stay', 'gb' => '100', 'days' => '90' ), array( 'id' => '', 'type' => '', 'gb' => '1', 'days' => '1' ), array( 'type' => 'Unlimited', 'gb' => 1, 'days' => 1 ) ), $next );
$ok( array( 0, 12 ) === array_column( $plans, 'id' ) && 13 === $next, 'plan ids kept and new ones numbered' );

// Currencies.
$c = qi_clean_currencies( array( array( 'code' => 'USD', 'rate' => 5 ), array( 'code' => 'AED', 'rate' => '3.6725', 'symbol' => 'AED ', 'flag' => 'AE' ), array( 'code' => 'x1', 'rate' => 2 ), array( 'code' => 'inr', 'rate' => 0 ) ) );
$ok( array( 'usd', 'aed' ) === array_keys( $c ) && 1 === $c['usd']['rate'] && 3.6725 === $c['aed']['rate'], 'USD fixed at 1; bad codes and zero rates dropped' );

foreach ( array_merge( array( $id ) ) as $x ) { foreach ( qi_dest_meta( $x )['ids'] as $pid ) { wp_delete_post( $pid, true ); } wp_delete_post( $x, true ); }
echo $fail ? "$fail FAILED\n" : "all passed\n";
if ( $fail ) { WP_CLI::halt( 1 ); }
