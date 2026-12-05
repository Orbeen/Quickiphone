document.addEventListener('DOMContentLoaded', function () {
  // FAQ: each question is a Details block (class qi-faq-item, topic class qi-topic-<slug>). Topic links point to
  // #topic-<slug> (#topic-all for everything); the search box filters by text.
  var items = [].slice.call(document.querySelectorAll('.qi-faq-item'));
  var topic = 'all', links = [].slice.call(document.querySelectorAll('a[href^="#topic-"]'));
  function applyFilter() {
    var q = (document.querySelector('[data-qi-faq-search]') || { value: '' }).value.toLowerCase();
    items.forEach(function (it) {
      var okTopic = topic === 'all' || it.classList.contains('qi-topic-' + topic);
      var okText = !q || it.textContent.toLowerCase().indexOf(q) > -1;
      it.style.display = okTopic && okText ? '' : 'none';
    });
  }
  links.forEach(function (a) {
    a.addEventListener('click', function (e) {
      e.preventDefault();
      links.forEach(function (x) { x.classList.remove('on'); x.removeAttribute('aria-current'); });
      a.classList.add('on'); a.setAttribute('aria-current', 'true');
      topic = a.getAttribute('href').slice(7);
      applyFilter();
    });
  });
  var s = document.querySelector('[data-qi-faq-search]');
  if (s) s.addEventListener('input', applyFilter);

  // Hero photo slider: a Group with the class qi-slider holding Groups with the class qi-slide; dots and arrows are added here.
  [].forEach.call(document.querySelectorAll('.qi-slider'), function (slider) {
    var slides = [].slice.call(slider.querySelectorAll(':scope > .qi-slide'));
    if (slides.length < 2) { if (slides[0]) slides[0].classList.add('on'); return; }
    var dotBox = document.createElement('div'), arrows = document.createElement('div'), cur = 0, timer;
    dotBox.className = 'qi-dots'; arrows.className = 'qi-arrows';
    var dots = slides.map(function (_, i) {
      var d = document.createElement('button'); d.type = 'button'; d.setAttribute('aria-label', 'Slide ' + (i + 1));
      d.addEventListener('click', function () { show(i); auto(); }); dotBox.appendChild(d); return d;
    });
    [[-1, 'Previous slide', '←'], [1, 'Next slide', '→']].forEach(function (a) {
      var b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', a[1]); b.textContent = a[2];
      b.addEventListener('click', function () { show(cur + a[0]); auto(); }); arrows.appendChild(b);
    });
    var ui = document.createElement('div'); ui.className = 'qi-slider-ui qi-wrap'; ui.appendChild(dotBox); ui.appendChild(arrows); slider.appendChild(ui);
    function show(n) {
      cur = (n + slides.length) % slides.length;
      slides.forEach(function (el, i) { el.classList.toggle('on', i === cur); });
      dots.forEach(function (el, i) { el.classList.toggle('on', i === cur); });
    }
    function auto() { clearInterval(timer); if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return; timer = setInterval(function () { show(cur + 1); }, 6000); }
    show(0); auto();
  });

  // Compatibility checker block
  [].forEach.call(document.querySelectorAll('.qi-compat'), function (box) {
    var P = JSON.parse(box.querySelector('.qi-phones').textContent), b = box.querySelector('.qi-brand'), m = box.querySelector('.qi-model'), r = box.querySelector('.res');
    b.addEventListener('change', function () {
      m.textContent = ''; var o = document.createElement('option'); o.value = ''; o.textContent = 'Choose your device'; m.appendChild(o);
      (P[b.value] || []).forEach(function (n) { var x = document.createElement('option'); x.textContent = n; m.appendChild(x); });
      m.disabled = !b.value; r.className = 'res';
    });
    m.addEventListener('change', function () {
      if (!m.value) { r.className = 'res'; return; }
      r.className = 'res yes'; r.textContent = 'Good news: the ' + b.value + ' ' + m.value + ' supports eSIM.';
    });
  });
});

// Country suggestions: a custom list, because <datalist> is unreliable on phones.
document.addEventListener('DOMContentLoaded', function () {
  var names = [].map.call(document.querySelectorAll('#qi-countries option'), function (o) { return o.value; });
  [].forEach.call(document.querySelectorAll('input[list="qi-countries"]'), function (inp) {
    var form = inp.form, box = document.createElement('ul');
    box.className = 'qi-suggest'; box.hidden = true; box.setAttribute('role', 'listbox');
    inp.removeAttribute('list'); form.appendChild(box);
    function show() {
      var v = inp.value.trim().toLowerCase();
      var hits = names.filter(function (n) { return !v || n.toLowerCase().indexOf(v) > -1; }).slice(0, 8);
      box.textContent = '';
      hits.forEach(function (n) {
        var li = document.createElement('li'); li.textContent = n; li.setAttribute('role', 'option');
        li.addEventListener('mousedown', function (e) { e.preventDefault(); inp.value = n; box.hidden = true; form.submit(); });
        li.addEventListener('touchend', function (e) { e.preventDefault(); inp.value = n; box.hidden = true; form.submit(); });
        box.appendChild(li);
      });
      box.hidden = !hits.length;
    }
    inp.addEventListener('input', show);
    inp.addEventListener('focus', show);
    inp.addEventListener('blur', function () { setTimeout(function () { box.hidden = true; }, 150); });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      location.href = form.getAttribute('action') + '?q=' + encodeURIComponent(inp.value.trim());
    });
  });
});

