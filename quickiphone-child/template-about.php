<?php
/**
 * Template Name: QI About
 * Content is edited in the Divi Builder (page "About us").
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
remove_filter( 'the_content', 'wpautop' ); // Divi stores its own <p> tags; autop would corrupt raw HTML modules
while ( have_posts() ) { the_post(); the_content(); }
get_footer();
