<?php
/**
 * Plugin Name: Quickiphone Core
 * Description: Quickiphone shop features that do not depend on the theme: destinations and plan prices (wp-admin → Destinations), WooCommerce product sync, currencies, support tickets, newsletter, and the site's interactive blocks (search, destination finder, compatibility checker, support form…).
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 8.1
 * Author: Orbeen
 * Text Domain: quickiphone-core
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// The old Divi child theme defines the same functions; while it is active this plugin stays idle.
if ( 'quickiphone-child' === get_option( 'stylesheet' ) ) { return; }

define( 'QI_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'QI_CORE_URL', plugin_dir_url( __FILE__ ) );

require QI_CORE_DIR . 'inc/catalog.php';
require QI_CORE_DIR . 'inc/site.php';
require QI_CORE_DIR . 'inc/blocks.php';
