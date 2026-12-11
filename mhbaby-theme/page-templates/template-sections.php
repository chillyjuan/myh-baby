<?php
/**
 * Template Name: Página con secciones
 * Template Post Type: page
 *
 * Página montada con el constructor de secciones (caja "Secciones de la
 * página" del editor). El contenido del editor de bloques sale donde se
 * coloque la sección "Contenido del editor". Ver inc/sections.php.
 */
get_header();

mhbaby_render_sections((int) get_queried_object_id());

get_footer();
