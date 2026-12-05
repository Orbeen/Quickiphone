<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div id="qi-gt" hidden></div>
<header class="qi-header">
	<div class="qi-wrap">
		<a class="qi-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Quickiphone"><img class="sym" width="32" height="44" fetchpriority="high" src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/quickiphone-symbol.png' ); ?>" alt=""><img class="word" width="150" height="56" fetchpriority="high" src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/quickiphone-wordmark.png' ); ?>" alt="Quickiphone"></a>
		<button class="qi-burger" aria-label="Toggle navigation" data-qi-burger>☰</button>
		<nav class="qi-nav" data-qi-nav>
			<a href="<?php echo esc_url( home_url( '/destinations/' ) ); ?>">Destinations</a>
			<div class="qi-drop">
				<a href="#" onclick="return false">eSIM ▾</a>
				<div class="qi-drop-menu">
					<a href="<?php echo esc_url( home_url( '/destinations/' ) ); ?>"><b>QuickConnect</b><span>Travel data for maps, apps, and browsing.</span></a>
					<a href="<?php echo esc_url( home_url( '/quickcomplete/' ) ); ?>"><b>QuickComplete</b><span>Data, calls, and SMS in one eSIM.</span></a>
				</div>
			</div>
			<a href="<?php echo esc_url( home_url( '/faq/' ) ); ?>">FAQ</a>
			<a href="<?php echo esc_url( home_url( '/support/' ) ); ?>">Support</a>
			<a class="qi-nav-acct" href="<?php echo esc_url( home_url( '/account/' ) ); ?>">My account</a>
			<div class="qi-lang-m" translate="no"><button type="button" data-qi-lang="en">English</button><button type="button" data-qi-lang="es">Español</button><button type="button" data-qi-lang="fr">Français</button><button type="button" data-qi-lang="de">Deutsch</button><button type="button" data-qi-lang="ar">العربية</button></div>
		</nav>
		<div class="qi-actions">
			<form class="qi-hsearch" action="<?php echo esc_url( home_url( '/destinations/' ) ); ?>" method="get" role="search">
				<input type="search" name="q" list="qi-countries" placeholder="Search destinations" aria-label="Search destinations" autocomplete="off">
				<button type="submit" aria-label="Search">&#128269;</button>
			</form>
			<a class="qi-pill qi-ico qi-acct" href="<?php echo esc_url( home_url( '/account/' ) ); ?>" aria-label="My account" title="My account"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg></a>
			<div class="qi-curwrap" translate="no">
				<button type="button" class="qi-pill qi-langbtn" data-qi-langbtn aria-haspopup="true" aria-label="Change language">&#127760; <span data-qi-langlabel translate="no">EN</span> &#9662;</button>
				<div class="qi-curmenu" hidden>
					<button type="button" data-qi-lang="en" translate="no">English</button>
					<button type="button" data-qi-lang="es" translate="no">Español</button>
					<button type="button" data-qi-lang="fr" translate="no">Français</button>
					<button type="button" data-qi-lang="de" translate="no">Deutsch</button>
					<button type="button" data-qi-lang="ar" translate="no">العربية</button>
				</div>
			</div>
			<div class="qi-curwrap" translate="no">
				<button type="button" class="qi-pill qi-lang" data-qi-curbtn aria-haspopup="true" aria-label="Change currency"><img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/flags/us.svg' ); ?>" alt="" width="22" height="16" data-flag-base="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/flags/' ); ?>"> <span data-qi-curlabel>USD</span> &#9662;</button>
				<div class="qi-curmenu" hidden>
					<?php foreach ( qi_currencies() as $k => $c ) : ?>
					<button type="button" data-qi-cur="<?php echo esc_attr( $k ); ?>"><?php if ( $c['flag'] && file_exists( get_stylesheet_directory() . '/assets/flags/' . $c['flag'] . '.svg' ) ) : ?><img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/flags/' . $c['flag'] . '.svg' ); ?>" alt="" width="22" height="16"> <?php endif; ?><?php echo esc_html( $c['label'] ); ?></button>
					<?php endforeach; ?>
				</div>
			</div>
			<a class="qi-pill qi-ico qi-cart" href="<?php echo esc_url( home_url( '/cart/' ) ); ?>" aria-label="Cart"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a1 1 0 0 0 1 .8h8.9a1 1 0 0 0 1-.8L20.6 8H6"/></svg><?php echo qi_cart_badge(); ?></a>
		</div>
		<?php echo qi_country_datalist(); ?>
	</div>
</header>
<main>
