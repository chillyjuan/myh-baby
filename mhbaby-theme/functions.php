<?php
/**
 * M&H Baby – functions.php
 */
defined('ABSPATH') || exit;

// ── 1. Theme setup ────────────────────────────────────────────────────────────

function mhbaby_setup(): void {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('woocommerce', [
        'thumbnail_image_width'         => 600,
        'gallery_thumbnail_image_width' => 120,
        'single_image_width'            => 900,
    ]);
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');

    add_image_size('mhbaby-card',     600,  800, true);
    add_image_size('mhbaby-product',  900, 1200, true);
    add_image_size('mhbaby-category', 400,  500, true);
    add_image_size('mhbaby-hero',    1920,  960, true);

    // Menú principal del header (Apariencia → Menús). Ver header.php.
    register_nav_menus(['primary' => 'Menú principal']);
}
add_action('after_setup_theme', 'mhbaby_setup');

/**
 * "Look" custom post type — a bundle of 2-6 real products sold together.
 * Shows as a tab under Products in wp-admin (show_in_menu points there).
 */
function mhbaby_register_look_cpt(): void {
    register_post_type('mhbaby_look', [
        'labels' => [
            'name'          => 'Looks',
            'singular_name' => 'Look',
            'add_new'       => 'Añadir look',
            'add_new_item'  => 'Añadir nuevo look',
            'edit_item'     => 'Editar look',
            'new_item'      => 'Nuevo look',
            'view_item'     => 'Ver look',
            'search_items'  => 'Buscar looks',
            'not_found'     => 'No se encontraron looks',
            'all_items'     => 'Todos los looks',
            'menu_name'     => 'Looks',
        ],
        'public'       => true,
        'show_in_menu' => 'edit.php?post_type=product',
        'supports'     => ['title', 'editor', 'excerpt', 'thumbnail'],
        'has_archive'  => 'looks',
        'rewrite'      => ['slug' => 'looks', 'with_front' => false],
        'menu_icon'    => 'dashicons-groups',
    ]);
    // Reutiliza la taxonomía de categorías de producto para poder asignar
    // una colección al look (ej. breadcrumb "Colección Dana / Looks / …").
    register_taxonomy_for_object_type('product_cat', 'mhbaby_look');
}
add_action('init', 'mhbaby_register_look_cpt');

// Habilita el buscador de productos con AJAX (select2) de WooCommerce en la
// pantalla de edición de looks — es el mismo campo que usa WC para Upsells.
add_action('admin_enqueue_scripts', function (string $hook): void {
    global $post_type;
    if (($hook === 'post.php' || $hook === 'post-new.php') && $post_type === 'mhbaby_look') {
        wp_enqueue_style('woocommerce_admin_styles');
        wp_enqueue_script('wc-enhanced-select');
    }
}, 20);

// ── 2. Enqueue assets ─────────────────────────────────────────────────────────

function mhbaby_enqueue(): void {
    $dir = get_template_directory();
    $uri = get_template_directory_uri();

    $css_ver = filemtime($dir . '/assets/css/main.css') ?: '1';
    $js_ver  = filemtime($dir . '/assets/js/main.js')  ?: '1';

    wp_enqueue_style('mhbaby-main', $uri . '/assets/css/main.css', [], $css_ver);

    wp_enqueue_script('mhbaby-main', $uri . '/assets/js/main.js', [], $js_ver, true);

    wp_localize_script('mhbaby-main', 'mhbaby', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('mhbaby'),
        'homeUrl' => home_url('/'),
    ]);
}
add_action('wp_enqueue_scripts', 'mhbaby_enqueue');

// ── Favicon ───────────────────────────────────────────────────────────────────
add_action('wp_head', function (): void {
    $ico = get_template_directory_uri() . '/assets/images/etiqueta-perro.png';
    echo '<link rel="icon" type="image/png" href="' . esc_url($ico) . '">' . "\n";
    echo '<link rel="apple-touch-icon" href="' . esc_url($ico) . '">' . "\n";
}, 1);

// Remove default WooCommerce styles (we use our own CSS)
add_filter('woocommerce_enqueue_styles', '__return_empty_array');

// Remove WordPress block/global styles that can conflict
add_action('wp_enqueue_scripts', function (): void {
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('global-styles');
    wp_dequeue_style('classic-theme-styles');
    wp_dequeue_style('wp-block-styles');
}, 100);

// ── 3. WooCommerce setup ──────────────────────────────────────────────────────

add_filter('loop_shop_per_page', fn() => 16);
add_filter('loop_shop_columns',  fn() => 4);

// Remove WooCommerce wrappers — we control the layout
remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper',     10);
remove_action('woocommerce_after_main_content',  'woocommerce_output_content_wrapper_end', 10);
remove_action('woocommerce_sidebar',             'woocommerce_get_sidebar',                10);

// El carrito (woocommerce/cart/cart.php) ya pinta "Combina con" a medida con
// mhbaby_product_card(), así que quitamos el cross-sell por defecto de WooCommerce
// para que no salga duplicado (da igual a cuál de los dos hooks esté enganchado).
remove_action('woocommerce_after_cart',        'woocommerce_cross_sell_display');
remove_action('woocommerce_cart_collaterals',  'woocommerce_cross_sell_display');

// El mensaje de "carrito vacío" en inglés por defecto de WooCommerce se
// sustituye por el propio de cart-empty.php (mismo hook, para no duplicarlo).
remove_action('woocommerce_cart_is_empty', 'wc_empty_cart_message');

// El botón "Realizar el pedido" lo pinta WooCommerce, no nuestra plantilla, así
// que le añadimos el efecto ripple aquí sin tocar su id/name/value (de eso
// dependen las pasarelas de pago).
add_filter('woocommerce_order_button_html', function (string $html): string {
    if (strpos($html, 'id="place_order"') === false) return $html;
    $html = preg_replace('/class="([^"]*)"/', 'class="$1 ripple-btn" data-ripple-color="#D3C4AE" data-ripple-text="#40361F"', $html, 1);
    $html = preg_replace('/(<button\b[^>]*>)(.*?)(<\/button>)/s', '$1<span>$2</span>$3', $html);
    return $html;
});

// Remove default breadcrumb, result count and ordering
add_action('init', function (): void {
    remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
});

add_action('woocommerce_before_shop_loop', function (): void {
    remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count',     20);
    remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
}, 5);

// El formulario de registro (woocommerce/myaccount/form-login.php) añade un
// campo "Confirmar contraseña" que WooCommerce no valida por defecto.
add_filter('woocommerce_registration_errors', function (\WP_Error $errors, string $username, string $email) {
    if ('no' === get_option('woocommerce_registration_generate_password')) {
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';
        if ($password !== $confirm) {
            $errors->add('password_mismatch', 'Las contraseñas no coinciden.');
        }
    }
    return $errors;
}, 10, 3);

// WooCommerce guarda estos textos legales en inglés por defecto (se rellenan
// así al instalar el plugin, no se traducen solos). Los sustituimos por un
// texto en español, pero solo si el admin no los ha personalizado ya —
// el placeholder [privacy_policy] sigue enlazando a la página real configurada.
add_filter('option_woocommerce_registration_privacy_policy_text', 'mhbaby_translate_privacy_policy_text');
add_filter('option_woocommerce_checkout_privacy_policy_text', 'mhbaby_translate_privacy_policy_text');
function mhbaby_translate_privacy_policy_text($value) {
    if (is_string($value) && stripos($value, 'Your personal data') !== false) {
        return 'Tus datos personales se utilizarán para mejorar tu experiencia en esta web, para gestionar el acceso a tu cuenta y para otros fines descritos en nuestra [privacy_policy].';
    }
    return $value;
}

require_once __DIR__ . '/inc/product-order.php';
require_once __DIR__ . '/inc/color-variations.php';
require_once __DIR__ . '/inc/sections.php';
require_once __DIR__ . '/inc/stock-panel.php';
require_once __DIR__ . '/inc/variation-price.php';
require_once __DIR__ . '/inc/category-menu.php';

// ── 4. Custom product archive query (size + on-sale URL params) ───────────────

const MHBABY_PRODUCTS_PER_PAGE = 24;

add_action('woocommerce_product_query', function (\WP_Query $q): void {
    if (is_admin()) return;

    // Scroll infinito en vez de paginación clásica: tandas fijas de
    // productos, con más cargadas por AJAX (ver mhbaby_ajax_load_more_products).
    $q->set('posts_per_page', MHBABY_PRODUCTS_PER_PAGE);
    if (!empty($_REQUEST['mhbaby_page'])) {
        $q->set('paged', max(1, (int) $_REQUEST['mhbaby_page']));
    }

    // $_REQUEST (no solo $_GET): el "cargar más" por AJAX manda estos mismos
    // filtros por POST para repetir exactamente la misma consulta.
    $sizes = isset($_REQUEST['filter_size']) ? array_filter((array) $_REQUEST['filter_size']) : [];
    if (!empty($sizes)) {
        $tax_query = (array) $q->get('tax_query');
        $tax_query[] = [
            'taxonomy' => 'pa_talla',
            'field'    => 'slug',
            'terms'    => array_map('sanitize_title', $sizes),
        ];
        $q->set('tax_query', $tax_query);
    }

    $colors = isset($_REQUEST['filter_color']) ? array_filter((array) $_REQUEST['filter_color']) : [];
    if (!empty($colors)) {
        $tax_query = (array) $q->get('tax_query');
        $tax_query[] = [
            'taxonomy' => 'pa_color',
            'field'    => 'slug',
            'terms'    => array_map('sanitize_title', $colors),
        ];
        $q->set('tax_query', $tax_query);
    }

    if (!empty($_REQUEST['on_sale'])) {
        $ids = wc_get_product_ids_on_sale();
        $q->set('post__in', empty($ids) ? [0] : $ids);
    }
}, 10, 1);

// ── 5. Helper functions ───────────────────────────────────────────────────────

/**
 * Read a post meta value that's expected to be an array. get_post_meta()
 * returns '' (not an array) when the key doesn't exist yet, and (array) ''
 * casts to [''] — a bogus one-element array — rather than []. This avoids it.
 */
function mhbaby_get_meta_array(int $post_id, string $key): array {
    $val = get_post_meta($post_id, $key, true);
    return is_array($val) ? $val : [];
}

/**
 * ¿Es este nombre de atributo de variación un atributo de "talla"? Cubre
 * tallas de ropa/calzado (talla, size, taille) y tallas por edad (edad, age),
 * ya que en esta tienda unos productos usan una cosa y otros la otra.
 */
function mhbaby_is_size_attribute(string $taxonomy_or_name): bool {
    return (bool) preg_match('/talla|size|taille|edad|age/i', $taxonomy_or_name);
}

/**
 * Nombre legible de un valor de atributo de variación (p.ej. "3 años" en vez
 * de "3-anos" o un "Variante 1234" genérico). Funciona tanto con atributos
 * globales (taxonomía real, vía get_term_by) como con atributos personalizados
 * por producto (donde el valor guardado es un slug de una de las opciones que
 * hay que emparejar con el listado de opciones del propio producto).
 */
function mhbaby_variation_attr_label(WC_Product $product, string $taxonomy, string $slug): string {
    if ($slug === '') return '';

    if (taxonomy_exists($taxonomy)) {
        $term = get_term_by('slug', $slug, $taxonomy);
        return $term ? $term->name : $slug;
    }

    $raw = $product->get_attribute($taxonomy);
    foreach (array_map('trim', explode('|', $raw)) as $opt) {
        if ($opt !== '' && sanitize_title($opt) === $slug) return $opt;
    }
    return $slug;
}

/**
 * Tallas de un producto variable para el overlay de hover de la tarjeta:
 * una entrada por variación con el atributo de talla del producto (el
 * primero que matchee mhbaby_is_size_attribute — algunos productos no
 * tienen atributo de talla en absoluto, ahí se devuelve []) y si esa
 * variación tiene stock. Usa get_available_variations(), ya cacheado por
 * WooCommerce por producto, así que no añade queries extra al listado.
 */
function mhbaby_product_size_swatches(WC_Product_Variable $product): array {
    $size_attr = null;
    foreach ($product->get_attributes() as $attr_name => $attr) {
        if (mhbaby_is_size_attribute($attr_name)) { $size_attr = $attr_name; break; }
    }
    if ($size_attr === null) return [];

    $attribute_key = 'attribute_' . sanitize_title($size_attr);
    $swatches = [];
    foreach ($product->get_available_variations() as $variation) {
        $slug = $variation['attributes'][$attribute_key] ?? '';
        if ($slug === '') continue;
        $swatches[] = [
            'variation_id'    => $variation['variation_id'],
            'attribute_name'  => $attribute_key,
            'attribute_value' => $slug,
            'label'           => mhbaby_variation_attr_label($product, $size_attr, $slug),
            'in_stock'        => (bool) $variation['is_in_stock'],
        ];
    }
    return $swatches;
}

/**
 * Sentence-case a category name, UTF-8 safe.
 * "BEBÉ NIÑA" → "Bebé niña"
 */
