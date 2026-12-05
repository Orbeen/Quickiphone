document.addEventListener('DOMContentLoaded', function () {
  var burger = document.querySelector('[data-qi-burger]');
  var nav = document.querySelector('[data-qi-nav]');
  if (burger && nav) burger.addEventListener('click', function () { nav.classList.toggle('open'); });

  // FAQ accordion, topic filter and search
  var items = [].slice.call(document.querySelectorAll('.qi-faq-item'));
  items.forEach(function (it) {
    it.querySelector('button').addEventListener('click', function () { it.classList.toggle('open'); });
  });
  var topic = 'All topics';
  function applyFilter() {
    var q = (document.querySelector('[data-qi-faq-search]') || { value: '' }).value.toLowerCase();
    items.forEach(function (it) {
      var okTopic = topic === 'All topics' || it.getAttribute('data-topic') === topic;
      var okText = !q || it.textContent.toLowerCase().indexOf(q) > -1;
      it.style.display = okTopic && okText ? '' : 'none';
    });
  }
  [].slice.call(document.querySelectorAll('.qi-topics button')).forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('.qi-topics button').forEach(function (x) { x.classList.remove('on'); });
      b.classList.add('on');
      topic = b.textContent.trim();
      applyFilter();
    });
  });
  var s = document.querySelector('[data-qi-faq-search]');
  if (s) s.addEventListener('input', applyFilter);

  // Hero photo slider
  var slider = document.querySelector('[data-qi-slider]');
  if (slider) {
    var slides = [].slice.call(slider.querySelectorAll('.qi-slide'));
    var dots = [].slice.call(slider.querySelectorAll('.qi-dots button'));
    var cur = 0, timer;
    function show(n) {
      cur = (n + slides.length) % slides.length;
      slides.forEach(function (el, i) { el.classList.toggle('on', i === cur); });
      dots.forEach(function (el, i) { el.classList.toggle('on', i === cur); });
    }
    function auto() { clearInterval(timer); if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return; timer = setInterval(function () { show(cur + 1); }, 6000); }
    dots.forEach(function (d, i) { d.addEventListener('click', function () { show(i); auto(); }); });
    [].slice.call(slider.querySelectorAll('.qi-arrows button')).forEach(function (b) {
      b.addEventListener('click', function () { show(cur + parseInt(b.getAttribute('data-dir'), 10)); auto(); });
    });
    auto();
  }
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
  var reg = document.querySelector('.qp-shop .u-column2'), login = document.querySelector('.qp-shop .u-column1');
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
