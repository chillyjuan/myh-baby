<?php
/**
 * Template Name: Mi cuenta — M&H Baby
 * Template Post Type: page
 */
defined('ABSPATH') || exit;

get_header();

$logged_in = is_user_logged_in();
$user      = $logged_in ? wp_get_current_user() : null;
?>

<!-- ── Hero ─────────────────────────────────────────────────────────────────── -->
<div class="account-hero">
    <?php if ($logged_in && $user): ?>
        <p class="account-hero__label">Mi cuenta</p>
        <h1 class="account-hero__title animate-in">Hola, <?= esc_html($user->display_name); ?></h1>
    <?php else: ?>
        <p class="account-hero__label">m&h Baby</p>
        <h1 class="account-hero__title animate-in">Mi cuenta</h1>
        <p class="account-hero__sub">Accede o regístrate para ver tus pedidos y gestionar tu cuenta.</p>
    <?php endif; ?>
</div>

<!-- ── Notices ───────────────────────────────────────────────────────────────── -->
<?php wc_print_notices(); ?>

<!-- ── Contenido ─────────────────────────────────────────────────────────────── -->
<?php if ($logged_in): ?>

    <div class="account-layout">
        <nav class="account-layout__nav">
            <?php woocommerce_account_navigation(); ?>
        </nav>
        <div class="account-layout__content">
            <?php woocommerce_account_content(); ?>
        </div>
    </div>

<?php else: ?>

    <div class="account-login-wrap animate-in" data-delay="80">
        <?php wc_get_template('myaccount/form-login.php'); ?>
    </div>

<?php endif; ?>

<?php get_footer(); ?>
