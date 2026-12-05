<?php
/**
 * Title: Header
 * Slug: quickiphone/header
 * Categories: header
 * Block Types: core/template-part/header
 * Inserter: no
 */
?>
<!-- wp:group {"className":"qi-wrap"} -->
<div class="wp-block-group qi-wrap"><!-- wp:group {"className":"qi-logo"} -->
<div class="wp-block-group qi-logo"><!-- wp:image {"width":"32px","height":"44px","sizeSlug":"full","className":"sym"} -->
<figure class="wp-block-image size-full is-resized sym"><img src="<?php echo esc_url( get_theme_file_uri() ); ?>/assets/quickiphone-symbol.png" alt="" style="width:32px;height:44px"/></figure>
<!-- /wp:image -->

<!-- wp:image {"width":"150px","height":"56px","sizeSlug":"full","linkDestination":"custom","className":"word"} -->
<figure class="wp-block-image size-full is-resized word"><a href="/"><img src="<?php echo esc_url( get_theme_file_uri() ); ?>/assets/quickiphone-wordmark.png" alt="Quickiphone" style="width:150px;height:56px"/></a></figure>
<!-- /wp:image --></div>
<!-- /wp:group -->

<!-- wp:navigation {"icon":"menu","className":"qi-nav","layout":{"type":"flex","justifyContent":"left"}} -->
<!-- wp:navigation-link {"label":"Destinations","url":"/destinations/","kind":"custom","isTopLevelLink":true} /-->

<!-- wp:navigation-submenu {"label":"eSIM","url":"/destinations/","kind":"custom"} -->
<!-- wp:navigation-link {"label":"QuickConnect","description":"Travel data for maps, apps, and browsing.","url":"/destinations/","kind":"custom","isTopLevelLink":false} /-->

<!-- wp:navigation-link {"label":"QuickComplete","description":"Data, calls, and SMS in one eSIM.","url":"/quickcomplete/","kind":"custom","isTopLevelLink":false} /-->
<!-- /wp:navigation-submenu -->

<!-- wp:navigation-link {"label":"FAQ","url":"/faq/","kind":"custom","isTopLevelLink":true} /-->

<!-- wp:navigation-link {"label":"Support","url":"/support/","kind":"custom","isTopLevelLink":true} /-->

<!-- wp:navigation-link {"label":"My account","url":"/account/","kind":"custom","isTopLevelLink":true,"className":"qi-nav-acct"} /-->
<!-- /wp:navigation -->

<!-- wp:quickiphone/header-actions /--></div>
<!-- /wp:group -->
