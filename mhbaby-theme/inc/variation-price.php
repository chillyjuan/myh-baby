<?php
/**
 * PRECIO ÚNICO EN PRODUCTOS VARIABLES
 *
 * En la pestaña General del producto variable hay dos campos, "Precio" y
 * "Precio rebajado", como en un producto simple. Al guardar el producto se
 * copian a sus variaciones, así no hay que poner el precio talla por talla.
 *
 * Reglas al guardar:
 * - El campo muestra el precio que tiene la mayoría de las variaciones.
 * - Se actualizan las variaciones sin precio y las que tenían ese precio. Una
 *   variación con un precio propio distinto (p. ej. un color más caro, puesto
 *   en la variación) se respeta. Igual con la rebaja.
 * - Dejar vacío el precio no cambia nada (no se borran precios).
 * - Las variaciones que se creen después ("Generar variaciones", "Añadir")
 *   nacen ya con el precio guardado.
 */

defined('ABSPATH') || exit;

/**
 * Precio "común" de las variaciones: el que tiene la mayoría (o el guardado
 * en el producto, si alguna variación lo tiene). Las que tienen otro precio
 * cuentan como "precio propio" y no se tocan al guardar.
 * Devuelve ['regular', 'sale', 'own_regular' => nº con precio propio,
 * 'own_sale' => nº con rebaja propia, 'count'].
 */
function mhbaby_varprice_common(int $product_id): array {
    $children = get_posts([
        'post_type'   => 'product_variation',
        'post_parent' => $product_id,
        'post_status' => ['publish', 'private'],
        'numberposts' => -1,
        'fields'      => 'ids',
    ]);
    $regular = [];
    $sale    = [];
    foreach ($children as $vid) {
        $r = (string) get_post_meta($vid, '_regular_price', true);
        if ($r !== '') $regular[] = $r;
        $sale[] = (string) get_post_meta($vid, '_sale_price', true);
    }
    $pick = function (array $values, string $saved): string {
        if (!$values) return '';
        if (in_array($saved, $values, true)) return $saved;
        $counts = array_count_values($values);
        arsort($counts);
        return (string) array_key_first($counts);
    };
    $reg_common  = $pick($regular, (string) get_post_meta($product_id, '_mhbaby_vp_regular', true));
    $sale_common = $pick($sale, (string) get_post_meta($product_id, '_mhbaby_vp_sale', true));
    return [
        'regular'     => $reg_common,
        'sale'        => $sale_common,
        'own_regular' => count(array_filter($regular, fn($v) => $v !== $reg_common)),
        'own_sale'    => count(array_filter($sale, fn($v) => $v !== $sale_common)),
        'count'       => count($children),
    ];
}

// ── Campos en la pestaña General (solo productos variables) ──────────────────

add_action('woocommerce_product_options_general_product_data', function (): void {
    global $post;
    $c   = mhbaby_varprice_common((int) $post->ID);
    $cur = get_woocommerce_currency_symbol();

    echo '<div class="options_group show_if_variable mhbaby-varprice">';
    echo '<p class="form-field"><strong style="display:block;padding:6px 12px 2px;font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:#777;">Precio de todas las tallas</strong></p>';

    woocommerce_wp_text_input([
        'id'          => '_mhbaby_vp_regular',
        'value'       => wc_format_localized_price($c['regular']),
        'label'       => 'Precio (' . $cur . ')',
        'data_type'   => 'price',
        'description' => 'Se pone en todas las tallas y colores al guardar. Si una variación necesita un precio distinto, cámbialo en esa variación y se respetará.'
            . ($c['own_regular'] ? ' <strong>' . sprintf(_n('%d variación tiene precio propio y no se cambiará.', '%d variaciones tienen precio propio y no se cambiarán.', $c['own_regular']), $c['own_regular']) . '</strong>' : ''),
        'desc_tip'    => false,
    ]);
    woocommerce_wp_text_input([
        'id'          => '_mhbaby_vp_sale',
        'value'       => wc_format_localized_price($c['sale']),
        'label'       => 'Precio rebajado (' . $cur . ')',
        'data_type'   => 'price',
        'description' => 'Opcional. Vacío = sin rebaja.'
            . ($c['own_sale'] ? ' <strong>' . sprintf(_n('%d variación tiene una rebaja distinta y no se cambiará.', '%d variaciones tienen una rebaja distinta y no se cambiarán.', $c['own_sale']), $c['own_sale']) . '</strong>' : ''),
        'desc_tip'    => false,
    ]);

    // Lo que mostraban los campos al abrir la página, para saber qué
    // variaciones "seguían" el precio común y cuáles tienen uno propio.
    printf('<input type="hidden" name="_mhbaby_vp_state" value="%s">', esc_attr(wp_json_encode($c)));
    echo '</div>';
}, 5);

