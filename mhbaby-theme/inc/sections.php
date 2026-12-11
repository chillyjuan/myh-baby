<?php
/**
 * Constructor de secciones de página.
 *
 * En la home (plantilla "Inicio — M&H Baby") y en cualquier página con la
 * plantilla "Página con secciones", la caja "Secciones de la página" del
 * editor permite añadir secciones de tipos predefinidos, rellenar sus campos,
 * reordenarlas arrastrando, ocultarlas, duplicarlas y borrarlas.
 *
 * - Tipos de sección y sus campos: mhbaby_section_types() (más abajo).
 * - HTML de cada tipo: template-parts/sections/{tipo}.php, que recibe $d
 *   (los datos ya saneados, con los valores por defecto aplicados).
 * - Datos: post meta _mhbaby_sections = [['type'=>…, 'hidden'=>bool, 'data'=>[…]], …]
 * - Interfaz del editor: assets/js/sections-admin.js + assets/css/sections-admin.css
 *
 * La home, mientras no se guarde desde el constructor, se monta con lo que
 * había antes (campos antiguos de "Contenidos de la Home" + imágenes del hero
 * del Personalizador): ver mhbaby_default_home_sections().
 */

defined('ABSPATH') || exit;

const MHBABY_SECTIONS_META = '_mhbaby_sections';
const MHBABY_TPL_HOME      = 'page-templates/template-home.php';
const MHBABY_TPL_SECTIONS  = 'page-templates/template-sections.php';

/**
 * Tipos de sección. Campos: [clave, etiqueta, tipo, valor por defecto, extra]
 * Tipos de campo: text, textarea, html, url, image, number, select (extra =
 * opciones), product_cat, product_cats, repeater (extra = ['fields'=>…,
 * 'item'=>'nombre de cada elemento', 'max'=>n]).
 */
