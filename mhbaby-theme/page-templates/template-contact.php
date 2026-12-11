<?php
/**
 * Template Name: Contacto — M&H Baby
 * Template Post Type: page
 */

defined('ABSPATH') || exit;

// ── Form submission ────────────────────────────────────────────────────────────
$contact_sent  = false;
$contact_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mhbaby_contact_nonce'])) {
    if (!wp_verify_nonce($_POST['mhbaby_contact_nonce'], 'mhbaby_contact_form')) {
        $contact_error = 'Error de seguridad. Por favor recarga la página.';
    } else {
        $name    = sanitize_text_field(wp_unslash($_POST['contact_name']    ?? ''));
        $phone   = sanitize_text_field(wp_unslash($_POST['contact_phone']   ?? ''));
        $email   = sanitize_email(wp_unslash($_POST['contact_email']        ?? ''));
        $message = sanitize_textarea_field(wp_unslash($_POST['contact_message'] ?? ''));

        if (!$name || !$email || !is_email($email) || !$message) {
            $contact_error = 'Por favor rellena todos los campos obligatorios con un email válido.';
        } else {
            $to      = get_option('admin_email');
            $subject = 'Nuevo mensaje de contacto — ' . esc_html($name);
            $body    = "Nombre: {$name}\nTeléfono: {$phone}\nEmail: {$email}\n\nMensaje:\n{$message}";
            $headers = ['Content-Type: text/plain; charset=UTF-8', "Reply-To: {$name} <{$email}>"];

            $contact_sent = wp_mail($to, $subject, $body, $headers);
            if (!$contact_sent) {
                $contact_error = 'No se pudo enviar el mensaje. Por favor inténtalo de nuevo.';
            }
        }
    }
}

// ── Store data ─────────────────────────────────────────────────────────────────
// coords: [lat, lon] — el JS convierte a posición sobre el mapa con Web Mercator
$stores = [
    [
        'id'      => 'guipuzcoa',
        'region'  => 'GUIPÚZCOA',
        'name'    => 'm&h Baby · San Sebastián',
        'address' => 'San Marcial 12, San Sebastián',
        'phone'   => '682 674 939',
        'hours'   => [
            'De lunes a sábado' => '10:00 – 14:00 / 17:00 – 20:00',
        ],
        'coords'  => [43.3167, -1.9833],
    ],
    [
        'id'      => 'vizcaya',
        'region'  => 'VIZCAYA',
        'name'    => 'm&h Baby · Bilbao',
        'address' => 'Rodríguez Arias 24, Bilbao',
        'phone'   => '638 869 254',
        'hours'   => [
            'De lunes a sábado' => '10:00 – 14:00 / 17:00 – 20:00',
        ],
        'coords'  => [43.2630, -2.9350],
    ],
    [
        'id'      => 'valladolid',
        'region'  => 'VALLADOLID',
        'name'    => 'm&h Baby · Valladolid',
        'address' => 'C/ Montero Calvo S/N, Valladolid 47001',
        'phone'   => '620 330 621',
        'hours'   => [
            'De lunes a sábado' => '10:00 – 14:00 / 17:00 – 20:00',
        ],
        'coords'  => [41.6533, -4.7234],
    ],
    [
        'id'      => 'zaragoza',
        'region'  => 'ZARAGOZA',
        'name'    => 'm&h Baby · Zaragoza',
        'address' => 'Pedro María Ric 8, Zaragoza 50008',
        'phone'   => '681 175 495',
        'hours'   => [
            'Lunes a sábado'         => '10:00 – 14:00 / 17:00 – 20:00',
            'Sábado cerrado (agosto)' => '',
        ],
        'coords'  => [41.6561, -0.8773],
    ],
    [
        'id'      => 'madrid-1',
        'region'  => 'MADRID',
        'name'    => 'm&h Baby · Madrid Castelló 39',
        'address' => 'C/ Castelló 39, Madrid 28001',
        'phone'   => '686 300 886',
        'hours'   => [
            'Lunes'            => '10:00 – 14:00 / 17:00 – 20:00',
            'Martes a viernes' => '10:00 – 14:30 / 17:00 – 20:00',
            'Sábado'           => '10:00 – 15:00 / 17:00 – 21:00',
        ],
        'coords'  => [40.4200, -3.6860],
        'group'   => 'madrid',
    ],
    [
        'id'      => 'madrid-2',
        'region'  => 'MADRID',
        'name'    => 'm&h Baby · Madrid Castelló 104',
        'address' => 'C/ Castelló 104, Madrid 28006',
        'phone'   => '616 806 757',
        'hours'   => [
            'Agosto — lunes a sábado' => '10:00 – 14:00 / 17:00 – 20:00',
        ],
        'coords'  => [40.4350, -3.6750],
        'group'   => 'madrid',
    ],
    [
        'id'      => 'valencia',
        'region'  => 'VALENCIA',
        'name'    => 'm&h Baby · Valencia',
        'address' => 'C/ Jorge Juan 31, Valencia 46004',
        'phone'   => '606 570 678',
        'hours'   => [
            'De lunes a sábado' => '10:00 – 14:00 / 17:00 – 20:00',
        ],
        'coords'  => [39.4699, -0.3763],
    ],
    [
        'id'      => 'sevilla',
        'region'  => 'SEVILLA',
        'name'    => 'm&h Baby · Sevilla',
        'address' => 'C/ Virgen de la Fuensanta 6, Sevilla 41011',
        'phone'   => '626 160 405',
        'hours'   => [
            'De lunes a viernes' => '10:00 – 14:00 / 17:00 – 20:00',
            'Sábado'             => '10:00 – 14:00',
        ],
        'coords'  => [37.3891, -5.9845],
    ],
];

