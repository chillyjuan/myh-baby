<?php
/** Sección Looks destacados. $d = datos de la sección. */
defined('ABSPATH') || exit;

$banner_looks = get_posts(['post_type' => 'mhbaby_look', 'numberposts' => 2, 'orderby' => 'date', 'order' => 'DESC']);
?>
<section class="home-colecciones">
    <div class="home-colecciones__inner">
        <div class="home-colecciones__text">
            <p class="home-colecciones__label animate-in" data-delay="0"><?= esc_html($d['label']); ?></p>
            <h2 class="home-colecciones__title animate-in" data-delay="100"><?= nl2br(esc_html($d['title'])); ?></h2>
            <p class="home-colecciones__desc animate-in" data-delay="180"><?= esc_html($d['desc']); ?></p>
            <a href="<?= esc_url(get_post_type_archive_link('mhbaby_look') ?: home_url('/looks')); ?>" class="home-colecciones__btn ripple-btn animate-in" data-delay="260"
             data-ripple-color="#40361F" data-ripple-text="#fff">
                <span><?= esc_html($d['btn']); ?></span>
            </a>
        </div>
        <div class="home-colecciones__photos">
            <?php if (!empty($banner_looks)): foreach ($banner_looks as $li => $look_post):
                $look_img = get_the_post_thumbnail_url($look_post->ID, 'large');
                if (!$look_img) continue;
            ?>
                <div class="home-colecciones__photo-wrap animate-in" data-anim-type="scale" data-delay="<?= 120 + $li * 100; ?>">
                    <img src="<?= esc_url($look_img); ?>" alt="<?= esc_attr(get_the_title($look_post)); ?>">
                </div>
            <?php endforeach; else: ?>
                <div class="home-colecciones__photo-wrap animate-in" data-anim-type="scale" data-delay="120">
                    <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/coleccion-nino.png'); ?>" alt="Look m&h">
                </div>
                <div class="home-colecciones__photo-wrap animate-in" data-anim-type="scale" data-delay="220">
                    <img src="<?= esc_url(get_template_directory_uri() . '/assets/images/coleccion-nina.png'); ?>" alt="Look m&h">
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
