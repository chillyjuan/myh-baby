/* M&H Baby — main.js */
(function () {
  'use strict';

  /* Force archive products visible immediately — bypasses any HTML/CSS cache */
  var _ap = document.querySelector('.archive-products');
  if (_ap) {
    _ap.classList.remove('animate-in');
    _ap.style.opacity = '1';
    _ap.style.transform = 'none';
  }

  /* ── Aviso de tienda de WooCommerce: empuja el header flotante hacia abajo
     mientras esté visible, para que no lo tape (el header es position:absolute
     para poder ir encima del hero de la home). ──────────────────────────── */
  (function () {
    var notice = document.querySelector('.woocommerce-store-notice');
    if (!notice) return;

    function updateOffset() {
      var visible = notice.offsetParent !== null && getComputedStyle(notice).display !== 'none';
      // +12px de margen extra: el link de cerrar va position:absolute y no
      // siempre cuenta del todo para el alto real que hace falta reservar.
      document.documentElement.style.setProperty('--store-notice-h', visible ? (notice.offsetHeight + 12) + 'px' : '0px');
    }

    updateOffset();
    if (typeof ResizeObserver !== 'undefined') new ResizeObserver(updateOffset).observe(notice);
    new MutationObserver(updateOffset).observe(notice, { attributes: true, attributeFilter: ['style', 'class'] });
    // Por si el aviso se muestra con animación/retraso (p. ej. tras comprobar
    // una cookie) y la primera medición se hace antes de tiempo.
    setTimeout(updateOffset, 400);
    setTimeout(updateOffset, 1200);
  }());

  /* ── Header fijo: el aviso de tienda (si lo hay) se va con el scroll, así
     que el header sube con él hasta quedar pegado arriba — el CSS resta
     --scroll-y a --store-notice-h. Pasada la cabecera se marca .is-scrolled
     para darle sombra.
     Además, al bajar se esconde (.is-hidden) y vuelve a salir al subir o al
     acercar el cursor al borde superior (en táctil solo al subir). Mientras
     el ratón o el foco están dentro (menús, buscador) no se esconde. ────── */
  (function () {
    var header = document.getElementById('site-header');
    if (!header) return;
    var root = document.documentElement;
    var HIDE_AFTER = 150;   // px de scroll antes de empezar a esconderlo
    var REVEAL_ZONE = 90;   // px desde arriba en los que el cursor lo saca
    var lastY = window.scrollY;
    var leaveTimer;
    var byHover = false;    // si lo sacó el cursor, se vuelve a esconder al irse

    function isBusy() {
      return header.matches(':hover') || header.matches(':focus-within');
    }
    function show() { clearTimeout(leaveTimer); header.classList.remove('is-hidden'); }
    function hide() { if (!isBusy()) header.classList.add('is-hidden'); }

    function onScroll() {
      var y = window.scrollY;
      root.style.setProperty('--scroll-y', y + 'px');
      header.classList.toggle('is-scrolled', y > 10);

      if (y <= HIDE_AFTER) show();
      else if (y > lastY + 4) hide();
      else if (y < lastY - 4) { show(); byHover = false; }
      lastY = y;
    }

    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    document.addEventListener('mousemove', function (e) {
      if (e.clientY <= REVEAL_ZONE && header.classList.contains('is-hidden')) {
        show();
        byHover = true;
      }
    }, { passive: true });

    header.addEventListener('mouseleave', function () {
      if (!byHover) return;
      clearTimeout(leaveTimer);
      leaveTimer = setTimeout(function () {
        if (window.scrollY > HIDE_AFTER) hide();
      }, 600);
    });
    header.addEventListener('focusin', show);
  }());

  /* ── Botón "Añadir al carrito" de la tarjeta regalo: el texto real del
     plugin es "Añadir al carrito", el Figma pide solo "AÑADIR". ─────────── */
  var gcAddBtn = document.querySelector('.gift_card_add_to_cart_button');
  if (gcAddBtn) gcAddBtn.textContent = 'AÑADIR';

  /* ── Tarjeta regalo: oculta solo el <h3> "Información de entrega" — antes
     se ocultaban TODOS los <h3> de la zona por CSS, y eso también se comía
     el de "Selecciona" (es el mismo tipo de etiqueta). ────────────────── */
  document.querySelectorAll('.gc-form-wrap h3').forEach(function (h) {
    if (/informaci[oó]n de entrega/i.test(h.textContent)) h.style.display = 'none';
  });

  /* ── Botón "Aplicar tarjeta regalo" (plugin de tarjetas regalo): lo pinta
     el plugin, no una plantilla nuestra, así que le añadimos el ripple aquí
     — tiene que ir antes de que se inicialice el efecto más abajo. ──────── */
  document.querySelectorAll('.ywgc_apply_gift_card_button, .gift_card_add_to_cart_button').forEach(function (btn) {
    btn.innerHTML = '<span>' + btn.innerHTML + '</span>';
    btn.classList.add('ripple-btn');
    btn.dataset.rippleColor = '#D3C4AE';
    btn.dataset.rippleText = '#40361F';
  });

  /* ── Tarjeta regalo: el texto "Selecciona un importe..." lo pinta el
     plugin (fuera de la caja de la rejilla, por eso no valía reordenarlo
     con CSS) — se acorta a "SELECCIONA" y se mueve justo delante de la
     rejilla de importes, sea cual sea su posición real en el HTML. ──────── */
  (function () {
    var firstAmountBtn = document.querySelector('.ywgc-predefined-amount-button');
    if (!firstAmountBtn) return;
    var grid = firstAmountBtn.parentElement;
    var searchScopes = [grid, grid.parentElement].filter(Boolean);
    var label = null;
    searchScopes.some(function (scope) {
      return [].some.call(scope.children, function (c) {
        if (c !== grid && c.tagName !== 'BUTTON' && c.tagName !== 'INPUT' && c.textContent.trim()) {
          label = c;
          return true;
        }
        return false;
      });
    });
    if (label) {
      label.textContent = 'SELECCIONA';
      label.classList.add('gc-select-label');
      grid.parentElement.insertBefore(label, grid);
    }
  }());

  /* ── Tarjeta regalo: el precio de arriba (rango €25,00 - €200,00) pasa a
     mostrar el importe elegido al pulsar una caja. ─────────────────────── */
  document.querySelectorAll('.ywgc-predefined-amount-button').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var priceEl = document.querySelector('.gift-card__price');
      var displayPrice = btn.dataset.wcPrice;
      if (priceEl && displayPrice) {
        priceEl.innerHTML = '<span class="price"><span class="woocommerce-Price-amount amount">' + displayPrice + '</span></span>';
      }
    });
  });

  /* ── "Realizar el pedido": respaldo por si algún plugin de pago filtra
     woocommerce_order_button_html después que nosotros y pisa la clase. ──── */
  var placeOrderBtn = document.getElementById('place_order');
  if (placeOrderBtn && !placeOrderBtn.classList.contains('ripple-btn')) {
    placeOrderBtn.innerHTML = '<span>' + placeOrderBtn.innerHTML + '</span>';
    placeOrderBtn.classList.add('ripple-btn');
    placeOrderBtn.dataset.rippleColor = '#D3C4AE';
    placeOrderBtn.dataset.rippleText = '#40361F';
  }

  /* ── Navbar mega/dropdown hover ──────────────────────────────────────────── */
  var navItems    = document.querySelectorAll('.nav-item');
  var megaOverlay = document.getElementById('mega-overlay');
  var activeKey   = null;
  var closeTimer  = null;
  var pendingTransEnd = null; // tracks the transitionend handler registered on close

  function cancelTransEnd() {
    if (pendingTransEnd && megaOverlay) {
      megaOverlay.removeEventListener('transitionend', pendingTransEnd);
      pendingTransEnd = null;
    }
  }

  function clearMegaContent() {
    document.querySelectorAll('.mega-content').forEach(function (c) { c.classList.remove('active'); });
  }

  // Los desplegables caen justo debajo de su link, desplazados a la izquierda
  // lo mismo que su padding para que el texto quede alineado con el del link.
  var PANEL_INSET = 24;

  // Si un panel se sale por la derecha de la ventana, se mueve a la izquierda
  // lo justo (con 16px de margen).
  function keepInViewport(el) {
    el.style.marginLeft = '';
    var r = el.getBoundingClientRect();
    var overflow = r.right - (document.documentElement.clientWidth - 16);
    if (overflow > 0) el.style.marginLeft = (-overflow) + 'px';
  }

  function showOverlay(key, triggerEl) {
    clearTimeout(closeTimer);
    cancelTransEnd(); // prevent any stale close-handler from blanking the newly opened content
    activeKey = key;
    if (megaOverlay) {
      megaOverlay.classList.add('open');
      // El overlay vive fuera del .nav-item (necesita ser más ancho que el
      // link), así que se coloca aquí: cae justo debajo del link, con el
      // texto del panel alineado con el del link (de ahí el -PANEL_INSET).
      if (triggerEl) {
        var headerEl = document.getElementById('site-header');
        if (headerEl) {
          var linkRect = triggerEl.getBoundingClientRect();
          var headerRect = headerEl.getBoundingClientRect();
          megaOverlay.style.right = 'auto';
          megaOverlay.style.left = (linkRect.left - headerRect.left - PANEL_INSET) + 'px';
        }
      }
    }
    // Remove .open from other mega items so their chevrons don't stay rotated
    navItems.forEach(function (ni) {
      if (ni.classList.contains('has-mega') && ni.dataset.key !== key) ni.classList.remove('open');
    });
    document.querySelectorAll('.mega-content').forEach(function (c) {
      c.classList.toggle('active', c.dataset.key === key);
    });
    // Ya con el contenido visible (el overlay tiene su ancho real): si se
    // sale por la derecha (links del final del menú), se recoloca a la izquierda.
    if (megaOverlay) keepInViewport(megaOverlay);
  }

  function hideOverlays(immediate) {
    cancelTransEnd(); // always clear previous handler first
    if (immediate) {
      clearTimeout(closeTimer);
      if (megaOverlay) megaOverlay.classList.remove('open');
      clearMegaContent();
      activeKey = null;
    } else {
      closeTimer = setTimeout(function () {
        if (!megaOverlay) return;
        activeKey = null;
        megaOverlay.classList.remove('open');
        // Wait for the fade-out before hiding content; filter by property to avoid double-firing
        pendingTransEnd = function (e) {
          if (e.propertyName !== 'opacity') return;
          cancelTransEnd();
          clearMegaContent();
        };
        megaOverlay.addEventListener('transitionend', pendingTransEnd);
      }, 180);
    }
  }

  navItems.forEach(function (item) {
    var key      = item.dataset.key;
    var panel    = item.querySelector('.nav-panel');
    var hasMega  = item.classList.contains('has-mega');
    var dropTimer = null;

    if (!key && !panel) return;

    item.addEventListener('mouseenter', function () {
      clearTimeout(closeTimer);
      clearTimeout(dropTimer);
      if (hasMega && key) {
        showOverlay(key, item);
        item.classList.add('open');
      } else {
        if (activeKey) hideOverlays(true);
        if (panel) { item.classList.add('open'); keepInViewport(panel); }
      }
    });

    item.addEventListener('mouseleave', function () {
      if (hasMega && key) {
        item.classList.remove('open');
        hideOverlays(false);
      } else if (panel) {
        dropTimer = setTimeout(function () { item.classList.remove('open'); }, 180);
      }
    });

    /* Keep dropdown open while cursor is over the panel */
    if (panel && !hasMega) {
      panel.addEventListener('mouseenter', function () { clearTimeout(dropTimer); });
      panel.addEventListener('mouseleave', function () {
        dropTimer = setTimeout(function () { item.classList.remove('open'); }, 100);
      });
    }
  });

  if (megaOverlay) {
    megaOverlay.addEventListener('mouseenter', function () { clearTimeout(closeTimer); });
    megaOverlay.addEventListener('mouseleave', function () { hideOverlays(false); });
  }

  /* ── Mobile menu drawer ──────────────────────────────────────────────────── */
  (function () {
    var toggleBtn = document.getElementById('mobileMenuToggle');
    var closeBtn  = document.getElementById('mobileMenuClose');
    var drawer    = document.getElementById('mobileMenuDrawer');
    var backdrop  = document.getElementById('mobileMenuBackdrop');
    if (!toggleBtn || !drawer || !backdrop) return;

    function openDrawer() {
      drawer.classList.add('open');
      drawer.setAttribute('aria-hidden', 'false');
      backdrop.hidden = false;
      toggleBtn.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
    }
    function closeDrawer() {
      drawer.classList.remove('open');
      drawer.setAttribute('aria-hidden', 'true');
      backdrop.hidden = true;
      toggleBtn.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
    }

    toggleBtn.addEventListener('click', openDrawer);
    closeBtn && closeBtn.addEventListener('click', closeDrawer);
    backdrop.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && drawer.classList.contains('open')) closeDrawer();
    });

    drawer.querySelectorAll('.mobile-nav-item__toggle').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var item  = btn.closest('.mobile-nav-item');
        var panel = item.querySelector('.mobile-nav-item__panel');
        var open  = btn.getAttribute('aria-expanded') === 'true';
        btn.setAttribute('aria-expanded', !open);
        if (panel) panel.hidden = open;
      });
    });

    /* Close the drawer if the viewport grows past the mobile breakpoint */
    window.addEventListener('resize', function () {
      if (window.innerWidth > 1024 && drawer.classList.contains('open')) closeDrawer();
    }, { passive: true });
  })();

  /* ── Horizontal scroll slider + custom scrollbar + drag ─────────────────── */
  document.querySelectorAll('.h-scroll').forEach(function (scroll) {
    var wrap = scroll.closest('[data-hscroll]') || scroll.parentElement;
    var trackWrap = wrap.querySelector('.h-scroll-track-wrap');
    if (!trackWrap) return;
    var track = trackWrap.querySelector('.h-scroll-track');
    var thumb = trackWrap.querySelector('.h-scroll-thumb');
    if (!track || !thumb) return;

    function updateThumb() {
      var ratio = scroll.scrollWidth > scroll.clientWidth
        ? scroll.clientWidth / scroll.scrollWidth : 1;
      var thumbW = Math.max(40, track.clientWidth * ratio);
      thumb.style.width = thumbW + 'px';
      var maxLeft = track.clientWidth - thumbW;
      var maxScroll = scroll.scrollWidth - scroll.clientWidth;
      var left = maxScroll > 0 ? (scroll.scrollLeft / maxScroll) * maxLeft : 0;
      thumb.style.left = left + 'px';
    }

    scroll.addEventListener('scroll', updateThumb, { passive: true });
    window.addEventListener('resize', updateThumb, { passive: true });
    updateThumb();

    /* drag thumb */
    var dragging = false, startX = 0, startLeft = 0;
    thumb.addEventListener('mousedown', function (e) {
      dragging = true;
      startX = e.clientX;
      startLeft = scroll.scrollLeft;
      scroll.style.scrollBehavior = 'auto';
      e.preventDefault();
    });
    document.addEventListener('mousemove', function (e) {
      if (!dragging) return;
      var maxThumbLeft = track.clientWidth - thumb.offsetWidth;
      var maxScroll = scroll.scrollWidth - scroll.clientWidth;
      var dx = e.clientX - startX;
      var ratio2 = maxThumbLeft > 0 ? dx / maxThumbLeft : 0;
      scroll.scrollLeft = Math.max(0, Math.min(maxScroll, startLeft + ratio2 * maxScroll));
    });
    document.addEventListener('mouseup', function () {
      if (dragging) { dragging = false; scroll.style.scrollBehavior = ''; }
    });

    /* drag the scroll area itself on desktop */
    var isDraggingScroll = false, scrollStartX = 0, scrollScrollLeft = 0;
    scroll.addEventListener('mousedown', function (e) {
      isDraggingScroll = true;
      scrollStartX = e.clientX;
      scrollScrollLeft = scroll.scrollLeft;
      scroll.style.cursor = 'grabbing';
      scroll.style.scrollBehavior = 'auto';
      e.preventDefault();
    });
    document.addEventListener('mousemove', function (e) {
      if (!isDraggingScroll) return;
      scroll.scrollLeft = scrollScrollLeft - (e.clientX - scrollStartX);
    });
    document.addEventListener('mouseup', function () {
      if (isDraggingScroll) {
        isDraggingScroll = false;
        scroll.style.cursor = '';
        scroll.style.scrollBehavior = '';
      }
    });
  });

  /* ── Filter panel toggle ─────────────────────────────────────────────────── */
  var filterToggle = document.querySelector('.filter-toggle');
  var filterPanel = document.querySelector('.filter-panel');
  if (filterToggle && filterPanel) {
    filterToggle.addEventListener('click', function () {
      var hidden = filterPanel.hasAttribute('hidden');
      if (hidden) {
        filterPanel.removeAttribute('hidden');
        filterToggle.setAttribute('aria-expanded', 'true');
      } else {
        filterPanel.setAttribute('hidden', '');
        filterToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  /* ── Checkbox visual toggle ──────────────────────────────────────────────── */
  document.querySelectorAll('.checkbox-label').forEach(function (label) {
    var input = label.querySelector('.checkbox__input');
    var box = label.querySelector('.checkbox');
    if (!input || !box) return;
    function sync() {
      box.classList.toggle('checkbox--checked', input.checked);
    }
    sync();
    input.addEventListener('change', sync);
  });

  /* ── Toggle visual sync ──────────────────────────────────────────────────── */
  document.querySelectorAll('.toggle-label').forEach(function (label) {
    var input = label.querySelector('.toggle__input');
    var tog = label.querySelector('.toggle');
    if (!input || !tog) return;
    function sync() { tog.classList.toggle('toggle--on', input.checked); }
    sync();
    input.addEventListener('change', sync);
  });


  /* ── Sort dropdown ───────────────────────────────────────────────────────── */
  var sortBtn = document.querySelector('.sort-btn');
  var sortDrop = document.querySelector('.sort-dropdown');
  if (sortBtn && sortDrop) {
    sortBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = sortBtn.getAttribute('aria-expanded') === 'true';
      sortBtn.setAttribute('aria-expanded', !open);
      sortDrop.hidden = open;
    });
    document.addEventListener('click', function () {
      sortBtn.setAttribute('aria-expanded', 'false');
      sortDrop.hidden = true;
    });
    sortDrop.addEventListener('click', function (e) { e.stopPropagation(); });
    sortDrop.querySelectorAll('.sort-dropdown__item').forEach(function (item) {
      item.addEventListener('click', function () {
        sortDrop.querySelectorAll('.sort-dropdown__item').forEach(function (i) {
          i.classList.remove('active');
        });
        item.classList.add('active');
        sortBtn.setAttribute('aria-expanded', 'false');
        sortDrop.hidden = true;
      });
    });
  }

  /* ── Ken Burns hero cycle ────────────────────────────────────────────────── */
  var heroSlides = document.querySelectorAll('.hero__slide');
  if (heroSlides.length > 1) {
    var heroIdx = 0;
    heroSlides[0].classList.add('active');
    setInterval(function () {
      heroSlides[heroIdx].classList.remove('active');
      heroIdx = (heroIdx + 1) % heroSlides.length;
      /* restart animation */
      var next = heroSlides[heroIdx];
      next.style.animation = 'none';
      void next.offsetWidth; // reflow
      next.style.animation = '';
      next.classList.add('active');
      if (window.mhbabySetHeroSlideText) window.mhbabySetHeroSlideText(next);
    }, 5000);
  } else if (heroSlides.length === 1) {
    heroSlides[0].classList.add('active');
  }

  /* ── Scroll animations (animate-in, supports data-delay + data-anim-type) ── */
  document.querySelectorAll('.animate-in').forEach(function (el) {
    if (!('IntersectionObserver' in window)) { el.classList.add('visible'); return; }
    var delay = el.dataset.delay || '0';
    el.style.setProperty('--anim-delay', delay + 'ms');
    var io2 = new IntersectionObserver(function (entries) {
      if (entries[0].isIntersecting) {
        el.classList.add('visible');
      } else {
        el.classList.remove('visible');
      }
    }, { threshold: 0.1 });
    io2.observe(el);
  });


  /* ── Hero text animations (wave + slide-up, mirrors Next.js Hero.tsx) ────── */
  (function () {
    var heroTitle = document.querySelector('.hero__title');
    var heroLabel = document.querySelector('.hero__label');
    var heroBtn   = document.querySelector('.hero__btn');
    if (!heroTitle && !heroLabel && !heroBtn) return;

    var EASE_H = 'cubic-bezier(0.25,0.46,0.45,0.94)';

    // Splits the title's current text into character spans for the wave
    // effect. Se re-ejecuta al cambiar de slide (cada foto tiene su propio
    // título) — ver mhbabySetHeroSlideText más abajo.
    function splitHeroTitle() {
      var nodes = Array.from(heroTitle.childNodes);
      heroTitle.innerHTML = '';
      var charIdx = 0;
      nodes.forEach(function (node) {
        if (node.nodeType === 3) {
          node.textContent.split('').forEach(function (ch) {
            if (ch === ' ') {
              heroTitle.appendChild(document.createTextNode(' '));
            } else {
              var sp = document.createElement('span');
              sp.textContent = ch;
              sp.dataset.heroChar = String(480 + charIdx * 32);
              sp.style.cssText = 'display:inline-block;opacity:0;transform:translateY(18px);transition:none';
              heroTitle.appendChild(sp);
              charIdx++;
            }
          });
        } else {
          heroTitle.appendChild(node.cloneNode(true));
        }
      });
      heroTitle.style.opacity = '1'; // title container itself visible; chars animate
    }

    if (heroTitle) splitHeroTitle();

    var heroTimers = [];

    function playHero() {
      heroTimers.forEach(clearTimeout); heroTimers = [];

      if (heroLabel) {
        heroLabel.style.cssText = 'opacity:0;transform:translateY(22px);transition:none';
        heroTimers.push(setTimeout(function () {
          heroLabel.style.cssText = 'opacity:1;transform:none;transition:opacity .75s ' + EASE_H + ',transform .75s ' + EASE_H;
        }, 300));
      }

      if (heroTitle) {
        heroTitle.querySelectorAll('[data-hero-char]').forEach(function (sp) {
          sp.style.cssText = 'display:inline-block;opacity:0;transform:translateY(18px);transition:none';
          var d = parseInt(sp.dataset.heroChar, 10);
          heroTimers.push(setTimeout(function () {
            sp.style.cssText = 'display:inline-block;opacity:1;transform:none;transition:opacity .55s ' + EASE_H + ',transform .55s ' + EASE_H;
          }, d));
        });
      }

      if (heroBtn) {
        heroBtn.style.cssText = 'opacity:0;transform:translateY(22px);transition:none';
        heroTimers.push(setTimeout(function () {
          heroBtn.style.cssText = 'opacity:1;transform:none;transition:opacity .75s ' + EASE_H + ',transform .75s ' + EASE_H;
        }, 1700));
      }
    }

    playHero();

    // Replay when hero re-enters viewport
    var heroSec = document.querySelector('.hero');
    if (heroSec && 'IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        if (entries[0].isIntersecting) playHero();
      }, { threshold: 0.15 }).observe(heroSec);
    }

    // Cada foto del hero trae su propio label/título/enlace en data-* (ver
    // front-page.php); el ciclo de slides llama a esto al cambiar de foto.
    window.mhbabySetHeroSlideText = function (slideEl) {
      if (!slideEl) return;
      if (heroLabel) heroLabel.textContent = slideEl.dataset.label || '';
      if (heroTitle) {
        heroTitle.textContent = slideEl.dataset.title || '';
        splitHeroTitle();
      }
      if (heroBtn && slideEl.dataset.link) heroBtn.setAttribute('href', slideEl.dataset.link);
      if (heroBtn) {
        var btnText = (slideEl.dataset.btn || '').trim();
        var btnSpan = heroBtn.querySelector('span');
        if (btnSpan) btnSpan.textContent = btnText;
        heroBtn.hidden = btnText === '';
      }
      playHero();
    };
  })();

  /* ── Productos destacados / Looks tabs ──────────────────────────────────── */
  (function () {
    var tabs = document.querySelectorAll('.products-tab[data-tab]');
    if (!tabs.length) return;
    tabs.forEach(function (btn) {
      btn.addEventListener('click', function () {
        tabs.forEach(function (t) { t.classList.remove('products-tab--active'); });
        btn.classList.add('products-tab--active');
        var target = btn.dataset.tab;
        document.querySelectorAll('.home-products .product-grid').forEach(function (grid) {
          if (grid.id === 'tab-' + target) {
            grid.removeAttribute('hidden');
          } else {
            grid.setAttribute('hidden', '');
          }
        });
      });
    });
  })();

  /* ── FeaturesBar stagger (mirrors FeaturesBar.tsx) ───────────────────────── */
  (function () {
    var bar = document.querySelector('.features-bar');
    if (!bar || !('IntersectionObserver' in window)) return;
    var items = bar.querySelectorAll('.features-bar__item');
    var EASE_F = 'cubic-bezier(0.25,0.46,0.45,0.94)';
    var ftTimers = [];

    function hideFeatures() {
      ftTimers.forEach(clearTimeout); ftTimers = [];
      items.forEach(function (el) {
        el.style.opacity = '0';
        el.style.transform = 'translateY(10px)';
        el.style.transition = 'none';
      });
    }
    function showFeatures() {
      hideFeatures();
      items.forEach(function (el, i) {
        ftTimers.push(setTimeout(function () {
          el.style.transition = 'opacity .5s ' + EASE_F + ',transform .5s ' + EASE_F;
          el.style.opacity = '1';
          el.style.transform = 'none';
        }, i * 100));
      });
    }

    hideFeatures();
    new IntersectionObserver(function (entries) {
      if (entries[0].isIntersecting) showFeatures(); else hideFeatures();
    }, { threshold: 0.01 }).observe(bar);
  })();

  /* ── Single product: resuelve variation_id nosotros mismos a partir de
     data-product_variations — no dependemos de que el script de variaciones
     de WooCommerce se cargue/comporte como se espera, NI de que el <select>
     oculto acepte el valor que le asignamos (el navegador puede dejarlo en
     "" en silencio si el value no calza con ningún <option> por el motivo
     que sea). Guardamos lo elegido en un mapa propio por formulario. ────── */
  var mhbabyChosenAttrs = new WeakMap();
  function mhbabyGetChosen(form) {
    if (!mhbabyChosenAttrs.has(form)) mhbabyChosenAttrs.set(form, {});
    return mhbabyChosenAttrs.get(form);
  }
  // El data-attr de los botones/swatches viene sin el prefijo "attribute_"
  // (p. ej. "pa_talla"), pero tanto el <select> oculto (name="attribute_pa_talla")
  // como el JSON de variaciones usan el nombre completo — hay que normalizarlo
  // o nunca hace match.
  function mhbabyFullAttrName(raw) {
    if (!raw) return raw;
    return raw.indexOf('attribute_') === 0 ? raw : 'attribute_' + raw;
  }

  function mhbabyUpdateVariationId(form) {
    if (!form || !form.classList.contains('variations_form')) return;
    var raw = form.dataset.product_variations;
    if (!raw) return;
    var variations;
    try { variations = JSON.parse(raw); } catch (e) { return; }

    var chosen = mhbabyGetChosen(form);

    // Todos los atributos de variación posibles (aunque el usuario aún no
    // haya tocado ese selector), para poder exigir que estén todos elegidos.
    var allAttrNames = {};
    variations.forEach(function (v) {
      if (!v.attributes) return;
      for (var k in v.attributes) { if (v.attributes.hasOwnProperty(k)) allAttrNames[k] = true; }
    });

    var match = null;
    for (var i = 0; i < variations.length; i++) {
      var v = variations[i];
      var ok = true;
      for (var key in allAttrNames) {
        if (!allAttrNames.hasOwnProperty(key)) continue;
        var chosenVal = chosen[key] || '';
        if (chosenVal === '') { ok = false; break; } // hay que elegir todas las opciones
        var vVal = (v.attributes && v.attributes[key] !== undefined) ? v.attributes[key] : '';
        if (vVal !== '' && vVal !== chosenVal) { ok = false; break; }
      }
      if (ok) { match = v; break; }
    }

    var variationIdInput = form.querySelector('.variation_id');
    if (variationIdInput) variationIdInput.value = match ? match.variation_id : '';

    // Al cambiar de opción, el aviso de "elige todas las opciones" de un
    // intento anterior se queda visible si no se borra aquí también.
    var errorEl = form.querySelector('.add-to-cart-error');
    if (errorEl) errorEl.remove();
  }

  /* ── Single product: color swatches ─────────────────────────────────────── */
  var colorSwatches = document.querySelectorAll('.color-swatch');

  // Producto con una tarjeta por color: cada muestra trae (data-*) la foto,
  // el precio y las tallas con stock de su color. Al cambiar de color se
  // actualiza todo eso, el nombre del título y la URL, sin cambiar de producto.
  function mhbabyApplyColorData(swatch) {
    if (!swatch.dataset.url) return;
    var colorName = document.getElementById('productColorName');
    if (colorName) colorName.textContent = swatch.dataset.label || '';

    var img = document.getElementById('mainProductImg');
    if (img && swatch.dataset.img) {
      img.src = swatch.dataset.img;
      var wrap = img.closest('.single-product__img-wrap');
      if (wrap && wrap.hasAttribute('data-full')) wrap.setAttribute('data-full', swatch.dataset.imgFull || swatch.dataset.img);
    }

    var cur = document.querySelector('.single-product__price-cur');
    if (cur && swatch.dataset.priceHtml) cur.innerHTML = swatch.dataset.priceHtml;
    var orig = document.querySelector('.single-product__price-orig');
    if (orig) {
      orig.innerHTML = swatch.dataset.regHtml || '';
      orig.hidden = !swatch.dataset.regHtml;
    }

    var stock = {};
    try { stock = JSON.parse(swatch.dataset.sizes || '{}'); } catch (e) {}
    var form = swatch.closest('form');
    document.querySelectorAll('.size-btn').forEach(function (btn) {
      var ok = stock[btn.dataset.slug] === true;
      btn.disabled = !ok;
      btn.classList.toggle('size-btn--oos', !ok);
      if (ok) btn.removeAttribute('aria-disabled'); else btn.setAttribute('aria-disabled', 'true');
      // Talla elegida que no existe en este color: se deselecciona
      if (!ok && btn.classList.contains('active')) {
        btn.classList.remove('active');
        var attrName = mhbabyFullAttrName(btn.dataset.attr);
        if (form && attrName) mhbabyGetChosen(form)[attrName] = '';
      }
    });

    if (window.history && history.replaceState) history.replaceState(null, '', swatch.dataset.url);
  }

  function mhbabySelectColor(swatch) {
    colorSwatches.forEach(function (s) { s.classList.remove('active'); });
    swatch.classList.add('active');
    var labelEl = document.getElementById('selectedColorLabel');
    if (labelEl) labelEl.textContent = swatch.dataset.label || '';
    var form = swatch.closest('form');
    var attrName = mhbabyFullAttrName(swatch.dataset.attr);
    if (form && attrName) mhbabyGetChosen(form)[attrName] = swatch.dataset.slug || '';
    var sel = (form && attrName) ? form.querySelector('.variation-select[name="' + attrName + '"]') : null;
    if (sel) sel.value = swatch.dataset.slug || '';
    mhbabyApplyColorData(swatch);
    mhbabyUpdateVariationId(form);
  }

  colorSwatches.forEach(function (swatch) {
    swatch.addEventListener('click', function () { mhbabySelectColor(swatch); });
  });

  // El color que sale marcado al cargar cuenta como elegido (antes había que
  // pulsarlo aunque ya se viera seleccionado).
  var initialSwatch = document.querySelector('.color-swatch.active');
  if (initialSwatch) {
    var initForm = initialSwatch.closest('form');
    var initAttr = mhbabyFullAttrName(initialSwatch.dataset.attr);
    if (initForm && initAttr) mhbabyGetChosen(initForm)[initAttr] = initialSwatch.dataset.slug || '';
    var initSel = (initForm && initAttr) ? initForm.querySelector('.variation-select[name="' + initAttr + '"]') : null;
    if (initSel) initSel.value = initialSwatch.dataset.slug || '';
  }

  /* ── Single product: size buttons ───────────────────────────────────────── */
  var sizeBtns = document.querySelectorAll('.size-btn');
  sizeBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (btn.disabled) return;
      sizeBtns.forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
      var form = btn.closest('form');
      var attrName = mhbabyFullAttrName(btn.dataset.attr);
      if (form && attrName) mhbabyGetChosen(form)[attrName] = btn.dataset.slug || '';
      var sel = (form && attrName) ? form.querySelector('.variation-select[name="' + attrName + '"]') : null;
      if (sel) sel.value = btn.dataset.slug || '';
      mhbabyUpdateVariationId(btn.closest('form'));
    });
  });

  /* ── Single product: quantity ────────────────────────────────────────────── */
  var qtyInput = document.querySelector('.qty-input');
  var qtyMinus = document.querySelector('.qty-btn[data-action="minus"]');
  var qtyPlus  = document.querySelector('.qty-btn[data-action="plus"]');
  if (qtyInput) {
    if (qtyMinus) {
      qtyMinus.addEventListener('click', function () {
        var val = parseInt(qtyInput.value, 10) || 1;
        if (val > 1) qtyInput.value = val - 1;
      });
    }
    if (qtyPlus) {
      qtyPlus.addEventListener('click', function () {
        var val = parseInt(qtyInput.value, 10) || 1;
        qtyInput.value = val + 1;
      });
    }
    qtyInput.addEventListener('change', function () {
      var val = parseInt(qtyInput.value, 10);
      if (isNaN(val) || val < 1) qtyInput.value = 1;
    });
  }

  /* ── AJAX add-to-cart + mini-carrito flotante ─────────────────────────────── */
  (function () {
    var miniCart   = document.getElementById('miniCart');
    var overlay    = document.getElementById('miniCartOverlay');
    var cartBody   = document.getElementById('miniCartBody');
    var toggleBtn  = document.getElementById('miniCartToggle');
    var closeBtn   = document.getElementById('miniCartClose');
    var countBadge = document.getElementById('cartCount');
    if (!miniCart || !overlay || !cartBody) return;

    function openMiniCart() {
      miniCart.classList.add('mini-cart--open');
      miniCart.setAttribute('aria-hidden', 'false');
      overlay.removeAttribute('hidden');
      document.body.style.overflow = 'hidden';
    }
    function closeMiniCart() {
      miniCart.classList.remove('mini-cart--open');
      miniCart.setAttribute('aria-hidden', 'true');
      overlay.setAttribute('hidden', '');
      document.body.style.overflow = '';
    }
    if (toggleBtn) {
      toggleBtn.addEventListener('click', function (e) {
        if (e.metaKey || e.ctrlKey || e.shiftKey) return; // deja abrir en pestaña nueva si procede
        e.preventDefault();
        openMiniCart();
      });
    }
    if (closeBtn) closeBtn.addEventListener('click', closeMiniCart);
    overlay.addEventListener('click', closeMiniCart);
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && miniCart.classList.contains('mini-cart--open')) closeMiniCart();
    });

    function updateCartCount(count) {
      if (!countBadge) return;
      countBadge.textContent = count;
      if (count > 0) countBadge.removeAttribute('hidden');
      else countBadge.setAttribute('hidden', '');
    }
    function showFormError(form, message) {
      var errorEl = form.querySelector('.add-to-cart-error');
      if (!errorEl) {
        errorEl = document.createElement('p');
        errorEl.className = 'add-to-cart-error';
        var btn = form.querySelector('button[type="submit"]');
        if (btn) btn.insertAdjacentElement('beforebegin', errorEl);
        else form.appendChild(errorEl);
      }
      errorEl.textContent = message;
    }
    function clearFormError(form) {
      var errorEl = form.querySelector('.add-to-cart-error');
      if (errorEl) errorEl.remove();
    }

    // Unidades en el mini-carrito (− / +). Delegado: el contenido se repinta
    // entero tras cada cambio. Con 0 unidades la línea se quita.
    cartBody.addEventListener('click', function (e) {
      var btn = e.target.closest('.mini-cart__qty-btn');
      if (!btn || btn.disabled) return;
      e.preventDefault();
      if (typeof mhbaby === 'undefined' || !mhbaby.ajaxUrl) return;

      var wrap = btn.closest('.mini-cart__qty');
      if (!wrap || wrap.classList.contains('is-loading')) return;
      var current = parseInt(wrap.getAttribute('data-qty'), 10) || 0;
      var qty = Math.max(0, current + (parseInt(btn.getAttribute('data-delta'), 10) || 0));

      var buttons = wrap.querySelectorAll('button');
      var setBusy = function (busy) {
        wrap.classList.toggle('is-loading', busy);
        buttons.forEach(function (b) { b.disabled = busy; });
      };
      setBusy(true);

      var formData = new FormData();
      formData.set('action', 'mhbaby_update_cart_qty');
      formData.set('nonce', mhbaby.nonce);
      formData.set('key', wrap.getAttribute('data-key'));
      formData.set('qty', String(qty));

      fetch(mhbaby.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: formData })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          var data = (res && res.data) || {};
          if (typeof data.count !== 'undefined') updateCartCount(data.count);
          if (data.miniCart) cartBody.innerHTML = data.miniCart; else setBusy(false);
          if (data.message) {
            var note = document.createElement('p');
            note.className = 'mini-cart__notice';
            note.textContent = data.message;
            cartBody.insertBefore(note, cartBody.firstChild);
          }
          // En las páginas de carrito y pago los totales vienen de la página: se recarga.
          if (document.body.classList.contains('woocommerce-cart') || document.body.classList.contains('woocommerce-checkout')) {
            window.location.reload();
          }
        })
        .catch(function () { setBusy(false); });
    });

    // El formulario de tarjeta regalo (dentro de .gc-form-wrap) ya lo pinta y
    // gestiona el propio plugin YITH con su propio JS de añadir al carrito —
    // si además lo intercepta el nuestro, se manda dos veces (una completa,
    // otra a medias a 0€). Lo dejamos fuera a propósito.
    var addToCartForms = document.querySelectorAll('#productForm, .gc-form');
    addToCartForms.forEach(function (form) {
      form.addEventListener('submit', function (e) {
        if (typeof mhbaby === 'undefined' || !mhbaby.ajaxUrl) return; // sin datos AJAX, deja el envío normal

        var isVariable = form.classList.contains('variations_form');
        var variationIdInput = form.querySelector('.variation_id');

        if (isVariable && (!variationIdInput || !variationIdInput.value)) {
          e.preventDefault();
          showFormError(form, 'Elige todas las opciones antes de añadir el producto.');
          return;
        }

        e.preventDefault();
        clearFormError(form);

        var submitBtn = form.querySelector('button[type="submit"]');
        var formData  = new FormData(form);
        // FormData(form) NO incluye el name/value del botón submit que se
        // pulsó (p. ej. name="add-to-cart" del botón "AÑADIR" de la tarjeta
        // regalo) salvo que se pase explícitamente — si no, el producto
        // llega sin ID y el servidor responde "ya no está disponible".
        if (submitBtn && submitBtn.name && !formData.has(submitBtn.name)) {
          formData.set(submitBtn.name, submitBtn.value);
        }
        formData.set('action', 'mhbaby_add_to_cart');
        formData.set('nonce', mhbaby.nonce);

        if (submitBtn) { submitBtn.disabled = true; submitBtn.classList.add('is-loading'); }

        fetch(mhbaby.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: formData })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (submitBtn) { submitBtn.disabled = false; submitBtn.classList.remove('is-loading'); }
            if (res && res.success) {
              updateCartCount(res.data.count);
              cartBody.innerHTML = res.data.miniCart;
              openMiniCart();
            } else {
              showFormError(form, (res && res.data && res.data.message) || 'No se ha podido añadir el producto.');
            }
          })
          .catch(function () {
            if (submitBtn) { submitBtn.disabled = false; submitBtn.classList.remove('is-loading'); }
            showFormError(form, 'No se ha podido añadir el producto. Inténtalo de nuevo.');
          });
      });
    });

    // Tallas al hover de la tarjeta de producto: click en una talla disponible
    // añade esa variación directamente, sin pasar por la ficha de producto.
    // Delegado en document (no querySelectorAll+forEach) para que funcione
    // también en las tarjetas que trae el scroll infinito después de cargar.
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.product-card__size');
      if (!btn) return;

      e.preventDefault();
      e.stopPropagation(); // la tarjeta entera es un <a>, no navegar
      if (btn.disabled || btn.classList.contains('is-loading')) return;
      if (typeof mhbaby === 'undefined' || !mhbaby.ajaxUrl) return;

      var wrap = btn.closest('.product-card__sizes');
      var productId = wrap ? wrap.getAttribute('data-product-id') : '';
      var attrName  = btn.getAttribute('data-attribute-name');
      var attrValue = btn.getAttribute('data-attribute-value');
      var variationId = btn.getAttribute('data-variation-id');
      if (!productId || !variationId || !attrName) return;

      var formData = new FormData();
      formData.set('action', 'mhbaby_add_to_cart');
      formData.set('nonce', mhbaby.nonce);
      formData.set('product_id', productId);
      formData.set('variation_id', variationId);
      formData.set(attrName, attrValue);
      // Tarjeta de un color concreto: también hay que mandar el color
      var extra = btn.getAttribute('data-extra-attrs');
      if (extra) {
        try {
          var extraAttrs = JSON.parse(extra);
          Object.keys(extraAttrs).forEach(function (k) { formData.set(k, extraAttrs[k]); });
        } catch (err) {}
      }

      btn.classList.add('is-loading');

      fetch(mhbaby.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: formData })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          btn.classList.remove('is-loading');
          if (res && res.success) {
            updateCartCount(res.data.count);
            cartBody.innerHTML = res.data.miniCart;
            openMiniCart();
          }
        })
        .catch(function () {
          btn.classList.remove('is-loading');
        });
    });
  }());

  /* ── Infinite scroll: listado de tienda/categoría en tandas, sin paginación ── */
  (function () {
    var container  = document.getElementById('infiniteScroll');
    var loader     = document.getElementById('infiniteScrollLoader');
    var grid       = document.getElementById('productGrid');
    var form       = document.getElementById('filterPanel') || document.querySelector('.filter-panel');
    var countEl    = document.getElementById('filterCount');
    var clearWrap  = document.getElementById('filterClearWrap');
    var clearLink  = document.getElementById('filterClearLink');
    if (!container || !loader || !grid) return;
    if (typeof mhbaby === 'undefined' || !mhbaby.ajaxUrl) return;

    var loading = false;

    // Lee los filtros seleccionados AHORA MISMO en el panel (no los
    // data-attrs del contenedor, que solo reflejan lo que había al cargar la
    // página) — así un cambio de checkbox se aplica al instante, "filtros en
    // vivo" sin recargar ni cerrar el panel.
    function currentFilters() {
      if (!form) {
        return {
          sizes: (container.getAttribute('data-filter-size') || '').split(',').filter(Boolean),
          colors: (container.getAttribute('data-filter-color') || '').split(',').filter(Boolean),
          onSale: container.getAttribute('data-on-sale') === '1',
          newest: container.getAttribute('data-orderby') === 'date',
        };
      }
      var sizes = Array.from(form.querySelectorAll('input[name="filter_size[]"]:checked')).map(function (i) { return i.value; });
      var colors = Array.from(form.querySelectorAll('input[name="filter_color[]"]:checked')).map(function (i) { return i.value; });
      var onSaleInput = form.querySelector('input[name="on_sale"][type="checkbox"]');
      var newestInput = form.querySelector('input[name="orderby"][type="checkbox"]');
      return {
        sizes: sizes, colors: colors,
        onSale: !!(onSaleInput && onSaleInput.checked),
        newest: !!(newestInput && newestInput.checked),
      };
    }

    function buildFormData(page, filters) {
      var formData = new FormData();
      formData.set('action', 'mhbaby_load_more_products');
      formData.set('nonce', mhbaby.nonce);
      formData.set('mhbaby_page', page);
      formData.set('cat_slug', container.getAttribute('data-cat-slug') || '');
      formData.set('orderby', filters.newest ? 'date' : '');
      formData.set('on_sale', filters.onSale ? '1' : '0');
      formData.set('search', container.getAttribute('data-search') || '');
      filters.sizes.forEach(function (slug) { formData.append('filter_size[]', slug); });
      filters.colors.forEach(function (slug) { formData.append('filter_color[]', slug); });
      return formData;
    }

    // Actualiza el contador de "Filtros" y el enlace "Limpiar filtros" —
    // el PHP solo los pinta con el estado que había al cargar la página,
    // así que en filtrado en vivo hay que reflejarlos a mano.
    function updateFilterUi(filters) {
      var count = filters.sizes.length + filters.colors.length + (filters.onSale ? 1 : 0) + (filters.newest ? 1 : 0);
      if (countEl) {
        countEl.textContent = count;
        countEl.hidden = count === 0;
      }
      if (clearWrap) clearWrap.hidden = count === 0;
      if (clearLink) {
        var url = new URL(clearLink.href, window.location.href);
        // En la página de resultados de búsqueda se conserva la búsqueda.
        var keep = new URLSearchParams();
        ['s', 'post_type'].forEach(function (k) {
          if (url.searchParams.has(k)) keep.set(k, url.searchParams.get(k));
        });
        url.search = keep.toString();
        clearLink.href = url.toString();
      }
    }

    // Refleja los filtros en la URL (sin recargar) para que se puedan
    // compartir/recargar la página con el mismo resultado.
    function syncUrl(filters) {
      var url = new URL(window.location.href);
      url.searchParams.delete('filter_size[]');
      url.searchParams.delete('filter_color[]');
      filters.sizes.forEach(function (slug) { url.searchParams.append('filter_size[]', slug); });
      filters.colors.forEach(function (slug) { url.searchParams.append('filter_color[]', slug); });
      if (filters.onSale) url.searchParams.set('on_sale', '1');
      else url.searchParams.delete('on_sale');
      if (filters.newest) url.searchParams.set('orderby', 'date');
      else url.searchParams.delete('orderby');
      window.history.replaceState(null, '', url);
    }

    function loadMore() {
      if (loading) return;
      var hasMore = container.getAttribute('data-has-more') === '1';
      if (!hasMore) return;

      loading = true;
      loader.classList.add('is-active');

      var nextPage = parseInt(container.getAttribute('data-page'), 10) + 1;
      var formData = buildFormData(nextPage, currentFilters());

      fetch(mhbaby.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: formData })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          loading = false;
          loader.classList.remove('is-active');
          if (!res || !res.success) return;
          grid.insertAdjacentHTML('beforeend', res.data.html);
          container.setAttribute('data-page', nextPage);
          container.setAttribute('data-has-more', res.data.hasMore ? '1' : '0');
        })
        .catch(function () {
          loading = false;
          loader.classList.remove('is-active');
        });
    }

    // Re-consulta desde la página 1 con los filtros actuales y reemplaza
    // todo el grid — se dispara al cambiar cualquier checkbox del panel,
    // sin cerrar el panel ni recargar la página.
    function applyFiltersLive() {
      loading = true;
      grid.classList.add('is-filtering');

      var filters = currentFilters();
      var formData = buildFormData(1, filters);

      fetch(mhbaby.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: formData })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          loading = false;
          grid.classList.remove('is-filtering');
          if (!res || !res.success) return;
          grid.innerHTML = res.data.html;
          container.setAttribute('data-page', '1');
          container.setAttribute('data-has-more', res.data.hasMore ? '1' : '0');
          container.setAttribute('data-filter-size', filters.sizes.join(','));
          container.setAttribute('data-filter-color', filters.colors.join(','));
          container.setAttribute('data-on-sale', filters.onSale ? '1' : '0');
          container.setAttribute('data-orderby', filters.newest ? 'date' : '');
          updateFilterUi(filters);
          syncUrl(filters);
        })
        .catch(function () {
          loading = false;
          grid.classList.remove('is-filtering');
        });
    }

    if (form) {
      form.addEventListener('change', function (e) {
        if (e.target.matches('.checkbox__input, .toggle__input')) {
          applyFiltersLive();
        }
      });
    }

    var io = new IntersectionObserver(function (entries) {
      if (entries[0].isIntersecting) loadMore();
    }, { rootMargin: '600px 0px' });
    io.observe(loader);
  }());

  /* ── Single product: accordions (dropdown suave, alto animado) ───────────── */
  document.querySelectorAll('.accordion__toggle').forEach(function (toggle) {
    var body = document.getElementById(toggle.getAttribute('aria-controls'));
    if (!body) return;
    body.removeAttribute('hidden');

    toggle.addEventListener('click', function () {
      var expanded = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!expanded));

      if (expanded) {
        body.style.maxHeight = body.scrollHeight + 'px';
        body.classList.remove('is-open');
        requestAnimationFrame(function () { body.style.maxHeight = '0px'; });
      } else {
        body.classList.add('is-open');
        body.style.maxHeight = body.scrollHeight + 'px';
      }
    });

    body.addEventListener('transitionend', function (e) {
      if (e.propertyName === 'max-height' && toggle.getAttribute('aria-expanded') === 'true') {
        body.style.maxHeight = 'none';
      }
    });
  });

  /* ── Ripple buttons ─────────────────────────────────────────────────────────── */
  document.querySelectorAll('.ripple-btn').forEach(function (btn) {
    var rippleColor = btn.dataset.rippleColor || '#000';
    var rippleText  = btn.dataset.rippleText  || '#fff';
    var circle = null;

    btn.addEventListener('mouseenter', function (e) {
      var r    = btn.getBoundingClientRect();
      var x    = e.clientX - r.left;
      var y    = e.clientY - r.top;
      var size = 2 * Math.hypot(Math.max(x, r.width - x), Math.max(y, r.height - y));

      if (!circle) {
        circle = document.createElement('span');
        circle.style.cssText = 'position:absolute;border-radius:50%;pointer-events:none;' +
          'transform:translate(-50%,-50%);' +
          'transition:width .5s cubic-bezier(0.25,0.46,0.45,0.94),' +
          'height .5s cubic-bezier(0.25,0.46,0.45,0.94);' +
          'background:' + rippleColor + ';z-index:0';
        btn.appendChild(circle);
      }
      circle.style.left = x + 'px';
      circle.style.top  = y + 'px';
      circle.style.width = circle.style.height = '0';
      void circle.offsetWidth; // reflow
      circle.style.width = circle.style.height = size + 'px';
      btn.style.color = rippleText;
    });

    btn.addEventListener('mouseleave', function () {
      if (circle) { circle.style.width = circle.style.height = '0'; }
      btn.style.color = '';
    });
  });

  /* ── Single product: image gallery lightbox ─────────────────────────────────── */
  (function () {
    var modal  = document.getElementById('galleryModal');
    var mImg   = document.getElementById('galleryModalImg');
    var mCount = document.getElementById('galleryModalCounter');
    var mClose = document.getElementById('galleryModalClose');
    var mPrev  = document.getElementById('galleryModalPrev');
    var mNext  = document.getElementById('galleryModalNext');
    if (!modal) return;

    var wraps = Array.from(document.querySelectorAll('.single-product__images .single-product__img-wrap'));
    if (!wraps.length) return;

    var imgs = wraps.map(function (w) {
      var img = w.querySelector('img:not(.badge-tag)');
      return { src: w.dataset.full || (img ? img.src : ''), alt: img ? (img.alt || '') : '' };
    }).filter(function (o) { return !!o.src; });

    var current = 0;

    function show(idx) {
      current = (idx + imgs.length) % imgs.length;
      mImg.src = imgs[current].src;
      mImg.alt = imgs[current].alt;
      if (mCount) mCount.textContent = imgs.length > 1 ? (current + 1) + ' / ' + imgs.length : '';
      if (mPrev) mPrev.style.display = imgs.length > 1 ? '' : 'none';
      if (mNext) mNext.style.display = imgs.length > 1 ? '' : 'none';
      modal.removeAttribute('hidden');
      document.body.style.overflow = 'hidden';
    }

    function close() {
      modal.setAttribute('hidden', '');
      mImg.src = '';
      document.body.style.overflow = '';
    }

    wraps.forEach(function (w, i) {
      if (!imgs[i] || !imgs[i].src) return;
      w.addEventListener('click', function () { show(i); });
    });

    if (mClose) mClose.addEventListener('click', close);
    if (mPrev)  mPrev.addEventListener('click',  function (e) { e.stopPropagation(); show(current - 1); });
    if (mNext)  mNext.addEventListener('click',  function (e) { e.stopPropagation(); show(current + 1); });

    modal.addEventListener('click', function (e) { if (e.target === modal) close(); });

    document.addEventListener('keydown', function (e) {
      if (modal.hasAttribute('hidden')) return;
      if (e.key === 'Escape')      close();
      if (e.key === 'ArrowLeft')  { e.preventDefault(); show(current - 1); }
      if (e.key === 'ArrowRight') { e.preventDefault(); show(current + 1); }
    });
  })();

  /* ── "Te avisamos": popup con email en vez de mailto ────────────────────── */
  (function () {
    var modal    = document.getElementById('notifyModal');
    var triggers = document.querySelectorAll('.notify-trigger');
    if (!modal || !triggers.length) return;

    var backdrop   = document.getElementById('notifyModalBackdrop');
    var closeBtn   = document.getElementById('notifyModalClose');
    var form       = document.getElementById('notifyForm');
    var productIdI = document.getElementById('notifyProductId');
    var emailInput = document.getElementById('notifyEmail');
    var descEl     = document.getElementById('notifyModalDesc');
    var successEl  = modal.querySelector('.notify-modal__success');
    var errorEl    = modal.querySelector('.notify-modal__error');
    var submitBtn  = form.querySelector('.notify-modal__submit');

    function openModal(productId, productName) {
      productIdI.value = productId;
      descEl.textContent = productName
        ? 'Déjanos tu email y te avisaremos en cuanto "' + productName + '" esté disponible.'
        : 'Déjanos tu email y te avisaremos en cuanto esté disponible.';
      form.hidden = false;
      successEl.hidden = true;
      errorEl.hidden = true;
      emailInput.value = '';
      modal.removeAttribute('hidden');
      document.body.style.overflow = 'hidden';
      setTimeout(function () { emailInput.focus(); }, 50);
    }
    function closeModal() {
      modal.setAttribute('hidden', '');
      document.body.style.overflow = '';
    }

    triggers.forEach(function (btn) {
      btn.addEventListener('click', function () {
        openModal(btn.dataset.productId, btn.dataset.productName || '');
      });
    });
    if (backdrop) backdrop.addEventListener('click', closeModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !modal.hasAttribute('hidden')) closeModal();
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (typeof mhbaby === 'undefined' || !mhbaby.ajaxUrl) return;

      submitBtn.disabled = true;
      errorEl.hidden = true;

      var body = new URLSearchParams();
      body.set('action', 'mhbaby_notify_signup');
      body.set('nonce', mhbaby.nonce);
      body.set('product_id', productIdI.value);
      body.set('email', emailInput.value);

      fetch(mhbaby.ajaxUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
      })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          submitBtn.disabled = false;
          if (res && res.success) {
            form.hidden = true;
            successEl.hidden = false;
          } else {
            errorEl.textContent = (res && res.data && res.data.message) || 'No se pudo registrar tu email. Inténtalo de nuevo.';
            errorEl.hidden = false;
          }
        })
        .catch(function () {
          submitBtn.disabled = false;
          errorEl.textContent = 'No se pudo registrar tu email. Inténtalo de nuevo.';
          errorEl.hidden = false;
        });
    });
  })();

  /* ── Búsqueda flotante: abre/cierra el panel y busca según se escribe ────── */
  (function () {
    var toggleBtn = document.getElementById('searchToggle');
    var overlay   = document.getElementById('searchOverlay');
    if (!toggleBtn || !overlay) return;

    var backdrop  = document.getElementById('searchOverlayBackdrop');
    var closeBtn  = document.getElementById('searchPanelClose');
    var input     = document.getElementById('searchPanelInput');
    var results   = document.getElementById('searchPanelResults');
    var debounceTimer = null;
    var currentRequest = 0;

    function openPanel() {
      overlay.removeAttribute('hidden');
      document.body.style.overflow = 'hidden';
      setTimeout(function () { input.focus(); }, 50);
    }
    function closePanel() {
      overlay.setAttribute('hidden', '');
      document.body.style.overflow = '';
    }

    toggleBtn.addEventListener('click', openPanel);
    if (backdrop) backdrop.addEventListener('click', closePanel);
    if (closeBtn) closeBtn.addEventListener('click', closePanel);
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !overlay.hasAttribute('hidden')) closePanel();
    });

    input.addEventListener('input', function () {
      var term = input.value.trim();
      clearTimeout(debounceTimer);

      if (term === '') {
        results.innerHTML = '';
        return;
      }
      if (typeof mhbaby === 'undefined' || !mhbaby.ajaxUrl) return;

      debounceTimer = setTimeout(function () {
        var requestId = ++currentRequest;
        var body = new URLSearchParams();
        body.set('action', 'mhbaby_search_products');
        body.set('nonce', mhbaby.nonce);
        body.set('term', term);

        fetch(mhbaby.ajaxUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: body.toString()
        })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (requestId !== currentRequest) return; // respuesta antigua, se ignora
            results.innerHTML = (res && res.success && res.data.html) || '';
          })
          .catch(function () {
            if (requestId !== currentRequest) return;
            results.innerHTML = '<p class="search-panel__empty">No se pudo buscar. Inténtalo de nuevo.</p>';
          });
      }, 300);
    });
  })();

  /* ── WooCommerce variation form: sync hidden selects and trigger found_variation ── */
  var variationForm = document.querySelector('form.variations_form');
  if (variationForm && typeof jQuery !== 'undefined') {
    /* WC's variation JS needs jQuery events */
    jQuery(variationForm).trigger('wc_variation_form');
    /* When a variation is found, WC fires 'found_variation' — update UI if needed */
    jQuery(variationForm).on('found_variation', function (event, variation) {
      var priceEl = document.querySelector('.single-product__price-cur');
      if (priceEl && variation.price_html) {
        /* replace inner HTML with WC's formatted price */
        var tmp = document.createElement('div');
        tmp.innerHTML = variation.price_html;
        var amount = tmp.querySelector('.woocommerce-Price-amount');
        if (amount) priceEl.innerHTML = amount.outerHTML;
      }
    });
  }

  /* ── Look: recalcular total y validar el botón añadir ───────────────────── */
  (function () {
    var form = document.getElementById('lookForm');
    if (!form) return;

    var totalEl = document.getElementById('lookTotal');
    var addBtn  = document.getElementById('lookAddBtn');
    var items   = Array.prototype.slice.call(form.querySelectorAll('.look-item'));

    function formatPrice(n) {
      return n.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';
    }

    function itemPrice(item) {
      var select = item.querySelector('.look-item__size-select');
      if (select && select.value) {
        var opt = select.options[select.selectedIndex];
        return parseFloat(opt.dataset.price || '0');
      }
      return parseFloat(item.dataset.basePrice || '0');
    }

    function update() {
      var allChecked   = true;
      var missingSize  = false;
      var sum = 0;

      items.forEach(function (item) {
        var checkbox = item.querySelector('.checkbox__input');
        var select   = item.querySelector('.look-item__size-select');
        var checked  = checkbox.checked;
        item.classList.toggle('is-excluded', !checked);
        if (!checked) { allChecked = false; return; }
        sum += itemPrice(item);
        if (select && !select.value) missingSize = true;
      });

      var lookPrice = parseFloat(totalEl.dataset.lookPrice || '0');
      var mode      = totalEl.dataset.priceMode;
      var shown     = (allChecked && mode === 'custom') ? lookPrice : sum;
      totalEl.textContent = formatPrice(shown);

      if (addBtn) {
        addBtn.disabled = missingSize;
        addBtn.classList.toggle('is-disabled', missingSize);
      }
    }

    items.forEach(function (item) {
      var checkbox = item.querySelector('.look-item__checkbox');
      var select   = item.querySelector('.look-item__size-select');
      if (checkbox) checkbox.addEventListener('change', update);
      if (select)   select.addEventListener('change', update);
    });

    update();
  })();

  /* ── Guía de tallas: popup en la ficha de producto ──────────────────────── */
  (function () {
    var modal = document.getElementById('sizeGuideModal');
    if (!modal) return;
    function close() {
      modal.setAttribute('hidden', '');
      document.body.style.overflow = '';
    }
    // El enlace abre el PDF en otra pestaña (móvil, o sin JS). En ordenador
    // se abre dentro del popup; el iframe se carga solo al abrirlo.
    var frame = modal.querySelector('.size-guide-modal__pdf');
    var wide = window.matchMedia('(min-width: 768px) and (hover: hover)');
    document.querySelectorAll('.size-guide-trigger').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        if (!wide.matches) return;
        e.preventDefault();
        if (frame && !frame.getAttribute('src')) frame.setAttribute('src', frame.dataset.src);
        modal.removeAttribute('hidden');
        document.body.style.overflow = 'hidden';
      });
    });
    modal.querySelectorAll('[data-size-guide-close]').forEach(function (el) {
      el.addEventListener('click', close);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !modal.hasAttribute('hidden')) close();
    });
  })();

  /* ── Checkout: apartado "¿Es para regalo?" ──────────────────────────────── */
  (function () {
    var box = document.getElementById('checkoutGift');
    if (!box) return;
    var wrap     = document.getElementById('mhbabyGiftWrap');
    var hasNote  = document.getElementById('mhbabyGiftHasNote');
    var noteWrap = document.getElementById('mhbabyGiftNoteWrap');
    var note     = document.getElementById('mhbabyGiftNote');
    var counter  = document.getElementById('mhbabyGiftCounter');
    var max      = parseInt(note.getAttribute('data-max-words'), 10) || 30;

    function words(text) {
      return text.trim() ? text.trim().split(/\s+/) : [];
    }
    function updateCounter() {
      var w = words(note.value);
      // Al pegar o escribir de más, se corta en la última palabra permitida.
      if (w.length > max) {
        note.value = note.value.trim().split(/\s+/).slice(0, max).join(' ');
        w = words(note.value);
      }
      counter.querySelector('span').textContent = w.length;
      counter.classList.toggle('is-full', w.length >= max);
    }

    hasNote.addEventListener('change', function () {
      noteWrap.hidden = !hasNote.checked;
      if (hasNote.checked) note.focus();
    });
    note.addEventListener('input', updateCounter);

    // Si el envoltorio tiene precio, WooCommerce tiene que recalcular el total.
    wrap.addEventListener('change', function () {
      if (window.jQuery) window.jQuery(document.body).trigger('update_checkout');
    });
  })();

})();