// Currency: the list and rates come from wp-admin (window.QI_CUR). The choice is a cookie so WooCommerce can read it too.
(function () {
  function cur() { var m = document.cookie.match(/(?:^|; )qi_cur=([a-z]{3})/); return m && window.QI_CUR && window.QI_CUR[m[1]] ? m[1] : 'usd'; }
  // Google Translate reorders "£3.33" to "3,33 £" in some languages, so prices are marked as not translatable.
  var MONEY = '.price, .from b, .woocommerce-Price-amount, .wc-block-formatted-money-amount, .wc-block-components-formatted-money-amount';
  function keepPrices(root) {
    [].forEach.call((root || document).querySelectorAll(MONEY), function (e) { e.setAttribute('translate', 'no'); e.classList.add('notranslate'); });
  }
  document.addEventListener('DOMContentLoaded', function () {
    var q = 0; // checkout and cart render their prices after load
    new MutationObserver(function () { if (!q) q = setTimeout(function () { q = 0; keepPrices(); }, 200); }).observe(document.body, { childList: true, subtree: true });
  });
  window.qiPrices = function (root) {
    keepPrices(root);
    var C = window.QI_CUR[cur()];
    [].forEach.call((root || document).querySelectorAll('.price, .from b'), function (e) {
      if (e.children.length) return; // WooCommerce prices are converted on the server
      var u = e.getAttribute('data-usd');
      if (!u) {
        var m = e.textContent.trim().match(/^\$([\d.,]+)$/);
        if (!m) return;
        u = m[1].replace(/,/g, ''); e.setAttribute('data-usd', u);
      }
      e.textContent = C.symbol + (Math.round((parseFloat(u) * C.rate + 1e-9) * 100) / 100).toFixed(2); // epsilon: 66.645 must round up like PHP
    });
  };
  document.addEventListener('DOMContentLoaded', function () {
    var c = cur(), lab = document.querySelector('[data-qi-curlabel]'), btn = document.querySelector('[data-qi-curbtn]');
    if (lab) lab.textContent = c.toUpperCase();
    var flag = btn && btn.querySelector('img');
    if (flag) { flag.onerror = function () { flag.style.display = 'none'; }; if (window.QI_CUR[c].flag) flag.src = flag.getAttribute('data-flag-base') + window.QI_CUR[c].flag + '.svg'; else flag.style.display = 'none'; }
    [].forEach.call(document.querySelectorAll('[data-qi-cur]'), function (b) {
      b.classList.toggle('on', b.getAttribute('data-qi-cur') === c);
      b.addEventListener('click', function () {
        document.cookie = 'qi_cur=' + b.getAttribute('data-qi-cur') + ';path=/;max-age=31536000;SameSite=Lax';
        location.reload();
      });
    });
    [].forEach.call(document.querySelectorAll('.qi-curwrap'), function (w) {
      var b = w.querySelector('.qi-pill'), m = w.querySelector('.qi-curmenu');
      b.addEventListener('click', function (e) {
        e.stopPropagation();
        var open = m.hidden;
        [].forEach.call(document.querySelectorAll('.qi-curmenu'), function (x) { x.hidden = true; });
        m.hidden = !open;
      });
      document.addEventListener('click', function () { m.hidden = true; });
    });
    window.qiPrices();
  });
})();

// Account page: show a "Register new customer" button; the registration form opens when it is clicked.
document.addEventListener('DOMContentLoaded', function () {
  var reg = document.querySelector('.woocommerce .u-column2'), login = document.querySelector('.woocommerce .u-column1');
  if (!reg || !login) return;
  var em = reg.querySelector('input[type=email]');
  if (!(em && em.value)) reg.style.display = 'none';
  var b = document.createElement('button');
  b.type = 'button'; b.className = 'button qi-register-btn'; b.textContent = 'Register new customer';
  b.addEventListener('click', function () { reg.style.display = ''; b.style.display = 'none'; reg.scrollIntoView({ behavior: 'smooth', block: 'start' }); });
  if (reg.style.display === 'none') login.appendChild(b);
});

// Language: Google Website Translator, loaded only when a language other than English is chosen.
// shortcut: machine translation, Arabic keeps the left-to-right layout; upgrade to Polylang/WPML for human translations.
(function () {
  function lang() { var m = document.cookie.match(/(?:^|; )googtrans=\/en\/([a-z]{2})/); return m ? m[1] : 'en'; }
  window.qiTranslateInit = function () {
    new google.translate.TranslateElement({ pageLanguage: 'en', includedLanguages: 'es,fr,de,ar', autoDisplay: false }, 'qi-gt');
  };
  document.addEventListener('DOMContentLoaded', function () {
    var l = lang(), lab = document.querySelector('[data-qi-langlabel]');
    if (lab) lab.textContent = l.toUpperCase();
    if (l !== 'en') {
      var t = document.title, te = document.querySelector('title'); // keep the brand name in the tab title
      if (te) new MutationObserver(function () { if (document.title !== t) document.title = t; }).observe(te, { childList: true });
      var s = document.createElement('script');
      s.src = 'https://translate.google.com/translate_a/element.js?cb=qiTranslateInit';
      document.head.appendChild(s);
    }
    [].forEach.call(document.querySelectorAll('[data-qi-lang]'), function (b) {
      b.classList.toggle('on', b.getAttribute('data-qi-lang') === l);
      b.addEventListener('click', function () {
        var c = b.getAttribute('data-qi-lang'), gone = 'googtrans=;path=/;expires=Thu, 01 Jan 1970 00:00:00 GMT';
        document.cookie = gone; document.cookie = gone + ';domain=' + location.hostname; document.cookie = gone + ';domain=.' + location.hostname;
        if (c !== 'en') document.cookie = 'googtrans=/en/' + c + ';path=/';
        location.reload();
      });
    });
  });
})();
