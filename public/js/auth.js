/* Sign-in pages: theme toggle, show/hide password, six-digit code boxes. No dependencies. */
(function () {
  'use strict';
  var KEY = 'aiywah-theme';
  var root = document.documentElement;
  var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

  function stored() { try { var v = localStorage.getItem(KEY); return v === 'light' || v === 'dark' ? v : null; } catch (e) { return null; } }
  function systemTheme() { return mq && mq.matches ? 'dark' : 'light'; }
  function apply(t) {
    root.setAttribute('data-theme', t);
    document.querySelectorAll('[data-au-theme]').forEach(function (b) {
      b.setAttribute('aria-label', t === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
      b.title = b.getAttribute('aria-label');
    });
    var m = document.querySelector('meta[name="theme-color"]');
    if (m) m.setAttribute('content', t === 'dark' ? '#0E0E10' : '#FFFFFF');
  }
  apply(stored() || systemTheme());
  if (mq) {
    var follow = function () { if (!stored()) apply(systemTheme()); };
    if (mq.addEventListener) mq.addEventListener('change', follow); else if (mq.addListener) mq.addListener(follow);
  }

  document.addEventListener('click', function (e) {
    var tg = e.target.closest('[data-au-theme]');
    if (tg) {
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      try { localStorage.setItem(KEY, next); } catch (err) {}
      apply(next);
      return;
    }
    var eye = e.target.closest('[data-au-eye]');
    if (eye) {
      var input = eye.parentNode.querySelector('input');
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      eye.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      eye.setAttribute('aria-pressed', show ? 'true' : 'false');
    }
  });

  /* six code boxes -> one hidden field named "code" */
  document.querySelectorAll('[data-au-code]').forEach(function (wrap) {
    var boxes = Array.prototype.slice.call(wrap.querySelectorAll('input[data-au-digit]'));
    var hidden = wrap.querySelector('input[type="hidden"]');
    var form = wrap.closest('form');
    function sync() { hidden.value = boxes.map(function (b) { return b.value; }).join(''); }
    function fill(start, digits) {
      for (var i = 0; i < digits.length && start + i < boxes.length; i++) boxes[start + i].value = digits.charAt(i);
      sync();
      var next = boxes[Math.min(start + digits.length, boxes.length - 1)];
      if (next) next.focus();
    }
    boxes.forEach(function (box, idx) {
      box.addEventListener('input', function () {
        var d = box.value.replace(/\D/g, '');
        box.classList.remove('bad');
        if (d.length > 1) { box.value = ''; fill(d.length >= boxes.length ? 0 : idx, d.slice(0, boxes.length)); return; }  // autofill from the phone
        box.value = d;
        sync();
        if (d && boxes[idx + 1]) boxes[idx + 1].focus();
      });
      box.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace' && !box.value && boxes[idx - 1]) { boxes[idx - 1].value = ''; boxes[idx - 1].focus(); sync(); e.preventDefault(); }
        else if (e.key === 'ArrowLeft' && boxes[idx - 1]) { boxes[idx - 1].focus(); e.preventDefault(); }
        else if (e.key === 'ArrowRight' && boxes[idx + 1]) { boxes[idx + 1].focus(); e.preventDefault(); }
      });
      box.addEventListener('paste', function (e) {
        var text = ((e.clipboardData || window.clipboardData).getData('text') || '').replace(/\D/g, '').slice(0, boxes.length);
        if (!text) return;
        e.preventDefault();
        fill(text.length === boxes.length ? 0 : idx, text);
      });
      box.addEventListener('focus', function () { box.select(); });
    });
    if (form) form.addEventListener('submit', function (e) {
      sync();
      if (hidden.value.length !== boxes.length) {
        e.preventDefault();
        var firstEmpty = null;
        boxes.forEach(function (b) { var empty = !b.value; b.classList.toggle('bad', empty); if (empty && !firstEmpty) firstEmpty = b; });
        if (firstEmpty) firstEmpty.focus();
      }
    });
  });
})();

/* Sample panel fit (desktop): the headline never takes more than two lines, and a card that has no room (16px clear) is hidden,
   the notification first, then "Closed today". Everything else flows in normal order (public/css/auth.css). */
(function () {
  'use strict';
  var GAP = 16;
  function box(el) { return el.getBoundingClientRect(); }
  function hit(a, b, g) { return a.left < b.right + g && a.right + g > b.left && a.top < b.bottom + g && a.bottom + g > b.top; }
  function fit() {
    var panel = document.querySelector('.za-v');
    if (!panel || panel.offsetParent === null) return;
    var txt = panel.querySelector('.za-txt'), h2 = txt && txt.querySelector('h2'), p = txt && txt.querySelector('p'),
        tech = panel.querySelector('.zv-tech'), slot = panel.querySelector('.zv-slot'), kpi = panel.querySelector('.zv-kpi'),
        ntf = panel.querySelector('.zv-ntf'), rail = panel.querySelector('.zv-rail');
    if (!txt || !h2 || !tech || !slot || !rail) return;
    [kpi, ntf, tech].forEach(function (e) { if (e) e.classList.remove('au-off'); });
    panel.style.removeProperty('--th'); txt.classList.remove('wide'); h2.style.fontSize = '';
    // the technician must not run into the cards on the left: make it smaller, or leave it out
    var avail = box(tech).right - (box(slot).right + GAP);
    if (avail < box(tech).width) {
      if (avail < 90) tech.classList.add('au-off'); else panel.style.setProperty('--th', (avail / 0.485) + 'px');
    }
    function lines() { var lh = parseFloat(getComputedStyle(h2).lineHeight) || 1; return Math.round(box(h2).height / lh); }
    function shrink() {
      var size = parseFloat(getComputedStyle(h2).fontSize);
      while (lines() > 2 && size > 15) { size -= 1; h2.style.fontSize = size + 'px'; }
    }
    // wide (about 520px) when the text ends above the technician's head, else beside it
    var hidden = tech.classList.contains('au-off');
    txt.classList.add('wide'); h2.style.fontSize = ''; shrink();
    if (!hidden && box(p || h2).bottom + GAP > box(tech).top) { txt.classList.remove('wide'); h2.style.fontSize = ''; shrink(); }
    // the notification: needs room under the cards, left of the technician
    var rt = box(rail).top;
    if (ntf) {
      var n = box(ntf);
      if (n.bottom + 10 > rt || (!hidden && hit(n, box(tech), GAP)) || n.right + GAP > box(panel).right) ntf.classList.add('au-off');
    }
    var last = slot;
    if (box(last).bottom + 10 > rt && kpi) kpi.classList.add('au-off');
  }
  var t;
  function later() { clearTimeout(t); t = setTimeout(fit, 60); }
  window.addEventListener('resize', later);
  window.addEventListener('load', fit);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
  document.addEventListener('DOMContentLoaded', fit);
})();