function mhbaby_section_types(): array {
    $icons = ['envio' => 'Camión (envíos)', 'prenda' => 'Camiseta', 'mundo' => 'Mundo', 'ninguno' => 'Sin icono'];
    return [
        'hero' => [
            'label' => 'Hero (carrusel de fotos)',
            'desc'  => 'Fotos a pantalla completa que van pasando, cada una con su texto y enlace.',
            'max'   => 1,
            'fields' => [
                ['slides', 'Fotos', 'repeater', [], ['item' => 'Foto', 'max' => 8, 'fields' => [
                    ['image', 'Imagen', 'image', ''],
                    ['label', 'Etiqueta (texto pequeño)', 'text', ''],
                    ['title', 'Título (Enter = salto de línea)', 'textarea', ''],
                    ['btn',   'Texto del botón (vacío = sin botón)', 'text', ''],
                    ['link',  'Enlace del botón', 'url', ''],
                ]]],
            ],
        ],
        'features' => [
            'label' => 'Barra de ventajas',
            'desc'  => 'Franja con iconos y textos cortos (envíos gratis, plazos…).',
            'fields' => [
                ['items', 'Ventajas', 'repeater', [], ['item' => 'Ventaja', 'max' => 4, 'fields' => [
                    ['icon', 'Icono', 'select', 'envio', $icons],
                    ['text', 'Texto', 'text', ''],
                    ['link', 'Enlace (opcional)', 'url', ''],
                ]]],
            ],
        ],
        'cats_grid' => [
            'label' => 'Rejilla de categorías',
            'desc'  => 'Fotos de categorías con su nombre.',
            'fields' => [
                ['title', 'Título', 'text', 'Categorías principales'],
                ['cats', 'Categorías (si no eliges ninguna, salen las marcadas como "principal")', 'product_cats', []],
                ['max', 'Número máximo', 'number', 12],
            ],
        ],
        'products' => [
            'label' => 'Productos',
            'desc'  => 'Fila de productos: destacados, novedades, ofertas o de una categoría.',
            'fields' => [
                ['title', 'Título', 'text', 'Productos destacados'],
                ['source', 'Qué productos', 'select', 'featured', [
                    'featured' => 'Destacados en la home (casilla del producto)',
                    'new'      => 'Novedades (los más recientes)',
                    'sale'     => 'En oferta',
                    'category' => 'De una categoría',
                ]],
                ['category', 'Categoría (si eliges "De una categoría")', 'product_cat', 0],
                ['count', 'Número de productos', 'number', 5],
                ['btn', 'Texto del botón', 'text', 'Ver todos'],
                ['btn_link', 'Enlace del botón (vacío = tienda)', 'url', ''],
            ],
        ],
        'gender_banners' => [
            'label' => 'Banners grandes con foto',
            'desc'  => 'Dos (o más) fotos grandes enlazadas, como Niñas / Niños.',
            'fields' => [
                ['cards', 'Banners', 'repeater', [], ['item' => 'Banner', 'max' => 4, 'fields' => [
                    ['title', 'Título', 'text', ''],
                    ['subtitle', 'Subtítulo', 'text', ''],
                    ['image', 'Imagen', 'image', ''],
                    ['link', 'Enlace', 'url', ''],
                ]]],
            ],
        ],
        'looks' => [
            'label' => 'Looks destacados',
            'desc'  => 'Texto con botón y las fotos de los 2 últimos looks.',
            'fields' => [
                ['label', 'Etiqueta', 'text', 'm&h looks'],
                ['title', 'Título (Enter = salto de línea)', 'textarea', "Los looks\nmás destacados"],
                ['desc', 'Descripción', 'textarea', 'Combinaciones completas ya pensadas para cada ocasión: elige el look y viste de una vez.'],
                ['btn', 'Texto del botón', 'text', 'Ver looks'],
            ],
        ],
        'banner' => [
            'label' => 'Banner con foto de fondo',
            'desc'  => 'Foto a todo el ancho con un título y un botón encima.',
            'fields' => [
                ['image', 'Imagen de fondo (vacía = la de la categoría)', 'image', ''],
                ['title', 'Título', 'text', ''],
                ['btn', 'Texto del botón', 'text', 'Ver más'],
                ['category', 'Categoría a la que enlaza', 'product_cat', 0],
                ['link', 'O un enlace (tiene prioridad sobre la categoría)', 'url', ''],
            ],
        ],
        'image_text' => [
            'label' => 'Imagen y texto',
            'desc'  => 'Una foto a un lado y un texto con botón al otro.',
            'fields' => [
                ['image', 'Imagen', 'image', ''],
                ['side', 'Imagen a la', 'select', 'izquierda', ['izquierda' => 'Izquierda', 'derecha' => 'Derecha']],
                ['label', 'Etiqueta', 'text', ''],
                ['title', 'Título (Enter = salto de línea)', 'textarea', ''],
                ['text', 'Texto', 'html', ''],
                ['btn', 'Texto del botón (vacío = sin botón)', 'text', ''],
                ['link', 'Enlace del botón', 'url', ''],
            ],
        ],
        'text' => [
            'label' => 'Texto',
            'desc'  => 'Un bloque de texto con título.',
            'fields' => [
                ['label', 'Etiqueta', 'text', ''],
                ['title', 'Título (Enter = salto de línea)', 'textarea', ''],
                ['text', 'Texto', 'html', ''],
                ['align', 'Alineación', 'select', 'centro', ['centro' => 'Centrado', 'izquierda' => 'A la izquierda']],
            ],
        ],
        'content' => [
            'label' => 'Contenido del editor',
            'desc'  => 'Lo que escribas en el editor de bloques de esta página.',
            'max'   => 1,
            'fields' => [],
        ],
    ];
}

// ── Datos ─────────────────────────────────────────────────────────────────────

/** Secciones guardadas de una página (o las de por defecto si aún no hay). */
function mhbaby_get_sections(int $post_id): array {
    $saved = get_post_meta($post_id, MHBABY_SECTIONS_META, true);
    if (is_array($saved)) return $saved;
    $tpl = get_post_meta($post_id, '_wp_page_template', true);
    $is_home = $tpl === MHBABY_TPL_HOME || $post_id === (int) get_option('page_on_front');
    return $is_home ? mhbaby_default_home_sections($post_id) : [['type' => 'content', 'hidden' => false, 'data' => []]];
}

