/* Platform console: dialogs and the workspace list filter. No dependencies. The theme toggle lives in auth.js. */
(function () {
  'use strict';
  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }

  function open(id, trigger) {
    var d = document.getElementById(id);
    if (!d) return;
    var f = $('form', d);
    if (f && trigger && trigger.dataset.action) f.action = trigger.dataset.action;
    $$('[data-fill]', d).forEach(function (el) { el.textContent = trigger ? (trigger.dataset.name || '') : ''; });
    d.hidden = false;
    var first = $('input:not([type=hidden]),textarea,select', d);
    if (first) first.focus();
  }
  function close(d) { if (d) d.hidden = true; }

  // The row menu of the workspace list: one dialog, filled from the button's data attributes.
  function openMenu(btn) {
    var d = document.getElementById('dlg-menu'); if (!d) return;
    var st = btn.dataset.state;
    $('[data-menu-title]', d).textContent = btn.dataset.name;
    $('[data-menu-sub]', d).textContent = btn.dataset.address;
    var show = function (sel, on) { var el = $(sel, d); if (el) el.hidden = !on; };
    show('[data-menu-support]', btn.dataset.canSupport === '1');
    show('[data-menu-suspend]', st !== 'suspended');
    show('[data-menu-reactivate]', st === 'suspended');
    $('[data-menu-reactivate]', d).action = btn.dataset.reactivate;
    function chain(sel, dlg, url) {
      var el = $(sel, d); if (!el) return;
      el.onclick = function () { close(d); open(dlg, { dataset: { action: url, name: btn.dataset.name } }); };
    }
    chain('[data-menu-support]', 'dlg-support', btn.dataset.support);
    chain('[data-menu-invite]', 'dlg-resend', btn.dataset.invite);
    chain('[data-menu-suspend]', 'dlg-suspend', btn.dataset.suspend);
    var cp = $('[data-menu-copy]', d);
    cp.lastChild.textContent = 'Copy address';
    cp.onclick = function () {
      try { navigator.clipboard.writeText(btn.dataset.address); } catch (x) {}
      cp.lastChild.textContent = 'Copied';
    };
    d.hidden = false;
  }

  document.addEventListener('click', function (e) {
    var m = e.target.closest('[data-menu]');
    if (m) { e.preventDefault(); openMenu(m); return; }
    var t = e.target.closest('[data-dlg]');
    if (t) { e.preventDefault(); open(t.dataset.dlg, t); return; }
    if (e.target.closest('[data-close]')) { close(e.target.closest('.xov')); return; }
    if (e.target.classList && e.target.classList.contains('xov')) close(e.target);
    var c = e.target.closest('[data-copy]');
    if (c) { var i = $(c.dataset.copy); if (i) { i.select(); try { document.execCommand('copy'); } catch (x) {} } }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') $$('.xov').forEach(close);
  });

  // Workspace list: status tabs and search (the page shows what the server sent; this only hides rows)
  var rows = $$('[data-ws-row]');
  if (rows.length) {
    var status = 'all', q = '';
    var empty = $('[data-ws-empty]');
    function paint() {
      var n = 0;
      rows.forEach(function (r) {
        var ok = (status === 'all' || r.dataset.status === status) && (!q || r.dataset.text.indexOf(q) > -1);
        r.hidden = !ok; if (ok) n++;
      });
      if (empty) empty.hidden = n > 0;
      var c = $('[data-ws-count]'); if (c) c.textContent = n;
    }
    $$('[data-ws-tab]').forEach(function (b) {
      b.addEventListener('click', function () {
        status = b.dataset.wsTab;
        $$('[data-ws-tab]').forEach(function (x) { x.classList.toggle('on', x === b); });
        paint();
      });
    });
    var s = $('[data-ws-search]');
    if (s) {
      try { var pre = new URLSearchParams(location.search).get('q'); if (pre && !s.value) s.value = pre; } catch (x) {}
      q = s.value.trim().toLowerCase(); paint();
      s.addEventListener('input', function () { q = s.value.trim().toLowerCase(); paint(); });
    }
  }

  // New workspace form: live preview, colour swatches, trial date only for trials.
  var form = $('[data-ws-form]');
  if (form) {
    var g = function (n) { var e = form.elements[n]; return e ? e.value : ''; };
    var prev = $('[data-ws-prev]');
    var paintPrev = function () {
      var nm = g('name').trim(), sl = g('slug').trim(), col = g('primary_color') || '#5470D6';
      var pl = form.elements.plan_id, plan = pl && pl.selectedIndex > -1 ? pl.options[pl.selectedIndex].text : '';
      var set = function (k, v) { var el = $('[data-p="' + k + '"]', prev); if (el) el.textContent = v; };
      var logo = $('[data-p="logo"]', prev); logo.style.background = col; logo.textContent = (nm || 'Company name').replace(/[^A-Za-z0-9 ]/g, '').slice(0, 2).toUpperCase() || 'CO';
      set('name', nm || 'Company name'); set('addr', form.dataset.tpl.replace('zzaddresszz', sl || 'address'));
      set('plan', plan || 'None'); set('region', (g('country') || '-').toUpperCase() + ' \u00b7 ' + (g('base_currency') || '-').toUpperCase());
      set('tz', g('timezone')); set('admin', g('first_admin_name').trim() || '-');
      set('invite', g('first_admin_email').trim() || 'the first admin');
      var trial = g('start_as') === 'trial', st = $('[data-p="status"]', prev);
      st.className = 'xsd ' + (trial ? 't-amb' : 't-ok'); st.lastChild.textContent = trial ? 'Trial' : 'Active';
      var t = form.elements.trial_ends_on; if (t) t.disabled = !trial;
    };
    form.addEventListener('input', paintPrev); form.addEventListener('change', paintPrev);
    $$('[data-swatch]', form).forEach(function (b) {
      b.addEventListener('click', function () {
        form.elements.primary_color.value = b.dataset.swatch;
        $$('[data-swatch]', form).forEach(function (x) { x.classList.toggle('on', x === b); });
        paintPrev();
      });
    });
    paintPrev();
  }
})();
