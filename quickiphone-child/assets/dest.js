// Destinations page: country / regional-pack picker and plan filters.
document.addEventListener('DOMContentLoaded', function () {
  var node = document.getElementById('qi-dest-data');
  if (!node) return;
  var D = JSON.parse(node.textContent);
  var $ = function (s) { return document.querySelector(s); };
  var $$ = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var mode = 'countries', cur = null, filter = '';
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function list() { return D[mode]; }
  function tiles() {
    var items = mode === 'countries' ? D.countries.filter(function (c) { return D.popular.indexOf(c.name) > -1; }) : D.regions;
    var box = $('[data-tiles]'); box.textContent = '';
    box.className = 'qi-tiles qi-tiles--' + items.length;
    items.forEach(function (c) {
      var b = el('button', 'qi-tile' + (cur && cur.name === c.name ? ' on' : ''));
      b.type = 'button'; b.style.backgroundImage = 'url("' + c.imgUrl + '")';
      b.appendChild(el('i', '', c.code)); b.appendChild(el('span', '', c.name));
      b.addEventListener('click', function () { choose(c.name); var t = document.querySelector('[data-avail]'); if (t) t.scrollIntoView({ behavior: 'smooth', block: 'start' }); });
      box.appendChild(b);
    });
  }
  function options() {
    var s = $('[data-select]'); s.textContent = '';
    list().forEach(function (c) { var o = el('option', '', c.name); o.value = c.name; s.appendChild(o); });
    s.value = cur.name;
  }
  function plans() {
    var g = $('[data-plans]'); g.textContent = '';
    // A destination may skip some plans (no price) and may sell Unlimited ([days, price] pairs).
    var all = D.plans.map(function (p, i) { return { type: p[0], gb: p[1] + ' GB', days: p[2], hot: p[3], price: cur.prices[i], key: p[4] != null ? p[4] : i }; })
      .filter(function (p) { return p.price != null; })
      .concat((cur.unlimited || []).map(function (u) { return { type: 'Unlimited', gb: 'Unlimited', days: u[0], price: u[1], key: 'u' + u[0] }; }));
    filters(all);
    all.forEach(function (p) {
      if (filter && p.type !== filter) return;
      var c = el('article', 'qi-plan2' + (p.hot ? ' hot' : ''));
      if (p.hot) c.appendChild(el('em', '', 'Popular'));
      c.appendChild(el('small', '', p.type));
      c.appendChild(el('b', 'gb', p.gb));
      c.appendChild(el('span', 'spd', '4G/5G Speed'));
      var d = el('div', 'days'); d.appendChild(el('strong', '', String(p.days))); d.appendChild(el('span', '', p.days === 1 ? 'Day' : 'Days')); c.appendChild(d);
      c.appendChild(el('small', 'lbl', 'One-time price'));
      c.appendChild(el('b', 'price', '$' + p.price.toFixed(2)));
      var a = el('a', 'qi-btn', 'Buy now');
      var pid = (D.ids || {})[(mode === 'regions' ? 'r' : 'c') + '|' + cur.name + '|' + p.key];
      a.href = pid ? D.cart + '?add-to-cart=' + pid : D.cart; c.appendChild(a);
      g.appendChild(c);
    });
    if (window.qiPrices) window.qiPrices(g);
  }
  // Filter buttons follow the categories this destination actually sells.
  function filters(all) {
    var box = $('[data-filters]'); if (!box) return;
    var types = all.map(function (p) { return p.type; }).filter(function (t, i, a) { return a.indexOf(t) === i; });
    if (types.indexOf(filter) < 0) filter = '';
    box.textContent = '';
    [''].concat(types).forEach(function (t) {
      var b = el('button', t === filter ? 'on' : '', t || 'All plans');
      b.type = 'button'; b.setAttribute('data-f', t);
      b.addEventListener('click', function () { filter = t; plans(); });
      box.appendChild(b);
    });
  }
  function render() {
    var reg = mode === 'regions';
    $('[data-kicker]').textContent = reg ? 'Multi-country eSIM plans' : 'Local eSIM plans';
    $('[data-title]').textContent = 'Explore ' + cur.name + '.';
    $('[data-tag]').textContent = cur.tag;
    var fl = function () { if (mode !== 'countries' && cur.code !== 'EU') return null; var i = document.createElement('img'); i.onerror = function () { i.replaceWith(mode === 'countries' ? cur.code : ''); }; i.src = D.flags + cur.code.toLowerCase() + '.svg?v=2'; i.alt = ''; return i; };
    var cd = $('[data-code]'); cd.textContent = ''; var f1 = fl(); if (f1) cd.appendChild(f1); else cd.textContent = cur.code;
    $('[data-pick-label]').textContent = reg ? 'Select your regional pack' : 'Select your country';
    $('[data-avail]').textContent = reg ? 'Available regional packages' : 'Available packages for';
    var nm = $('[data-name]'); nm.textContent = ''; var f2 = fl(); if (f2) nm.appendChild(f2); nm.appendChild(document.createTextNode(cur.name));
    $('[data-net]').textContent = cur.net;
    $('[data-hero]').style.backgroundImage = 'linear-gradient(90deg,rgba(0,0,0,.7),rgba(0,0,0,.2)),url("' + cur.imgUrl + '")';
    tiles(); options(); plans();
  }
  function choose(name) {
    cur = list().filter(function (c) { return c.name === name; })[0] || list()[0];
    render();
  }
  $$('.qi-seg button').forEach(function (b) {
    b.addEventListener('click', function () {
      mode = b.getAttribute('data-mode');
      $$('.qi-seg button').forEach(function (x) { x.classList.toggle('on', x === b); });
      if (!list().length) return;
      cur = list()[0]; render();
    });
  });
  $('[data-select]').addEventListener('change', function (e) { choose(e.target.value); });
  var start = (D.start || '').toLowerCase();
  var hit = function (c) { return start && c.name.toLowerCase().indexOf(start) > -1; };
  cur = D.countries.filter(hit)[0];
  if (!cur) {
    cur = D.regions.filter(hit)[0];
    if (cur) {
      mode = 'regions';
      $$('.qi-seg button').forEach(function (x) { x.classList.toggle('on', x.getAttribute('data-mode') === 'regions'); });
    }
  }
  cur = cur || D.countries[0];
  if (!cur && D.regions.length) { mode = 'regions'; cur = D.regions[0]; }
  if (cur) render();
});
