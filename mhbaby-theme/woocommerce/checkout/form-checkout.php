<?php
/**
 * Checkout page — igual que en el carrito: se conserva toda la estructura,
 * hooks e IDs por defecto de WooCommerce (#order_review, #payment, #place_order,
 * ship-to-different-address, etc. — de eso dependen el AJAX de actualización
 * del pedido y las pasarelas de pago), solo se reordena en dos columnas y se
 * viste con las clases del tema.
 *
 * @var WC_Checkout $checkout
 */
defined('ABSPATH') || exit;

get_header(); ?>

<div class="cat-hero">
    <h1 class="cat-hero__title animate-in">Finalizar compra</h1>
</div>

<?php
// Si el registro está desactivado y el checkout exige estar logueado, no seguimos.
if (!$checkout->is_registration_enabled() && $checkout->is_registration_required() && !is_user_logged_in()) {
    echo esc_html(apply_filters('woocommerce_checkout_must_be_logged_in_message', 'Tienes que iniciar sesión para finalizar la compra.'));
    get_footer();
    return;
}

/* Se dispara aquí (después del título, no justo debajo del header) porque
   algunos plugins (p. ej. tarjetas regalo) enganchan avisos/formularios a
   este hook — si se disparara nada más abrir <body>, el header flotante
   (position:absolute, para poder ir encima del hero de la home) los tapa. */
do_action('woocommerce_before_checkout_form', $checkout);
?>

<div class="checkout-page">
    <form name="checkout" method="post" class="checkout woocommerce-checkout" action="<?= esc_url(wc_get_checkout_url()); ?>" enctype="multipart/form-data">

        <div class="checkout-layout">
            <div class="checkout-layout__fields">

                <?php if ($checkout->get_checkout_fields()): ?>

                    <?php do_action('woocommerce_checkout_before_customer_details'); ?>

                    <div class="col2-set" id="customer_details">
                        <div class="col-1">
                            <?php do_action('woocommerce_checkout_billing'); ?>
                        </div>
                        <div class="col-2">
                            <?php do_action('woocommerce_checkout_shipping'); ?>
                        </div>
                    </div>

                    <?php do_action('woocommerce_checkout_after_customer_details'); ?>

                <?php endif; ?>

            </div>

            <div class="checkout-layout__review">
                <div class="checkout-summary-box">
                    <h3 id="order_review_heading">Tu pedido</h3>

                    <?php do_action('woocommerce_checkout_before_order_review'); ?>

                    <div id="order_review" class="woocommerce-checkout-review-order">
                        <?php do_action('woocommerce_checkout_order_review'); ?>
                    </div>

                    <?php do_action('woocommerce_checkout_after_order_review'); ?>
                </div>
            </div>
        </div>

    </form>
</div>

<?php do_action('woocommerce_after_checkout_form', $checkout); ?>

<?php get_footer(); ?>
