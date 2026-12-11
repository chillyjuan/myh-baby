<?php
/**
 * Single product page template override.
 * Place in theme's woocommerce/ directory.
 */
defined('ABSPATH') || exit;

get_header();

while (have_posts()):
    the_post();

    $product     = wc_get_product(get_the_ID());
    if (!$product) { get_footer(); return; }

    /* ── Tarjeta regalo — layout propio ──────────────────────────────── */
    if ($product->get_type() === 'gift-card') :

        $img_id = $product->get_image_id();
        $notify_enabled = get_post_meta($product->get_id(), '_mhbaby_notify_enabled', true) !== 'no';
        ?>
        <main class="gift-card-page">
            <div class="gift-card-layout">

                <!-- Columna imagen -->
                <div class="gift-card__col-image">
                    <?php if ($img_id) : ?>
                        <?= wp_get_attachment_image($img_id, 'large', false, ['class' => 'gift-card__img']); ?>
                    <?php else : ?>
                        <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/tarjeta-regalo-default.png'); ?>" alt="<?= esc_attr(get_the_title()); ?>" class="gift-card__img">
                    <?php endif; ?>
                </div>

                <!-- Columna info + formulario -->
                <div class="gift-card__col-info">

                    <h1 class="gift-card__title"><?php the_title(); ?></h1>

                    <div class="gift-card__price">
                        <?= $product->get_price_html(); ?>
                    </div>

                    <?php wc_print_notices(); ?>

                    <div class="gift-card__desc">
                        <?= wp_kses_post(wpautop($product->get_description())); ?>
                    </div>

                    <!-- Formulario real del plugin de tarjetas regalo (YITH): antes
                         reconstruíamos los importes a mano con un nombre de campo
                         adivinado y el plugin los rechazaba ("importe no válido").
                         Dejamos que el plugin pinte su propio formulario y solo lo
                         vestimos por CSS con las clases reales que usa. -->
                    <div class="gc-form-wrap">
                        <?php woocommerce_template_single_add_to_cart(); ?>
                    </div>

                    <?php if ($notify_enabled): ?>
                    <p class="gift-card__notify">
                        <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/campana.svg'); ?>" width="12" height="16" alt="">
                        ¿No está disponible?
                        <button type="button" class="notify-trigger" data-product-id="<?= esc_attr($product->get_id()); ?>" data-product-name="<?= esc_attr($product->get_name()); ?>">
                            Te avisamos
                        </button>
                    </p>
                    <?php endif; ?>

                </div><!-- /.gift-card__col-info -->
            </div><!-- /.gift-card-layout -->
        </main>
        <?php
        mhbaby_render_notify_modal();
        get_footer();
        return;
    endif;
    /* ── Fin tarjeta regalo ──────────────────────────────────────────── */

    $name        = $product->get_name();
    $price       = (float) $product->get_price();
    $reg_price   = (float) $product->get_regular_price();
    $on_sale     = $product->is_on_sale();
    $description = $product->get_description() ?: $product->get_short_description();
    $short_desc  = $product->get_short_description();

    // Images
    $main_img_id  = $product->get_image_id();
    $main_img_url = $main_img_id ? wp_get_attachment_image_url($main_img_id, 'mhbaby-product') : '';
    $gallery_ids  = $product->get_gallery_image_ids();
    $all_img_ids  = array_merge($main_img_id ? [$main_img_id] : [], $gallery_ids);
    // Con 2 o más fotos, galería con lightbox.
    $has_gallery  = count($all_img_ids) > 1;

    // Badge
    $badge = mhbaby_get_product_badge($product);

    // "Te avisamos": activado por defecto, se puede desmarcar por producto desde el admin
    $notify_enabled = get_post_meta($product->get_id(), '_mhbaby_notify_enabled', true) !== 'no';

    // Guía de tallas en PDF (producto → categoría → general); vacía = enlace a la URL del pie
    $size_guide = mhbaby_get_size_guide($product);

    // Breadcrumb categories
    $cat_terms = wc_get_product_term_ids($product->get_id(), 'product_cat');
    $current_cat  = $cat_terms ? get_term(array_shift($cat_terms), 'product_cat') : null;
    $parent_cat   = ($current_cat && $current_cat->parent) ? get_term($current_cat->parent, 'product_cat') : null;

    // Variation attributes (colors + sizes)
    $is_variable = $product->is_type('variable');
    $colors = [];
    $sizes  = [];

    if ($is_variable) {
        $variation_attrs = $product->get_variation_attributes();
        foreach ($variation_attrs as $attr_key => $attr_values) {
            $taxonomy = str_replace('attribute_', '', $attr_key);
            $is_color = stripos($taxonomy, 'color') !== false || stripos($taxonomy, 'colour') !== false;
            $is_size  = mhbaby_is_size_attribute($taxonomy);

            foreach ($attr_values as $val) {
                $term_obj = taxonomy_exists($taxonomy) ? get_term_by('slug', $val, $taxonomy) : null;
                $label    = mhbaby_variation_attr_label($product, $taxonomy, $val);
                $entry    = ['slug' => $val, 'label' => $label, 'taxonomy' => $taxonomy, 'attr_key' => $attr_key];

                if ($is_color) {
                    $entry['hex'] = $term_obj ? (get_term_meta($term_obj->term_id, 'mhbaby_color_hex', true) ?: '#CCCCCC') : '#CCCCCC';
                    $colors[] = $entry;
                } elseif ($is_size) {
                    $sizes[] = $entry;
                }
            }
        }
    }

    // "Te puede interesar" — primero los elegidos a mano en el producto
    // (Datos del producto → Productos enlazados: Ventas dirigidas y luego
    // Ventas cruzadas, en el orden puesto) y, si no llegan a 4, se completa
    // con relacionados automáticos de WooCommerce (misma categoría/etiquetas).
    $picked_ids = array_values(array_filter(
        array_unique(array_merge($product->get_upsell_ids(), $product->get_cross_sell_ids())),
        function ($id) {
            $p = wc_get_product($id);
            return $p && $p->is_visible();
        }
    ));
    $related_ids  = count($picked_ids) < 4
        ? wc_get_related_products($product->get_id(), 8, array_merge($picked_ids, [$product->get_id()]))
        : [];
    $interest_ids = array_slice(array_unique(array_merge($picked_ids, $related_ids)), 0, 4);

    // Variation images indexed by color slug (for image swatches)
    $all_variations    = $is_variable ? $product->get_available_variations() : [];
    $color_var_images  = [];
    foreach ($all_variations as $var_data) {
        if (empty($var_data['image']['url'])) continue;
        foreach ($var_data['attributes'] as $attr_key => $attr_val) {
            if ($attr_val === '' || (!str_contains($attr_key, 'color') && !str_contains($attr_key, 'colour'))) continue;
            if (!isset($color_var_images[$attr_val])) {
                $color_var_images[$attr_val] = $var_data['image']['thumb_src'] ?? $var_data['image']['url'];
            }
        }
    }

    // Stock por talla (solo válido cuando la talla es el único atributo de
    // variación — si hubiera color+talla combinados, la disponibilidad de una
    // talla dependería del color elegido, y esto no cubre ese caso).
    if (!empty($sizes)) {
        $size_stock = [];
        foreach ($all_variations as $var_data) {
            foreach ($var_data['attributes'] as $attr_key => $attr_val) {
                if ($attr_val === '') continue;
                $size_stock[$attr_key . '|' . $attr_val] = !empty($var_data['is_in_stock']);
            }
        }
        foreach ($sizes as &$size) {
            $size['in_stock'] = $size_stock['attribute_' . $size['attr_key'] . '|' . $size['slug']] ?? true;
        }
        unset($size);
    }

    // Producto con una tarjeta por color (inc/color-variations.php): se entra
    // con el color de la URL (?attribute_pa_color=azul) y se enseñan su foto,
    // su precio y sus tallas disponibles. Al cambiar de color lo actualiza
    // main.js con los data-* de cada muestra.
    $split        = mhbaby_color_split($product);
    $active_color = $split ? mhbaby_active_color($split) : '';
    $color_label  = '';
    if ($split) {
        $ac          = $split['colors'][$active_color];
        $color_label = $ac['label'];
        if ($ac['img_id']) {
            $main_img_id  = $ac['img_id'];
            $main_img_url = wp_get_attachment_image_url($main_img_id, 'mhbaby-product') ?: $main_img_url;
        }
        $price   = $ac['price'];
        $reg_price = $ac['reg_price'];
        $on_sale = $ac['on_sale'];
        $stock_by_size = [];
        foreach ($ac['sizes'] as $sw) $stock_by_size[$sw['attribute_value']] = $sw['in_stock'];
        foreach ($sizes as &$size) {
            $size['in_stock'] = $stock_by_size[$size['slug']] ?? false;
        }
        unset($size);
    }
    ?>

