<!-- ── InfoBar ──────────────────────────────────────────────────────────────── -->
<div class="infobar">
    <div class="infobar__inner">
        <!-- Newsletter -->
        <div class="infobar__col infobar__col--newsletter animate-in" data-delay="0">
            <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/icon-mail.svg'); ?>" alt="" width="30" height="24" style="flex-shrink:0;padding-top:4px">
            <div class="infobar__text">
                <p class="infobar__title"><?= esc_html(mhbaby_opt('mhbaby_infobar_newsletter_title', 'Newsletter')); ?></p>
                <p class="infobar__sub"><?= esc_html(mhbaby_opt('mhbaby_infobar_newsletter_sub', 'Novedades en tu email')); ?></p>
            </div>
            <div class="infobar__form-wrap">
                <form class="infobar__form" action="#" method="post" onsubmit="return false">
                    <input type="email" name="email" placeholder="<?= esc_attr(mhbaby_opt('mhbaby_infobar_newsletter_placeholder', 'Tu email')); ?>" class="infobar__input">
                    <button type="submit" class="infobar__submit ripple-btn"
                            data-ripple-color="#D3C4AE" data-ripple-text="#40361F"><span><?= esc_html(mhbaby_opt('mhbaby_infobar_newsletter_btn', 'Suscribirse')); ?></span></button>
                </form>
            </div>
        </div>
        <div class="infobar__divider"></div>
        <!-- Shipping -->
        <div class="infobar__col animate-in" data-delay="120">
            <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/icon-camion.svg'); ?>" alt="" width="30" height="24" style="flex-shrink:0;padding-top:4px">
            <?php $infobar_ship_url = mhbaby_opt('mhbaby_infobar_shipping_url', mhbaby_opt('mhbaby_footer_envios_url', '')); ?>
            <<?= $infobar_ship_url ? 'a href="' . esc_url($infobar_ship_url) . '" class="infobar__link"' : 'div'; ?>>
                <p class="infobar__title"><?= esc_html(mhbaby_opt('mhbaby_infobar_shipping_title', 'Tarifas de envío')); ?></p>
                <p class="infobar__sub"><?= esc_html(mhbaby_opt('mhbaby_infobar_shipping', 'Consulta las tarifas de envío y los puntos de recogida gratuita.')); ?></p>
            </<?= $infobar_ship_url ? 'a' : 'div'; ?>>
        </div>
        <div class="infobar__divider"></div>
        <!-- Purchase conditions -->
        <div class="infobar__col animate-in" data-delay="240">
            <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/icon-bolsa.svg'); ?>" alt="" width="22" height="26" style="flex-shrink:0;padding-top:4px">
            <?php $infobar_cond_url = mhbaby_opt('mhbaby_infobar_conditions_url', mhbaby_opt('mhbaby_footer_conditions_url', '')); ?>
            <<?= $infobar_cond_url ? 'a href="' . esc_url($infobar_cond_url) . '" class="infobar__link"' : 'div'; ?>>
                <p class="infobar__title"><?= esc_html(mhbaby_opt('mhbaby_infobar_conditions_title', 'Condiciones de compra')); ?></p>
                <p class="infobar__sub"><?= esc_html(mhbaby_opt('mhbaby_infobar_returns', 'Envíos gratis por compras superiores a 120€ (España) 150€ (Europa).')); ?></p>
            </<?= $infobar_cond_url ? 'a' : 'div'; ?>>
        </div>
    </div>
</div>

