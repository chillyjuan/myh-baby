<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="profile" href="https://gmpg.org/xfn/11">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php
/* ── Menú principal ─────────────────────────────────────────────────────────
   Sale de Apariencia → Menús (ubicación "Menú principal"): orden, nombres y
   enlaces se cambian desde ahí. Cada elemento de primer nivel es un enlace
   del menú; sus hijos forman el desplegable.
   - Si el elemento es una categoría de producto: lleva "Compra por look"
     arriba y, si no tiene hijos en el menú, saca sus subcategorías solas.
   - Mega panel con círculos de estampado: la categoría "colecciones" o
     cualquier elemento con la clase CSS "mega" (Opciones de pantalla →
     Clases CSS en Apariencia → Menús).
   - Clase "sin-look": quita "Compra por look". Clase "sin-desplegable":
     enlace sin desplegable.
   Si no hay menú asignado, se monta como antes, con las categorías. */

/** Nodo de menú normalizado: el mismo formato venga del menú o de las categorías. */
function mhbaby_nav_node(string $label, string $url, ?WP_Term $term, array $classes = []): array {
    return [
        'label'    => $label,
        'url'      => $url,
        'term'     => $term,
        'classes'  => $classes,
        'children' => [],
    ];
}

/** Subcategorías de una categoría como nodos (para desplegables automáticos). */
function mhbaby_nav_term_children(WP_Term $term): array {
    $children = get_terms([
        'taxonomy'   => 'product_cat',
        'parent'     => $term->term_id,
        'hide_empty' => false,
        'orderby'    => 'menu_order',
        'order'      => 'ASC',
    ]);
    $out = [];
    foreach (is_array($children) ? $children : [] as $c) {
        if (!mhbaby_cat_in_menu($c)) continue; // "Aparecer en el menú" desactivado
        $link = get_term_link($c);
        if (is_wp_error($link)) continue;
        $out[] = mhbaby_nav_node(mhbaby_cat_name($c->name), $link, $c);
    }
    return $out;
}

/** Menú desde Apariencia → Menús, o null si no hay ninguno asignado. */
function mhbaby_nav_from_menu(): ?array {
    $locations = get_nav_menu_locations();
    if (empty($locations['primary'])) return null;
    $items = wp_get_nav_menu_items($locations['primary']);
    if (!$items) return null;

    $nodes = [];
    $by_id = [];
    foreach ($items as $item) {
        $term = null;
        if ($item->type === 'taxonomy' && $item->object === 'product_cat') {
            $t = get_term((int) $item->object_id, 'product_cat');
            if ($t instanceof WP_Term) $term = $t;
            // "Aparecer en el menú" desactivado: fuera (si es de la barra
            // superior, su desplegable también, porque sus hijos ya no
            // encuentran a su padre en $by_id).
            if ($term && !mhbaby_cat_in_menu($term)) continue;
        }
        $node = mhbaby_nav_node($item->title, $item->url, $term, array_filter((array) $item->classes));
        if ((int) $item->menu_item_parent === 0) {
            $nodes[$item->ID] = $node;
            $by_id[$item->ID] = &$nodes[$item->ID];
        } elseif (isset($by_id[(int) $item->menu_item_parent])) {
            // Solo dos niveles: los nietos se ignoran.
            $by_id[(int) $item->menu_item_parent]['children'][] = $node;
        }
    }
    unset($by_id);
    return array_values($nodes);
}

