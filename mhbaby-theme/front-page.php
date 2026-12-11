<?php
/**
 * Homepage template — front-page.php
 *
 * Las secciones (orden, contenido, cuáles salen) se gestionan en el editor de
 * la página, caja "Secciones de la página". Ver inc/sections.php.
 */
get_header();

mhbaby_render_sections((int) get_queried_object_id());

get_footer();
