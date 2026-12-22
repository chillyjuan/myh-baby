<?php
/**
 * STOCK RÁPIDO — panel del admin para ver y cambiar las unidades de cada
 * talla (y color) de todos los productos en una sola pantalla.
 *
 * - Una fila por producto; dentro, las variaciones agrupadas por color y
 *   ordenadas por talla, cada una con − / + y un campo de unidades.
 * - Los cambios se guardan solos (sin botón "Guardar"). Los botones − / +
 *   suman o restan sobre el stock real del servidor, así que no pisan una
 *   venta que entre a la vez. Escribir un número fija esa cantidad, pero si
 *   el stock cambió mientras se escribía, avisa en vez de sobrescribir.
 * - La pantalla se refresca sola cada pocos segundos (ventas, devoluciones,
 *   cambios desde la ficha del producto u otro ordenador).
 * - Se usa wc_update_product_stock(), igual que WooCommerce: el estado
 *   "En stock / Agotado" se recalcula solo y salta el aviso "Te avisamos"
 *   cuando una talla vuelve a tener unidades.
 *
 * Assets: assets/js/stock-panel.js y assets/css/stock-panel.css.
 */

defined('ABSPATH') || exit;

const MHBABY_STOCK_SLUG     = 'mhbaby-stock';
const MHBABY_STOCK_CAP      = 'edit_products';
const MHBABY_STOCK_PER_PAGE = 20;
const MHBABY_STOCK_POLL_MS  = 15000;

/** Unidades a partir de las cuales una talla cuenta como "stock bajo" (ajuste de WooCommerce). */
function mhbaby_stock_low(): int {
    return max(0, (int) get_option('woocommerce_notify_low_stock_amount', 2));
}

// ── Menú y assets ─────────────────────────────────────────────────────────────

add_action('admin_menu', function (): void {
    add_menu_page(
        'Stock rápido',
        'Stock rápido',
        MHBABY_STOCK_CAP,
        MHBABY_STOCK_SLUG,
        'mhbaby_stock_render_page',
        'dashicons-clipboard',
        56
    );
});

add_action('admin_enqueue_scripts', function (string $hook): void {
    if ($hook !== 'toplevel_page_' . MHBABY_STOCK_SLUG) return;
    $dir = get_template_directory();
    $uri = get_template_directory_uri();
    wp_enqueue_style('mhbaby-stock-panel', $uri . '/assets/css/stock-panel.css', [], (string) filemtime($dir . '/assets/css/stock-panel.css'));
    wp_enqueue_script('mhbaby-stock-panel', $uri . '/assets/js/stock-panel.js', [], (string) filemtime($dir . '/assets/js/stock-panel.js'), true);
    wp_localize_script('mhbaby-stock-panel', 'mhbabyStock', [
        'ajaxUrl'  => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('mhbaby_stock'),
        'low'      => mhbaby_stock_low(),
        'interval' => MHBABY_STOCK_POLL_MS,
    ]);
});

// ── Lectura de stock ──────────────────────────────────────────────────────────

/**
 * Stock actual leído directamente de la base de datos (sin cachés), para el
 * refresco en directo y para comprobar conflictos antes de guardar.
 * Devuelve [id => ['m' => gestiona stock (bool), 'q' => unidades|null]].
 */
function mhbaby_stock_read(array $ids): array {
    global $wpdb;
    $ids = array_slice(array_values(array_unique(array_filter(array_map('absint', $ids)))), 0, 2000);
    if (!$ids) return [];

    $out = [];
    foreach ($ids as $id) $out[$id] = ['m' => false, 'q' => null, 's' => null];

    $in   = implode(',', $ids);
    $rows = $wpdb->get_results(
        "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta}
         WHERE post_id IN ($in) AND meta_key IN ('_stock', '_manage_stock')"
    );
    foreach ($rows as $r) {
        $id = (int) $r->post_id;
        if ($r->meta_key === '_manage_stock') $out[$id]['m'] = $r->meta_value === 'yes';
        else $out[$id]['s'] = $r->meta_value;
    }
    foreach ($out as $id => $d) {
        $out[$id] = [
            'm' => $d['m'],
            'q' => ($d['m'] && $d['s'] !== null && $d['s'] !== '') ? (int) round((float) $d['s']) : ($d['m'] ? 0 : null),
        ];
    }
    return $out;
}

