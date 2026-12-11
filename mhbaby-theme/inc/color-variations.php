<?php
/**
 * Un producto variable con el atributo Color marcado como "Usado para
 * variaciones" (y al menos 2 colores con variaciones) se muestra en los
 * listados como una tarjeta por color: "Blusa Azul", "Blusa Roja"… cada una
 * con su foto, su precio y sus tallas. Todas enlazan a la misma ficha con el
 * color ya elegido (?attribute_pa_color=azul); en la ficha se cambia de
 * color sin cambiar de producto.
 *
 * Los productos con Color solo descriptivo (no usado para variaciones, p. ej.
 * un vestido "flores rojas y azules") no se tocan.
 */

defined('ABSPATH') || exit;

/** ¿Es un atributo de color? (pa_color, "Color", "colour"…) */
function mhbaby_is_color_attribute(string $name): bool {
    return stripos($name, 'color') !== false || stripos($name, 'colour') !== false;
}

/**
 * Datos por color de un producto que se reparte en tarjetas por color, o []
 * si no aplica. Formato:
 *   ['attr_name' => 'pa_color', 'attr_key' => 'attribute_pa_color',
 *    'colors' => [slug => [slug, label, hex, url, img_card, img_product,
 *                          img_full, price, reg_price, on_sale, in_stock,
 *                          sizes => [swatch…]]]]
 */
function mhbaby_color_split(WC_Product $product): array {
    static $cache = [];
    $pid = $product->get_id();
    if (isset($cache[$pid])) return $cache[$pid];
    $cache[$pid] = [];

    if (!$product instanceof WC_Product_Variable) return [];

    $color_attr = null;
    foreach ($product->get_attributes() as $name => $attr) {
        if ($attr->get_variation() && mhbaby_is_color_attribute($name)) { $color_attr = $name; break; }
    }
    if ($color_attr === null) return [];

    $size_attr = null;
    foreach ($product->get_attributes() as $name => $attr) {
        if ($attr->get_variation() && mhbaby_is_size_attribute($name)) { $size_attr = $name; break; }
    }

    $color_key = 'attribute_' . sanitize_title($color_attr);
    $size_key  = $size_attr ? 'attribute_' . sanitize_title($size_attr) : '';

    // Orden de los colores: el del producto (orden de los términos del atributo)
    $variation_attrs = $product->get_variation_attributes();
    $order = array_values((array) ($variation_attrs[$color_attr] ?? []));

    $by_color = [];
    foreach ($product->get_available_variations() as $v) {
        $slug = $v['attributes'][$color_key] ?? '';
        if ($slug === '') continue; // "cualquier color": no se puede asignar a una tarjeta
        $by_color[$slug][] = $v;
    }
    if (count($by_color) < 2) return [];

    uksort($by_color, function ($a, $b) use ($order) {
        $pa = array_search($a, $order); $pb = array_search($b, $order);
        return ($pa === false ? 999 : $pa) <=> ($pb === false ? 999 : $pb);
    });

    $permalink = get_permalink($pid);
    $parent_img_id = (int) $product->get_image_id();
    $colors = [];
    foreach ($by_color as $slug => $vars) {
        $img_id = 0;
        foreach ($vars as $v) {
            if (!empty($v['image_id']) && (int) $v['image_id'] !== $parent_img_id) { $img_id = (int) $v['image_id']; break; }
        }
        if (!$img_id) $img_id = $parent_img_id;

        $price = null; $reg = null; $on_sale = false; $in_stock = false; $sizes = [];
        foreach ($vars as $v) {
            $p = (float) $v['display_price'];
            $r = (float) $v['display_regular_price'];
            if ($price === null || $p < $price) { $price = $p; $reg = $r; }
            if ($r > $p) $on_sale = true;
            if (!empty($v['is_in_stock'])) $in_stock = true;
            if ($size_key !== '' && ($v['attributes'][$size_key] ?? '') !== '') {
                $size_slug = $v['attributes'][$size_key];
                $sizes[] = [
                    'variation_id'    => $v['variation_id'],
                    'attribute_name'  => $size_key,
                    'attribute_value' => $size_slug,
                    'label'           => mhbaby_variation_attr_label($product, $size_attr, $size_slug),
                    'in_stock'        => !empty($v['is_in_stock']),
                    // Para la tarjeta: añadir al carrito necesita también el color
                    'extra_attrs'     => [$color_key => $slug],
                ];
            }
        }

        $term = taxonomy_exists($color_attr) ? get_term_by('slug', $slug, $color_attr) : null;
        $colors[$slug] = [
            'slug'        => $slug,
            'label'       => mhbaby_variation_attr_label($product, $color_attr, $slug),
            'hex'         => $term ? (get_term_meta($term->term_id, 'mhbaby_color_hex', true) ?: '#CCCCCC') : '#CCCCCC',
            'url'         => add_query_arg($color_key, $slug, $permalink),
            'img_id'      => $img_id,
            'img_card'    => $img_id ? (wp_get_attachment_image_url($img_id, 'mhbaby-card') ?: '') : '',
            'img_product' => $img_id ? (wp_get_attachment_image_url($img_id, 'mhbaby-product') ?: '') : '',
            'img_full'    => $img_id ? (wp_get_attachment_image_url($img_id, 'full') ?: '') : '',
            'img_thumb'   => $img_id ? (wp_get_attachment_image_url($img_id, 'thumbnail') ?: '') : '',
            'price'       => (float) $price,
            'reg_price'   => (float) $reg,
            'on_sale'     => $on_sale,
            'in_stock'    => $in_stock,
            'sizes'       => $sizes,
        ];
    }

    return $cache[$pid] = [
        'attr_name' => $color_attr,
        'attr_key'  => $color_key,
        'colors'    => $colors,
    ];
}

/**
 * Color elegido en la ficha: el de la URL si es válido; si no, el primero
 * con stock; si no, el primero.
 */
function mhbaby_active_color(array $split): string {
    $req = isset($_GET[$split['attr_key']]) ? sanitize_title(wp_unslash($_GET[$split['attr_key']])) : '';
    if ($req !== '' && isset($split['colors'][$req])) return $req;
    foreach ($split['colors'] as $slug => $c) if ($c['in_stock']) return $slug;
    return (string) array_key_first($split['colors']);
}