function mhbaby_cat_name(string $name): string {
    $lower = mb_strtolower($name, 'UTF-8');
    return mb_strtoupper(mb_substr($lower, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($lower, 1, null, 'UTF-8');
}

/**
 * Get a WooCommerce product category's thumbnail URL.
 */
function mhbaby_cat_image(int $term_id, string $size = 'mhbaby-category'): string {
    $thumb_id = (int) get_term_meta($term_id, 'thumbnail_id', true);
    return $thumb_id ? (wp_get_attachment_image_url($thumb_id, $size) ?: '') : '';
}

/**
 * Tallas (pa_talla) usadas por los productos publicados de una categoría,
 * para el filtro "Talla" del archivo. wc_get_product_terms() no sirve aquí
 * porque su recuento de "count" es global al atributo, no relativo a la
 * categoría — hace falta el JOIN directo para acotar a esta colección.
 */
function mhbaby_cat_size_terms(int $cat_term_id): array {
    return mhbaby_cat_attribute_terms($cat_term_id, 'pa_talla');
}

/**
 * Colores (pa_color) usados por los productos publicados de una categoría,
 * para el filtro "Color" del archivo. Mismo criterio que las tallas.
 */
function mhbaby_cat_color_terms(int $cat_term_id): array {
    return mhbaby_cat_attribute_terms($cat_term_id, 'pa_color');
}

/**
 * Colores (pa_color) usados en TODO el catálogo (tienda general, sin acotar
 * a una categoría) — aquí sí sirve get_terms(), a diferencia de
 * mhbaby_cat_attribute_terms() que necesita el JOIN manual para acotar el
 * recuento a una sola categoría.
 */
function mhbaby_shop_color_terms(): array {
    if (!taxonomy_exists('pa_color')) return [];
    $terms = get_terms(['taxonomy' => 'pa_color', 'hide_empty' => true, 'orderby' => 'name']);
    return is_array($terms) ? $terms : [];
}

/**
 * Términos de un atributo de producto (p. ej. pa_talla, pa_color) usados por
 * los productos publicados de una categoría. wc_get_product_terms() no sirve
 * aquí porque su recuento de "count" es global al atributo, no relativo a la
 * categoría — hace falta el JOIN directo para acotar a esta colección.
 */
function mhbaby_cat_attribute_terms(int $cat_term_id, string $attribute_taxonomy): array {
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare("
        SELECT DISTINCT t.term_id, t.name, t.slug, tt2.term_id AS tt_term_id
        FROM {$wpdb->term_relationships} tr1
        JOIN {$wpdb->term_taxonomy} tt1 ON tt1.term_taxonomy_id = tr1.term_taxonomy_id AND tt1.taxonomy = 'product_cat' AND tt1.term_id = %d
        JOIN {$wpdb->posts} p ON p.ID = tr1.object_id AND p.post_status = 'publish'
        JOIN {$wpdb->term_relationships} tr2 ON tr2.object_id = p.ID
        JOIN {$wpdb->term_taxonomy} tt2 ON tt2.term_taxonomy_id = tr2.term_taxonomy_id AND tt2.taxonomy = %s
        JOIN {$wpdb->terms} t ON t.term_id = tt2.term_id
    ", $cat_term_id, $attribute_taxonomy));

    if (empty($rows)) return [];

    usort($rows, fn($a, $b) => strnatcasecmp($a->name, $b->name));
    return $rows;
}

/**
 * Return a category background (from term meta or default gradient palette).
 */
function mhbaby_cat_bg(int $term_id, int $fallback_index = 0): string {
    $custom = get_term_meta($term_id, 'mhbaby_bg', true);
    if ($custom) return $custom;

    $palette = [
        'linear-gradient(145deg,#dce8f4,#b8cfe8)',
        'linear-gradient(145deg,#ece0f0,#d8c8e8)',
        'linear-gradient(145deg,#f4e0e2,#e8c8cc)',
        'linear-gradient(145deg,#f2f0ec,#e0dcd4)',
        'linear-gradient(145deg,#d0e0f0,#b0cce0)',
        'linear-gradient(145deg,#f0e8f4,#e0d0e8)',
        'linear-gradient(145deg,#d8e4f0,#b8c8e0)',
        'linear-gradient(145deg,#f8f0e8,#e8dcd0)',
        'linear-gradient(145deg,#e8f0e0,#d0e0c0)',
        'linear-gradient(145deg,#f0d8d8,#e0c0c0)',
        'linear-gradient(145deg,#c4d4e8,#a8bcd8)',
        'linear-gradient(145deg,#e8dce8,#d4c8d4)',
    ];
    return $palette[$fallback_index % count($palette)];
}

/**
 * Output a product card in the archive loop.
 */
/**
 * Etiqueta de un producto: si tiene texto propio puesto en el admin
 * (_mhbaby_badge_text/_mhbaby_badge_color), esa gana siempre; si no, "REBAJAS"
 * automático cuando el producto está en oferta; si no, sin etiqueta.
 */
function mhbaby_get_product_badge(WC_Product $product): array {
    $text = trim((string) get_post_meta($product->get_id(), '_mhbaby_badge_text', true));
    if ($text !== '') {
        $color = get_post_meta($product->get_id(), '_mhbaby_badge_color', true) ?: '#B1C1B4';
        return ['text' => $text, 'color' => $color];
    }
    if ($product->is_on_sale()) {
        return ['text' => 'REBAJAS', 'color' => 'var(--color-badge-rebajas-bg)'];
    }
    return [];
}

function mhbaby_product_card(bool $split_colors = false): void {
    global $product;
    if (!$product instanceof WC_Product) {
        $product = wc_get_product(get_the_ID());
    }
    if (!$product instanceof WC_Product) return;

    $name  = $product->get_name();
    $bg    = get_post_meta($product->get_id(), '_mhbaby_bg', true)
             ?: mhbaby_cat_bg(0, $product->get_id() % 12);
    $badge = mhbaby_get_product_badge($product);

    // Listados: una tarjeta por color (ver inc/color-variations.php). Con el
    // filtro de color activo, solo las tarjetas de los colores filtrados.
    $split = $split_colors ? mhbaby_color_split($product) : [];
    if ($split) {
        $filter = isset($_REQUEST['filter_color'])
            ? array_map('sanitize_title', array_filter((array) wp_unslash($_REQUEST['filter_color'])))
            : [];
        // El filtro puede venir como "a,b" desde el "cargar más" por AJAX
        $filter = $filter ? array_filter(array_map('trim', explode(',', implode(',', $filter)))) : [];
        $colors = $split['colors'];
        if ($filter) {
            $only = array_intersect_key($colors, array_flip($filter));
            if ($only) $colors = $only;
        }
        foreach ($colors as $c) {
            mhbaby_render_product_card([
                'product_id' => $product->get_id(),
                'name'       => $name . ' ' . $c['label'],
                'link'       => $c['url'],
                'img'        => $c['img_card'] ?: get_the_post_thumbnail_url($product->get_id(), 'mhbaby-card'),
                'bg'         => $bg,
                'price'      => $c['price'],
                'reg_price'  => $c['reg_price'],
                'on_sale'    => $c['on_sale'],
                'badge'      => $badge,
                'sizes'      => $c['sizes'],
            ]);
        }
        return;
    }

    // Variable products: get_regular_price() returns '' — use variation range instead
    if ($product->is_type('variable')) {
        $price     = (float) $product->get_variation_price('min', true);
        $reg_price = (float) $product->get_variation_regular_price('min', true);
    } else {
        $price     = (float) $product->get_price();
        $reg_price = (float) $product->get_regular_price();
    }

    mhbaby_render_product_card([
        'product_id' => $product->get_id(),
        'name'       => $name,
        'link'       => get_permalink($product->get_id()),
        'img'        => get_the_post_thumbnail_url($product->get_id(), 'mhbaby-card'),
        'bg'         => $bg,
        'price'      => $price,
        'reg_price'  => $reg_price,
        'on_sale'    => $product->is_on_sale(),
        'badge'      => $badge,
        // Producto repartido por colores en una tarjeta única: sin tallas
        // rápidas (habría que elegir también el color).
        'sizes'      => $product->is_type('variable') && !mhbaby_color_split($product)
            ? mhbaby_product_size_swatches($product) : [],
    ]);
}

/** Pinta una tarjeta de producto con los datos ya resueltos. */
function mhbaby_render_product_card(array $d): void {
    $name = $d['name'];
    $size_swatches = $d['sizes'];
    $price = (float) $d['price'];
    $reg_price = (float) $d['reg_price'];
    $on_sale = $d['on_sale'];
    $badge = $d['badge'];
    ?>
    <a href="<?= esc_url($d['link']); ?>" class="product-card<?= !empty($size_swatches) ? ' product-card--has-sizes' : ''; ?>">
        <div class="product-card__img" style="background:<?= esc_attr($d['bg']); ?>">
            <?php if ($d['img']): ?>
                <img src="<?= esc_url($d['img']); ?>" alt="<?= esc_attr($name); ?>" loading="lazy">
            <?php endif; ?>
            <?php if ($badge): ?>
                <div class="product-card__badge">
                    <span style="background:<?= esc_attr($badge['color']); ?>"><?= esc_html($badge['text']); ?></span>
                    <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/etiqueta-perro.png'); ?>" alt="" class="badge-tag" style="height:46px;width:auto;flex-shrink:0;margin-left:-14px">
                </div>
            <?php endif; ?>
            <?php if (!empty($size_swatches)): ?>
                <div class="product-card__sizes" data-product-id="<?= esc_attr($d['product_id']); ?>">
                    <p class="product-card__sizes-label">
                        <svg width="14" height="17" viewBox="0 0 16 19" fill="none" aria-hidden="true">
                            <path d="M5 8.2V3.4c0-1.5 1.2-2.9 2.8-2.9S10.7 1.9 10.7 3.4v4.8M2.4 5.3h11.4c.6 0 1.1.5 1.1 1.2L13.9 14c-.1 1.4-1.3 2.5-2.8 2.5H4.6c-1.4 0-2.7-1.1-2.8-2.5L.5 6.5c-.1-.7.4-1.2 1.1-1.2H2.4z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        Añadir al carrito
                    </p>
                    <div class="product-card__sizes-list">
                        <?php foreach ($size_swatches as $swatch): ?>
                            <button type="button"
                                class="product-card__size <?= $swatch['in_stock'] ? '' : 'product-card__size--oos'; ?>"
                                data-variation-id="<?= esc_attr($swatch['variation_id']); ?>"
                                data-attribute-name="<?= esc_attr($swatch['attribute_name']); ?>"
                                data-attribute-value="<?= esc_attr($swatch['attribute_value']); ?>"
                                <?php if (!empty($swatch['extra_attrs'])): ?>data-extra-attrs="<?= esc_attr(wp_json_encode($swatch['extra_attrs'])); ?>"<?php endif; ?>
                                <?= $swatch['in_stock'] ? '' : 'disabled aria-disabled="true"'; ?>
                                aria-label="<?= esc_attr($swatch['in_stock'] ? "Añadir {$swatch['label']} al carrito" : "{$swatch['label']} agotada"); ?>"
                            ><?= esc_html($swatch['label']); ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <p class="product-card__name"><?= esc_html($name); ?></p>
        <div class="product-card__price">
            <?php if ($on_sale && $reg_price > 0 && $reg_price !== $price): ?>
                <span class="price-orig"><?= wc_price($reg_price); ?></span>
            <?php endif; ?>
            <span class="price-cur <?= $on_sale ? 'price-cur--sale' : ''; ?>"><?= wc_price($price); ?></span>
        </div>
    </a>
    <?php
}

/**
 * Grupo "Ofertas y novedades" del panel de filtros (tienda y categorías).
 * Sustituye al antiguo desplegable "Ordenar por": la clienta no quiere
 * ordenar por precio (los precios por tipo de prenda son casi iguales), solo
 * ver ofertas y ver primero lo más nuevo (?orderby=date).
 */
function mhbaby_render_offers_filter_group(bool $on_sale_only, bool $newest): void {
    ?>
    <div class="filter-group">
        <p class="filter-group__title">Ofertas y novedades</p>
        <div class="filter-group__sep"></div>
        <label class="toggle-label">
            <div class="toggle <?= $on_sale_only ? 'toggle--on' : ''; ?>" role="switch" aria-checked="<?= $on_sale_only ? 'true' : 'false'; ?>">
                <input type="hidden" name="on_sale" value="0">
                <input type="checkbox" name="on_sale" value="1" <?= $on_sale_only ? 'checked' : ''; ?> class="toggle__input">
                <div class="toggle__thumb"></div>
            </div>
            <span>Solo productos en oferta</span>
        </label>
        <label class="toggle-label">
            <div class="toggle <?= $newest ? 'toggle--on' : ''; ?>" role="switch" aria-checked="<?= $newest ? 'true' : 'false'; ?>">
                <input type="checkbox" name="orderby" value="date" <?= $newest ? 'checked' : ''; ?> class="toggle__input">
                <div class="toggle__thumb"></div>
            </div>
            <span>Novedades primero</span>
        </label>
    </div>
    <?php
}

/**
 * Output archive pagination.
 */
function mhbaby_pagination(): void {
    global $wp_query;
    $total   = (int) $wp_query->max_num_pages;
    $current = max(1, (int) get_query_var('paged', 1));
    if ($total <= 1) return;

    $base_url = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
    $params   = array_filter($_GET, fn($v) => $v !== '', ARRAY_FILTER_USE_BOTH);
    unset($params['paged']);

    // Sliding window of 5 pages starting at current, pinned near the end
    $win_start = min($current, max(1, $total - 4));
    $win_end   = min($total, $win_start + 4);
    $visible   = range($win_start, $win_end);
    if ($win_end < $total) $visible[] = $total;

    // Build items: insert null (ellipsis) for gaps > 1, fill single-page gaps
    $items = [];
    $prev  = null;
    foreach ($visible as $p) {
        if ($prev !== null && $p - $prev > 1) {
            $items[] = ($p - $prev === 2) ? $prev + 1 : null;
        }
        $items[] = $p;
        $prev = $p;
    }
    ?>
    <nav class="archive-pagination" aria-label="Paginación">
        <?php
        $prev_url = $current > 1 ? add_query_arg(array_merge($params, ['paged' => $current - 1]), $base_url) : null;
        ?>
        <a href="<?= $prev_url ? esc_url($prev_url) : '#'; ?>"
           class="page-btn page-btn--arrow <?= !$prev_url ? 'disabled' : ''; ?>"
           aria-label="Página anterior" <?= !$prev_url ? 'aria-disabled="true"' : ''; ?>>
            <svg width="6" height="10" viewBox="0 0 8 13" fill="none">
                <path d="M7 1L1.5 6.5L7 12" stroke="#40361F" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>

        <?php foreach ($items as $p):
            if ($p === null): ?>
                <span class="page-btn page-btn--ellipsis" aria-hidden="true">…</span>
            <?php else:
                $url = add_query_arg(array_merge($params, ['paged' => $p]), $base_url);
            ?>
                <a href="<?= esc_url($url); ?>"
                   class="page-btn <?= $p === $current ? 'active' : ''; ?>"
                   aria-current="<?= $p === $current ? 'page' : 'false'; ?>">
                    <?= $p; ?>
                </a>
            <?php endif;
        endforeach; ?>

        <?php
        $next_url = $current < $total ? add_query_arg(array_merge($params, ['paged' => $current + 1]), $base_url) : null;
        ?>
        <a href="<?= $next_url ? esc_url($next_url) : '#'; ?>"
           class="page-btn page-btn--arrow <?= !$next_url ? 'disabled' : ''; ?>"
           aria-label="Página siguiente" <?= !$next_url ? 'aria-disabled="true"' : ''; ?>>
            <svg width="6" height="10" viewBox="0 0 8 13" fill="none">
                <path d="M1 1L6.5 6.5L1 12" stroke="#40361F" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>
    </nav>
    <?php
}

// ── 6. Customizer settings (hero images + nav only) ──────────────────────────

add_action('customize_register', function (\WP_Customize_Manager $wpc): void {
    // Las imágenes del hero ya no están aquí: se eligen en el constructor de
    // secciones de la página (inc/sections.php). Si se guardaron antes en el
    // Personalizador (theme_mod mhbaby_hero_N), solo sirven de fotos iniciales.
    // Nav split
    $wpc->add_section('mhbaby_nav', ['title' => 'Navegación', 'priority' => 31]);
    $wpc->add_setting('mhbaby_nav_left', ['default' => 5, 'sanitize_callback' => 'absint']);
    $wpc->add_control('mhbaby_nav_left', [
        'label'   => 'Categorías a la izquierda del logo',
        'section' => 'mhbaby_nav',
        'type'    => 'number',
    ]);
});

// ── 6b. Post meta for homepage text (editable from page editor sidebar) ───────

add_action('init', function (): void {
    $meta_keys = [
        'mhbaby_hero_btn',
        'mhbaby_feat_1', 'mhbaby_feat_2', 'mhbaby_feat_3',
        'mhbaby_feat_1_link', 'mhbaby_feat_2_link', 'mhbaby_feat_3_link',
        'mhbaby_home_cats_title', 'mhbaby_home_tab_featured', 'mhbaby_home_tab_all',
        'mhbaby_home_nina_title', 'mhbaby_home_nina_sub', 'mhbaby_home_nina_img', 'mhbaby_home_nina_link',
        'mhbaby_home_nino_title', 'mhbaby_home_nino_sub', 'mhbaby_home_nino_img', 'mhbaby_home_nino_link',
        'mhbaby_home_looks_label', 'mhbaby_home_looks_title', 'mhbaby_home_looks_desc', 'mhbaby_home_looks_btn',
        'mhbaby_home_pueri_title', 'mhbaby_home_pueri_btn', 'mhbaby_home_pueri_img',
    ];
    foreach ([1, 2, 3, 4, 5] as $i) {
        $meta_keys[] = "mhbaby_hero_label_{$i}";
        $meta_keys[] = "mhbaby_hero_title_{$i}";
        $meta_keys[] = "mhbaby_hero_link_{$i}";
    }
    foreach ($meta_keys as $key) {
        register_post_meta('page', $key, [
            'single'            => true,
            'type'              => 'string',
            'show_in_rest'      => true,
            'sanitize_callback' => 'sanitize_textarea_field',
            'auth_callback'     => fn() => current_user_can('edit_pages'),
        ]);
    }
});

// ── 6b-i-bis. Migración puntual: la home ya tenía guardados los textos
// antiguos de la barra de características como post meta real, así que
// cambiar el valor por defecto en el código no los actualizaba en el sitio
// en producción (el meta guardado siempre gana sobre el default). Se
// sobreescriben una sola vez a los textos correctos y se limpia feat_4.
add_action('init', function (): void {
    if (get_option('mhbaby_migrated_feat_v2')) return;
    $front_id = (int) get_option('page_on_front');
    if ($front_id) {
        update_post_meta($front_id, 'mhbaby_feat_1', 'Envíos gratis. +50€');
        update_post_meta($front_id, 'mhbaby_feat_2', 'Tarifas envíos.');
        update_post_meta($front_id, 'mhbaby_feat_3', 'Envíos 24/48 h.');
        delete_post_meta($front_id, 'mhbaby_feat_4');
    }
    update_option('mhbaby_migrated_feat_v2', 1);
}, 20);

// ── 6b-i-ter. Migración puntual: el hero pasó de tener un único texto
// compartido (mhbaby_hero_label/title) a un texto por cada foto del
// carrusel. El texto antiguo se copia al slide 1 para no perderlo.
add_action('init', function (): void {
    if (get_option('mhbaby_migrated_hero_v2')) return;
    $front_id = (int) get_option('page_on_front');
    if ($front_id) {
        $old_label = get_post_meta($front_id, 'mhbaby_hero_label', true);
        $old_title = get_post_meta($front_id, 'mhbaby_hero_title', true);
        if ($old_label !== '' && get_post_meta($front_id, 'mhbaby_hero_label_1', true) === '') {
            update_post_meta($front_id, 'mhbaby_hero_label_1', $old_label);
        }
        if ($old_title !== '' && get_post_meta($front_id, 'mhbaby_hero_title_1', true) === '') {
            update_post_meta($front_id, 'mhbaby_hero_title_1', $old_title);
        }
    }
    update_option('mhbaby_migrated_hero_v2', 1);
}, 20);

// ── 6b-ii. Classic meta box for homepage content (appears below the editor) ──

// Sustituida por el constructor de secciones (inc/sections.php): sus campos
// solo se usan ya como valores iniciales de la home hasta que se guarde desde
// el constructor (mhbaby_default_home_sections). Se deja el código por si
// hubiera que volver atrás.
// add_action('add_meta_boxes_page', function (\WP_Post $post): void {
//     if (get_post_meta($post->ID, '_wp_page_template', true) !== 'page-templates/template-home.php') return;
//     add_meta_box('mhbaby_home_content', 'Contenidos de la Home', 'mhbaby_render_home_meta_box', 'page', 'normal', 'high');
// });

// Selector de imágenes (media library) para los campos de imagen de la Home.
add_action('admin_enqueue_scripts', function (string $hook): void {
    if ($hook !== 'post.php' && $hook !== 'post-new.php') return;
    global $post;
    if (!$post || get_post_meta($post->ID, '_wp_page_template', true) !== 'page-templates/template-home.php') return;
    wp_enqueue_media();
});

function mhbaby_render_home_meta_box(\WP_Post $post): void {
    wp_nonce_field('mhbaby_home_save', 'mhbaby_home_nonce');

    $hero_slide_groups = [];
    foreach ([1, 2, 3, 4, 5] as $i) {
        $hero_slide_groups["Hero – Foto {$i} (la imagen se sube en Personalizar → Hero – Imágenes)"] = [
            ["mhbaby_hero_label_{$i}", 'Etiqueta',               false, $i === 1 ? 'Nueva colección · Verano 2025' : ''],
            ["mhbaby_hero_title_{$i}", 'Título (Enter = salto)', true,  $i === 1 ? "Prendas hechas\ncon mimo y algodón" : ''],
            ["mhbaby_hero_link_{$i}",  'Enlace (colección de esta foto)', false, ''],
        ];
    }

    $groups = $hero_slide_groups + [
        'Hero (general)' => [
            ['mhbaby_hero_btn', 'Texto del botón (igual en todas las fotos)', false, 'Ver colección'],
        ],
        'Barra de características' => [
            ['mhbaby_feat_1',      'Característica 1',          false, 'Envíos gratis. +50€'],
            ['mhbaby_feat_1_link', 'Característica 1 – Enlace', false, ''],
            ['mhbaby_feat_2',      'Característica 2',          false, 'Tarifas envíos.'],
            ['mhbaby_feat_2_link', 'Característica 2 – Enlace', false, ''],
            ['mhbaby_feat_3',      'Característica 3',          false, 'Envíos 24/48 h.'],
            ['mhbaby_feat_3_link', 'Característica 3 – Enlace', false, ''],
        ],
        'Categorías y Productos' => [
            ['mhbaby_home_cats_title',   'Título "Categorías"',      false, 'Categorías principales'],
            ['mhbaby_home_tab_featured', 'Título "Productos"', false, 'Productos'],
            ['mhbaby_home_tab_all',      'Enlace "Ver todos"',       false, 'Ver todos'],
        ],
        'Banners Niña / Niño' => [
            ['mhbaby_home_nina_title', 'Niñas – Título',          false,    'Niñas'],
            ['mhbaby_home_nina_sub',   'Niñas – Subtítulo',       false,    '12m - 5 años'],
            ['mhbaby_home_nina_img',   'Niñas – Imagen de fondo', 'image',  get_template_directory_uri() . '/assets/images/coleccion-nina.png'],
            ['mhbaby_home_nina_link',  'Niñas – Enlace',          false,    ''],
            ['mhbaby_home_nino_title', 'Niños – Título',          false,    'Niños'],
            ['mhbaby_home_nino_sub',   'Niños – Subtítulo',       false,    '12m - 5 años'],
            ['mhbaby_home_nino_img',   'Niños – Imagen de fondo', 'image',  get_template_directory_uri() . '/assets/images/coleccion-nino.png'],
            ['mhbaby_home_nino_link',  'Niños – Enlace',          false,    ''],
        ],
        'Sección Looks destacados (banner final)' => [
            ['mhbaby_home_looks_label', 'Etiqueta',                        false, 'm&h looks'],
            ['mhbaby_home_looks_title', 'Título (Enter = salto de línea)', true,  "Los looks\nmás destacados"],
            ['mhbaby_home_looks_desc',  'Descripción',                     true,  'Combinaciones completas ya pensadas para cada ocasión: elige el look y viste de una vez.'],
            ['mhbaby_home_looks_btn',   'Texto del botón',                 false, 'Ver looks'],
        ],
        'Sección Puericultura (banner final)' => [
            ['mhbaby_home_pueri_img',   'Imagen de fondo',  'image', ''],
            ['mhbaby_home_pueri_title', 'Título',           false,   'Descubre nuestra colección de puericultura'],
            ['mhbaby_home_pueri_btn',   'Texto del botón',  false,   'Ver puericultura'],
        ],
    ];
    ?>
    <style>
        .mhb-meta-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(320px,1fr)); gap:0 32px; }
        .mhb-group { margin-bottom:20px; }
        .mhb-group h4 { margin:0 0 8px; font-size:12px; font-weight:600; text-transform:uppercase; letter-spacing:.04em; color:#757575; border-bottom:1px solid #f0f0f0; padding-bottom:6px; }
        .mhb-row { display:flex; align-items:flex-start; gap:10px; margin-bottom:8px; }
        .mhb-row label { flex:0 0 160px; font-size:13px; padding-top:6px; color:#1e1e1e; }
        .mhb-row input[type=text], .mhb-row textarea { flex:1; font-family:inherit; font-size:13px; }
        .mhb-row textarea { resize:vertical; }
        .mhb-image-field { display:flex; align-items:center; gap:10px; flex:1; }
        .mhb-image-preview { width:60px; height:60px; object-fit:cover; border:1px solid #dcdcde; border-radius:2px; background:#f0f0f1; }
    </style>
    <div class="mhb-meta-grid">
    <?php foreach ($groups as $group_title => $fields): ?>
        <div class="mhb-group">
            <h4><?= esc_html($group_title); ?></h4>
            <?php foreach ($fields as [$key, $label, $type, $default]):
                $val = get_post_meta($post->ID, $key, true);
                if ($val === '' || $val === false) $val = $default;
            ?>
            <div class="mhb-row">
                <label for="<?= esc_attr($key); ?>"><?= esc_html($label); ?></label>
                <?php if ($type === 'image'): ?>
                    <div class="mhb-image-field">
                        <img src="<?= esc_url($val); ?>" class="mhb-image-preview" style="<?= $val ? '' : 'display:none;'; ?>">
                        <input type="hidden" id="<?= esc_attr($key); ?>" name="<?= esc_attr($key); ?>" value="<?= esc_attr($val); ?>">
                        <button type="button" class="button mhb-image-select">Seleccionar imagen</button>
                        <button type="button" class="button mhb-image-remove" style="<?= $val ? '' : 'display:none;'; ?>">Quitar</button>
                    </div>
                <?php elseif ($type): ?>
                    <textarea id="<?= esc_attr($key); ?>" name="<?= esc_attr($key); ?>" rows="2"><?= esc_textarea($val); ?></textarea>
                <?php else: ?>
                    <input type="text" id="<?= esc_attr($key); ?>" name="<?= esc_attr($key); ?>" value="<?= esc_attr($val); ?>">
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
    </div>
    <script>
    jQuery(function ($) {
        $(document).on('click', '.mhb-image-select', function (e) {
            e.preventDefault();
            var field = $(this).closest('.mhb-image-field');
            var frame = wp.media({ title: 'Selecciona una imagen', multiple: false, library: { type: 'image' } });
            frame.on('select', function () {
                var att = frame.state().get('selection').first().toJSON();
                var url = (att.sizes && att.sizes.medium) ? att.sizes.medium.url : att.url;
                field.find('input[type=hidden]').val(att.url);
                field.find('.mhb-image-preview').attr('src', url).show();
                field.find('.mhb-image-remove').show();
            });
            frame.open();
        });
        $(document).on('click', '.mhb-image-remove', function (e) {
            e.preventDefault();
            var field = $(this).closest('.mhb-image-field');
            field.find('input[type=hidden]').val('');
            field.find('.mhb-image-preview').hide();
            $(this).hide();
        });
    });
    </script>
    <?php
}

add_action('save_post_page', function (int $post_id): void {
    if (!isset($_POST['mhbaby_home_nonce']) || !wp_verify_nonce($_POST['mhbaby_home_nonce'], 'mhbaby_home_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_page', $post_id)) return;

    $keys = [
        'mhbaby_hero_btn',
        'mhbaby_feat_1', 'mhbaby_feat_2', 'mhbaby_feat_3',
        'mhbaby_feat_1_link', 'mhbaby_feat_2_link', 'mhbaby_feat_3_link',
        'mhbaby_home_cats_title', 'mhbaby_home_tab_featured', 'mhbaby_home_tab_all',
        'mhbaby_home_nina_title', 'mhbaby_home_nina_sub', 'mhbaby_home_nina_img', 'mhbaby_home_nina_link',
        'mhbaby_home_nino_title', 'mhbaby_home_nino_sub', 'mhbaby_home_nino_img', 'mhbaby_home_nino_link',
        'mhbaby_home_looks_label', 'mhbaby_home_looks_title', 'mhbaby_home_looks_desc', 'mhbaby_home_looks_btn',
        'mhbaby_home_pueri_title', 'mhbaby_home_pueri_btn', 'mhbaby_home_pueri_img',
    ];
    foreach ([1, 2, 3, 4, 5] as $i) {
        $keys[] = "mhbaby_hero_label_{$i}";
        $keys[] = "mhbaby_hero_title_{$i}";
        $keys[] = "mhbaby_hero_link_{$i}";
    }
    foreach ($keys as $key) {
        if (!isset($_POST[$key])) continue;
        update_post_meta($post_id, $key, sanitize_textarea_field(wp_unslash($_POST[$key])));
    }
});

// ── 6c. Helper functions to read text content ─────────────────────────────────

/**
 * Read homepage post meta with fallback default.
 * Use in front-page.php / template-home.php.
 */
function mhbaby_home_meta(string $key, string $default = ''): string {
    $val = get_post_meta(get_queried_object_id(), $key, true);
    return ($val !== '' && $val !== false) ? $val : $default;
}

/**
 * Read a global theme text option with fallback default.
 * Use in footer.php, single-product.php, and anywhere content is site-wide.
 */
function mhbaby_opt(string $key, string $default = ''): string {
    $val = get_option($key);
    return ($val !== false && $val !== '') ? (string) $val : $default;
}

/**
 * Enlace wa.me a partir del número guardado en opciones (admite con o sin
 * prefijo de país; si son 9 dígitos españoles, antepone 34).
 */
function mhbaby_whatsapp_url(): string {
    $digits = preg_replace('/\D+/', '', mhbaby_opt('mhbaby_whatsapp_number', '653950572'));
    if (strlen($digits) === 9) $digits = '34' . $digits;
    return 'https://wa.me/' . $digits;
}

// ── 6d. Admin page for global texts (InfoBar, Footer, Product) ────────────────

add_action('admin_menu', function (): void {
    add_menu_page(
        'Contenidos M&H Baby',
        'Contenidos M&H',
        'manage_options',
        'mhbaby-contenidos',
        'mhbaby_render_contenidos_page',
        'dashicons-editor-textcolor',
        59
    );
});

function mhbaby_global_fields(): array {
    return [
        'infobar' => [
            'title'  => 'InfoBar',
            'fields' => [
                'mhbaby_infobar_newsletter_title'       => ['Newsletter – Título',              'Newsletter',                                                                      false],
                'mhbaby_infobar_newsletter_sub'         => ['Newsletter – Subtítulo',           'Novedades en tu email',                                                           false],
                'mhbaby_infobar_newsletter_btn'         => ['Newsletter – Botón',               'Suscribirse',                                                                     false],
                'mhbaby_infobar_newsletter_placeholder' => ['Newsletter – Placeholder email',   'Tu email',                                                                        false],
                'mhbaby_infobar_shipping_title'         => ['Envío – Título',                   'Tarifas de envío',                                                                false],
                'mhbaby_infobar_shipping'               => ['Envío – Texto',                    'Consulta las tarifas de envío y los puntos de recogida gratuita.',                true],
                'mhbaby_infobar_shipping_url'           => ['Envío – Enlace (vacío = URL de Envíos)',             '', false],
                'mhbaby_infobar_conditions_title'       => ['Condiciones – Título',             'Condiciones de compra',                                                           false],
                'mhbaby_infobar_returns'                => ['Condiciones – Texto',              'Envíos gratis por compras superiores a 120€ (España) 150€ (Europa).',             true],
                'mhbaby_infobar_conditions_url'         => ['Condiciones – Enlace (vacío = URL de Condiciones)',  '', false],
            ],
        ],
        'footer' => [
            'title'  => 'Pie de página',
            'fields' => [
                'mhbaby_footer_brand'          => ['Texto de marca',              "m&h es una marca de moda infantil española. Nuestras colecciones abarcan principalmente bebé y niño hasta los 5 años, en un estilo clásico, sencillo y con precios asequibles.", true],
                'mhbaby_footer_col1_title'     => ['Columna 1 – Título',          'Tienda Online',    false],
                'mhbaby_footer_col2_title'     => ['Columna 2 – Título',          'Guía de compra',   false],
                'mhbaby_footer_col3_title'     => ['Columna 3 – Título',          'm&h',              false],
                'mhbaby_footer_col4_title'     => ['Columna 4 – Título',          'Síguenos',         false],
                'mhbaby_footer_guia_url'       => ['URL: Guía de tallas',         '#',                false],
                'mhbaby_footer_faq_url'        => ['URL: Preguntas frecuentes',   '#',                false],
                'mhbaby_footer_conditions_url' => ['URL: Condiciones de compra',  '#',                false],
                'mhbaby_footer_privacy_url'    => ['URL: Política de privacidad', '#',                false],
                'mhbaby_footer_legal_url'      => ['URL: Aviso Legal',            '#',                false],
                'mhbaby_footer_cookies_url'    => ['URL: Cookies',                '#',                false],
                'mhbaby_footer_envios_url'     => ['URL: Envíos',                 '#',                false],
                'mhbaby_footer_donde_url'      => ['URL: Dónde estamos',          '/contacto/#donde-estamos', false],
                'mhbaby_footer_contact_url'    => ['URL: Contacto',               '/contacto/#formulario',    false],
                'mhbaby_footer_facebook_url'   => ['URL: Facebook',               '#',                false],
                'mhbaby_footer_instagram_url'  => ['URL: Instagram',              '#',                false],
                'mhbaby_whatsapp_number'       => ['Número de WhatsApp',          '653950572',        false],
            ],
        ],
        'producto' => [
            'title'  => 'Textos de producto',
            'fields' => [
                'mhbaby_btn_add_cart'       => ['Botón "Añadir a la cesta"',            'AÑADIR',                                                                              false],
                'mhbaby_btn_size_guide'     => ['Enlace "Guía de tallas"',              'GUÍA DE TALLAS',                                                                      false],
                'mhbaby_btn_notify_prefix'  => ['Aviso stock – texto fijo',             '¿No está disponible?',                                                                false],
                'mhbaby_btn_notify_link'    => ['Aviso stock – texto enlace',           'Te avisamos',                                                                         false],
                'mhbaby_product_selecciona' => ['Selector talla – etiqueta',            'Selecciona',                                                                          false],
                'mhbaby_product_tambien'    => ['Título "Te puede interesar"',          'Te puede interesar',                                                                  false],
                'mhbaby_shipping_info'      => ['Acordeón "Método de envío" – texto',   'Envíos gratuitos a partir de 120€ en España y 150€ en Europa.',                       true],
                'mhbaby_returns_info'       => ['Acordeón "Devoluciones" – texto',      'Devoluciones gratuitas en 30 días.',                                                  true],
            ],
        ],
        'regalo' => [
            'title'  => 'Regalo (checkout)',
            'fields' => [
                'mhbaby_gift_title'          => ['Título del apartado',                   '¿Es para regalo?', false],
                'mhbaby_gift_wrap_price'     => ['Precio del envoltorio (€, 0 = gratis)', '0',                false],
                'mhbaby_gift_note_max_words' => ['Máx. palabras de la nota',             '30',               false],
            ],
        ],
    ];
}

function mhbaby_render_contenidos_page(): void {
    $sections = mhbaby_global_fields();
    $saved = false;

    if (isset($_POST['_mhbaby_nonce']) && check_admin_referer('mhbaby_save_contenidos', '_mhbaby_nonce')) {
        foreach ($sections as $sec) {
            foreach ($sec['fields'] as $key => [$label, $default, $is_textarea]) {
                $raw = isset($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
                update_option($key, $is_textarea ? sanitize_textarea_field($raw) : sanitize_text_field($raw), false);
            }
        }
        $saved = true;
    }
    ?>
    <div class="wrap">
        <h1 style="display:flex;align-items:center;gap:8px">
            <span class="dashicons dashicons-editor-textcolor" style="font-size:28px;width:28px;height:28px"></span>
            Contenidos M&H Baby
        </h1>
        <p style="color:#666">Los cambios se aplican en el sitio inmediatamente al guardar.</p>

        <?php if ($saved): ?>
            <div class="notice notice-success is-dismissible"><p><strong>Textos guardados correctamente.</strong></p></div>
        <?php endif; ?>

        <form method="post" style="margin-top:20px">
            <?php wp_nonce_field('mhbaby_save_contenidos', '_mhbaby_nonce'); ?>

            <div style="display:flex;gap:20px;flex-wrap:wrap;align-items:flex-start">
            <?php foreach ($sections as $sec_key => $sec): ?>
                <div style="background:#fff;border:1px solid #c3c4c7;border-radius:4px;padding:20px 24px;min-width:320px;flex:1">
                    <h2 style="margin-top:0;padding-bottom:12px;border-bottom:1px solid #eee"><?= esc_html($sec['title']); ?></h2>
                    <table class="form-table" style="margin:0">
                    <?php foreach ($sec['fields'] as $key => [$label, $default, $is_textarea]): ?>
                        <?php $current = mhbaby_opt($key, $default); ?>
                        <tr>
                            <th scope="row" style="width:160px;padding:8px 10px 8px 0;font-weight:500"><?= esc_html($label); ?></th>
                            <td style="padding:6px 0">
                                <?php if ($is_textarea): ?>
                                    <textarea name="<?= esc_attr($key); ?>" rows="3" style="width:100%;font-family:inherit"><?= esc_textarea($current); ?></textarea>
                                <?php else: ?>
                                    <input type="text" name="<?= esc_attr($key); ?>" value="<?= esc_attr($current); ?>" style="width:100%">
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </table>
                </div>
            <?php endforeach; ?>
            </div>

            <p style="margin-top:24px">
                <?php submit_button('Guardar cambios', 'primary', 'submit', false); ?>
            </p>
        </form>
    </div>
    <?php
}

// ── 7. WOOCOMMERCE: add custom bg field to category edit screen ───────────────

add_action('product_cat_add_form_fields', function (): void {
    ?>
    <div class="form-field">
        <label>
            <input type="checkbox" name="mhbaby_main_cat" value="yes">
            Categoría principal (home)
        </label>
        <p>Mostrar en la sección "Categorías principales" de la home.</p>
    </div>
    <?php
});

add_action('product_cat_edit_form_fields', function (\WP_Term $term): void {
    $bg       = get_term_meta($term->term_id, 'mhbaby_bg', true);
    $main_cat = get_term_meta($term->term_id, 'mhbaby_main_cat', true);
    ?>
    <tr class="form-field">
        <th scope="row"><label for="mhbaby_bg">Fondo (CSS)</label></th>
        <td>
            <input type="text" name="mhbaby_bg" id="mhbaby_bg" value="<?= esc_attr($bg); ?>" />
            <p class="description">Gradiente o color CSS para cuando no hay imagen. Ej: <code>linear-gradient(145deg,#dce8f4,#b8cfe8)</code></p>
        </td>
    </tr>
    <tr class="form-field">
        <th scope="row"><label for="mhbaby_main_cat">Categoría principal (home)</label></th>
        <td>
            <input type="checkbox" name="mhbaby_main_cat" id="mhbaby_main_cat" value="yes" <?= checked($main_cat, 'yes', false); ?>>
            <p class="description">Mostrar en la sección "Categorías principales" de la home.</p>
        </td>
    </tr>
    <?php
});

add_action('created_product_cat', function (int $term_id): void {
    update_term_meta($term_id, 'mhbaby_main_cat', isset($_POST['mhbaby_main_cat']) ? 'yes' : 'no');
});

add_action('edited_product_cat', function (int $term_id): void {
    // Solo desde el formulario completo de "Editar categoría" (trae mhbaby_bg).
    // La "Edición rápida" del listado no trae estos campos y desmarcaba
    // "Categoría principal (home)".
    if (!isset($_POST['mhbaby_bg'])) return;
    update_term_meta($term_id, 'mhbaby_bg', sanitize_text_field($_POST['mhbaby_bg']));
    update_term_meta($term_id, 'mhbaby_main_cat', isset($_POST['mhbaby_main_cat']) ? 'yes' : 'no');
});


// ── 8. HOMEPAGE FEATURED: checkboxes en la pestaña General del producto ───────

add_action('admin_enqueue_scripts', function (string $hook): void {
    if (!in_array($hook, ['post.php', 'post-new.php'], true)) return;
    if (get_post_type() !== 'product') return;
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');
    wp_add_inline_script('wp-color-picker', 'jQuery(function($){ $(".mhbaby-badge-color").wpColorPicker(); });');
});

add_action('woocommerce_product_options_general_product_data', function (): void {
    global $post;
    echo '<div class="options_group mhbaby-home-options">';
    echo '<p class="form-field"><strong style="display:block;padding:6px 12px 2px;font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:#777;">Secciones Home M&amp;H Baby</strong></p>';
    woocommerce_wp_text_input([
        'id'          => '_mhbaby_badge_text',
        'label'       => 'Etiqueta',
        'placeholder' => 'Ej: NUEVO, OFERTA, EDICIÓN LIMITADA...',
        'description' => 'Texto de la etiqueta que sale sobre la foto del producto, con el perrito al lado. Vacío = sin etiqueta propia (si el producto está en oferta, seguirá saliendo "REBAJAS" automáticamente).',
        'desc_tip'    => false,
    ]);
    ?>
    <p class="form-field _mhbaby_badge_color_field">
        <label for="_mhbaby_badge_color">Color de la etiqueta</label>
        <input type="text" class="mhbaby-badge-color" name="_mhbaby_badge_color" id="_mhbaby_badge_color"
               value="<?= esc_attr(get_post_meta($post->ID, '_mhbaby_badge_color', true) ?: '#B1C1B4'); ?>" />
    </p>
    <?php
    woocommerce_wp_checkbox([
        'id'          => '_mhbaby_home_featured',
        'label'       => 'Producto destacado',
        'description' => 'Aparece en "Productos destacados" de la home (máx. 5 más recientes)',
    ]);
    // Activado por defecto: si no se ha guardado nunca este campo (producto ya
    // existente, creado antes de que existiera esta casilla), se muestra marcado.
    $notify_value = get_post_meta($post->ID, '_mhbaby_notify_enabled', true) !== 'no' ? 'yes' : 'no';
    woocommerce_wp_checkbox([
        'id'          => '_mhbaby_notify_enabled',
        'value'       => $notify_value,
        'label'       => '"Te avisamos"',
        'description' => 'Muestra el aviso "¿No está disponible? Te avisamos" en la ficha de producto. Activado por defecto — desmárcalo en los productos de temporada/descatalogados donde no tenga sentido.',
    ]);
    echo '</div>';
});

add_action('woocommerce_process_product_meta', function (int $post_id): void {
    update_post_meta($post_id, '_mhbaby_badge_text',      isset($_POST['_mhbaby_badge_text']) ? sanitize_text_field(wp_unslash($_POST['_mhbaby_badge_text'])) : '');
    update_post_meta($post_id, '_mhbaby_badge_color',     isset($_POST['_mhbaby_badge_color']) ? sanitize_hex_color(wp_unslash($_POST['_mhbaby_badge_color'])) : '');
    update_post_meta($post_id, '_mhbaby_home_featured',   isset($_POST['_mhbaby_home_featured'])   ? 'yes' : 'no');
    update_post_meta($post_id, '_mhbaby_notify_enabled',  isset($_POST['_mhbaby_notify_enabled'])  ? 'yes' : 'no');
});

// ── 9. LOOKS: metaboxes de admin ───────────────────────────────────────────────

add_action('add_meta_boxes_mhbaby_look', function (\WP_Post $post): void {
    add_meta_box('mhbaby_look_products', 'Productos del look', 'mhbaby_render_look_products_box', 'mhbaby_look', 'normal', 'high');
    add_meta_box('mhbaby_look_price', 'Precio del look', 'mhbaby_render_look_price_box', 'mhbaby_look', 'side', 'default');
});

function mhbaby_render_look_products_box(\WP_Post $post): void {
    wp_nonce_field('mhbaby_look_save', 'mhbaby_look_nonce');
    $product_ids = array_filter(array_map('intval', mhbaby_get_meta_array($post->ID, '_mhbaby_look_products')));
    ?>
    <p class="description">Busca y añade de 2 a 6 productos que formarán este look.</p>
    <select class="wc-product-search" multiple="multiple" style="width:100%;"
            id="mhbaby_look_products" name="mhbaby_look_products[]"
            data-placeholder="Busca productos…"
            data-action="woocommerce_json_search_products_and_variations">
        <?php foreach ($product_ids as $pid):
            $p = wc_get_product($pid);
            if (!$p) continue;
        ?>
            <option value="<?= esc_attr($pid); ?>" selected="selected"><?= wp_kses_post($p->get_formatted_name()); ?></option>
        <?php endforeach; ?>
    </select>
    <?php
}

function mhbaby_render_look_price_box(\WP_Post $post): void {
    $mode     = get_post_meta($post->ID, '_mhbaby_look_price_mode', true) ?: 'sum';
    $price    = get_post_meta($post->ID, '_mhbaby_look_price', true);
    $products = mhbaby_get_look_products($post->ID);
    $sum      = mhbaby_sum_products_price($products);
    ?>
    <p>
        <label>
            <input type="radio" name="mhbaby_look_price_mode" value="sum" <?= checked($mode, 'sum', false); ?> class="mhbaby-look-price-mode">
            Suma de los productos
        </label><br>
        <span style="color:#777;margin-left:22px;">Actualmente: <?= wc_price($sum); ?></span>
    </p>
    <p>
        <label>
            <input type="radio" name="mhbaby_look_price_mode" value="custom" <?= checked($mode, 'custom', false); ?> class="mhbaby-look-price-mode">
            Precio personalizado
        </label>
    </p>
    <p class="mhbaby-look-custom-price" style="<?= $mode === 'custom' ? '' : 'display:none;'; ?>">
        <input type="number" step="0.01" min="0" name="mhbaby_look_price" value="<?= esc_attr($price); ?>" style="width:100%;" placeholder="0.00">
    </p>
    <script>
    (function () {
        var radios = document.querySelectorAll('.mhbaby-look-price-mode');
        var priceField = document.querySelector('.mhbaby-look-custom-price');
        radios.forEach(function (r) {
            r.addEventListener('change', function () {
                var custom = document.querySelector('.mhbaby-look-price-mode[value="custom"]').checked;
                priceField.style.display = custom ? '' : 'none';
            });
        });
    })();
    </script>
    <?php
}

add_action('save_post_mhbaby_look', function (int $post_id): void {
    if (!isset($_POST['mhbaby_look_nonce']) || !wp_verify_nonce($_POST['mhbaby_look_nonce'], 'mhbaby_look_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    $ids = isset($_POST['mhbaby_look_products']) ? array_map('intval', (array) $_POST['mhbaby_look_products']) : [];
    update_post_meta($post_id, '_mhbaby_look_products', $ids);

    $mode = (isset($_POST['mhbaby_look_price_mode']) && $_POST['mhbaby_look_price_mode'] === 'custom') ? 'custom' : 'sum';
    update_post_meta($post_id, '_mhbaby_look_price_mode', $mode);
    update_post_meta($post_id, '_mhbaby_look_price', isset($_POST['mhbaby_look_price']) ? (float) $_POST['mhbaby_look_price'] : 0);
});

// ── 9b. LOOKS: helpers ──────────────────────────────────────────────────────

/**
 * Real, still-existing WC_Product objects that make up a look.
 * @return WC_Product[]
 */
function mhbaby_get_look_products(int $look_id): array {
    $ids = array_filter(array_map('intval', mhbaby_get_meta_array($look_id, '_mhbaby_look_products')));
    $products = [];
    foreach ($ids as $id) {
        $p = wc_get_product($id);
        if ($p) $products[] = $p;
    }
    return $products;
}

/**
 * Sum of each product's current selling price (variation min price for variables).
 * @param WC_Product[] $products
 */
function mhbaby_sum_products_price(array $products): float {
    $sum = 0.0;
    foreach ($products as $p) {
        $sum += (float) ($p->is_type('variable') ? $p->get_variation_price('min', true) : $p->get_price());
    }
    return $sum;
}

/**
 * The look's selling price: sum of components, or the admin-set custom price.
 * @param WC_Product[]|null $products pass to avoid re-querying if already loaded
 */
function mhbaby_get_look_price(int $look_id, ?array $products = null): float {
    $products = $products ?? mhbaby_get_look_products($look_id);
    $sum  = mhbaby_sum_products_price($products);
    $mode = get_post_meta($look_id, '_mhbaby_look_price_mode', true) ?: 'sum';
    if ($mode === 'custom') {
        $custom = (float) get_post_meta($look_id, '_mhbaby_look_price', true);
        return $custom > 0 ? $custom : $sum;
    }
    return $sum;
}

/**
 * Look card for the product-grid — same markup/classes as mhbaby_product_card()
 * so it looks identical in the grid without any extra CSS.
 */
function mhbaby_look_card(int $look_id): void {
    $products = mhbaby_get_look_products($look_id);
    if (empty($products)) return;

    $name    = get_the_title($look_id);
    $link    = get_permalink($look_id);
    $img_url = get_the_post_thumbnail_url($look_id, 'mhbaby-card');
    $sum     = mhbaby_sum_products_price($products);
    $price   = mhbaby_get_look_price($look_id, $products);
    $on_sale = $price < $sum - 0.001;
    $bg      = mhbaby_cat_bg(0, $look_id % 12);
    ?>
    <a href="<?= esc_url($link); ?>" class="product-card">
        <div class="product-card__img" style="background:<?= esc_attr($bg); ?>">
            <?php if ($img_url): ?>
                <img src="<?= esc_url($img_url); ?>" alt="<?= esc_attr($name); ?>" loading="lazy">
            <?php endif; ?>
            <?php if ($on_sale): ?>
                <div class="product-card__badge badge--rebajas">
                    <span>REBAJAS</span>
                    <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/etiqueta-perro.png'); ?>" alt="" class="badge-tag" style="height:46px;width:auto;flex-shrink:0;margin-left:-14px">
                </div>
            <?php endif; ?>
        </div>
        <p class="product-card__name"><?= esc_html($name); ?></p>
        <div class="product-card__price">
            <?php if ($on_sale): ?>
                <span class="price-orig"><?= wc_price($sum); ?></span>
            <?php endif; ?>
            <span class="price-cur <?= $on_sale ? 'price-cur--sale' : ''; ?>"><?= wc_price($price); ?></span>
        </div>
    </a>
    <?php
}

// ── 9c. LOOKS: añadir al carrito varios productos a la vez ─────────────────────

add_action('template_redirect', function (): void {
    if (empty($_POST['mhbaby_add_look'])) return;
    if (!isset($_POST['mhbaby_add_look_nonce']) || !wp_verify_nonce($_POST['mhbaby_add_look_nonce'], 'mhbaby_add_look')) return;
    if (!function_exists('WC') || !WC()->cart) return;

    $look_id = (int) $_POST['mhbaby_add_look'];
    $items   = (isset($_POST['mhbaby_look_item']) && is_array($_POST['mhbaby_look_item'])) ? $_POST['mhbaby_look_item'] : [];
    $added   = false;

    foreach ($items as $product_id => $data) {
        if (empty($data['include'])) continue; // checkbox del producto desmarcado

        $product_id = (int) $product_id;
        if (!wc_get_product($product_id)) continue;

        $variation_id = isset($data['variation_id']) ? (int) $data['variation_id'] : 0;
        $attributes   = [];
        if ($variation_id) {
            $variation = wc_get_product($variation_id);
            if ($variation instanceof WC_Product_Variation) {
                $attributes = $variation->get_variation_attributes();
            }
        }

        if (WC()->cart->add_to_cart($product_id, 1, $variation_id, $attributes, ['mhbaby_look_id' => $look_id])) {
            $added = true;
        }
    }

    if ($added) {
        wp_safe_redirect(wc_get_cart_url());
        exit;
    }
});

// Muestra a qué look pertenece cada línea del carrito
add_filter('woocommerce_get_item_data', function (array $item_data, array $cart_item): array {
    if (empty($cart_item['mhbaby_look_id'])) return $item_data;
    $title = get_the_title((int) $cart_item['mhbaby_look_id']);
    if ($title) {
        $item_data[] = ['name' => 'Look', 'value' => esc_html($title)];
    }
    return $item_data;
}, 10, 2);

/**
 * Si el modo de precio del look es "custom" y TODOS sus productos siguen en
 * el carrito, ajusta el total con una fee (puede ser negativa) para que la
 * suma de esas líneas coincida con el precio del look. Si el cliente quita
 * alguno de los productos, el grupo deja de estar completo y la fee no se
 * aplica: esas prendas pasan a cobrarse a su precio normal, sin descuento.
 */
add_action('woocommerce_cart_calculate_fees', function (\WC_Cart $cart): void {
    if (is_admin() && !defined('DOING_AJAX')) return;

    $groups = [];
    foreach ($cart->get_cart() as $item) {
        if (empty($item['mhbaby_look_id'])) continue;
        $groups[(int) $item['mhbaby_look_id']][] = $item;
    }

    foreach ($groups as $look_id => $items) {
        $mode = get_post_meta($look_id, '_mhbaby_look_price_mode', true) ?: 'sum';
        if ($mode !== 'custom') continue;

        $configured_ids = array_unique(array_filter(array_map('intval', mhbaby_get_meta_array($look_id, '_mhbaby_look_products'))));
        $present_ids    = array_unique(array_map(fn($it) => (int) $it['product_id'], $items));
        if (array_diff($configured_ids, $present_ids)) continue; // falta algún producto: precio normal

        $sum_in_cart = array_sum(array_map(fn($it) => (float) $it['line_subtotal'], $items));
        $look_price  = mhbaby_get_look_price($look_id);
        $delta       = round($look_price - $sum_in_cart, 2);

        if (abs($delta) > 0.001) {
            $cart->add_fee('Precio de pack: ' . get_the_title($look_id), $delta, false);
        }
    }
}, 20, 1);

// ── 9d. LOOKS: mapa de categorías con looks (para "Compra por look" en el menú) ─

/**
 * Recalcula qué categorías de producto (incluidos los ancestros de cada una)
 * tienen al menos un look cuyos productos pertenecen a ellas, y lo guarda en
 * una option para no recorrer todos los looks en cada carga de página.
 * @return array<int,int[]> term_id => [look_id, ...]
 */
function mhbaby_rebuild_look_category_map(): array {
    $map = [];
    $look_ids = get_posts([
        'post_type'      => 'mhbaby_look',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ]);

    foreach ($look_ids as $look_id) {
        $cat_ids = [];
        foreach (mhbaby_get_look_products($look_id) as $p) {
            foreach (wc_get_product_term_ids($p->get_id(), 'product_cat') as $tid) {
                $cat_ids[$tid] = true;
                foreach (get_ancestors($tid, 'product_cat') as $aid) {
                    $cat_ids[$aid] = true;
                }
            }
        }
        foreach (array_keys($cat_ids) as $tid) {
            $map[$tid][] = $look_id;
        }
    }

    update_option('mhbaby_look_category_map', $map, false);
    return $map;
}

function mhbaby_get_look_category_map(): array {
    $map = get_option('mhbaby_look_category_map', null);
    return is_array($map) ? $map : mhbaby_rebuild_look_category_map();
}

function mhbaby_cat_has_looks(int $term_id): bool {
    $map = mhbaby_get_look_category_map();
    return !empty($map[$term_id]);
}

function mhbaby_looks_url_for_category(WP_Term $term): string {
    return add_query_arg('look_cat', $term->term_id, get_post_type_archive_link('mhbaby_look'));
}

add_action('save_post_mhbaby_look', 'mhbaby_rebuild_look_category_map', 20);
add_action('trashed_post', function (int $post_id): void {
    if (get_post_type($post_id) === 'mhbaby_look') mhbaby_rebuild_look_category_map();
});
add_action('before_delete_post', function (int $post_id): void {
    if (get_post_type($post_id) === 'mhbaby_look') mhbaby_rebuild_look_category_map();
});

// Filtra el archivo de looks a los de una categoría cuando se llega desde
// el enlace "Compra por look" del menú (?look_cat={term_id}).
add_action('pre_get_posts', function (\WP_Query $q): void {
    if (is_admin() || !$q->is_main_query() || !$q->is_post_type_archive('mhbaby_look')) return;
    if (empty($_GET['look_cat'])) return;

    $term_id = (int) $_GET['look_cat'];
    $map     = mhbaby_get_look_category_map();
    $ids     = $map[$term_id] ?? [];
    $q->set('post__in', empty($ids) ? [0] : $ids);
});

// ── 10. AVISOS DE STOCK — "Te avisamos" como popup en vez de mailto ────────────

/**
 * Modal compartido de "Te avisamos", incluido una vez por página (ficha de
 * producto normal y tarjeta regalo). El botón que lo abre (.notify-trigger)
 * lleva data-product-id/data-product-name; el JS de main.js rellena el resto.
 */
function mhbaby_render_notify_modal(): void {
    static $rendered = false;
    if ($rendered) return; // por si la plantilla lo necesitara más de una vez
    $rendered = true;
    ?>
    <div id="notifyModal" class="notify-modal" hidden role="dialog" aria-modal="true" aria-label="Avísame cuando esté disponible">
        <div class="notify-modal__backdrop" id="notifyModalBackdrop"></div>
        <div class="notify-modal__box">
            <button type="button" class="notify-modal__close" id="notifyModalClose" aria-label="Cerrar">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M12 4 4 12M4 4l8 8" stroke="#40361F" stroke-width="1.5" stroke-linecap="round"/></svg>
            </button>
            <h3 class="notify-modal__title">Te avisamos</h3>
            <p class="notify-modal__desc" id="notifyModalDesc"></p>
            <form class="notify-modal__form" id="notifyForm">
                <input type="hidden" name="product_id" id="notifyProductId" value="">
                <input type="email" name="email" id="notifyEmail" class="notify-modal__input" placeholder="Tu email" required>
                <button type="submit" class="notify-modal__submit ripple-btn" data-ripple-color="#D3C4AE" data-ripple-text="#40361F"><span>Avísame</span></button>
            </form>
            <p class="notify-modal__success" hidden>¡Listo! Te avisaremos en cuanto esté disponible.</p>
            <p class="notify-modal__error" hidden></p>
        </div>
    </div>
    <?php
}

/**
 * Registra un email para que se le avise cuando el producto vuelva a tener stock.
 */
add_action('wp_ajax_mhbaby_notify_signup', 'mhbaby_handle_notify_signup');
add_action('wp_ajax_nopriv_mhbaby_notify_signup', 'mhbaby_handle_notify_signup');
function mhbaby_handle_notify_signup(): void {
    check_ajax_referer('mhbaby', 'nonce');

    $product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
    $email      = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';

    if (!$product_id || !wc_get_product($product_id)) {
        wp_send_json_error(['message' => 'Producto no válido.']);
    }
    if (!$email || !is_email($email)) {
        wp_send_json_error(['message' => 'Introduce un email válido.']);
    }

    $email  = strtolower($email);
    $emails = mhbaby_get_meta_array($product_id, '_mhbaby_notify_emails');
    if (!in_array($email, $emails, true)) {
        $emails[] = $email;
        update_post_meta($product_id, '_mhbaby_notify_emails', $emails);
    }

    wp_send_json_success(['message' => 'Registrado.']);
}

/**
 * Añadir al carrito por AJAX (ficha de producto normal): así el botón
 * "AÑADIR" no recarga la página, y podemos actualizar al momento la
 * burbuja del icono de la cesta y el mini-carrito flotante.
 */
add_action('wp_ajax_mhbaby_add_to_cart', 'mhbaby_ajax_add_to_cart');
add_action('wp_ajax_nopriv_mhbaby_add_to_cart', 'mhbaby_ajax_add_to_cart');

// El botón "AÑADIR" envía add-to-cart=ID, y WooCommerce, al ver ese campo,
// añade el producto él solo (WC_Form_Handler, en wp_loaded, también en
// admin-ajax.php). Luego mhbaby_ajax_add_to_cart lo añadía otra vez y salían
// 2 unidades. Aquí, solo en nuestra petición AJAX, se pasa el ID a product_id
// y se quita add-to-cart antes de que WooCommerce lo vea. Las tarjetas regalo
// (YITH) siguen su propio flujo y no se tocan.
add_action('wp_loaded', function (): void {
    if (!wp_doing_ajax() || ($_REQUEST['action'] ?? '') !== 'mhbaby_add_to_cart' || !isset($_REQUEST['add-to-cart'])) return;
    $id = absint($_REQUEST['add-to-cart']);
    $product = $id ? wc_get_product($id) : null;
    if ($product && $product->is_type('gift-card')) return;
    if (!isset($_POST['product_id'])) $_POST['product_id'] = $id;
    unset($_REQUEST['add-to-cart'], $_POST['add-to-cart'], $_GET['add-to-cart']);
}, 1);

/**
 * Cambiar las unidades de una línea desde el mini-carrito (botones − / +).
 * qty = 0 quita la línea. No deja pasar del stock disponible.
 */
add_action('wp_ajax_mhbaby_update_cart_qty', 'mhbaby_ajax_update_cart_qty');
add_action('wp_ajax_nopriv_mhbaby_update_cart_qty', 'mhbaby_ajax_update_cart_qty');
function mhbaby_ajax_update_cart_qty(): void {
    check_ajax_referer('mhbaby', 'nonce');
    if (!function_exists('WC') || !WC()->cart) {
        wp_send_json_error(['message' => 'No se pudo acceder al carrito.']);
    }
    $key  = wc_clean(wp_unslash($_POST['key'] ?? ''));
    $qty  = max(0, (int) ($_POST['qty'] ?? 0));
    $item = $key !== '' ? WC()->cart->get_cart_item($key) : [];
    $message = '';

    if (!$item) {
        $message = 'Este producto ya no estaba en el carrito.';
    } else {
        if ($qty > 0) {
            $max = (int) $item['data']->get_max_purchase_quantity();
            if ($max > 0 && $qty > $max) {
                $qty     = $max;
                $message = sprintf(_n('Solo queda %d unidad de este producto.', 'Solo quedan %d unidades de este producto.', $max), $max);
            }
        }
        WC()->cart->set_quantity($key, $qty, true);
    }

    wp_send_json_success([
        'count'    => WC()->cart->get_cart_contents_count(),
        'miniCart' => mhbaby_get_mini_cart_html(),
        'message'  => $message,
    ]);
}
function mhbaby_ajax_add_to_cart(): void {
    check_ajax_referer('mhbaby', 'nonce');

    if (!function_exists('WC') || !WC()->cart) {
        wp_send_json_error(['message' => 'No se pudo acceder al carrito.']);
    }

    // Los productos simples mandan el ID en "add-to-cart" (el botón submit),
    // no en "product_id" (ese solo lo añaden los formularios de variables).
    if (isset($_POST['product_id'])) {
        $product_id = absint($_POST['product_id']);
    } elseif (isset($_POST['add-to-cart'])) {
        $product_id = absint($_POST['add-to-cart']);
    } else {
        $product_id = 0;
    }
    $variation_id = isset($_POST['variation_id']) ? absint($_POST['variation_id']) : 0;
    $quantity     = isset($_POST['quantity']) ? wc_stock_amount(wp_unslash($_POST['quantity'])) : 1;

    $product = $product_id ? wc_get_product($product_id) : false;
    if (!$product) {
        wp_send_json_error(['message' => 'Este producto ya no está disponible.']);
    }

    // Atributos elegidos (attribute_xxx=slug), para productos variables.
    $variation_attributes = [];
    foreach ($_POST as $key => $val) {
        if (strpos($key, 'attribute_') === 0) {
            $variation_attributes[wc_clean(wp_unslash($key))] = wc_clean(wp_unslash($val));
        }
    }

    if ($product->is_type('variable')) {
        if (!$variation_id) {
            wp_send_json_error(['message' => 'Elige todas las opciones antes de añadir el producto.']);
        }
        foreach ($variation_attributes as $slug) {
            if ($slug === '') {
                wp_send_json_error(['message' => 'Elige todas las opciones antes de añadir el producto.']);
            }
        }
    }

    $passed_validation = apply_filters('woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variation_attributes);
    if (!$passed_validation) {
        wp_send_json_error(['message' => mhbaby_shift_error_notice()]);
    }

    $cart_item_key = WC()->cart->add_to_cart($product_id, $quantity, $variation_id ?: 0, $variation_attributes);
    if (!$cart_item_key) {
        wp_send_json_error(['message' => mhbaby_shift_error_notice()]);
    }

    wp_send_json_success([
        'count'     => WC()->cart->get_cart_contents_count(),
        'miniCart'  => mhbaby_get_mini_cart_html(),
    ]);
}

/**
 * Saca el primer aviso de error de WooCommerce en texto plano (para
 * devolverlo en la respuesta AJAX) y limpia la cola de avisos.
 */
function mhbaby_shift_error_notice(): string {
    $notices = wc_get_notices('error');
    wc_clear_notices();
    return !empty($notices[0]['notice']) ? wp_strip_all_tags($notices[0]['notice']) : 'No se ha podido añadir el producto al carrito.';
}

/**
 * HTML del contenido del mini-carrito flotante — se usa tanto al cargar la
 * página (footer.php) como para refrescarlo tras un añadido por AJAX.
 */
function mhbaby_get_mini_cart_html(): string {
    if (!function_exists('WC') || !WC()->cart) return '';
    ob_start();

    if (WC()->cart->is_empty()):
        ?>
        <p class="mini-cart__empty">Tu carrito está vacío.</p>
        <?php
    else:
        ?>
        <ul class="mini-cart__items">
            <?php foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item):
                $_product = $cart_item['data'];
                if (!$_product || !$_product->exists() || $cart_item['quantity'] <= 0) continue;
                $permalink = $_product->is_visible() ? $_product->get_permalink($cart_item) : '';
            ?>
                <li class="mini-cart__item">
                    <a href="<?= esc_url($permalink); ?>" class="mini-cart__item-img"><?= $_product->get_image('mhbaby-card'); ?></a>
                    <div class="mini-cart__item-info">
                        <a href="<?= esc_url($permalink); ?>" class="mini-cart__item-name"><?= esc_html($_product->get_name()); ?></a>
                        <?= wc_get_formatted_cart_item_data($cart_item); ?>
                        <?php
                        $mc_qty = (int) $cart_item['quantity'];
                        $mc_max = (int) $_product->get_max_purchase_quantity();
                        ?>
                        <div class="mini-cart__item-qty">
                            <div class="mini-cart__qty" data-key="<?= esc_attr($cart_item_key); ?>" data-qty="<?= $mc_qty; ?>">
                                <button type="button" class="mini-cart__qty-btn" data-delta="-1" aria-label="Quitar una unidad">−</button>
                                <span class="mini-cart__qty-num" aria-live="polite"><?= $mc_qty; ?></span>
                                <button type="button" class="mini-cart__qty-btn" data-delta="1" aria-label="Añadir una unidad"<?= ($mc_max > 0 && $mc_qty >= $mc_max) ? ' disabled title="No hay más unidades disponibles"' : ''; ?>>+</button>
                            </div>
                            <span class="mini-cart__item-price">× <?= wc_price($_product->get_price()); ?></span>
                        </div>
                    </div>
                    <a href="<?= esc_url(wc_get_cart_remove_url($cart_item_key)); ?>" class="mini-cart__item-remove" aria-label="Quitar este producto">&times;</a>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="mini-cart__subtotal">
            <span>Subtotal</span>
            <span><?= WC()->cart->get_cart_subtotal(); ?></span>
        </div>
        <a href="<?= esc_url(wc_get_cart_url()); ?>" class="mini-cart__btn mini-cart__btn--outline ripple-btn" data-ripple-color="#D3C4AE" data-ripple-text="#40361F"><span>Ver carrito</span></a>
        <a href="<?= esc_url(wc_get_checkout_url()); ?>" class="mini-cart__btn mini-cart__btn--dark ripple-btn" data-ripple-color="#D3C4AE" data-ripple-text="#40361F"><span>Finalizar compra</span></a>
        <?php
    endif;

    return ob_get_clean();
}

/**
 * "Cargar más" del listado de tienda/categoría (scroll infinito en vez de
 * paginación clásica: ver MHBABY_PRODUCTS_PER_PAGE y el hook
 * woocommerce_product_query más arriba, que aplica los mismos filtros de
 * talla/oferta tanto aquí como en la carga inicial de la página).
 */
add_action('wp_ajax_mhbaby_load_more_products', 'mhbaby_ajax_load_more_products');
add_action('wp_ajax_nopriv_mhbaby_load_more_products', 'mhbaby_ajax_load_more_products');
function mhbaby_ajax_load_more_products(): void {
    check_ajax_referer('mhbaby', 'nonce');

    $page       = max(1, (int) ($_POST['mhbaby_page'] ?? 1));
    $cat_slug   = isset($_POST['cat_slug']) ? sanitize_title(wp_unslash($_POST['cat_slug'])) : '';
    $sort_key   = isset($_POST['orderby']) ? sanitize_text_field(wp_unslash($_POST['orderby'])) : '';
    $sizes      = isset($_POST['filter_size']) ? array_filter((array) $_POST['filter_size']) : [];
    $colors     = isset($_POST['filter_color']) ? array_filter((array) $_POST['filter_color']) : [];
    $on_sale    = !empty($_POST['on_sale']);
    $search     = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';

    // WooCommerce solo aplica su hook woocommerce_product_query (filtros de
    // tienda, ordenación por precio, visibilidad) a la query PRINCIPAL de la
    // página — WC_Query::pre_get_posts() corta con is_main_query(). Como esta
    // es una WP_Query secundaria, hay que replicar aquí lo que necesitamos
    // en vez de depender de ese hook.
    $tax_query = [['taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => 'exclude-from-catalog', 'operator' => 'NOT IN']];
    if ($cat_slug !== '') {
        $tax_query[] = ['taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $cat_slug];
    }
    if (!empty($sizes)) {
        $tax_query[] = ['taxonomy' => 'pa_talla', 'field' => 'slug', 'terms' => array_map('sanitize_title', $sizes)];
    }
    if (!empty($colors)) {
        $tax_query[] = ['taxonomy' => 'pa_color', 'field' => 'slug', 'terms' => array_map('sanitize_title', $colors)];
    }

    $args = [
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'paged'          => $page,
        'posts_per_page' => MHBABY_PRODUCTS_PER_PAGE,
        'tax_query'      => $tax_query,
    ];
    if ($on_sale) {
        $ids = wc_get_product_ids_on_sale();
        $args['post__in'] = empty($ids) ? [0] : $ids;
    }
    if ($search !== '') {
        $args['s'] = mhbaby_search_stem($search);
    }
    if ($sort_key === 'price') {
        $args['orderby'] = 'meta_value_num'; $args['meta_key'] = '_price'; $args['order'] = 'ASC';
    } elseif ($sort_key === 'price-desc') {
        $args['orderby'] = 'meta_value_num'; $args['meta_key'] = '_price'; $args['order'] = 'DESC';
    } elseif ($sort_key === 'date') {
        $args['orderby'] = 'date'; $args['order'] = 'DESC';
    } else {
        $args['orderby'] = 'menu_order title'; $args['order'] = 'ASC';
        // Orden propio de la categoría (Productos → Ordenar productos)
        $cat_term = $cat_slug !== '' ? get_term_by('slug', $cat_slug, 'product_cat') : null;
        if ($cat_term) $args['mhbaby_cat_order'] = $cat_term->term_id;
    }

    $query = new WP_Query($args);

    ob_start();
    while ($query->have_posts()): $query->the_post();
        global $product;
        $product = wc_get_product(get_the_ID());
        mhbaby_product_card(true);
    endwhile;
    wp_reset_postdata();
    $html = ob_get_clean();

    wp_send_json_success([
        'html'    => $html,
        'hasMore' => $page < (int) $query->max_num_pages,
    ]);
}

/**
 * Búsqueda flotante del header: mismo patrón AJAX que el mini-carrito
 * (nonce/URL ya localizados en mhbaby.ajaxUrl/mhbaby.nonce), devuelve el
 * HTML ya montado de los resultados para que el JS solo tenga que
 * insertarlo, sin tener que construir tarjetas de producto en el cliente.
 */
add_action('wp_ajax_mhbaby_search_products', 'mhbaby_ajax_search_products');
add_action('wp_ajax_nopriv_mhbaby_search_products', 'mhbaby_ajax_search_products');
function mhbaby_ajax_search_products(): void {
    check_ajax_referer('mhbaby', 'nonce');

    $term = isset($_POST['term']) ? sanitize_text_field(wp_unslash($_POST['term'])) : '';
    wp_send_json_success(['html' => mhbaby_get_search_results_html($term)]);
}

/**
 * Pasa cada palabra de la búsqueda a su raíz en singular ("vestidos" →
 * "vestido", "pantalones" → "pantalon", "jerseys" → "jersey"). La búsqueda
 * de WordPress es un LIKE '%palabra%' y la colación de la BD ignora tildes,
 * así que con la raíz salen tanto "Vestido" como "Vestidos" o "Pantalón".
 */
function mhbaby_search_stem(string $term): string {
    $words = preg_split('/\s+/u', trim($term), -1, PREG_SPLIT_NO_EMPTY);
    $words = array_map(function (string $w): string {
        if (mb_strlen($w, 'UTF-8') < 4) return $w;
        // "-es" tras consonante (pantalones, calcetines, flores) → se quita entero
        if (preg_match('/^(.+[lnrdzj])es$/iu', $w, $m)) return $m[1];
        // "-s" final (vestidos, camisetas, jerseys) → se quita la s
        if (preg_match('/^(.+)s$/iu', $w, $m)) return $m[1];
        return $w;
    }, $words);
    return implode(' ', $words);
}

// Búsqueda principal de productos (página "Ver todos los resultados").
add_action('pre_get_posts', function (\WP_Query $q): void {
    if (is_admin() || !$q->is_main_query() || !$q->is_search()) return;
    $q->set('s', mhbaby_search_stem((string) $q->get('s')));
});

function mhbaby_get_search_results_html(string $term): string {
    $term = trim($term);
    if ($term === '') return '';

    $query = new WP_Query([
        's'              => mhbaby_search_stem($term),
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => 6,
        'no_found_rows'  => true,
    ]);

    ob_start();

    if (!$query->have_posts()):
        ?>
        <p class="search-panel__empty">No hay resultados para "<?= esc_html($term); ?>".</p>
        <?php
    else:
        ?>
        <ul class="search-panel__list">
            <?php while ($query->have_posts()): $query->the_post();
                $product = wc_get_product(get_the_ID());
                if (!$product) continue;
            ?>
                <li class="search-panel__item">
                    <a href="<?= esc_url(get_permalink()); ?>" class="search-panel__item-link">
                        <span class="search-panel__item-img"><?= $product->get_image('mhbaby-card'); ?></span>
                        <span class="search-panel__item-info">
                            <span class="search-panel__item-name"><?= esc_html($product->get_name()); ?></span>
                            <span class="search-panel__item-price"><?= $product->get_price_html(); ?></span>
                        </span>
                    </a>
                </li>
            <?php endwhile; ?>
        </ul>
        <a href="<?= esc_url(add_query_arg(['s' => $term, 'post_type' => 'product'], home_url('/'))); ?>" class="search-panel__all">
            Ver todos los resultados
        </a>
        <?php
    endif;

    wp_reset_postdata();
    return ob_get_clean();
}

/**
 * Cuando un producto vuelve a estar en stock, avisa por email a quien lo
 * pidió y vacía la lista (así no se vuelve a avisar dos veces).
 */
function mhbaby_maybe_send_stock_notifications(int $product_id, string $status): void {
    if ($status !== 'instock') return;

    $emails = mhbaby_get_meta_array($product_id, '_mhbaby_notify_emails');
    if (empty($emails)) return;

    $name    = get_the_title($product_id);
    $link    = get_permalink($product_id);
    $subject = 'Ya está disponible: ' . $name;
    $body    = "¡Buenas noticias! \"{$name}\" ya está disponible de nuevo.\n\nCómpralo aquí: {$link}";

    foreach ($emails as $email) {
        wp_mail($email, $subject, $body);
    }

    delete_post_meta($product_id, '_mhbaby_notify_emails');
}
add_action('woocommerce_product_set_stock_status', function (int $product_id, string $status): void {
    mhbaby_maybe_send_stock_notifications($product_id, $status);
}, 10, 2);
add_action('woocommerce_variation_set_stock_status', function (int $variation_id, string $status): void {
    $parent_id = wp_get_post_parent_id($variation_id);
    if ($parent_id) mhbaby_maybe_send_stock_notifications($parent_id, $status);
}, 10, 2);

// ── 11. GUÍA DE TALLAS — PDF por producto / categoría / general ───────────────
//
// La guía es un PDF de la biblioteca de medios. La ficha de producto busca
// el PDF en este orden y usa el primero que haya:
//   1. el del propio producto (caja "Guía de tallas" al editar el producto),
//   2. el de sus categorías, empezando por la más concreta y subiendo a sus
//      categorías padre (Productos → Categorías → editar categoría),
//   3. el general (Contenidos M&H → Guía de tallas).
// Si no hay ninguno, "GUÍA DE TALLAS" sigue siendo un enlace a la URL del pie.
// En ordenador el PDF se abre en un popup; en móvil, directamente.
//
// Se guarda el ID del adjunto: _mhbaby_size_guide_pdf (producto),
// mhbaby_size_guide_pdf (categoría) y la opción mhbaby_size_guide_pdf_default.
// (Los campos de texto antiguos _mhbaby_size_guide / mhbaby_size_guide ya no
// se usan.)

/** URL del PDF de un adjunto, o '' si no existe o no es un PDF. */
function mhbaby_size_guide_pdf_url($attachment_id): string {
    $id = (int) $attachment_id;
    if ($id <= 0 || get_post_mime_type($id) !== 'application/pdf') return '';
    return (string) wp_get_attachment_url($id);
}

/** URL del PDF de la guía de tallas para un producto ('' = no hay). */
function mhbaby_get_size_guide(WC_Product $product): string {
    $url = mhbaby_size_guide_pdf_url(get_post_meta($product->get_id(), '_mhbaby_size_guide_pdf', true));
    if ($url !== '') return $url;

    $terms = get_the_terms($product->get_id(), 'product_cat');
    if (is_array($terms)) {
        // Más concreta primero: la que más ancestros tiene.
        usort($terms, fn($a, $b) => count(get_ancestors($b->term_id, 'product_cat')) - count(get_ancestors($a->term_id, 'product_cat')));
        foreach ($terms as $term) {
            foreach (array_merge([$term->term_id], get_ancestors($term->term_id, 'product_cat')) as $tid) {
                $url = mhbaby_size_guide_pdf_url(get_term_meta($tid, 'mhbaby_size_guide_pdf', true));
                if ($url !== '') return $url;
            }
        }
    }

    return mhbaby_size_guide_pdf_url(get_option('mhbaby_size_guide_pdf_default', 0));
}

/**
 * Selector de PDF (biblioteca de medios, solo PDF). $name = campo del
 * formulario donde se guarda el ID del adjunto (vacío = sin PDF).
 */
function mhbaby_size_guide_pdf_field(int $attachment_id, string $name): void {
    $url  = mhbaby_size_guide_pdf_url($attachment_id);
    $file = $url !== '' ? basename((string) get_attached_file($attachment_id)) : '';
    ?>
    <div class="mhbaby-pdf-field" data-mhbaby-pdf>
        <input type="hidden" name="<?= esc_attr($name); ?>" value="<?= $url !== '' ? (int) $attachment_id : ''; ?>">
        <p class="mhbaby-pdf-field__current"<?= $url === '' ? ' hidden' : ''; ?>>
            <span class="dashicons dashicons-pdf" aria-hidden="true"></span>
            <strong class="mhbaby-pdf-field__name"><?= esc_html($file); ?></strong>
            · <a href="<?= esc_url($url); ?>" target="_blank" rel="noopener" class="mhbaby-pdf-field__view">Ver</a>
            · <button type="button" class="button-link mhbaby-pdf-field__remove" style="color:#b32d2e">Quitar</button>
        </p>
        <p class="mhbaby-pdf-field__none"<?= $url !== '' ? ' hidden' : ''; ?>><em>Sin PDF.</em></p>
        <button type="button" class="button mhbaby-pdf-field__pick"><?= $url !== '' ? 'Cambiar PDF' : 'Elegir PDF'; ?></button>
    </div>
    <?php
}

// Biblioteca de medios + JS del selector en las tres pantallas.
add_action('admin_enqueue_scripts', function (string $hook): void {
    $screen = get_current_screen();
    $is_product = in_array($hook, ['post.php', 'post-new.php'], true) && $screen && $screen->post_type === 'product';
    $is_cat     = $hook === 'term.php' && ($_GET['taxonomy'] ?? '') === 'product_cat';
    $is_general = str_ends_with($hook, 'mhbaby-guia-tallas');
    if (!$is_product && !$is_cat && !$is_general) return;

    wp_enqueue_media();
    wp_add_inline_script('media-editor', <<<'JS'
jQuery(function ($) {
  $(document).on('click', '.mhbaby-pdf-field__pick', function (e) {
    e.preventDefault();
    var box = $(this).closest('[data-mhbaby-pdf]');
    var frame = wp.media({
      title: 'Elegir PDF de la guía de tallas',
      button: { text: 'Usar este PDF' },
      library: { type: 'application/pdf' },
      multiple: false
    });
    frame.on('select', function () {
      var a = frame.state().get('selection').first().toJSON();
      if (a.mime !== 'application/pdf') { window.alert('Elige un archivo PDF.'); return; }
      box.find('input[type=hidden]').val(a.id).trigger('change');
      box.find('.mhbaby-pdf-field__name').text(a.filename);
      box.find('.mhbaby-pdf-field__view').attr('href', a.url);
      box.find('.mhbaby-pdf-field__current').prop('hidden', false);
      box.find('.mhbaby-pdf-field__none').prop('hidden', true);
      box.find('.mhbaby-pdf-field__pick').text('Cambiar PDF');
    });
    frame.open();
  });
  $(document).on('click', '.mhbaby-pdf-field__remove', function (e) {
    e.preventDefault();
    var box = $(this).closest('[data-mhbaby-pdf]');
    box.find('input[type=hidden]').val('').trigger('change');
    box.find('.mhbaby-pdf-field__current').prop('hidden', true);
    box.find('.mhbaby-pdf-field__none').prop('hidden', false);
    box.find('.mhbaby-pdf-field__pick').text('Elegir PDF');
  });
});
JS
    );
});

/** ID de adjunto PDF válido desde el formulario, o 0. */
function mhbaby_size_guide_pdf_from_post(string $field): int {
    $id = absint($_POST[$field] ?? 0);
    return ($id && get_post_mime_type($id) === 'application/pdf') ? $id : 0;
}

// Producto
add_action('add_meta_boxes_product', function (): void {
    add_meta_box('mhbaby_size_guide', 'Guía de tallas (PDF)', function (\WP_Post $post): void {
        wp_nonce_field('mhbaby_size_guide_save', 'mhbaby_size_guide_nonce');
        echo '<p class="description">Solo si este producto necesita una guía distinta. Sin PDF = se usa la de su categoría (o la general).</p>';
        mhbaby_size_guide_pdf_field((int) get_post_meta($post->ID, '_mhbaby_size_guide_pdf', true), '_mhbaby_size_guide_pdf');
    }, 'product', 'side', 'low');
});
add_action('save_post_product', function (int $post_id): void {
    if (!isset($_POST['mhbaby_size_guide_nonce']) || !wp_verify_nonce($_POST['mhbaby_size_guide_nonce'], 'mhbaby_size_guide_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    $id = mhbaby_size_guide_pdf_from_post('_mhbaby_size_guide_pdf');
    if ($id) update_post_meta($post_id, '_mhbaby_size_guide_pdf', $id);
    else delete_post_meta($post_id, '_mhbaby_size_guide_pdf');
});

// Categoría
add_action('product_cat_edit_form_fields', function (\WP_Term $term): void {
    ?>
    <tr class="form-field">
        <th scope="row">Guía de tallas (PDF)</th>
        <td>
            <?php mhbaby_size_guide_pdf_field((int) get_term_meta($term->term_id, 'mhbaby_size_guide_pdf', true), 'mhbaby_size_guide_pdf'); ?>
            <p class="description">Guía para los productos de esta categoría y de sus subcategorías (salvo que tengan la suya propia). Sin PDF = se usa la de la categoría padre o la general.</p>
        </td>
    </tr>
    <?php
}, 20);
add_action('edited_product_cat', function (int $term_id): void {
    if (!isset($_POST['mhbaby_size_guide_pdf']) || !current_user_can('manage_product_terms')) return;
    $id = mhbaby_size_guide_pdf_from_post('mhbaby_size_guide_pdf');
    if ($id) update_term_meta($term_id, 'mhbaby_size_guide_pdf', $id);
    else delete_term_meta($term_id, 'mhbaby_size_guide_pdf');
});

// General
add_action('admin_menu', function (): void {
    add_submenu_page('mhbaby-contenidos', 'Guía de tallas', 'Guía de tallas', 'manage_options', 'mhbaby-guia-tallas', function (): void {
        $saved = false;
        if (isset($_POST['_mhbaby_sg_nonce']) && check_admin_referer('mhbaby_save_size_guide', '_mhbaby_sg_nonce')) {
            update_option('mhbaby_size_guide_pdf_default', mhbaby_size_guide_pdf_from_post('mhbaby_size_guide_pdf_default'), false);
            $saved = true;
        }
        ?>
        <div class="wrap">
            <h1>Guía de tallas general</h1>
            <p style="color:#666;max-width:760px">PDF que se abre desde "Guía de tallas" en la ficha de los productos cuya categoría no tiene guía propia. Para una guía distinta por tipo de prenda, elígela en <a href="<?= esc_url(admin_url('edit-tags.php?taxonomy=product_cat&post_type=product')); ?>">Productos → Categorías</a>; para un producto concreto, en la caja "Guía de tallas (PDF)" del propio producto.</p>
            <?php if ($saved): ?>
                <div class="notice notice-success is-dismissible"><p><strong>Guía guardada.</strong></p></div>
            <?php endif; ?>
            <form method="post">
                <?php wp_nonce_field('mhbaby_save_size_guide', '_mhbaby_sg_nonce'); ?>
                <?php mhbaby_size_guide_pdf_field((int) get_option('mhbaby_size_guide_pdf_default', 0), 'mhbaby_size_guide_pdf_default'); ?>
                <?php submit_button('Guardar guía'); ?>
            </form>
        </div>
        <?php
    });
});

/** Popup con el PDF de la guía (en ordenador; en móvil el enlace abre el PDF). */
function mhbaby_render_size_guide_modal(string $pdf_url): void {
    ?>
    <div id="sizeGuideModal" class="notify-modal size-guide-modal" hidden role="dialog" aria-modal="true" aria-label="Guía de tallas">
        <div class="notify-modal__backdrop" data-size-guide-close></div>
        <div class="notify-modal__box size-guide-modal__box">
            <button type="button" class="notify-modal__close" data-size-guide-close aria-label="Cerrar">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M12 4 4 12M4 4l8 8" stroke="#40361F" stroke-width="1.5" stroke-linecap="round"/></svg>
            </button>
            <h3 class="notify-modal__title">Guía de tallas</h3>
            <iframe class="size-guide-modal__pdf" data-src="<?= esc_url($pdf_url); ?>#view=FitH" title="Guía de tallas (PDF)"></iframe>
            <a class="size-guide-modal__open" href="<?= esc_url($pdf_url); ?>" target="_blank" rel="noopener">Abrir el PDF en una pestaña nueva</a>
        </div>
    </div>
    <?php
}

// ── 12. CHECKOUT: apartado "¿Es para regalo?" ─────────────────────────────────
//
// Antes del pago: casilla para envolver (con precio opcional, 0 = gratis) y
// nota escrita a mano por la tienda, con un máximo de palabras. Ambos valores
// se editan en Contenidos M&H → "Regalo". Se guarda en el pedido y se muestra
// en el admin y en los emails para que lo preparen al hacer el paquete.
// Va en la columna derecha, justo debajo de "Información adicional" (el hook
// se dispara al final de ese bloque, dentro de .col-2, en form-shipping.php).

function mhbaby_gift_wrap_price(): float {
    return max(0.0, (float) wc_format_decimal(mhbaby_opt('mhbaby_gift_wrap_price', '0')));
}

function mhbaby_gift_note_max_words(): int {
    return max(1, (int) mhbaby_opt('mhbaby_gift_note_max_words', '30'));
}

function mhbaby_count_words(string $text): int {
    return count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY));
}

add_action('woocommerce_after_order_notes', function (): void {
    $price     = mhbaby_gift_wrap_price();
    $max_words = mhbaby_gift_note_max_words();
    ?>
    <div class="checkout-gift" id="checkoutGift">
        <h3><?= esc_html(mhbaby_opt('mhbaby_gift_title', '¿Es para regalo?')); ?></h3>
        <label class="checkout-gift__option">
            <input type="checkbox" name="mhbaby_gift_wrap" value="1" id="mhbabyGiftWrap">
            <span>
                Envolver para regalo
                <small><?= $price > 0 ? '+' . wp_strip_all_tags(wc_price($price)) : 'Gratis'; ?></small>
            </span>
        </label>
        <label class="checkout-gift__option">
            <input type="checkbox" name="mhbaby_gift_has_note" value="1" id="mhbabyGiftHasNote">
            <span>Añadir una nota para quien lo recibe <small>La escribimos a mano</small></span>
        </label>
        <div class="checkout-gift__note" id="mhbabyGiftNoteWrap" hidden>
            <textarea name="mhbaby_gift_note" id="mhbabyGiftNote" rows="3" data-max-words="<?= esc_attr($max_words); ?>"
                      placeholder="Escribe aquí tu mensaje (máx. <?= esc_attr($max_words); ?> palabras)"></textarea>
            <p class="checkout-gift__counter" id="mhbabyGiftCounter"><span>0</span> / <?= (int) $max_words; ?> palabras</p>
        </div>
    </div>
    <?php
});

// Cargo del envoltorio (si tiene precio): el checkout se recalcula por AJAX
// (update_order_review), que manda el formulario serializado en post_data.
add_action('woocommerce_cart_calculate_fees', function (\WC_Cart $cart): void {
    if (is_admin() && !defined('DOING_AJAX')) return;
    $price = mhbaby_gift_wrap_price();
    if ($price <= 0) return;

    $wrap = false;
    if (isset($_POST['post_data'])) {
        parse_str(wp_unslash($_POST['post_data']), $posted);
        $wrap = !empty($posted['mhbaby_gift_wrap']);
    } elseif (isset($_POST['mhbaby_gift_wrap'])) {
        $wrap = !empty($_POST['mhbaby_gift_wrap']);
    }
    if ($wrap) {
        $cart->add_fee('Envoltorio de regalo', $price, true);
    }
}, 30, 1);

add_action('woocommerce_checkout_process', function (): void {
    if (empty($_POST['mhbaby_gift_has_note'])) return;
    $note = sanitize_textarea_field(wp_unslash($_POST['mhbaby_gift_note'] ?? ''));
    $max  = mhbaby_gift_note_max_words();
    if (trim($note) === '') {
        wc_add_notice('Escribe la nota de regalo o desmarca la opción "Añadir una nota".', 'error');
    } elseif (mhbaby_count_words($note) > $max) {
        wc_add_notice(sprintf('La nota de regalo puede tener como máximo %d palabras.', $max), 'error');
    }
});

add_action('woocommerce_checkout_create_order', function (\WC_Order $order): void {
    if (!empty($_POST['mhbaby_gift_wrap'])) {
        $order->update_meta_data('_mhbaby_gift_wrap', 'yes');
    }
    if (!empty($_POST['mhbaby_gift_has_note'])) {
        $note = sanitize_textarea_field(wp_unslash($_POST['mhbaby_gift_note'] ?? ''));
        if (trim($note) !== '') $order->update_meta_data('_mhbaby_gift_note', $note);
    }
});

/** Bloque "Regalo" del pedido (admin, emails y página de pedido del cliente). */
function mhbaby_order_gift_html(\WC_Order $order): string {
    $wrap = $order->get_meta('_mhbaby_gift_wrap') === 'yes';
    $note = (string) $order->get_meta('_mhbaby_gift_note');
    if (!$wrap && $note === '') return '';
    ob_start();
    ?>
    <div class="mhbaby-order-gift" style="margin:12px 0;padding:12px 14px;border:1px solid #e0d6c8;border-radius:4px;background:#faf7f2">
        <strong>🎁 Pedido para regalo</strong><br>
        Envolver para regalo: <?= $wrap ? 'Sí' : 'No'; ?>
        <?php if ($note !== ''): ?>
            <br>Nota para escribir a mano:<br><em><?= nl2br(esc_html($note)); ?></em>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_action('woocommerce_admin_order_data_after_shipping_address', function (\WC_Order $order): void {
    echo mhbaby_order_gift_html($order);
});
add_action('woocommerce_email_order_meta', function (\WC_Order $order, bool $sent_to_admin, bool $plain_text): void {
    $html = mhbaby_order_gift_html($order);
    if ($html === '') return;
    echo $plain_text ? "\n" . wp_strip_all_tags(str_replace('<br>', "\n", $html)) . "\n" : $html;
}, 20, 3);
add_action('woocommerce_order_details_after_order_table', function (\WC_Order $order): void {
    echo mhbaby_order_gift_html($order);
});
