<?php
/**
 * Template Name: Checkout — M&H Baby
 * Template Post Type: page
 *
 * Selecciona esta plantilla en la página para forzar el diseño del tema, sin
 * importar qué bloque/shortcode tenga puesto el contenido de la página (p. ej.
 * si tiene el bloque "Finalizar compra" de Gutenberg, que si no se ignoraría
 * por completo la plantilla de WooCommerce del tema).
 */
defined('ABSPATH') || exit;

wc_get_template('checkout/form-checkout.php', ['checkout' => WC()->checkout()]);
