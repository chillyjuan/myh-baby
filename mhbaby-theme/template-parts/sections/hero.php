<?php
/** Sección Hero: carrusel de fotos con texto. $d = datos de la sección. */
defined('ABSPATH') || exit;

$slides = array_values(array_filter((array) $d['slides'], fn($s) => !empty($s['image'])));
if (!$slides) return;
$colecciones = get_term_by('slug', 'colecciones', 'product_cat');
$fallback    = $colecciones ? get_term_link($colecciones) : home_url('/colecciones');
$first_link  = mhbaby_section_url($slides[0]['link'] ?? '') ?: $fallback;
// Texto del botón de cada foto (vacío = sin botón). Las fotos guardadas antes
// de que existiera este campo usan el texto global antiguo.
$btn_text    = fn(array $s): string => trim((string) (array_key_exists('btn', $s) ? $s['btn'] : ($d['btn'] ?? '')));
$first_btn   = $btn_text($slides[0]);
?>
<section class="hero" aria-label="Hero">
    <div class="hero__slides" id="heroSlides">
        <?php foreach ($slides as $i => $slide): ?>
            <div class="hero__slide <?= $i === 0 ? 'active' : ''; ?>"
                 style="background-image:url('<?= esc_url($slide['image']); ?>')"
                 data-label="<?= esc_attr($slide['label']); ?>"
                 data-title="<?= esc_attr($slide['title']); ?>"
                 data-btn="<?= esc_attr($btn_text($slide)); ?>"
                 data-link="<?= esc_attr(mhbaby_section_url($slide['link']) ?: $fallback); ?>"></div>
        <?php endforeach; ?>
    </div>
    <div class="hero__overlay"></div>
    <div class="hero__text">
        <p class="hero__label" style="opacity:0;transform:translateY(22px)"><?= esc_html($slides[0]['label']); ?></p>
        <h1 class="hero__title" style="opacity:0"><?= nl2br(esc_html($slides[0]['title'])); ?></h1>
        <a href="<?= esc_url($first_link); ?>" class="hero__btn ripple-btn" style="opacity:0;transform:translateY(22px)"
             data-ripple-color="#845C22" data-ripple-text="#D3C4AE"<?= $first_btn === '' ? ' hidden' : ''; ?>>
            <span><?= esc_html($first_btn); ?></span>
        </a>
    </div>
</section>