// Aviso en la pestaña Variaciones.
add_action('woocommerce_variable_product_before_variations', function (): void {
    echo '<div class="inline notice notice-info" style="margin:10px;"><p>'
       . 'El precio se pone una sola vez en la pestaña <strong>General → Precio</strong> y se copia a todas las variaciones al guardar. '
       . 'Aquí solo hace falta cambiarlo si una talla o color tiene un precio distinto.'
       . '</p></div>';
});

// ── Guardar ──────────────────────────────────────────────────────────────────

// Prioridad 30: después de que WooCommerce guarde el producto (10). Las
// variaciones ya se han guardado por AJAX antes de enviar el formulario.
add_action('woocommerce_process_product_meta', function (int $post_id): void {
    if (!isset($_POST['_mhbaby_vp_state'], $_POST['_mhbaby_vp_regular'])) return;
    $product = wc_get_product($post_id);
    if (!$product || !$product->is_type('variable')) return;

    $old = json_decode(wp_unslash((string) $_POST['_mhbaby_vp_state']), true) ?: [];
    $old += ['regular' => '', 'sale' => ''];

    $new_regular = wc_format_decimal(wc_clean(wp_unslash($_POST['_mhbaby_vp_regular'])));
    $new_sale    = wc_format_decimal(wc_clean(wp_unslash($_POST['_mhbaby_vp_sale'] ?? '')));

    if ($new_sale !== '' && $new_regular !== '' && (float) $new_sale >= (float) $new_regular) {
        if (class_exists('WC_Admin_Meta_Boxes')) {
            WC_Admin_Meta_Boxes::add_error('El precio rebajado tiene que ser más bajo que el precio. No se ha aplicado la rebaja.');
        }
        $new_sale = (string) $old['sale'];
    }

    // Guardado para las variaciones que se creen más tarde.
    update_post_meta($post_id, '_mhbaby_vp_regular', $new_regular);
    update_post_meta($post_id, '_mhbaby_vp_sale', $new_sale);

    $same = fn(string $a, string $b): bool => $a === $b || ($a !== '' && $b !== '' && (float) $a === (float) $b);
    $changed = 0;

    foreach ($product->get_children() as $vid) {
        $v = wc_get_product($vid);
        if (!$v) continue;
        $reg  = (string) $v->get_regular_price('edit');
        $sale = (string) $v->get_sale_price('edit');
        $dirty = false;

        // Precio normal
        if ($new_regular !== '') {
            $follows = $reg === '' || $same($reg, (string) $old['regular']);
            if ($follows && !$same($reg, $new_regular)) { $v->set_regular_price($new_regular); $dirty = true; }
        }

        // Rebaja
        $sale_touch = $same($sale, (string) $old['sale']);
        if ($sale_touch && !$same($sale, $new_sale)) {
            $base = $dirty ? $new_regular : $reg;
            if ($new_sale === '' || $base === '' || (float) $new_sale < (float) $base) {
                $v->set_sale_price($new_sale);
                if ($new_sale === '') { $v->set_date_on_sale_from(null); $v->set_date_on_sale_to(null); }
                $dirty = true;
            }
        }

        if ($dirty) { $v->save(); $changed++; }
    }

    if ($changed) {
        WC_Product_Variable::sync($post_id);
        wc_delete_product_transients($post_id);
    }
}, 30);

// Variaciones nuevas: nacen con el precio común guardado del producto.
add_action('woocommerce_new_product_variation', function (int $variation_id): void {
    $v = wc_get_product($variation_id);
    if (!$v || (string) $v->get_regular_price('edit') !== '') return;
    $parent = $v->get_parent_id();
    $reg  = (string) get_post_meta($parent, '_mhbaby_vp_regular', true);
    if ($reg === '') $reg = mhbaby_varprice_common($parent)['regular'];
    if ($reg === '') return;
    $sale = (string) get_post_meta($parent, '_mhbaby_vp_sale', true);
    $v->set_regular_price($reg);
    if ($sale !== '' && (float) $sale < (float) $reg) $v->set_sale_price($sale);
    $v->save();
});