/** Menú automático con las categorías principales (lo de siempre, sin menú asignado). */
function mhbaby_nav_from_categories(): array {
    $default_cat = (int) get_option('default_product_cat');
    $cats = get_terms([
        'taxonomy'   => 'product_cat',
        'parent'     => 0,
        'hide_empty' => false,
        'orderby'    => 'menu_order',
        'order'      => 'ASC',
        'exclude'    => $default_cat ? [$default_cat] : [],
    ]);
    $cats = is_array($cats) ? $cats : [];

    // Orden fijo ("bano" al final, a la derecha del todo)
    $order = ['colecciones','bebe','nina','nino','punto','calzado','puericultura','rebajas-invierno','rebajas','bano'];
    usort($cats, function (WP_Term $a, WP_Term $b) use ($order): int {
        $pa = array_search($a->slug, $order);
        $pb = array_search($b->slug, $order);
        return ($pa === false ? 99 : $pa) - ($pb === false ? 99 : $pb);
    });

    $labels = ['rebajas-invierno' => 'Rebajas', 'rebajas' => 'Rebajas'];
    $nodes = [];
    foreach ($cats as $cat) {
        if (!mhbaby_cat_in_menu($cat)) continue;
        $link = get_term_link($cat);
        if (is_wp_error($link)) continue;
        $nodes[] = mhbaby_nav_node($labels[$cat->slug] ?? mhbaby_cat_name($cat->name), $link, $cat);
    }
    return $nodes;
}

/** Completa cada nodo: clave, tipo de panel, "Compra por look" e hijos automáticos. */
function mhbaby_nav_prepare(array $nodes): array {
    foreach ($nodes as $i => &$n) {
        $cls  = $n['classes'];
        $term = $n['term'];
        if ($term && !$n['children'] && !in_array('sin-desplegable', $cls, true)) {
            $n['children'] = mhbaby_nav_term_children($term);
        }
        if (in_array('sin-desplegable', $cls, true)) $n['children'] = [];
        $n['key']  = $term ? $term->slug : 'item-' . $i;
        $n['look'] = $term && !in_array('sin-look', $cls, true) && !in_array('sin-desplegable', $cls, true)
            ? mhbaby_looks_url_for_category($term) : '';
        $n['mega'] = in_array('mega', $cls, true) || ($term && $term->slug === 'colecciones');
        $n['has_panel'] = $n['look'] !== '' || count($n['children']) > 0;
        $n['label_upper'] = mb_strtoupper($n['label'], 'UTF-8');
    }
    unset($n);
    return $nodes;
}

$mhbaby_nav = mhbaby_nav_prepare(mhbaby_nav_from_menu() ?? mhbaby_nav_from_categories());

/**
 * Mega panel (Colecciones): cada hijo lleva un círculo con su estampado/imagen.
 */
function mhbaby_mega_panel(array $node): void { ?>
    <div class="mega-panel mega-panel--collections">
        <p class="mega-panel__label"><?= esc_html($node['label_upper']); ?></p>
        <div class="mega-panel__sep"></div>
        <div class="mega-panel__list">
            <?php if ($node['look']): ?>
                <a href="<?= esc_url($node['look']); ?>" class="mega-panel__item mega-panel__item--look">
                    Compra por look
                </a>
            <?php endif; ?>
            <?php foreach ($node['children'] as $c):
                $img = $c['term'] ? mhbaby_cat_image($c['term']->term_id, 'thumbnail') : '';
            ?>
                <a href="<?= esc_url($c['url']); ?>" class="mega-panel__item mega-panel__item--swatch">
                    <span class="mega-panel__swatch"<?= $img ? ' style="background-image:url(' . esc_url($img) . ')"' : ''; ?>></span>
                    <?= esc_html($c['label']); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}

/**
 * Desplegable simple.
 */
function mhbaby_dropdown_panel(array $node): void { ?>
    <div class="dropdown-panel">
        <p class="dropdown-panel__label"><?= esc_html($node['label_upper']); ?></p>
        <div class="dropdown-panel__sep"></div>
        <div class="dropdown-panel__list">
            <?php if ($node['look']): ?>
                <a href="<?= esc_url($node['look']); ?>" class="dropdown-panel__item dropdown-panel__item--look">
                    Compra por look
                </a>
            <?php endif; ?>
            <?php foreach ($node['children'] as $c): ?>
                <a href="<?= esc_url($c['url']); ?>" class="dropdown-panel__item">
                    <?= esc_html($c['label']); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}