$dog_pin_url  = get_template_directory_uri() . '/assets/images/etiqueta-perro.png';
$map_url      = get_template_directory_uri() . '/assets/images/mapa_mejorado.png';
$icon_marc    = get_template_directory_uri() . '/assets/images/icon-marc.svg';
$icon_phone   = get_template_directory_uri() . '/assets/images/icon-phone.svg';
$icon_reloj   = get_template_directory_uri() . '/assets/images/icon-reloj.svg';

get_header();
?>

<!-- ── Hero ─────────────────────────────────────────────────────────────────── -->
<div class="contact-hero">
    <p class="contact-hero__label animate-in" data-delay="0">Nuestras tiendas</p>
    <h1 class="contact-hero__title animate-in" data-delay="80">Contacto</h1>
    <p class="contact-hero__sub animate-in" data-delay="160">Encuéntranos en tu ciudad y ven a vernos<br>cuando quieras.</p>
</div>

<!-- ── Mapa + Tiendas ───────────────────────────────────────────────────────── -->
<div class="contact-map-section" id="donde-estamos">
<div class="contact-map">

    <!-- Mapa estático con pines -->
    <img src="<?= esc_url($map_url); ?>" alt="Mapa de tiendas m&h Baby" class="contact-map__img">

    <?php foreach ($stores as $store): ?>
        <button class="map-pin"
                data-store="<?= esc_attr($store['id']); ?>"
                data-lat="<?= $store['coords'][0]; ?>"
                data-lng="<?= $store['coords'][1]; ?>"
                <?php if (!empty($store['group'])): ?>data-group="<?= esc_attr($store['group']); ?>"<?php endif; ?>
                aria-label="<?= esc_attr($store['name']); ?>">
            <div class="map-pin__circle">
                <img src="<?= esc_url($dog_pin_url); ?>" alt="" aria-hidden="true">
            </div>
        </button>
    <?php endforeach; ?>

    <!-- Panel de tiendas (dentro del mapa) -->
    <div class="contact-map__panel">
        <p class="contact-map__panel-title">Tiendas m&amp;h baby</p>

        <div class="panel-scroll-wrap">
            <div class="panel-scroll" id="panelScroll">
                <?php foreach ($stores as $store): ?>
                    <div class="store-card" id="store-<?= esc_attr($store['id']); ?>">
                        <div class="store-card__thumb"><div class="store-card__img"></div></div>
                        <div class="store-card__info">
                            <p class="store-card__name"><?= esc_html($store['name']); ?></p>
                            <p class="store-card__row">
                                <img src="<?= esc_url($icon_marc); ?>" alt="" aria-hidden="true" width="14" height="15">
                                <?= esc_html($store['address']); ?>
                            </p>
                            <p class="store-card__row">
                                <img src="<?= esc_url($icon_phone); ?>" alt="" aria-hidden="true" width="13" height="13">
                                <?= esc_html($store['phone']); ?>
                            </p>
                            <div class="store-card__hours">
                                <img src="<?= esc_url($icon_reloj); ?>" alt="" aria-hidden="true" width="14" height="14" style="flex-shrink:0;margin-top:2px">
                                <div>
                                    <?php foreach ($store['hours'] as $days => $time): ?>
                                        <p class="store-card__hours-row">
                                            <span class="store-card__hours-days"><?= esc_html($days); ?></span>
                                            <?php if ($time): ?>
                                                <span class="store-card__hours-time"><?= esc_html($time); ?></span>
                                            <?php endif; ?>
                                        </p>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="panel-scroll-track-wrap">
                <div class="panel-scroll-track" id="panelScrollTrack">
                    <div class="panel-scroll-thumb" id="panelScrollThumb"></div>
                </div>
            </div>
        </div>
    </div>

