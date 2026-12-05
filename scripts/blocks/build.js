// Converts the old Divi page content (tmp-divi/*.txt) and the child theme's header/footer into block markup, using
// the local site's block editor (http://localhost:8089, local test login) so every block is serialized by WordPress.
// Writes content/pages/<slug>.html and the theme's patterns/header.php + footer.php.
//   node scripts/blocks/build.js        (needs VIDEOHUB_DIR for puppeteer-core, or PUPPETEER=<path to puppeteer-core>)
'use strict';
const fs = require('fs'), path = require('path');
const ROOT = path.join(__dirname, '..', '..'), SITE = 'http://localhost:8089';
const puppeteer = require(process.env.PUPPETEER || path.join(process.env.VIDEOHUB_DIR || '', 'node_modules', 'puppeteer-core'));
const login = fs.readFileSync('C:/dev/Quickiphone-local/test-login.txt', 'utf8');
const USER = login.match(/user: (.*)/)[1].trim(), PASS = login.match(/pass: (.*)/)[1].trim();
const media = JSON.parse(fs.readFileSync(path.join(ROOT, 'tmp-divi', 'media.json'), 'utf8'));

// Divi sections/rows/columns that carry a module_class become HTML wrappers with that class (a row of N equal
// columns also gets the theme's qi-grid--N); unclassed ones and text modules are dropped; a button becomes a qi-btn link
function strip(s) {
  const attr = (a, k) => (a.match(new RegExp(k + '="([^"]*)"')) || [])[1], open = [];
  s = s.replace(/\[\/et_pb_text\](?=\s*\[et_pb_text[\s\]])/g, '[/et_pb_text]<div class="qi-gap"></div>'); // Divi's space between two text modules
  s = s.replace(/\[(\/?)et_pb_(section|row|column|text|button)([^\]]*)\]/g, (m, close, t, a) => {
    if (t === 'button') return close ? '' : `<a class="qi-btn ${(attr(a, 'module_class') || '').replace('qi-btn-', 'qi-btn--')}" href="${attr(a, 'button_url')}">${attr(a, 'button_text')}</a>`;
    if (t === 'text') return '';
    if (close) return open.pop() || '';
    let c = attr(a, 'module_class');
    const cols = (attr(a, 'column_structure') || '').split(',');
    if (c && t === 'row' && cols.length > 1 && cols.every(x => x === cols[0])) c += ` qi-grid qi-grid--${cols.length}`;
    const tag = t === 'section' ? 'section' : 'div';
    open.push(c ? `</${tag}>` : '');
    return c ? `<${tag} class="${c}">` : '';
  });
  s = s.replace(/<!-- wp:divi\/text (\{.*?\}) \/-->/g, (m, j) => { try { return JSON.parse(j).content.innerContent.desktop.value; } catch (e) { return ''; } }); // Divi 5 text module
  return s.replace(/<!-- \/?wp:divi\/[^>]*-->/g, '').trim();
}
const WOO = {
  cart: ['Your selection', 'Review your plans before checkout.', 'Cart'],
  checkout: ['Secure checkout', 'Confirm your details and pay. Your QR code is emailed straight after.', 'Checkout'],
  account: ['My account', 'Manage your eSIMs, view orders, and top up in one place.', 'My account'],
};
const wooPage = (k, inner) => `<section class="qp-hero"><div class="qi-wrap"><a class="qi-back" href="/destinations/">&larr; Continue shopping</a><span class="qi-kicker">${WOO[k][0]}</span><h1>${WOO[k][2]}</h1><p class="qi-lead">${WOO[k][1]}</p></div></section><section class="qi-section"><div class="qi-wrap qp-shop">${inner}</div></section>`;

