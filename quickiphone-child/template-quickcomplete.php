<?php
/**
 * Template Name: QI QuickComplete
 * Content is edited in the Divi Builder; original PHP markup is in git history.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
remove_filter( 'the_content', 'wpautop' ); // Divi stores its own <p> tags; autop would corrupt raw HTML modules
while ( have_posts() ) { the_post(); the_content(); }
get_footer();
