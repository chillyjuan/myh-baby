<?php
/** Sección Banners grandes con foto (Niñas / Niños). $d = datos de la sección. */
defined('ABSPATH') || exit;

$cards = array_filter((array) $d['cards'], fn($c) => !empty($c['image']));
if (!$cards) return;
?>
<section class="gender-banners">
    <?php $bi = 0; foreach ($cards as $b): ?>
    <a href="<?= esc_url(mhbaby_section_url($b['link']) ?: '#'); ?>" class="gender-card animate-in" data-delay="<?= $bi * 100; ?>">
        <img src="<?= esc_url($b['image']); ?>" alt="<?= esc_attr($b['title']); ?>" class="gender-card__img">
        <div class="gender-card__overlay"></div>
        <div class="gender-card__text">
            <h2 class="gender-card__title"><?= esc_html($b['title']); ?></h2>
            <p class="gender-card__subtitle"><?= esc_html($b['subtitle']); ?></p>
        </div>
    </a>
    <?php $bi++; endforeach; ?>
</section>