/** 'ok' | 'low' | 'out' | 'off' (sin control de stock). */
function mhbaby_stock_state(?int $qty, bool $managed): string {
    if (!$managed) return 'off';
    if ($qty <= 0) return 'out';
    if ($qty <= mhbaby_stock_low()) return 'low';
    return 'ok';
}

/**
 * Variaciones (y productos simples) en un estado: 'agotado', 'bajo' o
 * 'sincontrol'. Solo variaciones activadas; los productos variables cuentan
 * por sus variaciones, no por el stock general del producto.
 * Devuelve [['id' => variación|producto, 'parent' => producto], …].
 */
function mhbaby_stock_cells_in_state(string $estado): array {
    static $cache = [];
    if (isset($cache[$estado])) return $cache[$estado];

    global $wpdb;
    switch ($estado) {
        case 'agotado':
            $cond = "ms.meta_value = 'yes' AND CAST(COALESCE(NULLIF(st.meta_value, ''), '0') AS SIGNED) <= 0";
            break;
        case 'bajo':
            $cond = $wpdb->prepare("ms.meta_value = 'yes' AND CAST(st.meta_value AS SIGNED) BETWEEN 1 AND %d", mhbaby_stock_low());
            break;
        case 'sincontrol':
            $cond = "ms.meta_value <> 'yes'";
            break;
        default:
            return [];
    }

    $rows = $wpdb->get_results(
        "SELECT p.ID AS id, IF(p.post_type = 'product_variation', p.post_parent, p.ID) AS parent
         FROM {$wpdb->posts} p
         JOIN {$wpdb->postmeta} ms ON ms.post_id = p.ID AND ms.meta_key = '_manage_stock'
         LEFT JOIN {$wpdb->postmeta} st ON st.post_id = p.ID AND st.meta_key = '_stock'
         JOIN {$wpdb->posts} par ON par.ID = IF(p.post_type = 'product_variation', p.post_parent, p.ID)
         WHERE $cond
           AND par.post_type = 'product'
           AND par.post_status IN ('publish', 'draft', 'pending', 'private')
           AND (
                (p.post_type = 'product_variation' AND p.post_status = 'publish')
             OR (p.post_type = 'product' AND NOT EXISTS (
                    SELECT 1 FROM {$wpdb->posts} c WHERE c.post_parent = p.ID AND c.post_type = 'product_variation'
                ))
           )",
        ARRAY_A
    );

    // Fuera las tarjetas regalo (no llevan stock por talla).
    $gift = get_term_by('slug', 'gift-card', 'product_type');
    if ($gift && $rows) {
        $gift_ids = array_flip(array_map('intval', get_objects_in_term($gift->term_id, 'product_type')));
        $rows = array_values(array_filter($rows, fn($r) => !isset($gift_ids[(int) $r['parent']])));
    }

    return $cache[$estado] = $rows ?: [];
}

/** Resumen para las tarjetas de arriba: tallas y productos agotados / con stock bajo. */
function mhbaby_stock_summary(): array {
    $out = [];
    foreach (['agotado', 'bajo'] as $estado) {
        $rows = mhbaby_stock_cells_in_state($estado);
        $out[$estado] = [
            'cells'    => count($rows),
            'products' => count(array_unique(array_column($rows, 'parent'))),
        ];
    }
    return $out;
}

// ── Datos de cada producto ────────────────────────────────────────────────────

function mhbaby_stock_cell(WC_Product $p, string $label): array {
    $managed = $p->get_manage_stock() === true;
    return [
        'id'      => $p->get_id(),
        'label'   => $label,
        'managed' => $managed,
        'qty'     => $managed ? (int) $p->get_stock_quantity() : null,
        'enabled' => !$p->is_type('variation') || $p->get_status() === 'publish',
        'sku'     => $p->get_sku(),
    ];
}

