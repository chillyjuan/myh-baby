<?php
/** Sección Rejilla de categorías. $d = datos de la sección. */
defined('ABSPATH') || exit;

$args = ['taxonomy' => 'product_cat', 'hide_empty' => false];
if (!empty($d['cats'])) {
    $args['include'] = array_map('intval', $d['cats']);
    $args['orderby'] = 'include';
} else {
    $args['orderby']    = 'menu_order';
    $args['order']      = 'ASC';
    $args['meta_query'] = [['key' => 'mhbaby_main_cat', 'value' => 'yes']];
}
$cats = get_terms($args);
$cats = is_array($cats) ? array_slice($cats, 0, max(1, (int) $d['max'])) : [];
if (!$cats) return;
?>
<section class="home-cats-grid animate-in">
    <?php if ($d['title'] !== ''): ?>
    <div class="home-cats-grid__header">
        <h2 class="home-cats-grid__title"><?= esc_html($d['title']); ?></h2>
    </div>
    <?php endif; ?>
    <div class="home-cats-grid__grid">
        <?php foreach ($cats as $i => $cat):
            $img = mhbaby_cat_image($cat->term_id, 'mhbaby-card');
            $bg  = mhbaby_cat_bg($cat->term_id, $i);
        ?>
            <a href="<?= esc_url(get_term_link($cat)); ?>" class="cat-grid-item">
                <div class="cat-grid-item__img" style="background:<?= esc_attr($bg); ?>">
                    <?php if ($img): ?>
                        <img src="<?= esc_url($img); ?>" alt="<?= esc_attr($cat->name); ?>" loading="lazy">
                    <?php endif; ?>
                </div>
                <p class="cat-grid-item__name"><?= esc_html(mhbaby_cat_name($cat->name)); ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>