/**
 * Menú móvil: acordeón sencillo, sin imágenes ni mega panel.
 */
function mhbaby_mobile_nav_items(array $nodes): void {
    foreach ($nodes as $n): ?>
        <div class="mobile-nav-item <?= $n['has_panel'] ? 'has-children' : ''; ?>">
            <div class="mobile-nav-item__row">
                <a href="<?= esc_url($n['url']); ?>" class="mobile-nav-item__link">
                    <?= esc_html($n['label']); ?>
                </a>
                <?php if ($n['has_panel']): ?>
                    <button type="button" class="mobile-nav-item__toggle" aria-expanded="false" aria-label="Mostrar subcategorías de <?= esc_attr($n['label']); ?>">
                        <svg width="10" height="6" viewBox="0 0 10 6" fill="none">
                            <path d="M1 1L5 5L9 1" stroke="#40361F" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                <?php endif; ?>
            </div>
            <?php if ($n['has_panel']): ?>
                <div class="mobile-nav-item__panel" hidden>
                    <?php if ($n['look']): ?>
                        <a href="<?= esc_url($n['look']); ?>" class="mobile-nav-item__sublink mobile-nav-item__sublink--look">
                            Compra por look
                        </a>
                    <?php endif; ?>
                    <?php foreach ($n['children'] as $c): ?>
                        <a href="<?= esc_url($c['url']); ?>" class="mobile-nav-item__sublink"><?= esc_html($c['label']); ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach;
}

/**
 * Elementos del menú de escritorio.
 */
function mhbaby_nav_items(array $nodes): void {
    foreach ($nodes as $n):
        $cat_type = !$n['has_panel'] ? '' : ($n['mega'] ? 'has-mega' : 'has-dropdown');
        ?>
        <div class="nav-item <?= esc_attr($cat_type); ?>"
             data-key="<?= esc_attr($n['key']); ?>">
            <a href="<?= esc_url($n['url']); ?>" class="nav-item__link">
                <?= esc_html($n['label']); ?>
                <?php if ($n['has_panel']): ?>
                    <svg class="nav-chevron" width="8" height="5" viewBox="0 0 8 5" fill="none">
                        <path d="M1 1L4 4L7 1" stroke="#40361F" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                <?php endif; ?>
            </a>

            <?php if ($n['has_panel'] && !$n['mega']): ?>
                <div class="nav-panel nav-panel--dropdown">
                    <?php mhbaby_dropdown_panel($n); ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach;
}
?>

