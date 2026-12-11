<?php
/**
 * Orden de productos arrastrando (Productos → Ordenar productos).
 *
 * - "Todos los productos": guarda el menu_order de WooCommerce (orden de la
 *   tienda general y el que se usa por defecto en todas partes).
 * - Una categoría: guarda su propio orden en el term meta _mhbaby_order
 *   (lista de IDs), así un mismo producto puede ir el 2º en una categoría y
 *   el 10º en otra. Los productos que no estén en esa lista (p. ej. recién
 *   añadidos a la categoría) salen detrás, por el orden general.
 *
 * El orden propio solo se aplica con la ordenación por defecto: si el
 * cliente elige "Novedades" en los filtros, manda la fecha.
 */

defined('ABSPATH') || exit;

const MHBABY_ORDER_META = '_mhbaby_order';

/** IDs ordenados guardados para una categoría (vacío si no se ha ordenado). */
function mhbaby_cat_order_ids(int $term_id): array {
    $raw = (string) get_term_meta($term_id, MHBABY_ORDER_META, true);
    return $raw === '' ? [] : array_values(array_filter(array_map('intval', explode(',', $raw))));
}

/**
 * ORDER BY de una consulta de productos que lleva 'mhbaby_cat_order' => term_id:
 * primero los ordenados a mano en esa categoría (en su orden) y luego el resto
 * por el orden general.
 */
add_filter('posts_orderby', function (string $orderby, \WP_Query $q): string {
    $term_id = (int) $q->get('mhbaby_cat_order');
    if (!$term_id) return $orderby;
    $ids = mhbaby_cat_order_ids($term_id);
    if (!$ids) return $orderby;

    global $wpdb;
    $list = implode(',', $ids); // enteros, ya saneados
    return "FIELD({$wpdb->posts}.ID, {$list}) = 0 ASC, FIELD({$wpdb->posts}.ID, {$list}) ASC, "
         . "{$wpdb->posts}.menu_order ASC, {$wpdb->posts}.post_title ASC";
}, 20, 2);

/** ¿La petición actual usa la ordenación por defecto (sin "Novedades", precio…)? */
function mhbaby_is_default_sort(?string $sort_key = null): bool {
    $sort_key = $sort_key ?? (string) ($_GET['orderby'] ?? '');
    return $sort_key === '' || $sort_key === 'menu_order';
}

// Listado de categoría (consulta principal de WooCommerce).
add_action('woocommerce_product_query', function (\WP_Query $q): void {
    if (is_admin() || !is_product_category() || !mhbaby_is_default_sort()) return;
    $term = get_queried_object();
    if ($term instanceof \WP_Term) $q->set('mhbaby_cat_order', $term->term_id);
}, 20);

// ── Pantalla de admin ─────────────────────────────────────────────────────────

add_action('admin_menu', function (): void {
    add_submenu_page(
        'edit.php?post_type=product',
        'Ordenar productos',
        'Ordenar productos',
        'edit_products',
        'mhbaby-product-order',
        'mhbaby_render_product_order_page'
    );
});

add_action('admin_enqueue_scripts', function (string $hook): void {
    if ($hook !== 'product_page_mhbaby-product-order') return;
    wp_enqueue_script('jquery-ui-sortable');
});

