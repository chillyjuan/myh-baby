<?php
/**
 * Formulario de cupón del checkout — se sobrescribe solo para vestirlo con el
 * estilo del tema y traducir el texto; conserva los nombres nativos de
 * WooCommerce (coupon_code, apply_coupon, a.showcoupon, form.checkout_coupon)
 * de los que depende el AJAX de cupones y el toggle de mostrar/ocultar.
 */
defined('ABSPATH') || exit;

if (!wc_coupons_enabled()) {
    return;
}
?>
<div class="checkout-coupon-toggle">
    <p>¿Tienes un cupón? <a href="#" class="showcoupon">Haz clic aquí para introducir tu código</a></p>
</div>

<form class="checkout_coupon woocommerce-form-coupon checkout-coupon-form" method="post" style="display:none">
    <p>Si tienes un código de cupón, aplícalo aquí abajo.</p>
    <p class="form-row form-row-first">
        <input type="text" name="coupon_code" class="input-text" placeholder="Código de cupón" id="coupon_code" value="">
    </p>
    <p class="form-row form-row-last">
        <button type="submit" class="button ripple-btn" name="apply_coupon" value="Aplicar cupón"
                data-ripple-color="#D3C4AE" data-ripple-text="#40361F"><span>Aplicar cupón</span></button>
    </p>
    <div class="clear"></div>
</form>