<header class="site-header" id="site-header">
    <nav class="navbar" aria-label="Navegación principal">
        <div class="navbar__pill">

            <a href="<?= esc_url(home_url('/')); ?>" class="navbar__logo" aria-label="M&H Baby – Inicio">
                <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/logo.png'); ?>"
                     alt="m&h Baby" height="52">
            </a>

            <div class="navbar__right">
                <?php mhbaby_nav_items($mhbaby_nav); ?>
                <div class="navbar__icons">
                    <button class="icon-btn" id="searchToggle" aria-label="Buscar">
                        <svg width="19" height="19" viewBox="0 0 19 19" fill="none">
                            <path d="M17.75 17.75L12 12M0.5 7.2C0.5 10.9 3.5 13.9 7.2 13.9s6.7-3 6.7-6.7S10.9.5 7.2.5.5 3.5.5 7.2z" stroke="#40361F" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                    <a href="<?= esc_url(wc_get_account_endpoint_url('dashboard')); ?>" class="icon-btn" aria-label="Mi cuenta">
                        <svg width="13" height="19" viewBox="0 0 13 19" fill="none">
                            <path d="M0.5 17.75v-1.9c0-2.1 1.7-3.8 3.8-3.8h3.9c2.1 0 3.8 1.7 3.8 3.8v1.9M2.4 4.3c0 2.1 1.7 3.8 3.8 3.8S10 6.4 10 4.3 8.3.5 6.2.5 2.4 2.2 2.4 4.3z" stroke="#40361F" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                    <a href="<?= esc_url(wc_get_cart_url()); ?>" class="icon-btn cart-btn" id="miniCartToggle" aria-label="Cesta">
                        <svg width="16" height="19" viewBox="0 0 16 19" fill="none">
                            <path d="M5 8.2V3.4c0-1.5 1.2-2.9 2.8-2.9S10.7 1.9 10.7 3.4v4.8M2.4 5.3h11.4c.6 0 1.1.5 1.1 1.2L13.9 14c-.1 1.4-1.3 2.5-2.8 2.5H4.6c-1.4 0-2.7-1.1-2.8-2.5L.5 6.5c-.1-.7.4-1.2 1.1-1.2H2.4z" stroke="#40361F" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <?php
                        $count = (function_exists('WC') && WC()->cart) ? WC()->cart->get_cart_contents_count() : 0;
                        ?>
                        <span class="cart-count" id="cartCount" <?= $count > 0 ? '' : 'hidden'; ?>><?= (int) $count; ?></span>
                    </a>
                </div>
            </div>

            <!-- Botón hamburguesa: al final del DOM (a la derecha en desktop no se ve,
                 display:none) para que en móvil quede a la derecha, con los iconos
                 de búsqueda/cuenta/cesta a la izquierda. -->
            <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Abrir menú" aria-expanded="false" aria-controls="mobileMenuDrawer">
                <span></span><span></span><span></span>
            </button>
        </div>
    </nav>

    <!-- Mega menu panel (rendered outside the pill for full-width) -->
    <div class="mega-overlay" id="mega-overlay" aria-hidden="true">
        <?php foreach ($mhbaby_nav as $n):
            if (!$n['mega'] || !$n['has_panel']) continue; ?>
            <div class="mega-content" data-key="<?= esc_attr($n['key']); ?>">
                <?php mhbaby_mega_panel($n); ?>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Búsqueda flotante -->
    <div class="search-overlay" id="searchOverlay" hidden>
        <div class="search-overlay__backdrop" id="searchOverlayBackdrop"></div>
        <div class="search-panel" role="search">
            <div class="search-panel__bar">
                <svg width="19" height="19" viewBox="0 0 19 19" fill="none" class="search-panel__icon">
                    <path d="M17.75 17.75L12 12M0.5 7.2C0.5 10.9 3.5 13.9 7.2 13.9s6.7-3 6.7-6.7S10.9.5 7.2.5.5 3.5.5 7.2z" stroke="#40361F" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <input type="text" id="searchPanelInput" class="search-panel__input" placeholder="Buscar productos..." autocomplete="off">
                <button type="button" class="search-panel__close" id="searchPanelClose" aria-label="Cerrar búsqueda">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M14 2 2 14M2 2l12 12" stroke="#40361F" stroke-width="1.5" stroke-linecap="round"/></svg>
                </button>
            </div>
            <div class="search-panel__results" id="searchPanelResults"></div>
        </div>
    </div>

    <!-- Mobile nav drawer -->
    <div class="mobile-menu-backdrop" id="mobileMenuBackdrop" hidden></div>
    <div class="mobile-menu-drawer" id="mobileMenuDrawer" aria-hidden="true">
        <div class="mobile-menu-drawer__header">
            <a href="<?= esc_url(home_url('/')); ?>" class="mobile-menu-drawer__logo">
                <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/logo.png'); ?>" alt="m&h Baby" height="34">
            </a>
            <button class="mobile-menu-drawer__close" id="mobileMenuClose" aria-label="Cerrar menú">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="M16 4 4 16M4 4l12 12" stroke="#40361F" stroke-width="1" stroke-linecap="round"/></svg>
            </button>
        </div>
        <nav class="mobile-menu-drawer__nav" aria-label="Navegación móvil">
            <?php mhbaby_mobile_nav_items($mhbaby_nav); ?>
        </nav>
    </div>
</header>


