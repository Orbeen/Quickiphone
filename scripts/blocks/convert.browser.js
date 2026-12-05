// Runs inside the WordPress block editor (wp.blocks loaded). Turns the old site's hand-written HTML into core blocks
// that keep the qi-* classes, plus Quickiphone blocks for the dynamic parts; serialized by wp.blocks itself so every
// block validates in the editor.  qiConvert(html, media) -> block markup;  qiHeader(theme) -> header markup.
(function () {
  var C = function (n, a, inner) { return wp.blocks.createBlock(n, a || {}, inner || []); };
  var INLINE = { A: 1, SPAN: 1, SMALL: 1, B: 1, STRONG: 1, I: 1, EM: 1, BR: 1, CODE: 1, SUP: 1, SUB: 1, U: 1, S: 1, MARK: 1, ABBR: 1, TIME: 1 };
  var TAGS = { SECTION: 'section', ARTICLE: 'article', ASIDE: 'aside', NAV: 'nav', HEADER: 'header', FOOTER: 'footer', MAIN: 'main' };
  var BTN = { 'qi-btn--yellow': 'is-style-qi-yellow', 'qi-btn--light': 'is-style-qi-light', 'qi-btn--red': 'is-style-qi-red' };
  var media = {};

  function classes(el) { return (el.getAttribute('class') || '').split(/\s+/).filter(function (c) { return c && c !== 'on'; }); }
  function cls(el, extra) { var c = classes(el).concat(extra || []).join(' '); return c || undefined; }
  function has(el, c) { return el.classList && el.classList.contains(c); }
  function slug(t) { t = t.trim().toLowerCase(); return t === 'all topics' ? 'all' : t.replace(/&amp;|&/g, 'and').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''); }
  function blockish(el) { return [].some.call(el.children, function (c) { return !INLINE[c.tagName] || blockish(c); }); }
  function isInline(n) { return n.nodeType === 3 || (n.nodeType === 1 && INLINE[n.tagName] && !blockish(n) && !(n.tagName === 'A' && has(n, 'qi-btn'))); }
  function html(s) { return s.replace(/\s+/g, ' ').trim(); }
  function bg(el) {
    var m = (el.getAttribute('style') || '').match(/url\(['"]?([^'")]+)['"]?\)/);
    if (!m) return undefined;
    var f = media[m[1].split('/').pop()] || [undefined, m[1]];
    return { background: { backgroundImage: { url: f[1], id: f[0], source: 'file', title: '' }, backgroundSize: 'cover', backgroundPosition: '50% 50%' } };
  }
  // text that was not a <p> (div, span, small...) gets qi-tight: no paragraph margins, like the original element
  // the text of an inline element; bold/small/emphasis tags are kept (their class moves to the paragraph)
  // (only when it has no class: a class moves to the paragraph and the tag would shrink/bolden the text twice); an inline colour is kept
  function inner(k) {
    var t = k.tagName.toLowerCase(), st = k.getAttribute('style');
    var h = !cls(k) && /^(B|STRONG|SMALL|EM)$/.test(k.tagName) ? '<' + t + '>' + k.innerHTML + '</' + t + '>' : k.innerHTML;
    return st ? '<span style="' + st + '">' + h + '</span>' : h;
  }
  function para(content, className, tight) { return C('core/paragraph', { content: html(content), className: [className, tight && 'qi-tight'].filter(Boolean).join(' ') || undefined }); }
  function group(el, inner, extra) {
    var a = { className: cls(el, extra), style: bg(el) }, t = TAGS[el.tagName];
    if (t) a.tagName = t;
    return C('core/group', a, inner);
  }
  function button(a) {
    var c = classes(a), x = [];
    c.forEach(function (k) { if (BTN[k]) x.push(BTN[k]); else if (k !== 'qi-btn') x.push(k); });
    return C('core/button', { text: html(a.innerHTML), url: a.getAttribute('href'), className: x.join(' ') || undefined });
  }
  function shortcode(t) {
    var m = t.match(/^\[(\w+)[^\]]*\]$/);
    if (!m) return null;
    if (m[1] === 'qi_compat') return [C('quickiphone/compat')];
    if (m[1] === 'qi_dest_data' || m[1] === 'qi_support_notice') return [];
    return [C('core/shortcode', { text: t })];
  }

  // one element -> blocks
  function convert(el) {
    var t = el.tagName;
    if (t === 'FORM' && has(el, 'qi-search')) { var i = el.querySelector('input'); return [C('quickiphone/search', { placeholder: i && i.placeholder || undefined })]; }
    if (has(el, 'qi-search') && el.querySelector('[data-qi-faq-search]')) return [C('quickiphone/faq-search', { placeholder: el.querySelector('input').placeholder })];
    if (t === 'FORM' && has(el, 'qi-form')) return [C('quickiphone/support-form')];
    if (t === 'FORM' && has(el, 'qi-sub')) return [C('quickiphone/newsletter')];
    if (has(el, 'qi-social')) return [C('quickiphone/social')];
    if (has(el, 'qi-slider-ui') || has(el, 'qi-plans') || t === 'SCRIPT') return [];
    if (has(el, 'qi-dband')) return [C('quickiphone/destination-finder')];
    if (has(el, 'qi-regions')) return [C('quickiphone/region-cards', { count: el.children.length })];
    if (has(el, 'qi-grid') && el.querySelector('a.qi-dest')) return [C('quickiphone/destination-cards', { count: el.children.length })];
    if (has(el, 'qi-faq-item')) {
      var q = el.querySelector('button span'), a = el.querySelector('.a'), tp = el.getAttribute('data-topic');
      return [C('core/details', { summary: html(q.innerHTML), className: 'qi-faq-item' + (tp ? ' qi-topic-' + slug(tp) : '') }, [para(a.innerHTML, 'a')])];
    }
    if (has(el, 'qi-topics')) {
      return [group(el, [].map.call(el.children, function (c) {
        if (c.tagName !== 'BUTTON') return convert(c)[0];
        return para('<a href="#topic-' + slug(c.textContent) + '"' + (has(c, 'on') ? ' class="on"' : '') + '>' + c.innerHTML + '</a>', 'qi-topic');
      }))];
    }
    if (/^H[1-6]$/.test(t)) return [C('core/heading', { level: +t[1], content: html(el.innerHTML), className: cls(el) })];
    if (t === 'P') return [para(el.innerHTML, cls(el))];
    if (t === 'UL' || t === 'OL') return [C('core/list', { ordered: t === 'OL', className: cls(el) }, [].map.call(el.children, function (li) { return C('core/list-item', { content: html(li.innerHTML) }); }))];
    if (t === 'IMG') return [C('core/image', { url: el.getAttribute('src'), alt: el.getAttribute('alt') || '', className: cls(el), sizeSlug: 'full' })];
    if (t === 'BR' || t === 'BUTTON' || t === 'INPUT') return [];
    if (t === 'A' && blockish(el)) { // a whole card was a link: keep it a box, link its heading (a stretched link covers the card)
      var kids0 = children(el), h = findHeading(kids0);
      if (h) h.attributes.content = '<a href="' + el.getAttribute('href') + '">' + h.attributes.content + '</a>';
      return [C('core/group', { className: cls(el, ['qi-linkcard']), style: bg(el) }, kids0)];
    }
    if (t === 'A') return [para('<a href="' + el.getAttribute('href') + '">' + el.innerHTML + '</a>', cls(el), true)];
    if (INLINE[t]) return [para(cls(el) ? inner(el) : el.outerHTML, cls(el), true)];
    // containers (a photo background always needs a Group, which carries it)
    if (bg(el)) return [group(el, children(el))];
    if (!el.children.length && !el.textContent.trim()) return [group(el, [])];
    var txt = el.textContent.trim();
    if ([].every.call(el.childNodes, isInline) && !shortcode(txt) && txt !== '@@KEEP@@') {
      var kids = el.children, same = kids.length > 1 && !el.textContent.replace([].map.call(kids, function (k) { return k.textContent; }).join(''), '').trim()
        && [].every.call(kids, function (k) { return k.tagName === kids[0].tagName && k.tagName !== 'A' && k.tagName !== 'BR'; });
      if (same) return [group(el, [].map.call(kids, function (k) { return para(inner(k), cls(k), true); }))];
      if (el.tagName === 'DIV' && !cls(el)) return [group(el, [para(el.innerHTML, undefined, true)])]; // CSS may target the div
      if (!kids.length || el.tagName === 'DIV') return [para(el.innerHTML, cls(el), true)];
    }
    return [group(el, children(el))];
  }
  function findHeading(list) {
    for (var i = 0; i < list.length; i++) {
      if (list[i].name === 'core/heading') return list[i];
      var h = findHeading(list[i].innerBlocks); if (h) return h;
    }
    return null;
  }
  // child nodes -> blocks: runs of inline content become one paragraph, button links one Buttons block,
  // runs of bare links (footer columns, legal nav) a list
  function children(el) {
    var out = [], run = [], btns = null, links = null;
    function flush() {
      var s = run.map(function (n) { return n.nodeType === 3 ? n.textContent : n.outerHTML; }).join('');
      if (s.trim()) {
        var sc = shortcode(s.trim());
        if (sc) out.push.apply(out, sc);
        else if (run.every(function (n) { return n.nodeType === 1 ? n.getAttribute('class') : !n.textContent.trim(); }))
          run.forEach(function (n) { if (n.nodeType === 1) out.push.apply(out, convert(n)); });
        else out.push(para(s, undefined, true));
      }
      run = [];
    }
    [].forEach.call(el.childNodes, function (n) {
      var bare = n.nodeType === 1 && n.tagName === 'A' && !n.getAttribute('class') && !blockish(n);
      var isBtn = n.nodeType === 1 && n.tagName === 'A' && has(n, 'qi-btn');
      if (n.nodeType === 3 && !n.textContent.trim()) { if (run.length) run.push(n); return; }
      if (!isBtn) btns = null;
      if (!bare) links = null;
      if (isBtn) { flush(); if (!btns) { btns = C('core/buttons'); out.push(btns); } btns.innerBlocks.push(button(n)); return; }
      if (bare && el.tagName !== 'P' && [].filter.call(el.children, function (c) { return c.tagName === 'A'; }).length > 1) {
        flush(); if (!links) { links = C('core/list', { className: 'qi-links' }); out.push(links); }
        links.innerBlocks.push(C('core/list-item', { content: n.outerHTML })); return;
      }
      if (n.nodeType === 1 && !isInline(n)) { flush(); out.push.apply(out, convert(n)); return; }
      run.push(n);
    });
    flush();
    return out;
  }

  window.qiConvert = function (src, mediaMap) {
    media = mediaMap || {};
    var body = new DOMParser().parseFromString('<body>' + src + '</body>', 'text/html').body;
    return wp.blocks.serialize(children(body));
  };

  window.qiHeader = function (T) {
    var link = function (label, url, a) { return C('core/navigation-link', Object.assign({ label: label, url: url, kind: 'custom', isTopLevelLink: true }, a || {})); };
    return wp.blocks.serialize([C('core/group', { className: 'qi-wrap' }, [
      C('core/group', { className: 'qi-logo' }, [
        C('core/image', { url: T + '/assets/quickiphone-symbol.png', alt: '', className: 'sym', sizeSlug: 'full', width: '32px', height: '44px' }),
        C('core/image', { url: T + '/assets/quickiphone-wordmark.png', alt: 'Quickiphone', className: 'word', sizeSlug: 'full', href: '/', linkDestination: 'custom', width: '150px', height: '56px' }),
      ]),
      C('core/navigation', { className: 'qi-nav', overlayMenu: 'mobile', icon: 'menu', hasIcon: true, layout: { type: 'flex', justifyContent: 'left' } }, [
        link('Destinations', '/destinations/'),
        C('core/navigation-submenu', { label: 'eSIM', url: '/destinations/', kind: 'custom' }, [
          link('QuickConnect', '/destinations/', { description: 'Travel data for maps, apps, and browsing.', isTopLevelLink: false }),
          link('QuickComplete', '/quickcomplete/', { description: 'Data, calls, and SMS in one eSIM.', isTopLevelLink: false }),
        ]),
        link('FAQ', '/faq/'),
        link('Support', '/support/'),
        link('My account', '/account/', { className: 'qi-nav-acct' }),
      ]),
      C('quickiphone/header-actions'),
    ])]);
  };
})();
