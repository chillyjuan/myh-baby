<?php
/**
 * WooCommerce product category archive.
 * Handles both parent categories (CategoryArchive) and child categories (SubcategoryArchive).
 */
get_header();

$term       = get_queried_object();
$is_child   = ($term instanceof WP_Term) && $term->parent !== 0;
$term_id    = $term->term_id;
$term_name  = mhbaby_cat_name($term->name);
$term_slug  = $term->slug;
$term_desc  = $term->description;

// Active filters from URL
$filter_sizes  = isset($_GET['filter_size']) ? array_filter((array) $_GET['filter_size']) : [];
$filter_colors = isset($_GET['filter_color']) ? array_filter((array) $_GET['filter_color']) : [];
$on_sale_only  = !empty($_GET['on_sale']);
$base_url      = get_term_link($term);
$current_sort  = ($_GET['orderby'] ?? '') === 'date' ? 'date' : '';
$active_count  = count($filter_sizes) + count($filter_colors) + ($on_sale_only ? 1 : 0) + ($current_sort === 'date' ? 1 : 0);

if ($is_child) {
    // ════════════════════════════════════════════════════════════
    // SUBCATEGORY ARCHIVE  (SubcategoryArchive design)
    // ════════════════════════════════════════════════════════════
    $parent_term  = get_term($term->parent, 'product_cat');
    $parent_label = ($parent_term instanceof WP_Term) ? mb_strtoupper($parent_term->name, 'UTF-8') : '';
    $parent_link  = $parent_term ? get_term_link($parent_term) : '#';
    ?>

    <!-- Hero de subcategoría (fondo liso, sin rayas) -->
    <div class="subcat-hero">
        <p class="subcat-hero__label animate-in" data-delay="0">
            <a href="<?= esc_url($parent_link); ?>"><?= esc_html($parent_label); ?></a>
        </p>
        <h1 class="subcat-hero__title animate-in" data-delay="80"><?= esc_html($term_name); ?></h1>
        <?php if ($term_desc): ?>
            <p class="subcat-hero__desc animate-in" data-delay="160"><?= esc_html($term_desc); ?></p>
        <?php endif; ?>
    </div>

    <!-- Filter bar (una sola caja; "Ordenar por" eliminado) -->
    <div class="filter-bar">
        <div class="filter-bar__inner filter-bar__inner--single">
            <button class="filter-toggle" id="filterToggle" aria-expanded="false">
                <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/icono-filtros.svg'); ?>" alt="" aria-hidden="true">
                <span>Filtros</span>
                <span class="filter-count" id="filterCount"<?= $active_count > 0 ? '' : ' hidden'; ?>><?= $active_count; ?></span>
            </button>
        </div>

        <!-- Filter panel -->
        <?php
        $size_terms  = mhbaby_cat_size_terms($term_id);
        $color_terms = mhbaby_cat_color_terms($term_id);
        $filter_col_count = ($size_terms ? 1 : 0) + ($color_terms ? 1 : 0) + 1; // +1 = "Ofertas y novedades", siempre presente
        $filter_col_class = $filter_col_count >= 3 ? 'filter-panel__inner--3col' : ($filter_col_count === 2 ? 'filter-panel__inner--2col' : 'filter-panel__inner--1col');
        ?>
        <form class="filter-panel" id="filterPanel" method="get" action="<?= esc_url($base_url); ?>" hidden>
            <div class="filter-panel__inner <?= $filter_col_class; ?>">
                <?php if (!empty($size_terms)): ?>
                <div class="filter-group">
                    <p class="filter-group__title">Talla</p>
                    <div class="filter-group__sep"></div>
                    <div class="filter-checkboxes">
                        <?php foreach ($size_terms as $size):
                            $checked = in_array($size->slug, $filter_sizes, true);
                        ?>
                            <label class="checkbox-label">
                                <div class="checkbox <?= $checked ? 'checkbox--checked' : ''; ?>">
                                    <input type="checkbox" name="filter_size[]" value="<?= esc_attr($size->slug); ?>" <?= $checked ? 'checked' : ''; ?> class="checkbox__input">
                                    <svg class="checkbox__check" width="9" height="7" viewBox="0 0 9 7" fill="none">
                                        <path d="M1 3.5L3.2 5.8L8 1" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </div>
                                <?= esc_html($size->name); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php if (!empty($color_terms)): ?>
                <div class="filter-group">
                    <p class="filter-group__title">Color</p>
                    <div class="filter-group__sep"></div>
                    <div class="filter-checkboxes">
                        <?php foreach ($color_terms as $color):
                            $checked = in_array($color->slug, $filter_colors, true);
                            $hex     = get_term_meta($color->term_id, 'mhbaby_color_hex', true) ?: '#CCCCCC';
                        ?>
                            <label class="checkbox-label">
                                <div class="checkbox <?= $checked ? 'checkbox--checked' : ''; ?>">
                                    <input type="checkbox" name="filter_color[]" value="<?= esc_attr($color->slug); ?>" <?= $checked ? 'checked' : ''; ?> class="checkbox__input">
                                    <svg class="checkbox__check" width="9" height="7" viewBox="0 0 9 7" fill="none">
                                        <path d="M1 3.5L3.2 5.8L8 1" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </div>
                                <span class="checkbox-label__swatch" style="background-color:<?= esc_attr($hex); ?>"></span>
                                <?= esc_html($color->name); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php mhbaby_render_offers_filter_group($on_sale_only, $current_sort === 'date'); ?>
            </div>
            <div class="filter-panel__clear" id="filterClearWrap"<?= $active_count > 0 ? '' : ' hidden'; ?>>
                <a href="<?= esc_url($base_url); ?>" class="clear-filters" id="filterClearLink">Limpiar filtros</a>
            </div>
            <button type="submit" class="sr-only">Aplicar filtros</button>
        </form>
    </div>

<?php } else {
    // ════════════════════════════════════════════════════════════
    // PARENT CATEGORY ARCHIVE  (CategoryArchive design)
    // ════════════════════════════════════════════════════════════
    $child_cats = get_terms([
        'taxonomy'   => 'product_cat',
        'parent'     => $term_id,
        'hide_empty' => false,
        'orderby'    => 'menu_order',
        'order'      => 'ASC',
    ]);
    $child_cats = is_array($child_cats) ? $child_cats : [];
    ?>

    <!-- Page title -->
    <div class="cat-hero">
        <h1 class="cat-hero__title animate-in"><?= esc_html($term_name); ?></h1>
    </div>

    <!-- Subcategorías: scroll horizontal, cada tarjeta con 4 productos + "ver toda la colección" -->
    <?php if (!empty($child_cats)): ?>
    <div class="cat-slider-wrap">
        <div class="h-scroll" id="catSlider">
            <?php foreach ($child_cats as $child):
                $child_link = get_term_link($child);
                if (is_wp_error($child_link)) continue;

                $child_products = new WP_Query([
                    'post_type'      => 'product',
                    'post_status'    => 'publish',
                    'posts_per_page' => 4,
                    // Los 4 primeros según el orden de esa subcategoría
                    // (Productos → Ordenar productos)
                    'orderby'        => 'menu_order title',
                    'order'          => 'ASC',
                    'mhbaby_cat_order' => $child->term_id,
                    'tax_query'      => [[
                        'taxonomy' => 'product_cat',
                        'field'    => 'term_id',
                        'terms'    => $child->term_id,
                    ]],
                ]);
                // Subcategorías sin productos también salen (con su imagen o "Próximamente").
            ?>
                <div class="cat-slide">
                    <div class="cat-slide__header">
                        <p class="cat-slide__name"><?= esc_html(mhbaby_cat_name($child->name)); ?></p>
                    </div>
                    <div class="cat-slide__products">
                        <?php if (!$child_products->have_posts()):
                            $child_img_id  = (int) get_term_meta($child->term_id, 'thumbnail_id', true);
                            $child_img_url = $child_img_id ? wp_get_attachment_image_url($child_img_id, 'large') : '';
                        ?>
                            <a href="<?= esc_url($child_link); ?>" class="cat-slide__product cat-slide__product--empty">
                                <?php if ($child_img_url): ?>
                                    <img src="<?= esc_url($child_img_url); ?>" alt="<?= esc_attr(mhbaby_cat_name($child->name)); ?>" loading="lazy">
                                <?php else: ?>
                                    <span>Próximamente</span>
                                <?php endif; ?>
                            </a>
                        <?php endif; ?>
                        <?php while ($child_products->have_posts()): $child_products->the_post();
                            $child_product   = wc_get_product(get_the_ID());
                            if (!$child_product) continue;
                            $child_thumb_url = get_the_post_thumbnail_url(get_the_ID(), 'mhbaby-card');
                        ?>
                            <a href="<?= esc_url(get_permalink()); ?>" class="cat-slide__product">
                                <?php if ($child_thumb_url): ?>
                                    <img src="<?= esc_url($child_thumb_url); ?>" alt="<?= esc_attr($child_product->get_name()); ?>" loading="lazy">
                                <?php endif; ?>
                            </a>
                        <?php endwhile; ?>
                    </div>
                    <a href="<?= esc_url($child_link); ?>" class="cat-slide__view-all">Ver toda la colección</a>
                </div>
            <?php
                wp_reset_postdata();
            endforeach; ?>
            <div class="h-scroll__spacer"></div>
        </div>
        <div class="h-scroll-track-wrap">
            <div class="h-scroll-track" id="catSliderTrack">
                <div class="h-scroll-thumb" id="catSliderThumb"></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filter bar -->
    <div class="filter-bar">
        <div class="filter-bar__inner filter-bar__inner--single">
            <button class="filter-toggle" id="filterToggle" aria-expanded="false">
                <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/icono-filtros.svg'); ?>" alt="" aria-hidden="true">
                <span>Filtros</span>
                <span class="filter-count" id="filterCount"<?= $active_count > 0 ? '' : ' hidden'; ?>><?= $active_count; ?></span>
            </button>
        </div>

        <!-- Filter panel -->
        <?php
        $color_terms = mhbaby_cat_color_terms($term_id);
        $filter_col_count = (!empty($child_cats) ? 1 : 0) + (!empty($color_terms) ? 1 : 0) + 1; // +1 = "Ofertas y novedades"
        $filter_col_class = $filter_col_count >= 3 ? 'filter-panel__inner--3col' : ($filter_col_count === 2 ? 'filter-panel__inner--2col' : 'filter-panel__inner--1col');
        ?>
        <form class="filter-panel" id="filterPanel" method="get" action="<?= esc_url($base_url); ?>" hidden>
            <div class="filter-panel__inner <?= $filter_col_class; ?>">
                <?php if (!empty($child_cats)): ?>
                <div class="filter-group">
                    <p class="filter-group__title">Categoría</p>
                    <div class="filter-group__sep"></div>
                    <div class="filter-checkboxes">
                        <?php foreach ($child_cats as $child):
                            $checked = isset($_GET['filter_cat']) && in_array($child->slug, (array) $_GET['filter_cat']);
                        ?>
                            <label class="checkbox-label">
                                <div class="checkbox <?= $checked ? 'checkbox--checked' : ''; ?>">
                                    <input type="checkbox" name="filter_cat[]" value="<?= esc_attr($child->slug); ?>" <?= $checked ? 'checked' : ''; ?> class="checkbox__input">
                                    <svg class="checkbox__check" width="9" height="7" viewBox="0 0 9 7" fill="none">
                                        <path d="M1 3.5L3.2 5.8L8 1" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </div>
                                <?= esc_html(mhbaby_cat_name($child->name)); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php if (!empty($color_terms)): ?>
                <div class="filter-group">
                    <p class="filter-group__title">Color</p>
                    <div class="filter-group__sep"></div>
                    <div class="filter-checkboxes">
                        <?php foreach ($color_terms as $color):
                            $checked = in_array($color->slug, $filter_colors, true);
                            $hex     = get_term_meta($color->term_id, 'mhbaby_color_hex', true) ?: '#CCCCCC';
                        ?>
                            <label class="checkbox-label">
                                <div class="checkbox <?= $checked ? 'checkbox--checked' : ''; ?>">
                                    <input type="checkbox" name="filter_color[]" value="<?= esc_attr($color->slug); ?>" <?= $checked ? 'checked' : ''; ?> class="checkbox__input">
                                    <svg class="checkbox__check" width="9" height="7" viewBox="0 0 9 7" fill="none">
                                        <path d="M1 3.5L3.2 5.8L8 1" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </div>
                                <span class="checkbox-label__swatch" style="background-color:<?= esc_attr($hex); ?>"></span>
                                <?= esc_html($color->name); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php mhbaby_render_offers_filter_group($on_sale_only, $current_sort === 'date'); ?>
            </div>
            <div class="filter-panel__clear" id="filterClearWrap"<?= $active_count > 0 ? '' : ' hidden'; ?>>
                <a href="<?= esc_url($base_url); ?>" class="clear-filters" id="filterClearLink">Limpiar filtros</a>
            </div>
            <button type="submit" class="sr-only">Aplicar filtros</button>
        </form>
    </div>

<?php } // end if $is_child ?>

