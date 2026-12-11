<?php
/** Sección Productos (destacados / novedades / ofertas / categoría). $d = datos. */
defined('ABSPATH') || exit;

$count = max(1, (int) $d['count']);
$args  = [
    'post_type'      => 'product',
    'post_status'    => 'publish',
    'posts_per_page' => $count,
    'orderby'        => 'date',
    'order'          => 'DESC',
    'tax_query'      => [['taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => 'exclude-from-catalog', 'operator' => 'NOT IN']],
];
$all_link = wc_get_page_permalink('shop');
switch ($d['source']) {
    case 'featured':
        $args['meta_query'] = [['key' => '_mhbaby_home_featured', 'value' => 'yes']];
        break;
    case 'sale':
        $ids = wc_get_product_ids_on_sale();
        $args['post__in'] = $ids ?: [0];
        $all_link = add_query_arg('on_sale', '1', $all_link);
        break;
    case 'category':
        $term = $d['category'] ? get_term((int) $d['category'], 'product_cat') : null;
        if ($term instanceof WP_Term) {
            $args['tax_query'][] = ['taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $term->term_id];
            // Mismo orden que en la categoría (Productos → Ordenar productos)
            $args['orderby'] = 'menu_order title';
            $args['order']   = 'ASC';
            $args['mhbaby_cat_order'] = $term->term_id;
            $all_link = get_term_link($term);
        }
        break;
}
$q = new WP_Query($args);
if (!$q->have_posts()) return;
$btn_link = mhbaby_section_url($d['btn_link']) ?: $all_link;
?>
<section class="home-products">
    <div class="home-products__inner">
        <div class="home-products__header animate-in">
            <h2 class="home-products__title"><?= esc_html($d['title']); ?></h2>
            <?php if ($d['btn'] !== ''): ?>
                <a href="<?= esc_url($btn_link); ?>" class="home-products__all ripple-btn" data-ripple-color="#40361F" data-ripple-text="#fff"><span><?= esc_html($d['btn']); ?></span></a>
            <?php endif; ?>
        </div>
        <div class="product-grid product-grid--5col">
            <?php $pi = 0; while ($q->have_posts()): $q->the_post(); $GLOBALS['product'] = wc_get_product(get_the_ID()); ?>
                <div class="animate-in" data-delay="<?= $pi * 80; ?>"><?php mhbaby_product_card(); ?></div>
            <?php $pi++; endwhile; wp_reset_postdata(); ?>
        </div>
    </div>
</section>
