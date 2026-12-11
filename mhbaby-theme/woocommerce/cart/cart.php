<?php
/**
 * Cart page — mismo enfoque que el resto del tema: se reutiliza toda la
 * estructura/hooks/nombres de campo por defecto de WooCommerce (imprescindibles
 * para que sigan funcionando el AJAX de cantidad, quitar producto, cupón y
 * calculadora de envío) y solo se cambia la presentación con las clases del tema.
 */
defined('ABSPATH') || exit;

get_header(); ?>

<div class="cat-hero">
    <h1 class="cat-hero__title animate-in">Tu carrito</h1>
</div>

<?php
/* Se dispara aquí (después del título, no justo debajo del header) porque
   algunos plugins (p. ej. tarjetas regalo) enganchan avisos/formularios a
   este hook — si se disparara nada más abrir <body>, el header flotante
   (position:absolute, para poder ir encima del hero de la home) los tapa. */
do_action('woocommerce_before_cart'); ?>

<div class="cart-page">
    <?php if (WC()->cart->is_empty()): ?>

        <?php wc_get_template('cart/cart-empty.php'); ?>

    <?php else: ?>

    <div class="cart-layout">
        <div class="cart-layout__table">

            <form class="woocommerce-cart-form" action="<?= esc_url(wc_get_cart_url()); ?>" method="post">
                <?php do_action('woocommerce_before_cart_table'); ?>

                <table class="shop_table shop_table_responsive cart woocommerce-cart-form__contents cart-table" cellspacing="0">
                    <thead>
                        <tr>
                            <th class="product-remove">&nbsp;</th>
                            <th class="product-thumbnail">&nbsp;</th>
                            <th class="product-name">Producto</th>
                            <th class="product-price">Precio</th>
                            <th class="product-quantity">Cantidad</th>
                            <th class="product-subtotal">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php do_action('woocommerce_before_cart_contents'); ?>

                        <?php
                        foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item):
                            $_product   = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);
                            $product_id = apply_filters('woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key);

                            if (!$_product || !$_product->exists() || $cart_item['quantity'] <= 0 || !apply_filters('woocommerce_cart_item_visible', true, $cart_item, $cart_item_key)) {
                                continue;
                            }

                            $product_permalink = apply_filters('woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink($cart_item) : '', $cart_item, $cart_item_key);
                        ?>
                            <tr class="woocommerce-cart-form__cart-item <?= esc_attr(apply_filters('woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key)); ?>">

                                <td class="product-remove">
                                    <?php
                                    echo apply_filters(
                                        'woocommerce_cart_item_remove_link',
                                        sprintf(
                                            '<a href="%s" class="remove" aria-label="%s" data-product_id="%s" data-product_sku="%s">&times;</a>',
                                            esc_url(wc_get_cart_remove_url($cart_item_key)),
                                            esc_attr('Quitar este producto'),
                                            esc_attr($product_id),
                                            esc_attr($_product->get_sku())
                                        ),
                                        $cart_item_key
                                    );
                                    ?>
                                </td>

                                <td class="product-thumbnail">
                                    <?php
                                    $thumbnail = apply_filters('woocommerce_cart_item_thumbnail', $_product->get_image('mhbaby-card'), $cart_item, $cart_item_key);
                                    if (!$product_permalink) {
                                        echo $thumbnail;
                                    } else {
                                        printf('<a href="%s">%s</a>', esc_url($product_permalink), $thumbnail);
                                    }
                                    ?>
                                </td>

                                <td class="product-name" data-title="Producto">
                                    <?php
                                    if (!$product_permalink) {
                                        echo wp_kses_post(apply_filters('woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key) . '&nbsp;');
                                    } else {
                                        echo wp_kses_post(apply_filters('woocommerce_cart_item_name', sprintf('<a href="%s">%s</a>', esc_url($product_permalink), $_product->get_name()), $cart_item, $cart_item_key));
                                    }
                                    do_action('woocommerce_after_cart_item_name', $cart_item, $cart_item_key);
                                    echo wc_get_formatted_cart_item_data($cart_item);
                                    if ($_product->backorders_require_notification() && $_product->is_on_backorder($cart_item['quantity'])) {
                                        echo wp_kses_post(apply_filters('woocommerce_cart_item_backorder_notification', '<p class="backorder_notification">Disponible sobre pedido</p>', $product_id));
                                    }
                                    ?>
                                </td>

                                <td class="product-price" data-title="Precio">
                                    <?= apply_filters('woocommerce_cart_item_price', WC()->cart->get_product_price($_product), $cart_item, $cart_item_key); ?>
                                </td>

                                <td class="product-quantity" data-title="Cantidad">
                                    <?php
                                    if ($_product->is_sold_individually()) {
                                        $product_quantity = sprintf('1 <input type="hidden" name="cart[%s][qty]" value="1" />', $cart_item_key);
                                    } else {
                                        $product_quantity = woocommerce_quantity_input(
                                            [
                                                'input_name'   => "cart[{$cart_item_key}][qty]",
                                                'input_value'  => $cart_item['quantity'],
                                                'max_value'    => $_product->get_max_purchase_quantity(),
                                                'min_value'    => '0',
                                                'product_name' => $_product->get_name(),
                                            ],
                                            $_product,
                                            false
                                        );
                                    }
                                    echo apply_filters('woocommerce_cart_item_quantity', $product_quantity, $cart_item_key, $cart_item);
                                    ?>
                                </td>

                                <td class="product-subtotal" data-title="Subtotal">
                                    <?= apply_filters('woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal($_product, $cart_item['quantity']), $cart_item, $cart_item_key); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php do_action('woocommerce_cart_contents'); ?>

                        <tr>
                            <td colspan="6" class="actions">
                                <?php if (wc_coupons_enabled()): ?>
                                    <div class="coupon">
                                        <label for="coupon_code">Código de descuento</label>
                                        <input type="text" name="coupon_code" class="input-text" id="coupon_code" value="" placeholder="Código de descuento">
                                        <button type="submit" class="button ripple-btn" data-ripple-color="#D3C4AE" data-ripple-text="#40361F" name="apply_coupon" value="Aplicar cupón"><span>Aplicar</span></button>
                                        <?php do_action('woocommerce_cart_coupon'); ?>
                                    </div>
                                <?php endif; ?>

                                <button type="submit" class="button update-cart-btn ripple-btn" data-ripple-color="#D3C4AE" data-ripple-text="#40361F" name="update_cart" value="Actualizar carrito"><span>Actualizar carrito</span></button>

                                <?php do_action('woocommerce_cart_actions'); ?>
                                <?php wp_nonce_field('woocommerce-cart', 'woocommerce-cart-nonce'); ?>
                            </td>
                        </tr>

                        <?php do_action('woocommerce_after_cart_contents'); ?>
                    </tbody>
                </table>
                <?php do_action('woocommerce_after_cart_table'); ?>
            </form>
        </div>

        <div class="cart-layout__totals">
            <?php do_action('woocommerce_before_cart_collaterals'); ?>
            <div class="cart-collaterals">
                <?php wc_get_template('cart/cart-totals.php'); ?>
            </div>
        </div>
    </div>

    <?php
    // Cross-sells ("Combina con") — se muestran a ancho completo, debajo del carrito.
    $cross_sells = WC()->cart->get_cross_sells();
    if (!empty($cross_sells)):
    ?>
    <section class="tambien-interesa cart-cross-sells">
        <h2 class="tambien-interesa__title">Combina con</h2>
        <div class="product-grid">
            <?php foreach (array_slice($cross_sells, 0, 4) as $cs_id):
                $cs_product = wc_get_product($cs_id);
                if (!$cs_product) continue;
                global $product;
                $product = $cs_product;
                setup_postdata($cs_id);
                mhbaby_product_card();
            endforeach;
            wp_reset_postdata();
            ?>
        </div>
    </section>
    <?php endif; ?>

    <?php do_action('woocommerce_after_cart'); ?>

    <?php endif; ?>
</div>

<?php get_footer(); ?>
