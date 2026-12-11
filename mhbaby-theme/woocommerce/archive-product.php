<?php
/**
 * Main WooCommerce shop/archive page.
 */
defined('ABSPATH') || exit;

get_header();

$search_term   = is_search() ? sanitize_text_field(wp_unslash($_GET['s'] ?? '')) : '';
$shop_url      = get_post_type_archive_link('product') ?: wc_get_page_permalink('shop');
$base_url      = $search_term !== '' ? add_query_arg(['s' => $search_term, 'post_type' => 'product'], home_url('/')) : $shop_url;
$filter_colors = isset($_GET['filter_color']) ? array_filter((array) $_GET['filter_color']) : [];
$on_sale_only  = !empty($_GET['on_sale']);
$current_sort  = ($_GET['orderby'] ?? '') === 'date' ? 'date' : '';
$active_count  = count($filter_colors) + ($on_sale_only ? 1 : 0) + ($current_sort === 'date' ? 1 : 0);
$color_terms   = mhbaby_shop_color_terms();
global $wp_query;
?>

<?php /* Sin cabecera "Tienda" ni carrusel de categorías: desde "Ver todos"
         (home y buscador) se va directamente a los productos. */ ?>
<div class="shop-top">
    <?php if ($search_term !== ''): ?>
        <p class="shop-top__search">
            <?= (int) $wp_query->found_posts; ?> resultado<?= (int) $wp_query->found_posts === 1 ? '' : 's'; ?> para «<?= esc_html($search_term); ?>»
        </p>
    <?php endif; ?>
</div>

<div class="filter-bar">
    <div class="filter-bar__inner filter-bar__inner--single">
        <button class="filter-toggle" aria-expanded="false">
            <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/icono-filtros.svg'); ?>" alt="" aria-hidden="true">
            <span>Filtros</span>
            <span class="filter-count" id="filterCount"<?= $active_count > 0 ? '' : ' hidden'; ?>><?= $active_count; ?></span>
        </button>
    </div>

    <form class="filter-panel" id="filterPanel" method="get" action="<?= esc_url($search_term !== '' ? home_url('/') : $shop_url); ?>" hidden>
        <?php if ($search_term !== ''): ?>
            <input type="hidden" name="s" value="<?= esc_attr($search_term); ?>">
            <input type="hidden" name="post_type" value="product">
        <?php endif; ?>
        <div class="filter-panel__inner <?= !empty($color_terms) ? 'filter-panel__inner--2col' : 'filter-panel__inner--1col'; ?>">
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

<div class="archive-products animate-in"
     id="infiniteScroll"
     data-page="1"
     data-has-more="<?= $wp_query->max_num_pages > 1 ? '1' : '0'; ?>"
     data-cat-slug=""
     data-search="<?= esc_attr($search_term); ?>"
     data-orderby="<?= esc_attr($current_sort); ?>"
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
        <p class="no-products"><?= $search_term !== '' ? 'No hay productos que coincidan con tu búsqueda.' : 'No hay productos disponibles.'; ?></p>
    <?php endif; ?>
</div>

<?php get_footer(); ?>
