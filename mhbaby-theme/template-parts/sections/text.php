<?php
/** Sección Texto. $d = datos de la sección. */
defined('ABSPATH') || exit;

if ($d['title'] === '' && $d['text'] === '' && $d['label'] === '') return;
?>
<section class="sec-text-block<?= $d['align'] === 'izquierda' ? ' sec-text-block--left' : ''; ?>">
    <div class="sec-text-block__inner">
        <?php if ($d['label'] !== ''): ?><p class="sec-label animate-in"><?= esc_html($d['label']); ?></p><?php endif; ?>
        <?php if ($d['title'] !== ''): ?><h2 class="sec-title animate-in" data-delay="80"><?= nl2br(esc_html($d['title'])); ?></h2><?php endif; ?>
        <?php if ($d['text'] !== ''): ?><div class="sec-text animate-in" data-delay="160"><?= wp_kses_post(wpautop($d['text'])); ?></div><?php endif; ?>
    </div>
</section>