/**
 * Variaciones de un producto agrupadas por color y ordenadas por talla
 * (el orden de los términos del atributo, como en la ficha).
 * Devuelve [['label' => color|'', 'hex' => '#…'|'', 'cells' => [cell…]], …].
 */
function mhbaby_stock_groups(WC_Product $product): array {
    if (!$product->is_type('variable')) {
        return [['label' => '', 'hex' => '', 'cells' => [mhbaby_stock_cell($product, 'Unidades')]]];
    }

    $va = $product->get_variation_attributes(); // nombre => opciones
    $color_attr = $size_attr = null;
    foreach (array_keys($va) as $name) {
        if ($color_attr === null && mhbaby_is_color_attribute($name)) $color_attr = $name;
        elseif ($size_attr === null && mhbaby_is_size_attribute($name)) $size_attr = $name;
    }
    $ck = $color_attr ? sanitize_title($color_attr) : null;
    $sk = $size_attr ? sanitize_title($size_attr) : null;
    $order_of = fn(?string $name): array => $name
        ? array_flip(array_map('sanitize_title', array_values((array) $va[$name])))
        : [];
    $color_order = $order_of($color_attr);
    $size_order  = $order_of($size_attr);

    $groups = [];
    foreach ($product->get_children() as $vid) {
        $v = wc_get_product($vid);
        if (!$v) continue;
        $attrs = $v->get_attributes(); // clave saneada => slug ('' = cualquiera)

        // Etiqueta de la casilla: la talla primero y luego cualquier otro atributo.
        $parts = [];
        if ($sk !== null) {
            $val = (string) ($attrs[$sk] ?? '');
            // "Talla 12M" → "12M": en el panel la palabra sobra.
            $parts[] = $val === '' ? 'Todas' : (preg_replace('/^talla\s+/iu', '', mhbaby_variation_attr_label($product, $sk, $val)) ?: $val);
        }
        foreach ($attrs as $k => $val) {
            if ($k === $ck || $k === $sk) continue;
            $parts[] = $val === '' ? 'Todas' : mhbaby_variation_attr_label($product, $k, (string) $val);
        }
        $label = implode(' · ', $parts) ?: 'Única';

        $cslug = $ck !== null ? (string) ($attrs[$ck] ?? '') : '';
        if (!isset($groups[$cslug])) {
            $hex = '';
            if ($ck !== null && $cslug !== '' && taxonomy_exists($ck)) {
                $term = get_term_by('slug', $cslug, $ck);
                if ($term) $hex = (string) get_term_meta($term->term_id, 'mhbaby_color_hex', true);
            }
            $groups[$cslug] = [
                'label' => $ck === null ? '' : ($cslug === '' ? 'Todos los colores' : mhbaby_variation_attr_label($product, $ck, $cslug)),
                'hex'   => $hex,
                'sort'  => $color_order[$cslug] ?? 999,
                'cells' => [],
            ];
        }

        $cell = mhbaby_stock_cell($v, $label);
        $cell['sort'] = $sk !== null ? ($size_order[(string) ($attrs[$sk] ?? '')] ?? 999) : 0;
        $groups[$cslug]['cells'][] = $cell;
    }

    uasort($groups, fn($a, $b) => [$a['sort'], $a['label']] <=> [$b['sort'], $b['label']]);
    foreach ($groups as &$g) {
        usort($g['cells'], fn($a, $b) => [$a['sort'], $a['label']] <=> [$b['sort'], $b['label']]);
    }
    unset($g);
    return array_values($groups);
}

// ── Búsqueda de productos para la página ─────────────────────────────────────

