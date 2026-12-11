/**
 * Stock rápido (inc/stock-panel.php).
 *
 * − / +   → se acumulan unos instantes y se envían como suma/resta sobre el
 *           stock real del servidor (no pisan una venta que entre a la vez).
 * número  → al pulsar Enter o salir del campo se fija esa cantidad. Si la
 *           talla cambió desde que se empezó a escribir, el servidor avisa
 *           y no guarda (conflicto).
 * refresco→ cada `interval` ms se pide el stock de las tallas en pantalla y
 *           se actualizan las que no se están tocando.
 */
(function () {
  'use strict';
  if (typeof mhbabyStock === 'undefined') return;
  var cfg = mhbabyStock;
  var LOW = parseInt(cfg.low, 10) || 0;
  var DELTA_WAIT = 500;

  var cells = {};          // id → estado de la casilla
  var lastSync = Date.now();
  var polling = false;
  var pollFailed = false;

  // ── Utilidades ──────────────────────────────────────────────────────────
  function post(data) {
    var body = new FormData();
    body.set('nonce', cfg.nonce);
    Object.keys(data).forEach(function (k) {
      if (Array.isArray(data[k])) data[k].forEach(function (v) { body.append(k + '[]', v); });
      else body.set(k, data[k]);
    });
    return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      });
  }

  function stateOf(q, m) {
    if (!m) return 'off';
    if (q <= 0) return 'out';
    if (q <= LOW) return 'low';
    return 'ok';
  }

  var toastEl = document.getElementById('mhsToast');
  var toastTimer;
  function toast(msg, isError) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.toggle('is-error', !!isError);
    toastEl.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toastEl.hidden = true; }, isError ? 7000 : 3000);
  }

  function flash(c, cls, ms) {
    c.el.classList.remove(cls);
    void c.el.offsetWidth; // reinicia la animación
    c.el.classList.add(cls);
    setTimeout(function () { c.el.classList.remove(cls); }, ms || 1500);
  }

  // ── Pintar una casilla ──────────────────────────────────────────────────
  // c.shown = lo que se ve (servidor + cambios aún sin confirmar).
  function paint(c) {
    var m = c.server.m;
    var q = c.shown;
    c.el.classList.remove('is-ok', 'is-low', 'is-out', 'is-off');
    c.el.classList.add('is-' + stateOf(q, m));
    c.el.dataset.managed = m ? '1' : '0';
    if (document.activeElement !== c.input) {
      c.input.value = m ? String(q) : '';
    }
    c.input.placeholder = m ? '' : '∞';
    c.minus.disabled = !m || q <= 0;
    c.plus.disabled = !m;
    c.el.classList.toggle('is-saving', c.saving || c.pendingDelta !== 0);
    updateTotal(c.row);
  }

  function updateTotal(row) {
    if (!row) return;
    var out = row.querySelector('[data-total]');
    if (!out) return;
    var sum = 0, any = false;
    row.querySelectorAll('.mhs-cell').forEach(function (el) {
      var c = cells[el.dataset.id];
      if (!c || !c.enabled || !c.server.m) return;
      any = true;
      sum += Math.max(0, c.shown);
    });
    out.textContent = any ? String(sum) : '—';
  }

  function updateSummary(s) {
    if (!s) return;
    ['agotado', 'bajo'].forEach(function (k) {
      if (!s[k]) return;
      var a = document.querySelector('[data-summary="' + k + '-cells"]');
      var b = document.querySelector('[data-summary="' + k + '-products"]');
      if (a) a.textContent = s[k].cells;
      if (b) b.textContent = s[k].products;
    });
  }

  // ── Guardar ─────────────────────────────────────────────────────────────
  function applyServer(c, res) {
    if (res && typeof res.m !== 'undefined') {
      c.server = { m: !!res.m, q: res.q === null ? 0 : parseInt(res.q, 10) };
    }
    c.shown = c.server.q + c.pendingDelta;
  }

  function finish(c) {
    c.saving = false;
    if (c.queuedSet !== null) {
      var v = c.queuedSet;
      c.queuedSet = null;
      sendSet(c, v, c.server.q);
    } else if (c.pendingDelta !== 0) {
      scheduleDelta(c);
    }
    paint(c);
  }

  function handleError(c, res, fallbackMsg) {
    var d = (res && res.data) || {};
    applyServer(c, d);
    toast(d.message || fallbackMsg, true);
    flash(c, 'is-error', 2500);
  }

  function sendDelta(c) {
    clearTimeout(c.deltaTimer);
    if (c.saving || c.pendingDelta === 0) return;
    var delta = c.pendingDelta;
    c.pendingDelta = 0;
    c.saving = true;
    paint(c);
    post({ action: 'mhbaby_stock_save', id: c.id, mode: 'delta', value: delta })
      .then(function (res) {
        if (res && res.success) {
          applyServer(c, res.data);
          updateSummary(res.data.summary);
          flash(c, 'is-saved', 1200);
        } else {
          handleError(c, res, 'No se ha podido guardar.');
        }
      })
      .catch(function () {
        // Sin conexión: se devuelve el cambio a la cola para reintentarlo.
        c.pendingDelta += delta;
        toast('No hay conexión. El cambio se guardará en cuanto vuelva.', true);
      })
      .then(function () { finish(c); });
  }

  function scheduleDelta(c) {
    clearTimeout(c.deltaTimer);
    c.deltaTimer = setTimeout(function () { sendDelta(c); }, DELTA_WAIT);
  }

  function sendSet(c, value, expected) {
    if (c.saving) { c.queuedSet = value; return; }
    c.saving = true;
    c.shown = value;
    paint(c);
    post({
      action: 'mhbaby_stock_save', id: c.id, mode: 'set', value: value,
      expected: c.server.m ? expected : ''
    })
      .then(function (res) {
        if (res && res.success) {
          applyServer(c, res.data);
          updateSummary(res.data.summary);
          flash(c, 'is-saved', 1200);
        } else {
          handleError(c, res, 'No se ha podido guardar.');
          if (res && res.data && res.data.conflict) flash(c, 'is-changed', 4000);
        }
      })
      .catch(function () {
        c.shown = c.server.q;
        toast('No hay conexión: no se ha guardado. Vuelve a escribir el número.', true);
        flash(c, 'is-error', 2500);
      })
      .then(function () { finish(c); });
  }

  // ── Casillas ────────────────────────────────────────────────────────────
  document.querySelectorAll('.mhs-cell').forEach(function (el) {
    var m = el.dataset.managed === '1';
    var c = {
      id: el.dataset.id,
      el: el,
      row: el.closest('.mhs-row'),
      input: el.querySelector('.mhs-input'),
      minus: el.querySelector('[data-delta="-1"]'),
      plus: el.querySelector('[data-delta="1"]'),
      enabled: el.dataset.enabled === '1',
      server: { m: m, q: m ? parseInt(el.dataset.qty, 10) || 0 : 0 },
      pendingDelta: 0,
      saving: false,
      queuedSet: null,
      focusQ: null,
      deltaTimer: null
    };
    c.shown = c.server.q;
    cells[c.id] = c;

    [c.minus, c.plus].forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (!c.server.m) return;
        var d = parseInt(btn.dataset.delta, 10);
        if (c.shown + d < 0) return;
        c.pendingDelta += d;
        c.shown += d;
        paint(c);
        scheduleDelta(c);
      });
    });

    c.input.addEventListener('focus', function () {
      c.focusQ = c.server.q;
      c.dirty = false;
      c.input.select();
    });
    c.input.addEventListener('input', function () { c.dirty = true; });

    c.input.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        c.input.value = c.server.m ? String(c.shown) : '';
        c.input.blur();
      } else if (e.key === 'Enter') {
        e.preventDefault();
        // Guarda y salta a la siguiente talla (como en una hoja de cálculo).
        var all = Array.prototype.slice.call(document.querySelectorAll('.mhs-input'));
        var next = all[all.indexOf(c.input) + (e.shiftKey ? -1 : 1)];
        if (next) next.focus(); else c.input.blur();
      }
    });

    c.input.addEventListener('blur', function () {
      var raw = c.input.value.trim();
      var expected = c.focusQ;
      c.focusQ = null;
      if (!c.dirty) { paint(c); return; }            // solo ha pasado por la casilla
      c.dirty = false;
      if (raw === '') { paint(c); return; }          // vacío = no cambiar
      if (!/^\d+$/.test(raw)) { paint(c); toast('Escribe un número entero (0 o más).', true); return; }
      var v = parseInt(raw, 10);
      if (c.server.m && v === c.shown && c.pendingDelta === 0) { paint(c); return; }
      // Un número escrito sustituye a los − / + que aún no se hubieran enviado.
      clearTimeout(c.deltaTimer);
      c.pendingDelta = 0;
      sendSet(c, v, expected === null ? c.server.q : expected);
    });

    paint(c);
  });

  var ids = Object.keys(cells);

  // ── Refresco en directo ─────────────────────────────────────────────────
  var liveEl = document.getElementById('mhsLive');
  function paintLive() {
    if (!liveEl) return;
    var txt = liveEl.querySelector('.mhs-live__txt');
    liveEl.classList.toggle('is-error', pollFailed);
    if (pollFailed) { txt.textContent = 'Sin conexión, reintentando…'; return; }
    var s = Math.round((Date.now() - lastSync) / 1000);
    txt.textContent = 'En directo · ' + (s < 5 ? 'actualizado ahora' : 'actualizado hace ' + s + ' s');
  }

  function poll() {
    if (polling || !ids.length || document.hidden) return;
    polling = true;
    post({ action: 'mhbaby_stock_poll', ids: ids })
      .then(function (res) {
        if (!res || !res.success) throw new Error('poll');
        pollFailed = false;
        lastSync = Date.now();
        var stock = res.data.stock || {};
        Object.keys(stock).forEach(function (id) {
          var c = cells[id];
          if (!c) return;
          var s = stock[id];
          var m = !!s.m;
          var q = s.q === null ? 0 : parseInt(s.q, 10);
          if (m === c.server.m && q === c.server.q) return;
          var busy = c.saving || c.pendingDelta !== 0;
          c.server = { m: m, q: q };
          if (busy) return;                         // ya se resolverá al terminar de guardar
          c.shown = q;
          paint(c);
          flash(c, 'is-changed', document.activeElement === c.input ? 4000 : 2500);
        });
        updateSummary(res.data.summary);
        // Vuelve a enviar los cambios que quedaron pendientes por falta de conexión.
        ids.forEach(function (id) { var c = cells[id]; if (c.pendingDelta && !c.saving) scheduleDelta(c); });
      })
      .catch(function () { pollFailed = true; })
      .then(function () { polling = false; paintLive(); });
  }

  if (ids.length) {
    setInterval(poll, parseInt(cfg.interval, 10) || 15000);
    setInterval(paintLive, 5000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
    paintLive();
  } else if (liveEl) {
    liveEl.hidden = true;
  }

  window.addEventListener('beforeunload', function (e) {
    var pending = ids.some(function (id) { var c = cells[id]; return c.saving || c.pendingDelta !== 0 || c.queuedSet !== null; });
    if (pending) { e.preventDefault(); e.returnValue = ''; }
  });
})();