/** Home tal y como estaba antes del constructor (a partir de los campos antiguos). */
function mhbaby_default_home_sections(int $post_id): array {
    $m = function (string $key, string $default = '') use ($post_id): string {
        $v = get_post_meta($post_id, $key, true);
        return ($v !== '' && $v !== false) ? (string) $v : $default;
    };
    $slides = [];
    for ($i = 1; $i <= 5; $i++) {
        $slides[] = [
            'image' => get_theme_mod("mhbaby_hero_{$i}") ?: get_template_directory_uri() . "/assets/images/hero-{$i}.jpg",
            'label' => $m("mhbaby_hero_label_{$i}", $i === 1 ? 'Nueva colección · Verano 2025' : ''),
            'title' => $m("mhbaby_hero_title_{$i}", $i === 1 ? "Prendas hechas\ncon mimo y algodón" : ''),
            'btn'   => $m('mhbaby_hero_btn', 'Ver colección'),
            'link'  => $m("mhbaby_hero_link_{$i}"),
        ];
    }
    $envios = mhbaby_opt('mhbaby_footer_envios_url', '');
    $pueri  = get_term_by('slug', 'puericultura', 'product_cat');
    $nina   = get_term_by('slug', 'nina', 'product_cat');
    $nino   = get_term_by('slug', 'nino', 'product_cat');
    $theme  = get_template_directory_uri();

    $s = fn(string $type, array $data) => ['type' => $type, 'hidden' => false, 'data' => $data];
    return [
        $s('hero', ['slides' => $slides]),
        $s('features', ['items' => [
            ['icon' => 'envio',  'text' => $m('mhbaby_feat_1', 'Envíos gratis. +50€'), 'link' => $m('mhbaby_feat_1_link', $envios)],
            ['icon' => 'prenda', 'text' => $m('mhbaby_feat_2', 'Tarifas envíos.'),     'link' => $m('mhbaby_feat_2_link', $envios)],
            ['icon' => 'mundo',  'text' => $m('mhbaby_feat_3', 'Envíos 24/48 h.'),     'link' => $m('mhbaby_feat_3_link', $envios)],
        ]]),
        $s('cats_grid', ['title' => $m('mhbaby_home_cats_title', 'Categorías principales'), 'cats' => [], 'max' => 12]),
        $s('products', [
            'title' => $m('mhbaby_home_tab_featured', 'Productos'), 'source' => 'featured', 'category' => 0,
            'count' => 5, 'btn' => $m('mhbaby_home_tab_all', 'Ver todos'), 'btn_link' => '',
        ]),
        $s('gender_banners', ['cards' => [
            [
                'title' => $m('mhbaby_home_nina_title', 'Niñas'), 'subtitle' => $m('mhbaby_home_nina_sub', '12m - 5 años'),
                'image' => $m('mhbaby_home_nina_img', $theme . '/assets/images/coleccion-nina.png'),
                'link'  => $m('mhbaby_home_nina_link', $nina ? (string) get_term_link($nina) : '/nina'),
            ],
            [
                'title' => $m('mhbaby_home_nino_title', 'Niños'), 'subtitle' => $m('mhbaby_home_nino_sub', '12m - 5 años'),
                'image' => $m('mhbaby_home_nino_img', $theme . '/assets/images/coleccion-nino.png'),
                'link'  => $m('mhbaby_home_nino_link', $nino ? (string) get_term_link($nino) : '/nino'),
            ],
        ]]),
        $s('looks', [
            'label' => $m('mhbaby_home_looks_label', 'm&h looks'),
            'title' => $m('mhbaby_home_looks_title', "Los looks\nmás destacados"),
            'desc'  => $m('mhbaby_home_looks_desc', 'Combinaciones completas ya pensadas para cada ocasión: elige el look y viste de una vez.'),
            'btn'   => $m('mhbaby_home_looks_btn', 'Ver looks'),
        ]),
        $s('banner', [
            'image' => $m('mhbaby_home_pueri_img'),
            'title' => $m('mhbaby_home_pueri_title', 'Descubre nuestra colección de puericultura'),
            'btn'   => $m('mhbaby_home_pueri_btn', 'Ver puericultura'),
            'category' => $pueri ? $pueri->term_id : 0,
            'link'  => '',
        ]),
    ];
}

