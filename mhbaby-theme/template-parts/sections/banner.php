<?php
/** Sección Banner con foto de fondo (p. ej. Puericultura). $d = datos de la sección. */
defined('ABSPATH') || exit;

$term = $d['category'] ? get_term((int) $d['category'], 'product_cat') : null;
$term = $term instanceof WP_Term ? $term : null;
$link = mhbaby_section_url($d['link']) ?: ($term ? get_term_link($term) : '');
if (!$link || is_wp_error($link)) return;

// Imagen: la elegida > la de la categoría > la foto de un producto de esa categoría
$img = $d['image'] ?: ($term ? mhbaby_cat_image($term->term_id, 'large') : '');
if (!$img && $term) {
    $p = get_posts([
        'post_type' => 'product', 'numberposts' => 1, 'orderby' => 'rand', 'fields' => 'ids',
        'tax_query' => [['taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $term->term_id]],
    ]);
    if ($p) $img = get_the_post_thumbnail_url($p[0], 'large');
}
$bg = mhbaby_cat_bg($term ? $term->term_id : 0, 0);
?>
<section class="home-puericultura">
    <a href="<?= esc_url($link); ?>" class="home-puericultura__banner animate-in" style="background:<?= esc_attr($bg); ?>">
        <?php if ($img): ?>
            <img src="<?= esc_url($img); ?>" alt="<?= esc_attr($d['title']); ?>" class="home-puericultura__img">
        <?php endif; ?>
        <div class="home-puericultura__overlay"></div>
        <div class="home-puericultura__text">
            <h2 class="home-puericultura__title"><?= esc_html($d['title']); ?></h2>
            <?php if ($d['btn'] !== ''): ?>
                <span class="home-puericultura__btn ripple-btn" data-ripple-color="#fff" data-ripple-text="#40361F"><span><?= esc_html($d['btn']); ?></span></span>
            <?php endif; ?>
        </div>
    </a>
</section>
