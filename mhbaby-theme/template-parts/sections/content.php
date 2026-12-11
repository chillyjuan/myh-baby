<?php
/** Sección Contenido del editor de bloques de la página. */
defined('ABSPATH') || exit;

$content_post = get_post();
if (!$content_post || trim($content_post->post_content) === '') return;
?>
<section class="page-content sec-content">
    <div class="page-content__body"><?= apply_filters('the_content', $content_post->post_content); ?></div>
</section>