/** Datos de una sección con los valores por defecto de sus campos aplicados. */
function mhbaby_section_with_defaults(string $type, array $data): array {
    $def = mhbaby_section_types()[$type] ?? null;
    if (!$def) return $data;
    foreach ($def['fields'] as $f) {
        if (!array_key_exists($f[0], $data)) $data[$f[0]] = $f[3];
    }
    return $data;
}

// ── Saneado (al guardar) ──────────────────────────────────────────────────────

function mhbaby_sanitize_field(array $f, $val) {
    [$key, , $type, $default] = $f;
    $extra = $f[4] ?? [];
    switch ($type) {
        case 'text':     return sanitize_text_field((string) $val);
        case 'textarea': return sanitize_textarea_field((string) $val);
        case 'html':     return wp_kses_post((string) $val);
        case 'url':
        case 'image':    return esc_url_raw(trim((string) $val));
        case 'number':   return max(0, (int) $val);
        case 'select':   return array_key_exists((string) $val, $extra) ? (string) $val : $default;
        case 'product_cat':  return absint($val);
        case 'product_cats': return array_values(array_filter(array_map('absint', (array) $val)));
        case 'repeater':
            $items = [];
            foreach (array_slice((array) $val, 0, $extra['max'] ?? 50) as $item) {
                if (!is_array($item)) continue;
                $clean = [];
                foreach ($extra['fields'] as $sf) $clean[$sf[0]] = mhbaby_sanitize_field($sf, $item[$sf[0]] ?? $sf[3]);
                $items[] = $clean;
            }
            return $items;
    }
    return $default;
}

function mhbaby_sanitize_sections($raw): array {
    $types = mhbaby_section_types();
    $out = [];
    $count = [];
    foreach ((array) $raw as $s) {
        if (!is_array($s) || !isset($types[$s['type'] ?? ''])) continue;
        $type = $s['type'];
        $def  = $types[$type];
        $count[$type] = ($count[$type] ?? 0) + 1;
        if (!empty($def['max']) && $count[$type] > $def['max']) continue;
        $data = [];
        foreach ($def['fields'] as $f) {
            $data[$f[0]] = mhbaby_sanitize_field($f, $s['data'][$f[0]] ?? $f[3]);
        }
        $out[] = ['type' => $type, 'hidden' => !empty($s['hidden']), 'data' => $data];
    }
    return $out;
}

// ── Pintado en la web ─────────────────────────────────────────────────────────

function mhbaby_render_sections(int $post_id): void {
    $visible = array_filter(mhbaby_get_sections($post_id), fn($s) => empty($s['hidden']));
    // El header es fijo y va encima del hero; si la página no empieza por un
    // hero, se deja su hueco para que no tape la primera sección.
    $first = reset($visible);
    if (!$first || ($first['type'] ?? '') !== 'hero') echo '<div class="sec-top-space" aria-hidden="true"></div>';

    foreach ($visible as $i => $s) {
        $type = $s['type'] ?? '';
        $file = get_template_directory() . '/template-parts/sections/' . sanitize_file_name($type) . '.php';
        if (!isset(mhbaby_section_types()[$type]) || !file_exists($file)) continue;
        $d = mhbaby_section_with_defaults($type, (array) ($s['data'] ?? []));
        $section_index = $i;
        include $file;
    }
}

/** Enlace de un campo url: admite rutas relativas ("/nina/") del propio sitio. */
function mhbaby_section_url(string $url): string {
    if ($url === '') return '';
    return str_starts_with($url, '/') ? home_url($url) : $url;
}

// ── Caja del editor ───────────────────────────────────────────────────────────

function mhbaby_page_uses_sections(\WP_Post $post): bool {
    $tpl = get_post_meta($post->ID, '_wp_page_template', true);
    return in_array($tpl, [MHBABY_TPL_HOME, MHBABY_TPL_SECTIONS], true)
        || $post->ID === (int) get_option('page_on_front');
}

add_action('add_meta_boxes_page', function (\WP_Post $post): void {
    if (!mhbaby_page_uses_sections($post)) return;
    add_meta_box('mhbaby_sections', 'Secciones de la página', 'mhbaby_render_sections_box', 'page', 'normal', 'high');
});

