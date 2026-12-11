<?php
/**
 * Single "Look" template — a bundle of several products sold together.
 */
defined('ABSPATH') || exit;

get_header();

while (have_posts()): the_post();

    $look_id  = get_the_ID();
    $name     = get_the_title();
    $products = mhbaby_get_look_products($look_id);
    $sum        = mhbaby_sum_products_price($products);
    $price      = mhbaby_get_look_price($look_id, $products);
    $price_mode = get_post_meta($look_id, '_mhbaby_look_price_mode', true) ?: 'sum';
    $on_sale    = $price < $sum - 0.001;

    $img_id   = get_post_thumbnail_id();
    $img_url  = $img_id ? wp_get_attachment_image_url($img_id, 'mhbaby-product') : '';
    $img_full = $img_id ? (wp_get_attachment_image_url($img_id, 'full') ?: $img_url) : $img_url;

    $terms = get_the_terms($look_id, 'product_cat');
    $cat   = ($terms && !is_wp_error($terms)) ? $terms[0] : null;

    $description = apply_filters('the_content', get_the_content());
    $excerpt     = get_the_excerpt();

    $related_ids = !empty($products) ? wc_get_related_products($products[0]->get_id(), 4) : [];
?>

<div class="single-product look-single">

    <!-- ── Breadcrumb ────────────────────────────────────────────────────── -->
    <div class="single-product__breadcrumb-bar">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= esc_url(home_url('/')); ?>">Inicio</a>
            <?php if ($cat): ?>
                <span aria-hidden="true">/</span>
                <a href="<?= esc_url(get_term_link($cat)); ?>"><?= esc_html(mhbaby_cat_name($cat->name)); ?></a>
            <?php endif; ?>
            <span aria-hidden="true">/</span>
            <a href="<?= esc_url(get_post_type_archive_link('mhbaby_look')); ?>">Looks</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= esc_html($name); ?></span>
        </nav>
    </div>

    <div class="single-product__main">

        <!-- Imagen del look -->
        <div class="single-product__images">
            <?php if ($img_url): ?>
                <div class="single-product__img-wrap" data-full="<?= esc_url($img_full); ?>">
                    <img src="<?= esc_url($img_url); ?>" alt="<?= esc_attr($name); ?>" id="mainLookImg" class="single-product__img-main">
                    <?php if ($on_sale): ?>
                        <div class="product-card__badge badge--rebajas">
                            <span>REBAJAS</span>
                            <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/etiqueta-perro.png'); ?>" alt="" class="badge-tag">
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Info + productos del look -->
        <div class="single-product__info">

            <h1 class="single-product__title"><?= esc_html($name); ?></h1>

            <?php if ($excerpt): ?>
                <p class="look-description"><?= esc_html($excerpt); ?></p>
            <?php endif; ?>

            <form method="post" class="look-form" id="lookForm">
                <?php wp_nonce_field('mhbaby_add_look', 'mhbaby_add_look_nonce'); ?>
                <input type="hidden" name="mhbaby_add_look" value="<?= esc_attr($look_id); ?>">

                <div class="look-items">
                    <?php foreach ($products as $p):
                        $pid         = $p->get_id();
                        $pname       = $p->get_name();
                        $plink       = get_permalink($pid);
                        $pimg        = get_the_post_thumbnail_url($pid, 'mhbaby-card');
                        $base_price  = (float) ($p->is_type('variable') ? $p->get_variation_price('min', true) : $p->get_price());
                        $is_variable = $p->is_type('variable');
                        $size_options = [];

                        if ($is_variable) {
                            $variation_attrs = $p->get_variation_attributes();
                            $size_attr_key   = null;

                            if (count($variation_attrs) === 1) {
                                // Único atributo de variación: es este, sea cual sea su nombre.
                                $size_attr_key = array_key_first($variation_attrs);
                            } else {
                                foreach ($variation_attrs as $attr_key => $vals) {
                                    $tax = str_replace('attribute_', '', $attr_key);
                                    if (mhbaby_is_size_attribute($tax)) { $size_attr_key = $attr_key; break; }
                                }
                                if (!$size_attr_key) {
                                    // Ninguno coincide con talla/edad: por convención (color primero,
                                    // talla al final) usamos el último atributo como aproximación.
                                    $keys = array_keys($variation_attrs);
                                    $size_attr_key = end($keys);
                                }
                            }

                            $size_tax = $size_attr_key ? str_replace('attribute_', '', $size_attr_key) : '';
                            foreach ($p->get_available_variations() as $v) {
                                $slug = '';

                                if ($size_attr_key && !empty($v['attributes'][$size_attr_key])) {
                                    $slug = $v['attributes'][$size_attr_key];
                                } else {
                                    // La clave esperada no aparece en esta variación (p. ej. el
                                    // atributo se renombró en el producto y la variación quedó
                                    // con la clave antigua): si solo tiene un valor no vacío, ese
                                    // es el slug de la talla, aunque su clave ya no coincida con
                                    // el nombre actual del atributo — se resuelve igualmente
                                    // contra $size_tax (el nombre actual), no contra la clave vieja.
                                    $non_empty = array_filter($v['attributes']);
                                    if (count($non_empty) === 1) {
                                        $slug = reset($non_empty);
                                    }
                                }

                                $label = $slug !== '' ? mhbaby_variation_attr_label($p, $size_tax, $slug) : ('Variante ' . $v['variation_id']);
                                $size_options[] = [
                                    'id'    => $v['variation_id'],
                                    'label' => $label,
                                    'price' => (float) $v['display_price'],
                                ];
                            }
                        }
                    ?>
                        <div class="look-item" data-product-id="<?= esc_attr($pid); ?>" data-base-price="<?= esc_attr($base_price); ?>">
                            <a href="<?= esc_url($plink); ?>" class="look-item__thumb">
                                <?php if ($pimg): ?><img src="<?= esc_url($pimg); ?>" alt="<?= esc_attr($pname); ?>"><?php endif; ?>
                            </a>
                            <label class="checkbox-label look-item__checkbox-wrap">
                                <div class="checkbox checkbox--look checkbox--checked">
                                    <input type="checkbox" class="checkbox__input" name="mhbaby_look_item[<?= esc_attr($pid); ?>][include]" value="1" checked>
                                    <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/check.svg'); ?>" class="checkbox__check" width="9" height="9" alt="">
                                </div>
                            </label>
                            <div class="look-item__info">
                                <a href="<?= esc_url($plink); ?>" class="look-item__name"><?= esc_html($pname); ?></a>
                                <p class="look-item__price"><?= wc_price($base_price); ?></p>
                                <?php if ($is_variable && !empty($size_options)): ?>
                                    <div class="look-item__size-wrap">
                                        <label class="look-item__size-label" for="look-size-<?= esc_attr($pid); ?>">TALLA</label>
                                        <select class="look-item__size-select" id="look-size-<?= esc_attr($pid); ?>" name="mhbaby_look_item[<?= esc_attr($pid); ?>][variation_id]">
                                            <option value="">Elige una opción</option>
                                            <?php foreach ($size_options as $opt): ?>
                                                <option value="<?= esc_attr($opt['id']); ?>" data-price="<?= esc_attr($opt['price']); ?>"><?= esc_html($opt['label']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="look-total-row">
                    <span class="look-total-label">TOTAL:</span>
                    <span class="look-total" id="lookTotal" data-look-price="<?= esc_attr($price); ?>" data-price-mode="<?= esc_attr($price_mode); ?>"><?= wc_price($price); ?></span>
                </div>

                <div class="notify-wrap">
                    <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/campana.svg'); ?>" width="12" height="16" alt="">
                    <span><?= esc_html(mhbaby_opt('mhbaby_btn_notify_prefix', '¿No está disponible?')); ?></span>
                    <a href="mailto:<?= esc_attr(get_option('admin_email')); ?>?subject=Avísame: <?= rawurlencode($name); ?>">
                        <?= esc_html(mhbaby_opt('mhbaby_btn_notify_link', 'Te avisamos')); ?>
                    </a>
                    <a href="<?= esc_url(mhbaby_opt('mhbaby_footer_guia_url', '#')); ?>" class="tallas-link look-guide-link">GUÍA DE TALLAS</a>
                </div>

                <button type="submit" class="add-to-cart-btn ripple-btn" id="lookAddBtn"
                        data-ripple-color="#D3C4AE" data-ripple-text="#40361F">
                    <span><?= esc_html(mhbaby_opt('mhbaby_btn_add_cart', 'AÑADIR')); ?></span>
                </button>
            </form>

            <!-- Acordeones -->
            <div class="accordions">
                <?php $panels = [
                    ['id' => 'desc',  'label' => 'DESCRIPCIÓN Y COMPOSICIÓN', 'content' => $description ?: $excerpt],
                    ['id' => 'envio', 'label' => 'MÉTODO DE ENVÍO',          'content' => mhbaby_opt('mhbaby_shipping_info', 'Envíos gratuitos a partir de 120€ en España y 150€ en Europa.')],
                    ['id' => 'devol', 'label' => 'DEVOLUCIONES',            'content' => mhbaby_opt('mhbaby_returns_info', 'Devoluciones gratuitas en 30 días.')],
                ];
                foreach ($panels as $panel): ?>
                    <div class="accordion">
                        <div class="accordion__sep"></div>
                        <button class="accordion__toggle" aria-expanded="false" aria-controls="acc-<?= esc_attr($panel['id']); ?>">
                            <span><?= esc_html($panel['label']); ?></span>
                            <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/icono_mas.svg'); ?>" class="accordion__icon" width="18" height="18" alt="" aria-hidden="true">
                        </button>
                        <div class="accordion__body" id="acc-<?= esc_attr($panel['id']); ?>" hidden>
                            <?= wp_kses_post($panel['content']); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="accordion__sep"></div>
            </div>

        </div><!-- /.single-product__info -->
    </div><!-- /.single-product__main -->

    <!-- ── También te puede interesar ───────────────────────────────────── -->
    <?php if (!empty($related_ids)): ?>
    <section class="tambien-interesa">
        <h2 class="tambien-interesa__title"><?= esc_html(mhbaby_opt('mhbaby_product_tambien', 'También te puede interesar')); ?></h2>
        <div class="product-grid">
            <?php foreach ($related_ids as $rid):
                $rel_product = wc_get_product($rid);
                if (!$rel_product) continue;
                global $product;
                $product = $rel_product;
                setup_postdata($rid);
                mhbaby_product_card();
            endforeach;
            wp_reset_postdata();
            ?>
        </div>
    </section>
    <?php endif; ?>

</div><!-- /.single-product -->

<?php endwhile; ?>

<?php get_footer(); ?>