<div class="single-product">

    <!-- ── Breadcrumb bar (full-width, above the two columns) ───────────── -->
    <div class="single-product__breadcrumb-bar">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= esc_url(home_url('/')); ?>">Inicio</a>
            <?php if ($parent_cat && !is_wp_error($parent_cat)): ?>
                <span aria-hidden="true">/</span>
                <a href="<?= esc_url(get_term_link($parent_cat)); ?>"><?= esc_html(mhbaby_cat_name($parent_cat->name)); ?></a>
            <?php endif; ?>
            <?php if ($current_cat && !is_wp_error($current_cat)): ?>
                <span aria-hidden="true">/</span>
                <a href="<?= esc_url(get_term_link($current_cat)); ?>"><?= esc_html(mhbaby_cat_name($current_cat->name)); ?></a>
            <?php endif; ?>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= esc_html($name); ?></span>
        </nav>
    </div>

    <!-- ── Main section: images + info ──────────────────────────────────── -->
    <div class="single-product__main">

        <!-- Images column -->
        <div class="single-product__images">
            <?php if ($main_img_url):
                $main_img_full = $main_img_id ? (wp_get_attachment_image_url($main_img_id, 'full') ?: $main_img_url) : $main_img_url;
            ?>
                <div class="single-product__img-wrap<?= $has_gallery ? ' single-product__img-wrap--clickable' : ''; ?>"<?= $has_gallery ? ' data-full="' . esc_url($main_img_full) . '"' : ''; ?>>
                    <img src="<?= esc_url($main_img_url); ?>" alt="<?= esc_attr($name); ?>" id="mainProductImg" class="single-product__img-main">
                    <?php if ($badge): ?>
                        <div class="product-card__badge">
                            <span style="background:<?= esc_attr($badge['color']); ?>"><?= esc_html($badge['text']); ?></span>
                            <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/etiqueta-perro.png'); ?>" alt="" class="badge-tag">
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($gallery_ids)): ?>
                <div class="single-product__gallery-row">
                    <?php foreach ($gallery_ids as $gid):
                        $gurl      = wp_get_attachment_image_url($gid, 'mhbaby-product');
                        $gurl_full = wp_get_attachment_image_url($gid, 'full') ?: $gurl;
                        if (!$gurl) continue;
                    ?>
                        <div class="single-product__img-wrap single-product__img-wrap--gallery<?= $has_gallery ? ' single-product__img-wrap--clickable' : ''; ?>"<?= $has_gallery ? ' data-full="' . esc_url($gurl_full) . '"' : ''; ?>>
                            <img src="<?= esc_url($gurl); ?>" alt="<?= esc_attr($name); ?>" loading="lazy">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Product info column -->
        <div class="single-product__info">

            <!-- Title -->
            <h1 class="single-product__title"><?= esc_html($name); ?><?php if ($split): ?> <span id="productColorName"><?= esc_html($color_label); ?></span><?php endif; ?></h1>

            <!-- Price -->
            <div class="single-product__price">
                <span class="single-product__price-cur"><?= wc_price($price); ?></span>
                <?php if ($split): // siempre presente, para poder mostrarlo/ocultarlo al cambiar de color ?>
                    <span class="single-product__price-orig"<?= ($on_sale && $reg_price > $price) ? '' : ' hidden'; ?>><?= wc_price($reg_price); ?></span>
                <?php elseif ($on_sale && $reg_price > 0): ?>
                    <span class="single-product__price-orig"><?= wc_price($reg_price); ?></span>
                <?php endif; ?>
            </div>

            <!-- Antes no se imprimían aquí: si WooCommerce rechazaba el "Añadir"
                 (p. ej. sin talla elegida o sin stock), el aviso quedaba en la
                 sesión sin mostrarse nunca — parecía que el botón "no hacía nada". -->
            <?php wc_print_notices(); ?>

            <!-- WooCommerce cart form -->
            <?php $vars_json = $is_variable ? wp_json_encode($all_variations) : '[]'; ?>
            <form class="<?= $is_variable ? 'variations_form cart' : 'cart'; ?>"
                  method="post" enctype="multipart/form-data"
                  <?php if ($is_variable): ?>
                  data-product_id="<?= esc_attr($product->get_id()); ?>"
                  data-product_variations="<?= esc_attr($vars_json); ?>"
                  <?php endif; ?>
                  id="productForm">
                <?php if ($is_variable): ?>
                    <input type="hidden" name="product_id" value="<?= esc_attr($product->get_id()); ?>">
                    <input type="hidden" name="variation_id" class="variation_id" value="">

                    <!-- Color swatches -->
                    <?php if (!empty($colors)): ?>
                        <div class="attr-group">
                            <p class="attr-group__label">
                                Color: <span id="selectedColorLabel"><?= esc_html($split ? $color_label : $colors[0]['label']); ?></span>
                            </p>
                            <div class="color-swatches">
                                <?php foreach ($colors as $i => $color):
                                    $sw_img = $color_var_images[$color['slug']] ?? '';
                                $is_active = $split ? $color['slug'] === $active_color : $i === 0;
                                // Datos del color para cambiar foto/precio/tallas/URL sin recargar
                                $sw_data = '';
                                if ($split && isset($split['colors'][$color['slug']])) {
                                    $sc = $split['colors'][$color['slug']];
                                    $sc_sizes = [];
                                    foreach ($sc['sizes'] as $sw) $sc_sizes[$sw['attribute_value']] = $sw['in_stock'];
                                    $sw_data = ' data-url="' . esc_url($sc['url']) . '"'
                                        . ' data-img="' . esc_url($sc['img_id'] ? (wp_get_attachment_image_url($sc['img_id'], 'mhbaby-product') ?: '') : '') . '"'
                                        . ' data-img-full="' . esc_url($sc['img_full']) . '"'
                                        . ' data-price-html="' . esc_attr(wc_price($sc['price'])) . '"'
                                        . ' data-reg-html="' . esc_attr(($sc['on_sale'] && $sc['reg_price'] > $sc['price']) ? wc_price($sc['reg_price']) : '') . '"'
                                        . ' data-sizes="' . esc_attr(wp_json_encode((object) $sc_sizes)) . '"';
                                }
                                ?>
                                    <?php if ($sw_img): ?>
                                        <button type="button"
                                                class="color-swatch color-swatch--img <?= $is_active ? 'active' : ''; ?>"<?= $sw_data; ?>
                                                data-slug="<?= esc_attr($color['slug']); ?>"
                                                data-label="<?= esc_attr($color['label']); ?>"
                                                data-taxonomy="<?= esc_attr($color['taxonomy']); ?>"
                                                data-attr="<?= esc_attr($color['attr_key']); ?>"
                                                aria-label="<?= esc_attr($color['label']); ?>"
                                                title="<?= esc_attr($color['label']); ?>">
                                            <img src="<?= esc_url($sw_img); ?>" alt="<?= esc_attr($color['label']); ?>">
                                        </button>
                                    <?php else: ?>
                                        <button type="button"
                                                class="color-swatch <?= $is_active ? 'active' : ''; ?>"<?= $sw_data; ?>
                                                data-slug="<?= esc_attr($color['slug']); ?>"
                                                data-label="<?= esc_attr($color['label']); ?>"
                                                data-taxonomy="<?= esc_attr($color['taxonomy']); ?>"
                                                data-attr="<?= esc_attr($color['attr_key']); ?>"
                                                style="background-color:<?= esc_attr($color['hex']); ?>"
                                                aria-label="<?= esc_attr($color['label']); ?>"
                                                title="<?= esc_attr($color['label']); ?>">
                                        </button>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                            <?php foreach ($colors as $color): ?>
                                <select name="attribute_<?= esc_attr($color['taxonomy']); ?>"
                                        data-attribute_name="attribute_<?= esc_attr($color['taxonomy']); ?>"
                                        class="variation-select sr-only">
                                    <option value="">Elige una opción</option>
                                    <?php foreach ($colors as $c): ?>
                                        <option value="<?= esc_attr($c['slug']); ?>"><?= esc_html($c['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php break; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Size buttons -->
                    <?php if (!empty($sizes)): ?>
                        <div class="attr-group">
                            <p class="attr-group__label"><?= esc_html(mhbaby_opt('mhbaby_product_selecciona', 'Selecciona')); ?></p>
                            <div class="size-buttons">
                                <?php foreach ($sizes as $size): ?>
                                    <button type="button"
                                            class="size-btn<?= empty($size['in_stock']) ? ' size-btn--oos' : ''; ?>"
                                            data-slug="<?= esc_attr($size['slug']); ?>"
                                            data-taxonomy="<?= esc_attr($size['taxonomy']); ?>"
                                            data-attr="<?= esc_attr($size['attr_key']); ?>"
                                            <?= empty($size['in_stock']) ? 'disabled aria-disabled="true"' : ''; ?>>
                                        <?= esc_html($size['label']); ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <?php foreach ($sizes as $size): ?>
                                <select name="attribute_<?= esc_attr($size['taxonomy']); ?>"
                                        data-attribute_name="attribute_<?= esc_attr($size['taxonomy']); ?>"
                                        class="variation-select sr-only">
                                    <option value="">Elige una opción</option>
                                    <?php foreach ($sizes as $s): ?>
                                        <option value="<?= esc_attr($s['slug']); ?>"><?= esc_html($s['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php break; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <input type="hidden" name="add-to-cart" value="<?= esc_attr($product->get_id()); ?>">
                <?php endif; ?>

                <!-- Quantity + tallas -->
                <div class="qty-row">
                    <div class="qty-wrap">
                        <p class="attr-group__label">Cantidad</p>
                        <div class="qty-control">
                            <button type="button" class="qty-btn qty-btn--minus" data-action="minus" aria-label="Menos">-</button>
                            <input type="number" name="quantity" value="1" min="1" max="99" class="qty-input" id="qtyInput">
                            <button type="button" class="qty-btn qty-btn--plus" data-action="plus" aria-label="Más">+</button>
                        </div>
                    </div>
                    <?php if ($size_guide !== ''): ?>
                        <a href="<?= esc_url($size_guide); ?>" target="_blank" rel="noopener" class="tallas-link size-guide-trigger"><?= esc_html(mhbaby_opt('mhbaby_btn_size_guide', 'GUÍA DE TALLAS')); ?></a>
                    <?php else: ?>
                        <a href="<?= esc_url(mhbaby_opt('mhbaby_footer_guia_url', '#')); ?>" class="tallas-link"><?= esc_html(mhbaby_opt('mhbaby_btn_size_guide', 'GUÍA DE TALLAS')); ?></a>
                    <?php endif; ?>
                </div>

                <!-- Out of stock notification -->
                <?php if ($notify_enabled): ?>
                <div class="notify-wrap">
                    <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/campana.svg'); ?>" width="12" height="16" alt="">
                    <span><?= esc_html(mhbaby_opt('mhbaby_btn_notify_prefix', '¿No está disponible?')); ?></span>
                    <button type="button" class="notify-trigger" data-product-id="<?= esc_attr($product->get_id()); ?>" data-product-name="<?= esc_attr($name); ?>">
                        <?= esc_html(mhbaby_opt('mhbaby_btn_notify_link', 'Te avisamos')); ?>
                    </button>
                </div>
                <?php endif; ?>

                <!-- Add to cart -->
                <button type="submit"
                        name="add-to-cart"
                        value="<?= esc_attr($product->get_id()); ?>"
                        class="add-to-cart-btn ripple-btn"
                        data-ripple-color="#D3C4AE" data-ripple-text="#40361F">
                    <span><?= esc_html(mhbaby_opt('mhbaby_btn_add_cart', 'AÑADIR')); ?></span>
                </button>
            </form>

            <!-- Accordions: description + shipping -->
            <div class="accordions">
                <?php $panels = [
                    ['id' => 'desc',   'label' => 'DESCRIPCIÓN Y COMPOSICIÓN',   'content' => $description ?: $short_desc],
                    ['id' => 'envio',  'label' => 'MÉTODO DE ENVÍO',             'content' => mhbaby_opt('mhbaby_shipping_info', 'Envíos gratuitos a partir de 120€ en España y 150€ en Europa.')],
                    ['id' => 'devol',  'label' => 'DEVOLUCIONES',                'content' => mhbaby_opt('mhbaby_returns_info', 'Devoluciones gratuitas en 30 días.')],
                ];
                foreach ($panels as $panel): ?>
                    <div class="accordion">
                        <div class="accordion__sep"></div>
                        <button class="accordion__toggle" aria-expanded="false" aria-controls="acc-<?= esc_attr($panel['id']); ?>">
                            <span><?= esc_html($panel['label']); ?></span>
                            <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/icono_mas.svg'); ?>" class="accordion__icon" width="18" height="18" alt="" aria-hidden="true">
                        </button>
                        <div class="accordion__body" id="acc-<?= esc_attr($panel['id']); ?>" hidden>
                            <p><?= wp_kses_post($panel['content']); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="accordion__sep"></div>
            </div>

        </div><!-- /.single-product__info -->
    </div><!-- /.single-product__main -->

    <!-- ── Te puede interesar ───────────────────────────────────────────── -->
    <?php if (!empty($interest_ids)): ?>
    <section class="tambien-interesa">
        <h2 class="tambien-interesa__title"><?= esc_html(mhbaby_opt('mhbaby_product_tambien', 'Te puede interesar')); ?></h2>
        <div class="product-grid">
            <?php
            $orig_product = $product;
            foreach ($interest_ids as $iid):
                $i_product = wc_get_product($iid);
                if (!$i_product) continue;
                global $product;
                $product = $i_product;
                setup_postdata($iid);
                mhbaby_product_card();
            endforeach;
            wp_reset_postdata();
            $product = $orig_product;
            ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- ── Gallery lightbox (solo si hay más de 2 fotos) ───────────────────── -->
    <?php if ($has_gallery): ?>
    <div id="galleryModal" class="gallery-modal" hidden role="dialog" aria-modal="true" aria-label="Galería de producto">
        <button class="gallery-modal__close" id="galleryModalClose" aria-label="Cerrar">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M18 6 6 18M6 6l12 12" stroke="#fff" stroke-width="1.5" stroke-linecap="round"/></svg>
        </button>
        <button class="gallery-modal__nav gallery-modal__prev" id="galleryModalPrev" aria-label="Anterior">
            <svg width="10" height="18" viewBox="0 0 10 18" fill="none"><path d="M9 1 1 9l8 8" stroke="#fff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
        <div class="gallery-modal__stage">
            <img src="" alt="" id="galleryModalImg" class="gallery-modal__img">
        </div>
        <button class="gallery-modal__nav gallery-modal__next" id="galleryModalNext" aria-label="Siguiente">
            <svg width="10" height="18" viewBox="0 0 10 18" fill="none"><path d="M1 1l8 8-8 8" stroke="#fff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
        <div class="gallery-modal__counter" id="galleryModalCounter"></div>
    </div>
    <?php endif; ?>

    <?php mhbaby_render_notify_modal(); ?>
    <?php if ($size_guide !== '') mhbaby_render_size_guide_modal($size_guide); ?>

</div><!-- /.single-product -->

<?php endwhile; ?>

<?php get_footer(); ?>
