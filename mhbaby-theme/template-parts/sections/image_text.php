<?php
/** Sección Imagen y texto. $d = datos de la sección. */
defined('ABSPATH') || exit;

$link = mhbaby_section_url($d['link']);
?>
<section class="sec-image-text<?= $d['side'] === 'derecha' ? ' sec-image-text--reverse' : ''; ?>">
    <div class="sec-image-text__inner">
        <?php if ($d['image']): ?>
            <div class="sec-image-text__media animate-in" data-anim-type="scale">
                <img src="<?= esc_url($d['image']); ?>" alt="<?= esc_attr(wp_strip_all_tags($d['title'])); ?>" loading="lazy">
            </div>
        <?php endif; ?>
        <div class="sec-image-text__body">
            <?php if ($d['label'] !== ''): ?><p class="sec-label animate-in"><?= esc_html($d['label']); ?></p><?php endif; ?>
            <?php if ($d['title'] !== ''): ?><h2 class="sec-title animate-in" data-delay="80"><?= nl2br(esc_html($d['title'])); ?></h2><?php endif; ?>
            <?php if ($d['text'] !== ''): ?><div class="sec-text animate-in" data-delay="160"><?= wp_kses_post(wpautop($d['text'])); ?></div><?php endif; ?>
            <?php if ($d['btn'] !== '' && $link): ?>
                <a href="<?= esc_url($link); ?>" class="sec-btn ripple-btn animate-in" data-delay="240" data-ripple-color="#40361F" data-ripple-text="#fff"><span><?= esc_html($d['btn']); ?></span></a>
            <?php endif; ?>
        </div>
    </div>
</section>
