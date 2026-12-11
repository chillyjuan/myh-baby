<?php
/**
 * Carrito vacío.
 */
defined('ABSPATH') || exit;
?>

<div class="cart-empty-state animate-in">
    <?php do_action('woocommerce_cart_is_empty'); ?>
    <p class="cart-empty-state__msg">Tu carrito está vacío.</p>
    <?php if (wc_get_page_id('shop') > 0): ?>
        <a class="button ripple-btn cart-empty-state__btn" data-ripple-color="#D3C4AE" data-ripple-text="#40361F"
           href="<?= esc_url(apply_filters('woocommerce_return_to_shop_redirect', wc_get_page_permalink('shop'))); ?>">
            <span>Volver a la tienda</span>
        </a>
    <?php endif; ?>
</div>

<?php
// Novedades — mismo grid que la Tienda, para que el carrito vacío no se quede en blanco.
$cart_empty_query = new WP_Query([
    'post_type'      => 'product',
    'posts_per_page' => 4,
    'orderby'        => 'date',
    'order'          => 'DESC',
]);
if ($cart_empty_query->have_posts()):
?>
<section class="tambien-interesa cart-empty-state__products">
    <h2 class="tambien-interesa__title">Novedades</h2>
    <div class="product-grid">
        <?php while ($cart_empty_query->have_posts()): $cart_empty_query->the_post();
            global $product;
            $product = wc_get_product(get_the_ID());
            mhbaby_product_card();
        endwhile;
        wp_reset_postdata();
        ?>
    </div>
</section>
<?php endif; ?>
