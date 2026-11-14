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
    function auto() { clearInterval(timer); timer = setInterval(function () { show(cur + 1); }, 6000); }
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

// Currency: USD or GBP (1 GBP = 1.35 USD). The choice is a cookie so WooCommerce can read it too.
(function () {
  var RATE = 1.35;
  function cur() { var m = document.cookie.match(/(?:^|; )qi_cur=(gbp|usd)/); return m ? m[1] : 'usd'; }
  window.qiPrices = function (root) {
    var gbp = cur() === 'gbp';
    [].forEach.call((root || document).querySelectorAll('.price, .from b'), function (e) {
      if (e.children.length) return; // WooCommerce prices are converted on the server
      var u = e.getAttribute('data-usd');
      if (!u) {
        var m = e.textContent.trim().match(/^\$([\d.,]+)$/);
        if (!m) return;
        u = m[1].replace(/,/g, ''); e.setAttribute('data-usd', u);
      }
      e.textContent = gbp ? '£' + (parseFloat(u) / RATE).toFixed(2) : '$' + parseFloat(u).toFixed(2);
    });
  };
  document.addEventListener('DOMContentLoaded', function () {
    var c = cur(), lab = document.querySelector('[data-qi-curlabel]'), btn = document.querySelector('[data-qi-curbtn]');
    if (lab) lab.textContent = c.toUpperCase();
    var flag = btn && btn.querySelector('img');
    if (flag) flag.src = flag.getAttribute('data-flag-base') + (c === 'gbp' ? 'gb' : 'us') + '.svg';
    [].forEach.call(document.querySelectorAll('[data-qi-cur]'), function (b) {
      b.classList.toggle('on', b.getAttribute('data-qi-cur') === c);
      b.addEventListener('click', function () {
        document.cookie = 'qi_cur=' + b.getAttribute('data-qi-cur') + ';path=/;max-age=31536000;SameSite=Lax';
        location.reload();
      });
    });
    var menu = document.querySelector('.qi-curmenu');
    if (btn && menu) {
      btn.addEventListener('click', function (e) { e.stopPropagation(); menu.hidden = !menu.hidden; });
      document.addEventListener('click', function () { menu.hidden = true; });
    }
    window.qiPrices();
  });
})();
