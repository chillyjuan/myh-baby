<?php
/**
 * Botón "Finalizar compra" del resumen del carrito — se sobrescribe solo para
 * traducir el texto y añadir el efecto ripple; conserva las clases nativas
 * (checkout-button, wc-forward) por si algo más depende de ellas.
 */
defined('ABSPATH') || exit;
?>
<a href="<?= esc_url(wc_get_checkout_url()); ?>"
   class="checkout-button button alt wc-forward ripple-btn"
   data-ripple-color="#D3C4AE" data-ripple-text="#40361F"
   aria-label="Finalizar compra">
    <span>Finalizar compra</span>
</a>
