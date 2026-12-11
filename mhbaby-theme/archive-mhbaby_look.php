<?php
/**
 * Archive of all published "Look" posts — /looks/
 */
defined('ABSPATH') || exit;

get_header();

$look_cat_term = !empty($_GET['look_cat']) ? get_term((int) $_GET['look_cat'], 'product_cat') : null;
$title = ($look_cat_term && !is_wp_error($look_cat_term)) ? 'Looks · ' . mhbaby_cat_name($look_cat_term->name) : 'Looks';
?>

<div class="cat-hero">
    <h1 class="cat-hero__title animate-in"><?= esc_html($title); ?></h1>
</div>

<div class="archive-products animate-in">
    <?php if (have_posts()): ?>
        <div class="product-grid">
            <?php while (have_posts()): the_post();
                mhbaby_look_card(get_the_ID());
            endwhile; ?>
        </div>
        <?php mhbaby_pagination(); ?>
    <?php elseif ($look_cat_term && !is_wp_error($look_cat_term) && !mhbaby_cat_has_looks($look_cat_term->term_id)): ?>
        <p class="no-products">Todavía estamos preparando los looks de esta categoría. ¡Vuelve pronto!</p>
    <?php else: ?>
        <p class="no-products">No hay looks disponibles.</p>
    <?php endif; ?>
</div>

<?php get_footer(); ?>