<!-- ── Footer ────────────────────────────────────────────────────────────────── -->
<footer class="site-footer">
    <div class="footer__inner">
        <div class="footer__brand animate-in" data-delay="0">
            <a href="<?= esc_url(home_url('/')); ?>">
                <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/logo.png'); ?>" alt="m&h Baby" height="34" style="margin-bottom:16px">
            </a>
            <p class="footer__brand-text">
                <?= esc_html(mhbaby_opt('mhbaby_footer_brand', "m&h es una marca de moda infantil española. Nuestras colecciones abarcan principalmente bebé y niño hasta los 5 años, en un estilo clásico, sencillo y con precios asequibles.")); ?>
            </p>
        </div>

        <?php
        $footer_cats = [
            'Tienda Online'   => 'product_cat',
            'Guía de compra'  => null,
            'm&h'             => null,
            'Síguenos'        => null,
        ];

        // Tienda Online — top-level product categories
        $shop_cats = get_terms([
            'taxonomy'   => 'product_cat',
            'parent'     => 0,
            'hide_empty' => false,
            'number'     => 10,
            'exclude'    => [(int) get_option('default_product_cat')],
        ]);
        ?>

        <div class="footer__col animate-in" data-delay="120">
            <p class="footer__col-title"><?= esc_html(mhbaby_opt('mhbaby_footer_col1_title', 'Tienda Online')); ?></p>
            <?php if (is_array($shop_cats)):
                foreach ($shop_cats as $cat): ?>
                    <a href="<?= esc_url(get_term_link($cat)); ?>"><?= esc_html(mhbaby_cat_name($cat->name)); ?></a>
                <?php endforeach;
            endif; ?>
            <a href="<?= esc_url(mhbaby_opt('mhbaby_footer_giftcard_url', home_url('/producto/tarjeta-regalo/'))); ?>">Tarjeta regalo</a>
        </div>

        <div class="footer__col animate-in" data-delay="160">
            <p class="footer__col-title"><?= esc_html(mhbaby_opt('mhbaby_footer_col2_title', 'Guía de compra')); ?></p>
            <a href="<?= esc_url(mhbaby_opt('mhbaby_footer_guia_url', '#')); ?>">Guía de tallas</a>
            <a href="<?= esc_url(wc_get_account_endpoint_url('dashboard')); ?>">Mi cuenta</a>
            <a href="<?= esc_url(wc_get_cart_url()); ?>">Cesta</a>
            <a href="<?= esc_url(mhbaby_opt('mhbaby_footer_faq_url', '#')); ?>">Preguntas frecuentes</a>
            <a href="<?= esc_url(mhbaby_opt('mhbaby_footer_conditions_url', '#')); ?>">Condiciones de compra</a>
            <a href="<?= esc_url(mhbaby_opt('mhbaby_footer_privacy_url', '#')); ?>">Política de privacidad</a>
            <a href="<?= esc_url(mhbaby_opt('mhbaby_footer_legal_url', '#')); ?>">Aviso Legal</a>
            <a href="<?= esc_url(mhbaby_opt('mhbaby_footer_cookies_url', '#')); ?>">Cookies</a>
            <a href="<?= esc_url(mhbaby_opt('mhbaby_footer_envios_url', '#')); ?>">Envíos</a>
        </div>

        <div class="footer__col animate-in" data-delay="200">
            <p class="footer__col-title"><?= esc_html(mhbaby_opt('mhbaby_footer_col3_title', 'm&h')); ?></p>
            <a href="<?= esc_url(mhbaby_opt('mhbaby_footer_donde_url', home_url('/contacto/#donde-estamos'))); ?>">Dónde estamos</a>
            <a href="<?= esc_url(mhbaby_opt('mhbaby_footer_contact_url', home_url('/contacto/#formulario'))); ?>">Contacto</a>
        </div>

        <div class="footer__col animate-in" data-delay="240">
            <p class="footer__col-title"><?= esc_html(mhbaby_opt('mhbaby_footer_col4_title', 'Síguenos')); ?></p>
            <a href="<?= esc_url(mhbaby_opt('mhbaby_footer_facebook_url', '#')); ?>">Facebook</a>
            <a href="<?= esc_url(mhbaby_opt('mhbaby_footer_instagram_url', '#')); ?>">Instagram</a>
        </div>
    </div>

</footer>

<!-- ── Mini-carrito flotante ────────────────────────────────────────────────── -->
<div class="mini-cart-overlay" id="miniCartOverlay" hidden></div>
<aside class="mini-cart" id="miniCart" aria-hidden="true">
    <div class="mini-cart__header">
        <h3>Tu carrito</h3>
        <button type="button" class="mini-cart__close" id="miniCartClose" aria-label="Cerrar">&times;</button>
    </div>
    <div class="mini-cart__body" id="miniCartBody">
        <?= mhbaby_get_mini_cart_html(); ?>
    </div>
</aside>

<?php wp_footer(); ?>
</body>
</html>