add_action('admin_enqueue_scripts', function (string $hook): void {
    if ($hook !== 'post.php' && $hook !== 'post-new.php') return;
    global $post;
    if (!$post || $post->post_type !== 'page' || !mhbaby_page_uses_sections($post)) return;
    $dir = get_template_directory();
    $uri = get_template_directory_uri();
    wp_enqueue_media();
    wp_enqueue_script('jquery-ui-sortable');
    wp_enqueue_style('mhbaby-sections-admin', $uri . '/assets/css/sections-admin.css', [], filemtime($dir . '/assets/css/sections-admin.css'));
    wp_enqueue_script('mhbaby-sections-admin', $uri . '/assets/js/sections-admin.js', ['jquery', 'jquery-ui-sortable'], filemtime($dir . '/assets/js/sections-admin.js'), true);
});

function mhbaby_render_sections_box(\WP_Post $post): void {
    wp_nonce_field('mhbaby_sections_save', 'mhbaby_sections_nonce');

    // Esquema para el JS: tipos con sus campos en formato objeto.
    $schema = [];
    foreach (mhbaby_section_types() as $key => $t) {
        $schema[$key] = [
            'label'  => $t['label'],
            'desc'   => $t['desc'],
            'max'    => $t['max'] ?? 0,
            'fields' => array_map('mhbaby_field_for_js', $t['fields']),
        ];
    }
    $cats = [];
    $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name']);
    foreach (is_array($terms) ? $terms : [] as $t) {
        $parent = $t->parent ? get_term($t->parent, 'product_cat') : null;
        $cats[] = ['id' => $t->term_id, 'name' => ($parent instanceof WP_Term ? mhbaby_cat_name($parent->name) . ' › ' : '') . mhbaby_cat_name($t->name)];
    }
    usort($cats, fn($a, $b) => strcoll($a['name'], $b['name']));

    $sections = array_map(function ($s) {
        $s['data'] = mhbaby_section_with_defaults($s['type'], (array) ($s['data'] ?? []));
        return $s;
    }, mhbaby_get_sections($post->ID));
    ?>
    <div id="mhbabySectionsApp"
         data-schema="<?= esc_attr(wp_json_encode($schema)); ?>"
         data-cats="<?= esc_attr(wp_json_encode($cats)); ?>"
         data-value="<?= esc_attr(wp_json_encode($sections)); ?>"></div>
    <input type="hidden" name="mhbaby_sections_json" id="mhbabySectionsInput" value="<?= esc_attr(wp_json_encode($sections)); ?>">
    <?php
}

function mhbaby_field_for_js(array $f): array {
    $out = ['key' => $f[0], 'label' => $f[1], 'type' => $f[2], 'default' => $f[3]];
    $extra = $f[4] ?? [];
    if ($f[2] === 'select') $out['options'] = $extra;
    if ($f[2] === 'repeater') {
        $out['item']   = $extra['item'] ?? 'Elemento';
        $out['max']    = $extra['max'] ?? 0;
        $out['fields'] = array_map('mhbaby_field_for_js', $extra['fields']);
    }
    return $out;
}

// Meta auxiliar: el JS lo cambia para que el editor de bloques detecte que
// hay cambios sin guardar en el constructor (si no, "Actualizar" no se activa).
add_action('init', function (): void {
    register_post_meta('page', 'mhbaby_sections_rev', [
        'single'        => true,
        'type'          => 'string',
        'show_in_rest'  => true,
        'auth_callback' => fn() => current_user_can('edit_pages'),
    ]);
});

add_action('save_post_page', function (int $post_id): void {
    if (!isset($_POST['mhbaby_sections_nonce']) || !wp_verify_nonce($_POST['mhbaby_sections_nonce'], 'mhbaby_sections_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_page', $post_id)) return;
    if (!isset($_POST['mhbaby_sections_json'])) return;

    $raw = json_decode(wp_unslash($_POST['mhbaby_sections_json']), true);
    if (!is_array($raw)) return; // JSON roto: mejor no tocar lo guardado
    // update_post_meta quita las barras invertidas: se vuelven a poner antes
    update_post_meta($post_id, MHBABY_SECTIONS_META, wp_slash(mhbaby_sanitize_sections($raw)));
});
