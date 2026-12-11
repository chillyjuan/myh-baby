/**
 * Constructor de secciones (caja "Secciones de la página" del editor).
 * El esquema de tipos/campos y los datos llegan en data-* de #mhbabySectionsApp
 * (ver inc/sections.php). Todo cambio se vuelca como JSON en el input oculto
 * #mhbabySectionsInput, que es lo que se guarda al actualizar la página.
 */
jQuery(function ($) {
  var app = document.getElementById('mhbabySectionsApp');
  var input = document.getElementById('mhbabySectionsInput');
  if (!app || !input) return;

  var schema = JSON.parse(app.dataset.schema || '{}');
  var cats = JSON.parse(app.dataset.cats || '[]');
  var sections = JSON.parse(app.dataset.value || '[]');
  var uid = 0;
  sections.forEach(function (s) { s._id = ++uid; });

  // ── Utilidades ──────────────────────────────────────────────────────────
  function el(tag, attrs, children) {
    var n = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k === 'class') n.className = attrs[k];
      else if (k === 'text') n.textContent = attrs[k];
      else if (k.indexOf('on') === 0) n.addEventListener(k.slice(2), attrs[k]);
      else n.setAttribute(k, attrs[k]);
    });
    (children || []).forEach(function (c) { if (c) n.appendChild(c); });
    return n;
  }
  function clone(o) { return JSON.parse(JSON.stringify(o)); }
  function defaultsFor(fields) {
    var d = {};
    fields.forEach(function (f) { d[f.key] = clone(f.default); });
    return d;
  }
  function writeInput() {
    // Las claves con "_" (_id, _open) son solo de la interfaz: no se guardan.
    input.value = JSON.stringify(sections.map(function (s) {
      return { type: s.type, hidden: !!s.hidden, data: s.data };
    }), function (k, v) { return k.charAt(0) === '_' ? undefined : v; });
  }
  function save() {
    writeInput();
    // El editor de bloques no detecta cambios en las cajas de abajo: se toca
    // un meta registrado (mhbaby_sections_rev) para que "Actualizar" se active
    // y avise si se sale sin guardar.
    if (window.wp && wp.data && wp.data.dispatch('core/editor')) {
      try { wp.data.dispatch('core/editor').editPost({ meta: { mhbaby_sections_rev: String(Date.now()) } }); } catch (e) {}
    }
  }
  function summary(s) {
    var d = s.data || {};
    var txt = d.title || d.label || '';
    if (!txt && d.slides && d.slides.length) txt = d.slides.length + ' fotos';
    if (!txt && d.items && d.items.length) txt = d.items.map(function (i) { return i.text; }).filter(Boolean).join(' · ');
    if (!txt && d.cards && d.cards.length) txt = d.cards.map(function (i) { return i.title; }).filter(Boolean).join(' · ');
    return String(txt).replace(/\s+/g, ' ');
  }
  function countOf(type) { return sections.filter(function (s) { return s.type === type; }).length; }

  // ── Campos ──────────────────────────────────────────────────────────────
  function renderField(f, data, onChange) {
    var id = 'mhbf-' + (++uid);
    var row = el('div', { class: 'mhbs-field mhbs-field--' + f.type });
    if (f.type !== 'repeater') row.appendChild(el('label', { for: id, text: f.label }));
    var val = data[f.key];

    function set(v) { data[f.key] = v; onChange(); }

    if (f.type === 'text' || f.type === 'url' || f.type === 'number') {
      row.appendChild(el('input', {
        id: id, type: f.type === 'number' ? 'number' : 'text', value: val == null ? '' : val,
        placeholder: f.type === 'url' ? 'https://… o /ruta/' : '', min: '0',
        oninput: function (e) { set(f.type === 'number' ? parseInt(e.target.value || '0', 10) : e.target.value); }
      }));
    } else if (f.type === 'textarea' || f.type === 'html') {
      var ta = el('textarea', { id: id, rows: f.type === 'html' ? '5' : '2', oninput: function (e) { set(e.target.value); } });
      ta.value = val || '';
      row.appendChild(ta);
      if (f.type === 'html') row.appendChild(el('p', { class: 'mhbs-help', text: 'Admite negritas y enlaces en HTML (<strong>, <a href="…">). Línea en blanco = párrafo nuevo.' }));
    } else if (f.type === 'select') {
      var sel = el('select', { id: id, onchange: function (e) { set(e.target.value); } });
      Object.keys(f.options).forEach(function (k) {
        var o = el('option', { value: k, text: f.options[k] });
        if (k === val) o.selected = true;
        sel.appendChild(o);
      });
      row.appendChild(sel);
    } else if (f.type === 'product_cat') {
      var cs = el('select', { id: id, onchange: function (e) { set(parseInt(e.target.value, 10) || 0); } });
      cs.appendChild(el('option', { value: '0', text: '— Ninguna —' }));
      cats.forEach(function (c) {
        var o = el('option', { value: String(c.id), text: c.name });
        if (c.id === val) o.selected = true;
        cs.appendChild(o);
      });
      row.appendChild(cs);
    } else if (f.type === 'product_cats') {
      var chosen = (val || []).map(Number);
      var filter = el('input', { type: 'search', class: 'mhbs-cats-filter', placeholder: 'Buscar categoría…' });
      var box = el('div', { class: 'mhbs-cats' });
      cats.forEach(function (c) {
        var cb = el('input', { type: 'checkbox', value: String(c.id) });
        cb.checked = chosen.indexOf(c.id) !== -1;
        cb.addEventListener('change', function () {
          var ids = Array.prototype.map.call(box.querySelectorAll('input:checked'), function (i) { return parseInt(i.value, 10); });
          set(ids);
        });
        box.appendChild(el('label', { 'data-name': c.name.toLowerCase() }, [cb, document.createTextNode(' ' + c.name)]));
      });
      filter.addEventListener('input', function () {
        var q = filter.value.toLowerCase();
        Array.prototype.forEach.call(box.children, function (l) { l.hidden = q && l.dataset.name.indexOf(q) === -1; });
      });
      row.appendChild(filter);
      row.appendChild(box);
    } else if (f.type === 'image') {
      var prev = el('img', { class: 'mhbs-img-preview', alt: '' });
      var wrap = el('div', { class: 'mhbs-img' });
      var btnRemove = el('button', { type: 'button', class: 'button-link mhbs-danger', text: 'Quitar' });
      function paint() {
        prev.hidden = !data[f.key];
        if (data[f.key]) prev.src = data[f.key];
        btnRemove.hidden = !data[f.key];
      }
      var btnPick = el('button', {
        type: 'button', class: 'button', text: 'Elegir imagen', onclick: function () {
          var frame = wp.media({ title: f.label, multiple: false, library: { type: 'image' }, button: { text: 'Usar esta imagen' } });
          frame.on('select', function () {
            data[f.key] = frame.state().get('selection').first().toJSON().url;
            paint(); onChange();
          });
          frame.open();
        }
      });
      btnRemove.addEventListener('click', function () { data[f.key] = ''; paint(); onChange(); });
      wrap.appendChild(prev); wrap.appendChild(btnPick); wrap.appendChild(btnRemove);
      row.appendChild(wrap);
      paint();
    } else if (f.type === 'repeater') {
      row.appendChild(renderRepeater(f, data, onChange));
    }
    return row;
  }

  function renderFields(fields, data, onChange) {
    var frag = document.createDocumentFragment();
    fields.forEach(function (f) { frag.appendChild(renderField(f, data, onChange)); });
    return frag;
  }

  // Lista repetible (fotos del hero, ventajas, banners…)
  function renderRepeater(f, data, onChange) {
    if (!Array.isArray(data[f.key])) data[f.key] = [];
    var items = data[f.key];
    var wrap = el('div', { class: 'mhbs-rep' });
    wrap.appendChild(el('p', { class: 'mhbs-rep__title', text: f.label }));
    var list = el('div', { class: 'mhbs-rep__list' });
    wrap.appendChild(list);

    function itemTitle(it, i) {
      var t = it.title || it.text || it.label || '';
      return f.item + ' ' + (i + 1) + (t ? ' — ' + String(t).replace(/\s+/g, ' ') : '');
    }

    function draw() {
      list.innerHTML = '';
      items.forEach(function (it, i) {
        var head = el('div', { class: 'mhbs-rep__head' });
        var titleEl = el('span', { class: 'mhbs-rep__name', text: itemTitle(it, i) });
        var body = el('div', { class: 'mhbs-rep__body' });
        var item = el('div', { class: 'mhbs-rep__item' + (it._open ? ' is-open' : '') }, [head, body]);
        head.appendChild(el('span', { class: 'mhbs-handle dashicons dashicons-menu', title: 'Arrastra para ordenar' }));
        var thumb = el('img', { class: 'mhbs-rep__thumb', alt: '' });
        function paintThumb() { thumb.hidden = !it.image; if (it.image) thumb.src = it.image; }
        paintThumb();
        head.appendChild(thumb);
        head.appendChild(titleEl);
        head.appendChild(el('button', {
          type: 'button', class: 'button-link mhbs-danger', text: 'Quitar', onclick: function (e) {
            e.stopPropagation();
            if (!confirm('¿Quitar ' + f.item.toLowerCase() + ' ' + (i + 1) + '?')) return;
            items.splice(i, 1); draw(); onChange();
          }
        }));
        head.addEventListener('click', function (e) {
          if (e.target.closest('button')) return;
          it._open = !it._open; item.classList.toggle('is-open', !!it._open);
        });
        body.appendChild(renderFields(f.fields, it, function () { titleEl.textContent = itemTitle(it, i); paintThumb(); onChange(); }));
        list.appendChild(item);
      });
      addBtn.disabled = f.max && items.length >= f.max;
    }

    var addBtn = el('button', {
      type: 'button', class: 'button', text: '+ Añadir ' + f.item.toLowerCase(), onclick: function () {
        var it = defaultsFor(f.fields); it._open = true;
        items.push(it); draw(); onChange();
      }
    });
    wrap.appendChild(addBtn);
    draw();

    $(list).sortable({
      handle: '.mhbs-handle', axis: 'y', tolerance: 'pointer',
      start: function (e, ui) { ui.item.data('from', ui.item.index()); },
      update: function (e, ui) {
        var from = ui.item.data('from'), to = ui.item.index();
        items.splice(to, 0, items.splice(from, 1)[0]);
        draw(); onChange();
      }
    });
    return wrap;
  }

  // ── Secciones ───────────────────────────────────────────────────────────
  var list = el('div', { class: 'mhbs-list' });
  var picker = el('div', { class: 'mhbs-picker', hidden: '' });
  var addBar = el('div', { class: 'mhbs-add' }, [
    el('button', { type: 'button', class: 'button button-primary', text: '+ Añadir sección', onclick: togglePicker })
  ]);
  app.appendChild(el('p', { class: 'mhbs-intro', text: 'Las secciones salen en la web en este orden. Arrástralas para reordenarlas; pulsa en una para editar su contenido. Los cambios se guardan al pulsar "Actualizar".' }));
  app.appendChild(list);
  app.appendChild(addBar);
  app.appendChild(picker);

  function togglePicker() {
    picker.hidden = !picker.hidden;
    if (picker.hidden) return;
    picker.innerHTML = '';
    picker.appendChild(el('p', { class: 'mhbs-picker__title', text: '¿Qué tipo de sección quieres añadir?' }));
    var grid = el('div', { class: 'mhbs-picker__grid' });
    Object.keys(schema).forEach(function (type) {
      var t = schema[type];
      var full = t.max && countOf(type) >= t.max;
      grid.appendChild(el('button', {
        type: 'button', class: 'mhbs-type', disabled: full ? '' : null,
        title: full ? 'Ya hay una sección de este tipo en la página' : '',
        onclick: function () { addSection(type); }
      }, [el('strong', { text: t.label }), el('span', { text: full ? 'Ya está en la página (solo puede haber una)' : t.desc })]));
      if (!full) grid.lastChild.removeAttribute('disabled');
    });
    picker.appendChild(grid);
  }

  function addSection(type) {
    var s = { _id: ++uid, type: type, hidden: false, data: defaultsFor(schema[type].fields), _open: true };
    sections.push(s);
    picker.hidden = true;
    draw(); save();
    var node = list.querySelector('[data-id="' + s._id + '"]');
    if (node) node.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function draw() {
    list.innerHTML = '';
    if (!sections.length) list.appendChild(el('p', { class: 'mhbs-empty', text: 'Esta página no tiene secciones. Añade la primera con el botón de abajo.' }));
    sections.forEach(function (s, i) {
      var t = schema[s.type];
      if (!t) return;
      var head = el('div', { class: 'mhbs-sec__head' });
      var sumEl = el('span', { class: 'mhbs-sec__sum', text: summary(s) });
      var body = el('div', { class: 'mhbs-sec__body' });
      var node = el('div', { class: 'mhbs-sec' + (s._open ? ' is-open' : '') + (s.hidden ? ' is-hidden' : ''), 'data-id': s._id }, [head, body]);

      head.appendChild(el('span', { class: 'mhbs-handle dashicons dashicons-menu', title: 'Arrastra para ordenar' }));
      head.appendChild(el('span', { class: 'mhbs-sec__num', text: String(i + 1) }));
      head.appendChild(el('strong', { class: 'mhbs-sec__type', text: t.label }));
      head.appendChild(sumEl);
      if (s.hidden) head.appendChild(el('span', { class: 'mhbs-badge', text: 'Oculta' }));
      var tools = el('span', { class: 'mhbs-sec__tools' });
      tools.appendChild(el('button', { type: 'button', class: 'button-link', title: 'Subir', text: '↑', onclick: function () { move(i, -1); } }));
      tools.appendChild(el('button', { type: 'button', class: 'button-link', title: 'Bajar', text: '↓', onclick: function () { move(i, 1); } }));
      tools.appendChild(el('button', {
        type: 'button', class: 'button-link', text: s.hidden ? 'Mostrar' : 'Ocultar',
        title: s.hidden ? 'Volver a mostrar en la web' : 'No mostrar en la web (sin borrarla)',
        onclick: function () { s.hidden = !s.hidden; draw(); save(); }
      }));
      if (!t.max || countOf(s.type) < t.max) {
        tools.appendChild(el('button', {
          type: 'button', class: 'button-link', text: 'Duplicar', onclick: function () {
            var c = clone(s); c._id = ++uid; c._open = true;
            sections.splice(i + 1, 0, c); draw(); save();
          }
        }));
      }
      tools.appendChild(el('button', {
        type: 'button', class: 'button-link mhbs-danger', text: 'Eliminar', onclick: function () {
          if (!confirm('¿Eliminar la sección "' + t.label + '"? Se borra al guardar la página.')) return;
          sections.splice(i, 1); draw(); save();
        }
      }));
      head.appendChild(tools);
      head.appendChild(el('span', { class: 'mhbs-sec__toggle dashicons dashicons-arrow-down-alt2' }));
      head.addEventListener('click', function (e) {
        if (e.target.closest('button') || e.target.closest('.mhbs-handle')) return;
        s._open = !s._open; node.classList.toggle('is-open', !!s._open);
      });

      if (t.fields.length) {
        body.appendChild(renderFields(t.fields, s.data, function () { sumEl.textContent = summary(s); save(); }));
      } else {
        body.appendChild(el('p', { class: 'mhbs-help', text: t.desc + ' No tiene campos.' }));
      }
      list.appendChild(node);
    });
  }

  function move(i, dir) {
    var j = i + dir;
    if (j < 0 || j >= sections.length) return;
    sections.splice(j, 0, sections.splice(i, 1)[0]);
    draw(); save();
  }

  $(list).sortable({
    handle: '.mhbs-handle', axis: 'y', tolerance: 'pointer', items: '> .mhbs-sec',
    start: function (e, ui) { ui.item.data('from', ui.item.index()); },
    update: function (e, ui) {
      var from = ui.item.data('from'), to = ui.item.index();
      sections.splice(to, 0, sections.splice(from, 1)[0]);
      draw(); save();
    }
  });

  draw();
  writeInput();
});
