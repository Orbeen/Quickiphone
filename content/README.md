# Divi page content (backup)

Home, Destinations, QuickComplete, FAQ, Support, About, Privacy, Terms, Cookies and Refund are Divi pages: their content lives in the
WordPress database, not in the theme. These files are exports of that content (Divi shortcode format),
taken with `wp post get <id> --field=post_content`. Page IDs: home 9, destinations 10, quickcomplete 11,
faq 12, support 13, about-us 347, privacy 16, terms 17, cookies 18, refund 25 (still a draft). `legal.json` is the original source text of privacy/terms/cookies.

Restore one page: `wp --user=1 post update <id> content/<name>.txt` (use `--user=1` so forms/scripts are not stripped).
Refresh these files after editing a page in the builder.

Baked-in values to re-check if products are regenerated or `data/destinations.json` changes:
- Home: the "from" prices on the country cards and regional packs.
- QuickComplete: the `add-to-cart=<id>` product IDs on the "Buy now" links.

Dynamic parts are shortcodes (see functions.php): `[qi_compat]`, `[qi_support_notice]`, `[qi_dest_data]`. Do not delete them.
Prices that start with `$` are converted to the chosen currency by app.js, using rates from `qi_currencies()`
(override without a deploy: `wp option update qi_rates '{"eur":0.82}' --format=json`).