function mhbaby_stock_query(array $f): WP_Query {
    $args = [
        'post_type'      => 'product',
        'post_status'    => ['publish', 'draft', 'pending', 'private'],
        'posts_per_page' => MHBABY_STOCK_PER_PAGE,
        'paged'          => max(1, (int) $f['paged']),
        'orderby'        => $f['orden'] === 'recientes' ? 'date' : 'title',
        'order'          => $f['orden'] === 'recientes' ? 'DESC' : 'ASC',
        'fields'         => 'ids',
        'tax_query'      => [
            'relation' => 'AND',
            ['taxonomy' => 'product_type', 'field' => 'slug', 'terms' => ['gift-card'], 'operator' => 'NOT IN'],
        ],
    ];
    if ($f['cat'] > 0) {
        $args['tax_query'][] = ['taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => [$f['cat']], 'include_children' => true];
    }

    $ids = null;
    if ($f['s'] !== '') {
        // Nombre o referencia (SKU), también la de cada talla.
        $found = WC_Data_Store::load('product')->search_products($f['s'], '', true, true);
        $ids   = array_values(array_filter(array_map('intval', $found)));
    }
    if ($f['estado'] !== '') {
        $in_state = array_map('intval', array_unique(array_column(mhbaby_stock_cells_in_state($f['estado']), 'parent')));
        $ids = $ids === null ? $in_state : array_values(array_intersect($ids, $in_state));
    }
    if ($ids !== null) $args['post__in'] = $ids ?: [0];

    return new WP_Query($args);
}

function mhbaby_stock_filters(): array {
    $estado = sanitize_key($_GET['estado'] ?? '');
    return [
        's'      => trim(wc_clean(wp_unslash($_GET['s'] ?? ''))),
        'cat'    => absint($_GET['cat'] ?? 0),
        'estado' => in_array($estado, ['agotado', 'bajo', 'sincontrol'], true) ? $estado : '',
        'orden'  => ($_GET['orden'] ?? '') === 'recientes' ? 'recientes' : 'titulo',
        'paged'  => absint($_GET['paged'] ?? 1),
    ];
}

// ── Página ────────────────────────────────────────────────────────────────────

function mhbaby_stock_render_page(): void {
    if (!current_user_can(MHBABY_STOCK_CAP)) return;

    $f       = mhbaby_stock_filters();
    $q       = mhbaby_stock_query($f);
    $summary = mhbaby_stock_summary();
    $low     = mhbaby_stock_low();
    $base    = admin_url('admin.php?page=' . MHBABY_STOCK_SLUG);
    $url     = fn(array $extra) => esc_url(add_query_arg(array_filter($extra + ['s' => $f['s'], 'cat' => $f['cat'], 'estado' => $f['estado'], 'orden' => $f['orden'] === 'titulo' ? '' : $f['orden']]), $base));
    ?>
    <div class="wrap mhs">
        <h1 class="wp-heading-inline">Stock rápido</h1>
        <p class="mhs-intro">
            Cambia las unidades de cada talla con <strong>−</strong> / <strong>+</strong> o escribiendo el número.
            Se guarda solo. Esta pantalla se actualiza sola con las ventas y con los cambios hechos desde otro sitio.
        </p>

        <div class="mhs-cards">
            <a class="mhs-card mhs-card--out<?= $f['estado'] === 'agotado' ? ' is-active' : ''; ?>" href="<?= $url(['estado' => $f['estado'] === 'agotado' ? '' : 'agotado', 'paged' => '']); ?>">
                <span class="mhs-card__num" data-summary="agotado-cells"><?= (int) $summary['agotado']['cells']; ?></span>
                <span class="mhs-card__txt">tallas agotadas<br><small>en <span data-summary="agotado-products"><?= (int) $summary['agotado']['products']; ?></span> productos</small></span>
            </a>
            <?php if ($low > 0): // Con umbral 0 (WooCommerce → Ajustes → Productos → Inventario) no hay "stock bajo". ?>
            <a class="mhs-card mhs-card--low<?= $f['estado'] === 'bajo' ? ' is-active' : ''; ?>" href="<?= $url(['estado' => $f['estado'] === 'bajo' ? '' : 'bajo', 'paged' => '']); ?>">
                <span class="mhs-card__num" data-summary="bajo-cells"><?= (int) $summary['bajo']['cells']; ?></span>
                <span class="mhs-card__txt">tallas con <?= $low === 1 ? '1 unidad' : 'de 1 a ' . $low . ' unidades'; ?><br><small>en <span data-summary="bajo-products"><?= (int) $summary['bajo']['products']; ?></span> productos</small></span>
            </a>
            <?php endif; ?>
            <div class="mhs-live" id="mhsLive" aria-live="polite">
                <span class="mhs-live__dot"></span>
                <span class="mhs-live__txt">En directo</span>
            </div>
        </div>

        <form class="mhs-filters" method="get" action="<?= esc_url(admin_url('admin.php')); ?>">
            <input type="hidden" name="page" value="<?= esc_attr(MHBABY_STOCK_SLUG); ?>">
            <label class="screen-reader-text" for="mhsSearch">Buscar producto</label>
            <input type="search" id="mhsSearch" name="s" value="<?= esc_attr($f['s']); ?>" placeholder="Nombre o referencia…">
            <?php
            wp_dropdown_categories([
                'taxonomy'        => 'product_cat',
                'name'            => 'cat',
                'selected'        => $f['cat'],
                'show_option_all' => 'Todas las categorías',
                'hierarchical'    => true,
                'hide_empty'      => false,
                'orderby'         => 'name',
                'value_field'     => 'term_id',
            ]);
            ?>
            <select name="estado">
                <option value="">Todo el stock</option>
                <option value="agotado" <?php selected($f['estado'], 'agotado'); ?>>Con tallas agotadas</option>
                <?php if ($low > 0): ?><option value="bajo" <?php selected($f['estado'], 'bajo'); ?>>Con stock bajo (1–<?= (int) $low; ?>)</option><?php endif; ?>
                <option value="sincontrol" <?php selected($f['estado'], 'sincontrol'); ?>>Con tallas sin contar stock</option>
            </select>
            <select name="orden">
                <option value="titulo" <?php selected($f['orden'], 'titulo'); ?>>A → Z</option>
                <option value="recientes" <?php selected($f['orden'], 'recientes'); ?>>Más recientes</option>
            </select>
            <button type="submit" class="button">Filtrar</button>
            <?php if ($f['s'] !== '' || $f['cat'] || $f['estado'] !== '' || $f['orden'] !== 'titulo'): ?>
                <a class="button-link" href="<?= esc_url($base); ?>">Quitar filtros</a>
            <?php endif; ?>
        </form>

        <p class="mhs-count">
            <?= (int) $q->found_posts; ?> <?= $q->found_posts === 1 ? 'producto' : 'productos'; ?>
            <span class="mhs-legend">
                <span class="mhs-dot mhs-dot--out"></span> Agotada
                <?php if ($low > 0): ?><span class="mhs-dot mhs-dot--low"></span> Stock bajo<?php endif; ?>
                <span class="mhs-dot mhs-dot--off"></span> Sin contar stock
            </span>
        </p>

        <?php if (!$q->have_posts()): ?>
            <div class="mhs-empty">No hay productos con estos filtros.</div>
        <?php else: ?>
            <div class="mhs-list" id="mhsList">
                <?php foreach ($q->posts as $pid):
                    $product = wc_get_product($pid);
                    if (!$product) continue;
                    mhbaby_stock_render_row($product, $f['estado']);
                endforeach; ?>
            </div>
            <?php
            $pages = (int) $q->max_num_pages;
            if ($pages > 1):
                echo '<div class="mhs-pagination">' . paginate_links([
                    'base'      => add_query_arg('paged', '%#%'),
                    'format'    => '',
                    'current'   => max(1, $f['paged']),
                    'total'     => $pages,
                    'prev_text' => '‹ Anteriores',
                    'next_text' => 'Siguientes ›',
                ]) . '</div>';
            endif;
            ?>
        <?php endif; ?>

        <div class="mhs-toast" id="mhsToast" role="status" hidden></div>
    </div>
    <?php
}

function mhbaby_stock_render_row(WC_Product $product, string $estado): void {
    $groups = mhbaby_stock_groups($product);
    $total  = 0;
    $any_managed = false;
    foreach ($groups as $g) foreach ($g['cells'] as $c) {
        if ($c['managed'] && $c['enabled']) { $any_managed = true; $total += max(0, (int) $c['qty']); }
    }
    $thumb  = $product->get_image_id() ? wp_get_attachment_image_url($product->get_image_id(), 'thumbnail') : wc_placeholder_img_src('thumbnail');
    $cats   = wp_get_post_terms($product->get_id(), 'product_cat', ['fields' => 'names']);
    $status = get_post_status($product->get_id());
    $status_label = ['draft' => 'Borrador', 'pending' => 'Pendiente', 'private' => 'Privado'][$status] ?? '';
    ?>
    <div class="mhs-row" data-product="<?= (int) $product->get_id(); ?>">
        <div class="mhs-row__product">
            <img src="<?= esc_url($thumb); ?>" alt="" class="mhs-row__thumb" loading="lazy" width="56" height="56">
            <div class="mhs-row__meta">
                <a class="mhs-row__name" href="<?= esc_url(get_edit_post_link($product->get_id())); ?>"><?= esc_html($product->get_name()); ?></a>
                <?php if ($status_label): ?><span class="mhs-tag"><?= esc_html($status_label); ?></span><?php endif; ?>
                <?php if ($cats && !is_wp_error($cats)): ?>
                    <span class="mhs-row__cats"><?= esc_html(implode(', ', array_map('mhbaby_cat_name', $cats))); ?></span>
                <?php endif; ?>
                <span class="mhs-row__links">
                    <a href="<?= esc_url(get_edit_post_link($product->get_id())); ?>">Editar</a>
                    <?php if ($status === 'publish'): ?> · <a href="<?= esc_url(get_permalink($product->get_id())); ?>" target="_blank" rel="noopener">Ver en la web</a><?php endif; ?>
                </span>
            </div>
        </div>

        <div class="mhs-row__stock">
            <?php foreach ($groups as $g): ?>
                <div class="mhs-group">
                    <?php if ($g['label'] !== ''): ?>
                        <div class="mhs-group__color">
                            <?php if ($g['hex']): ?><span class="mhs-swatch" style="background:<?= esc_attr($g['hex']); ?>"></span><?php endif; ?>
                            <?= esc_html($g['label']); ?>
                        </div>
                    <?php endif; ?>
                    <div class="mhs-group__cells">
                        <?php foreach ($g['cells'] as $c) mhbaby_stock_render_cell($product, $g['label'], $c); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mhs-row__total" title="Unidades en total (tallas activas con stock contado)">
            <span class="mhs-row__total-num" data-total><?= $any_managed ? (int) $total : '—'; ?></span>
            <span class="mhs-row__total-txt">uds.</span>
        </div>
    </div>
    <?php
}

function mhbaby_stock_render_cell(WC_Product $product, string $color, array $c): void {
    $state = mhbaby_stock_state($c['qty'], $c['managed']);
    $name  = trim($product->get_name() . ' ' . $color . ', ' . $c['label']);
    $title = $c['sku'] ? 'Ref. ' . $c['sku'] : '';
    if (!$c['enabled']) $title = trim($title . ' · Variación desactivada (no se vende)', ' ·');
    if (!$c['managed']) $title = trim($title . ' · Sin contar stock: escribe un número para empezar a contarlo', ' ·');
    ?>
    <div class="mhs-cell is-<?= esc_attr($state); ?><?= $c['enabled'] ? '' : ' is-disabled'; ?>"
         data-id="<?= (int) $c['id']; ?>"
         data-managed="<?= $c['managed'] ? '1' : '0'; ?>"
         data-qty="<?= $c['managed'] ? (int) $c['qty'] : ''; ?>"
         data-enabled="<?= $c['enabled'] ? '1' : '0'; ?>"
         <?= $title ? 'title="' . esc_attr($title) . '"' : ''; ?>>
        <span class="mhs-cell__label"><?= esc_html($c['label']); ?></span>
        <div class="mhs-cell__ctrl">
            <button type="button" class="mhs-btn" data-delta="-1" aria-label="<?= esc_attr('Quitar una unidad: ' . $name); ?>"<?= (!$c['managed'] || (int) $c['qty'] <= 0) ? ' disabled' : ''; ?>>−</button>
            <input type="number" class="mhs-input" min="0" step="1" inputmode="numeric"
                   value="<?= $c['managed'] ? (int) $c['qty'] : ''; ?>"
                   placeholder="<?= $c['managed'] ? '' : '∞'; ?>"
                   aria-label="<?= esc_attr('Unidades: ' . $name); ?>">
            <button type="button" class="mhs-btn" data-delta="1" aria-label="<?= esc_attr('Añadir una unidad: ' . $name); ?>"<?= $c['managed'] ? '' : ' disabled'; ?>>+</button>
        </div>
    </div>
    <?php
}

// ── AJAX ──────────────────────────────────────────────────────────────────────

/** Guardar una talla: mode=delta (−/+, value=±n) o mode=set (value=n, expected=lo que se veía). */
add_action('wp_ajax_mhbaby_stock_save', function (): void {
    check_ajax_referer('mhbaby_stock', 'nonce');

    $id = absint($_POST['id'] ?? 0);
    $p  = $id ? wc_get_product($id) : null;
    if (!$p || $p->is_type('variable') || $p->is_type('gift-card')) {
        wp_send_json_error(['message' => 'No se ha encontrado esta talla. Recarga la página.']);
    }
    $owner = $p->is_type('variation') ? $p->get_parent_id() : $id;
    if (!current_user_can('edit_product', $owner)) {
        wp_send_json_error(['message' => 'No tienes permiso para cambiar el stock.']);
    }

    $mode  = sanitize_key($_POST['mode'] ?? '');
    $value = (int) ($_POST['value'] ?? 0);
    $now   = mhbaby_stock_read([$id])[$id];

    if ($mode === 'set') {
        $value = max(0, $value);
        if (!$now['m']) {
            // Empezar a contar el stock de esta talla.
            $p->set_manage_stock(true);
            $p->set_stock_quantity($value);
            $p->save();
        } else {
            $expected = isset($_POST['expected']) && $_POST['expected'] !== '' ? (int) $_POST['expected'] : null;
            if ($expected !== null && $now['q'] !== $expected) {
                wp_send_json_error([
                    'conflict' => true,
                    'm'        => true,
                    'q'        => $now['q'],
                    'message'  => sprintf('Esta talla ha cambiado mientras escribías (ahora hay %d). No se ha guardado tu número: revísalo y vuelve a escribirlo.', $now['q']),
                ]);
            }
            if ($now['q'] !== $value) wc_update_product_stock($p, $value, 'set');
        }
    } elseif ($mode === 'delta') {
        if (!$now['m']) {
            wp_send_json_error(['message' => 'Esta talla no cuenta stock. Escribe un número para empezar.', 'm' => false, 'q' => null]);
        }
        if ($value !== 0) {
            // Suma/resta atómica sobre el valor real del servidor: no pisa una venta simultánea.
            $new = wc_update_product_stock($p, abs($value), $value > 0 ? 'increase' : 'decrease');
            if (is_numeric($new) && $new < 0) wc_update_product_stock($p, 0, 'set');
        }
    } else {
        wp_send_json_error(['message' => 'Petición no válida.']);
    }

    $after = mhbaby_stock_read([$id])[$id];
    wp_send_json_success($after + ['summary' => mhbaby_stock_summary()]);
});

/** Refresco en directo: stock actual de las tallas que hay en pantalla. */
add_action('wp_ajax_mhbaby_stock_poll', function (): void {
    check_ajax_referer('mhbaby_stock', 'nonce');
    if (!current_user_can(MHBABY_STOCK_CAP)) wp_send_json_error(['message' => 'Sin permiso.']);

    $ids = array_map('absint', (array) ($_POST['ids'] ?? []));
    wp_send_json_success([
        'stock'   => (object) mhbaby_stock_read($ids),
        'summary' => mhbaby_stock_summary(),
    ]);
});