/** Productos de una categoría (o todos, con 0) en el orden en que salen en la web. */
function mhbaby_products_in_order(int $term_id): array {
    $args = [
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'menu_order title',
        'order'          => 'ASC',
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ];
    if ($term_id) {
        $args['tax_query'] = [['taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $term_id]];
        $args['mhbaby_cat_order'] = $term_id;
    }
    return (new \WP_Query($args))->posts;
}

function mhbaby_render_product_order_page(): void {
    $term_id = isset($_GET['cat']) ? (int) $_GET['cat'] : 0;
    $ids     = mhbaby_products_in_order($term_id);
    $is_custom = $term_id && mhbaby_cat_order_ids($term_id);
    ?>
    <div class="wrap mhbaby-order">
        <h1>Ordenar productos</h1>
        <p>Arrastra los productos para cambiar el orden en que salen en la web.
           En <strong>Todos los productos</strong> se cambia el orden general (tienda);
           en una <strong>categoría</strong> se guarda un orden solo para esa categoría.</p>

        <form method="get" class="mhbaby-order__filter">
            <input type="hidden" name="post_type" value="product">
            <input type="hidden" name="page" value="mhbaby-product-order">
            <?php wp_dropdown_categories([
                'taxonomy'         => 'product_cat',
                'name'             => 'cat',
                'selected'         => $term_id,
                'hierarchical'     => true,
                'hide_empty'       => false,
                'show_option_none' => 'Todos los productos',
                'option_none_value'=> 0,
                'orderby'          => 'name',
            ]); ?>
            <button class="button">Ver</button>
        </form>

        <p class="description">
            <?= count($ids); ?> productos.
            <?php if ($term_id): ?>
                <?= $is_custom
                    ? 'Esta categoría tiene su propio orden. Los productos que se añadan después salen al final.'
                    : 'Esta categoría todavía usa el orden general; al guardar tendrá el suyo propio.'; ?>
            <?php endif; ?>
        </p>

        <ul id="mhbabyOrderList" class="mhbaby-order__list">
            <?php foreach ($ids as $pos => $id):
                $thumb = get_the_post_thumbnail_url($id, 'thumbnail'); ?>
                <li data-id="<?= (int) $id; ?>">
                    <span class="mhbaby-order__pos"><?= $pos + 1; ?></span>
                    <span class="mhbaby-order__img"<?= $thumb ? ' style="background-image:url(' . esc_url($thumb) . ')"' : ''; ?>></span>
                    <span class="mhbaby-order__name"><?= esc_html(get_the_title($id)); ?></span>
                    <span class="mhbaby-order__tools">
                        <button type="button" class="button-link" data-move="top" title="Mover al principio">↑ Principio</button>
                        <button type="button" class="button-link" data-move="bottom" title="Mover al final">↓ Final</button>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>

        <p class="mhbaby-order__actions">
            <button type="button" class="button button-primary" id="mhbabyOrderSave">Guardar orden</button>
            <?php if ($is_custom): ?>
                <button type="button" class="button" id="mhbabyOrderReset">Volver al orden general</button>
            <?php endif; ?>
            <span id="mhbabyOrderMsg" class="mhbaby-order__msg"></span>
        </p>
    </div>

    <style>
        .mhbaby-order__filter { margin:12px 0; display:flex; gap:8px; align-items:center; }
        .mhbaby-order__list { max-width:760px; margin:12px 0; }
        .mhbaby-order__list li {
            display:flex; align-items:center; gap:12px; margin:0 0 4px; padding:6px 10px;
            background:#fff; border:1px solid #dcdcde; border-radius:4px; cursor:grab;
        }
        .mhbaby-order__list li.ui-sortable-helper { box-shadow:0 4px 14px rgba(0,0,0,.15); cursor:grabbing; }
        .mhbaby-order__list .ui-sortable-placeholder { visibility:visible !important; background:#f0f6fc; border:1px dashed #72aee6; height:46px; }
        .mhbaby-order__pos { width:32px; color:#787c82; text-align:right; font-variant-numeric:tabular-nums; }
        .mhbaby-order__img { width:36px; height:36px; border-radius:3px; background:#f0f0f1 center/cover; flex-shrink:0; }
        .mhbaby-order__name { flex:1; }
        .mhbaby-order__tools { display:flex; gap:10px; opacity:0; transition:opacity .15s; }
        .mhbaby-order__list li:hover .mhbaby-order__tools { opacity:1; }
        .mhbaby-order__actions { position:sticky; bottom:0; background:#f0f0f1; padding:12px 0; margin:0; display:flex; gap:8px; align-items:center; }
        .mhbaby-order__msg { margin-left:8px; }
    </style>

    <script>
    jQuery(function ($) {
        var $list = $('#mhbabyOrderList'), $msg = $('#mhbabyOrderMsg');
        function renumber() {
            $list.children().each(function (i) { $(this).find('.mhbaby-order__pos').text(i + 1); });
            $msg.text('Cambios sin guardar').css('color', '#b32d2e');
        }
        $list.sortable({ axis: 'y', placeholder: 'ui-sortable-placeholder', update: renumber });
        $list.on('click', '[data-move]', function () {
            var $li = $(this).closest('li');
            $(this).data('move') === 'top' ? $list.prepend($li) : $list.append($li);
            renumber();
        });
        function send(reset) {
            $msg.text('Guardando…').css('color', '');
            $.post(ajaxurl, {
                action: 'mhbaby_save_product_order',
                nonce: <?= wp_json_encode(wp_create_nonce('mhbaby_product_order')); ?>,
                cat: <?= (int) $term_id; ?>,
                reset: reset ? 1 : 0,
                ids: $list.children().map(function () { return $(this).data('id'); }).get().join(',')
            }).done(function (r) {
                if (!r || !r.success) { $msg.text('No se ha podido guardar').css('color', '#b32d2e'); return; }
                if (reset) { location.reload(); return; }
                $msg.text('Orden guardado').css('color', '#008a20');
            }).fail(function () { $msg.text('No se ha podido guardar').css('color', '#b32d2e'); });
        }
        $('#mhbabyOrderSave').on('click', function () { send(false); });
        $('#mhbabyOrderReset').on('click', function () {
            if (confirm('¿Quitar el orden propio de esta categoría y usar el orden general?')) send(true);
        });
    });
    </script>
    <?php
}

add_action('wp_ajax_mhbaby_save_product_order', function (): void {
    check_ajax_referer('mhbaby_product_order', 'nonce');
    if (!current_user_can('edit_products')) wp_send_json_error(null, 403);

    $term_id = (int) ($_POST['cat'] ?? 0);
    $ids     = array_values(array_filter(array_map('intval', explode(',', (string) ($_POST['ids'] ?? '')))));

    if ($term_id) {
        if (!empty($_POST['reset'])) {
            delete_term_meta($term_id, MHBABY_ORDER_META);
        } else {
            update_term_meta($term_id, MHBABY_ORDER_META, implode(',', $ids));
        }
        wp_send_json_success();
    }

    // Orden general: menu_order de cada producto (solo los que cambian).
    global $wpdb;
    foreach ($ids as $pos => $id) {
        if (get_post_type($id) !== 'product') continue;
        if ((int) get_post_field('menu_order', $id) === $pos) continue;
        $wpdb->update($wpdb->posts, ['menu_order' => $pos], ['ID' => $id]);
        clean_post_cache($id);
    }
    wp_send_json_success();
});