<!-- ── Product grid ──────────────────────────────────────────────────────── -->
<?php global $wp_query; ?>
<div class="archive-products"
     id="infiniteScroll"
     style="opacity:1;transform:none;"
     data-page="1"
     data-has-more="<?= $wp_query->max_num_pages > 1 ? '1' : '0'; ?>"
     data-cat-slug="<?= esc_attr($term_slug); ?>"
     data-orderby="<?= esc_attr($current_sort); ?>"
     data-filter-size="<?= esc_attr(implode(',', $filter_sizes)); ?>"
     data-filter-color="<?= esc_attr(implode(',', $filter_colors)); ?>"
     data-on-sale="<?= $on_sale_only ? '1' : '0'; ?>">
    <?php if (have_posts()): ?>
        <div class="product-grid" id="productGrid">
            <?php while (have_posts()): the_post(); global $product; mhbaby_product_card(true); endwhile; ?>
        </div>
        <div class="infinite-scroll__loader" id="infiniteScrollLoader">
            <span class="infinite-scroll__spinner" aria-hidden="true"></span>
            Cargando más productos…
        </div>
    <?php else: ?>
        <p class="no-products">No hay productos que coincidan con los filtros seleccionados.</p>
    <?php endif; ?>
</div>

<?php get_footer(); ?>
