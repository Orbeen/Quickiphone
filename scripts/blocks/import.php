<?php
/**
 * Puts the block versions of the pages (content/pages/<slug>.html) into the site and takes their photos into the
 * media library. Run with wp-cli after the quickiphone theme and quickiphone-core plugin are installed:
 *   wp eval-file import.php <pages dir> <photo dir> [<photo dir> ...]
 * Pages are matched by slug; a page's old content stays in its revisions.
 */
if ( ! defined( 'WP_CLI' ) ) { exit; }
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

list( $dir ) = $args;
$photo_dirs  = array_slice( $args, 1 );

function qi_media_id( $name, $dirs ) {
	global $wpdb;
	$id = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s ORDER BY post_id LIMIT 1", '%/' . $wpdb->esc_like( $name ) ) );
	if ( $id ) { return (int) $id; }
	foreach ( $dirs as $d ) {
		if ( ! is_file( "$d/$name" ) ) { continue; }
		$tmp = wp_tempnam( $name );
		copy( "$d/$name", $tmp );
		$id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), 0 );
		if ( is_wp_error( $id ) ) { WP_CLI::error( "$name: " . $id->get_error_message() ); }
		return (int) $id;
	}
	WP_CLI::error( "Photo $name not found in " . implode( ', ', $dirs ) );
}

foreach ( glob( rtrim( $dir, '/' ) . '/*.html' ) as $file ) {
	$slug = basename( $file, '.html' );
	$page = get_page_by_path( $slug === 'about' ? 'about-us' : $slug );
	if ( ! $page ) { WP_CLI::warning( "No page '$slug'" ); continue; }
	$html = preg_replace_callback( '/@@(MEDIA|ID):([^@]+)@@/', function ( $m ) use ( $photo_dirs ) {
		$id = qi_media_id( $m[2], $photo_dirs );
		return 'ID' === $m[1] ? $id : wp_get_attachment_url( $id );
	}, file_get_contents( $file ) );
	wp_update_post( array( 'ID' => $page->ID, 'post_content' => wp_slash( $html ) ), true );
	delete_post_meta( $page->ID, '_wp_page_template' );
	delete_post_meta( $page->ID, '_et_pb_use_builder' );
	WP_CLI::log( "$slug → page {$page->ID}" );
}
WP_CLI::success( 'Pages imported.' );