function footerHtml() {
  let s = fs.readFileSync(path.join(ROOT, 'quickiphone-child', 'footer.php'), 'utf8');
  s = s.slice(s.indexOf('<div class="qi-wrap">'), s.lastIndexOf('</footer>'));
  s = s.replace(/<\?php echo esc_url\( home_url\( '([^']*)' \) \); \?>/g, '$1')
    .replace(/<\?php echo qi_asset\( '([^']*)' \); \?>/g, '@@THEME@@/assets/$1')
    .replace(/<form class="qi-sub"[\s\S]*?<\/form>/, '<form class="qi-sub"></form>')
    .replace(/<p class="qi-social">[\s\S]*?<\/p>/, '<p class="qi-social"></p>')
    .replace(/<\?php echo esc_html\( gmdate\( 'Y' \) \); \?>/, '[qi_year]');
  s = s.slice(0, s.lastIndexOf('</div>')); // drop the closing qi-wrap: the template part is the <footer>, this is its inside
  return s.replace(/<a class="qi-logo" href="\/" aria-label="Quickiphone"><img class="sym" src="([^"]*)" alt=""><img class="word" src="([^"]*)" alt="Quickiphone"><\/a>/,
    '<div class="qi-logo"><img class="sym" src="$1" alt=""><img class="word" src="$2" alt="Quickiphone"></div>') + '</div>';
}

const pattern = (slug, title, markup) => `<?php
/**
 * Title: ${title}
 * Slug: quickiphone/${slug}
 * Categories: ${slug}
 * Block Types: core/template-part/${slug}
 * Inserter: no
 */
?>
${markup.replace(/@@THEME@@/g, "<?php echo esc_url( get_theme_file_uri() ); ?>")}
`;

(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage();
  const logIn = async () => {
    await p.goto(SITE + '/wp-login.php', { waitUntil: 'networkidle2' });
    await p.$eval('#user_login', e => { e.value = ''; }); await p.type('#user_login', USER);
    await p.$eval('#user_pass', e => { e.value = ''; }); await p.type('#user_pass', PASS);
    await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('#wp-submit')]);
  };
  await logIn();
  p.on('pageerror', e => console.error('page error:', e.message));
  for (let i = 1; ; i++) { // the editor sometimes stalls on its first load; reload it
    await p.goto(SITE + '/wp-admin/post-new.php?post_type=page', { waitUntil: 'networkidle2', timeout: 120000 });
    if (p.url().includes('wp-login.php')) { if (i > 4) throw new Error('local login keeps failing'); await logIn(); continue; }
    try { await p.waitForFunction(() => window.wp && wp.blocks && wp.blocks.getBlockType('quickiphone/search') && wp.blocks.getBlockType('core/details'), { timeout: 45000 }); break; }
    catch (e) { console.error('editor not ready', p.url(), await p.evaluate(() => [document.title, window.wp && wp.blocks && wp.blocks.getBlockTypes().length])); if (i === 3) throw e; }
  }
  await p.addScriptTag({ path: path.join(__dirname, 'convert.browser.js') });

  const out = path.join(ROOT, 'content', 'pages');
  fs.mkdirSync(out, { recursive: true });
  for (const f of fs.readdirSync(path.join(ROOT, 'tmp-divi')).filter(f => f.endsWith('.txt'))) {
    const slug = f.slice(0, -4);
    if (slug === 'shop') continue; // WooCommerce's product archive, built from its template
    let src = strip(fs.readFileSync(path.join(ROOT, 'tmp-divi', f), 'utf8')), keep = '';
    if (slug === 'checkout') { keep = src; src = wooPage(slug, '@@KEEP@@'); }
    else if (WOO[slug]) src = wooPage(slug, src);
    let html = await p.evaluate((s, m) => qiConvert(s, m), src, media);
    for (const [name, [id, url]] of Object.entries(media)) html = html.split(`"url":"${url}","id":${id},`).join(`"url":"@@MEDIA:${name}@@","id":@@ID:${name}@@,`);
    if (keep) {
      const re = /<!-- wp:paragraph[^>]*-->\s*<p[^>]*>@@KEEP@@<\/p>\s*<!-- \/wp:paragraph -->/;
      if (!re.test(html)) throw new Error('checkout: @@KEEP@@ placeholder not found'); // never ship the placeholder
      html = html.replace(re, () => keep);
    }
    fs.writeFileSync(path.join(out, slug + '.html'), html + '\n');
    console.log(slug, html.length);
  }
  const header = await p.evaluate(() => qiHeader('@@THEME@@'));
  const footer = await p.evaluate((s, m) => qiConvert(s, m), footerHtml(), media);
  fs.writeFileSync(path.join(ROOT, 'quickiphone', 'patterns', 'header.php'), pattern('header', 'Header', header));
  fs.writeFileSync(path.join(ROOT, 'quickiphone', 'patterns', 'footer.php'), pattern('footer', 'Footer', footer));
  await b.close();
})().catch(e => { console.error(e); process.exit(1); });