</div>
</div>

<!-- ── Formulario de contacto ────────────────────────────────────────────────── -->
<section class="contact-form-section" id="formulario">
    <div class="contact-form-layout">

        <!-- Columna izquierda -->
        <div class="contact-form__left animate-in" data-delay="0">
            <h2 class="contact-form__title">Formulario<br>de contacto</h2>
            <p class="contact-form__desc">
                Nuestro objetivo es que el cliente quede 100% satisfecho y por ello te ofrecemos una experiencia de compra personalizada, de confianza y agradable.
            </p>
            <p class="contact-form__desc">
                Si tienes alguna duda que no queda resuelta en la página web, por favor contacta con nosotros por teléfono o correo electrónico. Valoramos tus preferencias y todos los comentarios son bienvenidos para ayudarnos a mejorar nuestro servicio.
            </p>
            <a href="mailto:shop@myhbaby.com" class="contact-form__email">
                <img src="<?= esc_url(get_template_directory_uri()); ?>/assets/images/mail_contacto.svg" width="16" height="13" alt="" aria-hidden="true">
                shop@myhbaby.com
            </a>

        </div>

        <!-- Columna central — Decoración -->
        <div class="contact-form__deco" aria-hidden="true">
            <img class="contact-form__deco-arches" src="<?= esc_url(get_template_directory_uri()); ?>/assets/images/Vector_nube.svg" alt="">
            <img class="contact-form__deco-dots"  src="<?= esc_url(get_template_directory_uri()); ?>/assets/images/Vector_puntos.svg" alt="">
            <img class="contact-form__deco-star"  src="<?= esc_url(get_template_directory_uri()); ?>/assets/images/Vector_estrella.svg" alt="">
        </div>

        <!-- Columna derecha — Formulario -->
        <div class="contact-form__right animate-in" data-delay="160">
            <?php if ($contact_sent): ?>
                <div class="contact-form__success">
                    <p>¡Mensaje enviado! Nos pondremos en contacto contigo pronto.</p>
                </div>
            <?php else: ?>
                <?php if ($contact_error): ?>
                    <p class="contact-form__msg-error"><?= esc_html($contact_error); ?></p>
                <?php endif; ?>
                <form class="contact-form" method="post" action="<?= esc_url(get_permalink()); ?>#formulario">
                    <?php wp_nonce_field('mhbaby_contact_form', 'mhbaby_contact_nonce'); ?>
                    <div class="contact-form__row-2">
                        <div class="contact-form__field">
                            <label for="contact_name">Nombre *</label>
                            <input type="text" id="contact_name" name="contact_name"
                                   value="<?= esc_attr($_POST['contact_name'] ?? ''); ?>" required>
                        </div>
                        <div class="contact-form__field">
                            <label for="contact_phone">Teléfono</label>
                            <input type="tel" id="contact_phone" name="contact_phone"
                                   value="<?= esc_attr($_POST['contact_phone'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="contact-form__field">
                        <label for="contact_email">Email *</label>
                        <input type="email" id="contact_email" name="contact_email"
                               value="<?= esc_attr($_POST['contact_email'] ?? ''); ?>" required>
                    </div>
                    <div class="contact-form__field">
                        <label for="contact_message">Mensaje *</label>
                        <textarea id="contact_message" name="contact_message" rows="6" required><?= esc_textarea($_POST['contact_message'] ?? ''); ?></textarea>
                    </div>
                    <div class="contact-form__submit-wrap">
                        <button type="submit" class="contact-form__submit">ENVIAR</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>

    </div>
</section>

<script>
(function () {
    // ── Proyección Web Mercator ──────────────────────────────────────────────
    // Convierte lon/lat a coordenadas normalizadas [0,1]
    function mx(lon) { return (lon + 180) / 360; }
    function my(lat) {
        var r = lat * Math.PI / 180;
        return (1 - Math.log(Math.tan(r) + 1 / Math.cos(r)) / Math.PI) / 2;
    }

    // Calibrado con 7 ciudades medidas directamente en el mapa (regresión mínimos cuadrados)
    var R1 = { lon: -3.6860, lat: 40.4200, px: 923, py: 345 };  // Madrid (medido)
    var scaleX = 11542;
    var scaleY = 11704;
    var mx1 = mx(R1.lon), my1 = my(R1.lat);
    var W = 1822, H = 805;

    function pinPos(lon, lat) {
        return {
            left: (R1.px + (mx(lon) - mx1) * scaleX) / W * 100,
            top:  (R1.py + (my(lat) - my1) * scaleY) / H * 100,
        };
    }

    // Posicionar todos los pines y guardar posición base
    document.querySelectorAll('.map-pin[data-lat]').forEach(function (pin) {
        var p = pinPos(parseFloat(pin.dataset.lng), parseFloat(pin.dataset.lat));
        pin.style.left = p.left + '%';
        pin.style.top  = p.top  + '%';
        pin.dataset.baseLeft = p.left;
        pin.dataset.baseTop  = p.top;
    });

    // Pines agrupados: hover abre el abanico
    var SPREAD = [
        { dx: -2.2, dy: -4.0 },
        { dx:  2.2, dy:  4.0 },
    ];
    var CLOSE_DIST = 52; // px — distancia al centro de cualquier pin para cerrar

    var groupMeta = {};
    document.querySelectorAll('.map-pin[data-group]').forEach(function (pin) {
        var g = pin.dataset.group;
        if (!groupMeta[g]) groupMeta[g] = { pins: [], open: false, moveListener: null };
        groupMeta[g].pins.push(pin);
    });

    Object.keys(groupMeta).forEach(function (g) {
        var meta = groupMeta[g];

        function spreadOpen(programmatic) {
            if (meta.open) return;
            meta.open = true;
            meta.pins.forEach(function (pin, i) {
                var s = SPREAD[i] || { dx: 0, dy: 0 };
                pin.style.left = (parseFloat(pin.dataset.baseLeft) + s.dx) + '%';
                pin.style.top  = (parseFloat(pin.dataset.baseTop)  + s.dy) + '%';
                pin.classList.add('map-pin--grouped');
            });
            if (!programmatic) {
                // Cierre automático por distancia (evita el parpadeo del gap entre pines)
                meta.moveListener = function (e) {
                    var anyNear = meta.pins.some(function (pin) {
                        var r = pin.getBoundingClientRect();
                        return Math.hypot(e.clientX - (r.left + r.width / 2),
                                          e.clientY - (r.top  + r.height / 2)) < CLOSE_DIST;
                    });
                    if (!anyNear) spreadClose();
                };
                document.addEventListener('mousemove', meta.moveListener, { passive: true });
            }
        }

        function spreadClose() {
            if (!meta.open) return;
            meta.open = false;
            if (meta.moveListener) {
                document.removeEventListener('mousemove', meta.moveListener);
                meta.moveListener = null;
            }
            meta.pins.forEach(function (pin) {
                pin.style.left = pin.dataset.baseLeft + '%';
                pin.style.top  = pin.dataset.baseTop  + '%';
                pin.classList.remove('map-pin--grouped');
            });
        }

        meta.spreadOpen  = spreadOpen;
        meta.spreadClose = spreadClose;

        meta.pins.forEach(function (pin) {
            pin.addEventListener('mouseenter', function () { spreadOpen(false); });
        });
    });

    // ── Scrollbar vertical custom (igual que los sliders de categorías) ─────
    var panelScroll = document.getElementById('panelScroll');
    var pTrack      = document.getElementById('panelScrollTrack');
    var pThumb      = document.getElementById('panelScrollThumb');

    function updatePanelThumb() {
        if (!panelScroll || !pTrack || !pThumb) return;
        if (panelScroll.scrollHeight <= panelScroll.clientHeight) {
            pThumb.style.height = '0'; return;
        }
        var ratio  = panelScroll.clientHeight / panelScroll.scrollHeight;
        var thumbH = Math.max(40, pTrack.clientHeight * ratio);
        pThumb.style.height = thumbH + 'px';
        var maxTop    = pTrack.clientHeight - thumbH;
        var maxScroll = panelScroll.scrollHeight - panelScroll.clientHeight;
        pThumb.style.top = (maxScroll > 0 ? (panelScroll.scrollTop / maxScroll) * maxTop : 0) + 'px';
    }

    if (panelScroll) {
        panelScroll.addEventListener('scroll', updatePanelThumb, { passive: true });
        window.addEventListener('resize', updatePanelThumb, { passive: true });
        updatePanelThumb();

        // Arrastrar thumb
        var pDragging = false, pStartY, pStartTop;
        pThumb.addEventListener('mousedown', function (e) {
            pDragging = true;
            pStartY   = e.clientY;
            pStartTop = parseInt(pThumb.style.top) || 0;
            e.preventDefault();
        });
        document.addEventListener('mousemove', function (e) {
            if (!pDragging) return;
            var dy       = e.clientY - pStartY;
            var maxTop   = pTrack.clientHeight - pThumb.offsetHeight;
            var newTop   = Math.min(maxTop, Math.max(0, pStartTop + dy));
            var maxScroll = panelScroll.scrollHeight - panelScroll.clientHeight;
            panelScroll.scrollTop = maxScroll > 0 ? (newTop / maxTop) * maxScroll : 0;
        });
        document.addEventListener('mouseup', function () { pDragging = false; });
    }

    // ── Interacción pines / tarjetas ────────────────────────────────────────
    var pins  = document.querySelectorAll('.map-pin');
    var cards = document.querySelectorAll('.store-card');

    function clearAll() {
        pins.forEach(function (p) { p.classList.remove('map-pin--active'); });
        cards.forEach(function (c) { c.classList.remove('store-card--active'); });
        Object.keys(groupMeta).forEach(function (g) { groupMeta[g].spreadClose(); });
    }

    function activateStore(id) {
        clearAll();
        var pin  = document.querySelector('.map-pin[data-store="' + id + '"]');
        var card = document.getElementById('store-' + id);
        if (pin) {
            pin.classList.add('map-pin--active');
            if (pin.dataset.group && groupMeta[pin.dataset.group]) {
                groupMeta[pin.dataset.group].spreadOpen(true);
            }
        }
        if (card && panelScroll) {
            card.classList.add('store-card--active');
            var relTop = card.getBoundingClientRect().top - panelScroll.getBoundingClientRect().top + panelScroll.scrollTop;
            panelScroll.scrollTo({ top: relTop - 12, behavior: 'smooth' });
        }
    }

    pins.forEach(function (pin) {
        pin.addEventListener('click', function (e) {
            e.stopPropagation();
            activateStore(this.dataset.store);
        });
    });

    cards.forEach(function (card) {
        card.addEventListener('click', function (e) {
            e.stopPropagation();
            activateStore(this.id.replace('store-', ''));
        });
    });

    document.addEventListener('click', clearAll);


}());
</script>

<?php get_footer(); ?>
