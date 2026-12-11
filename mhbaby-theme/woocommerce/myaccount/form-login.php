<?php
/**
 * Login / Register tabs — My Account page (logged-out state).
 *
 * @see WC_Shortcode_My_Account::output()
 */
defined('ABSPATH') || exit;

// Determine which tab to show on load (e.g. after a register error, keep register tab)
$active_tab = (!empty($_POST['register']) || !empty($_GET['action']) && $_GET['action'] === 'register') ? 'register' : 'login';

do_action('woocommerce_before_customer_login_form');
?>

<div class="account-tabs-wrap">

    <!-- Tab buttons -->
    <div class="account-tabs" role="tablist">
        <button class="account-tab-btn <?= $active_tab === 'login' ? 'account-tab-btn--active' : ''; ?>"
                role="tab" aria-selected="<?= $active_tab === 'login' ? 'true' : 'false'; ?>"
                aria-controls="tab-login" data-tab="login">
            Acceder
        </button>
        <button class="account-tab-btn <?= $active_tab === 'register' ? 'account-tab-btn--active' : ''; ?>"
                role="tab" aria-selected="<?= $active_tab === 'register' ? 'true' : 'false'; ?>"
                aria-controls="tab-register" data-tab="register">
            Crear cuenta
        </button>
    </div>

    <!-- ── Acceder ─────────────────────────────────────────────────────────── -->
    <div id="tab-login" role="tabpanel"
         class="account-tab-panel <?= $active_tab === 'login' ? 'account-tab-panel--active' : ''; ?>">

        <form method="post" class="account-form woocommerce-form woocommerce-form-login login">
            <?php do_action('woocommerce_login_form_start'); ?>

            <div class="account-form__field">
                <label for="username"><?= esc_html__('Email o nombre de usuario', 'woocommerce'); ?> <span class="required">*</span></label>
                <input type="text" id="username" name="username" autocomplete="username"
                       value="<?= esc_attr(isset($_POST['username']) ? wp_unslash($_POST['username']) : ''); ?>" required>
            </div>

            <div class="account-form__field account-form__field--password">
                <label for="password"><?= esc_html__('Contraseña', 'woocommerce'); ?> <span class="required">*</span></label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>

            <?php do_action('woocommerce_login_form'); ?>

            <div class="account-form__row">
                <label class="account-form__remember">
                    <input type="checkbox" name="rememberme" value="forever">
                    <span><?= esc_html__('Recuérdame', 'woocommerce'); ?></span>
                </label>
                <a href="<?= esc_url(wp_lostpassword_url()); ?>" class="account-form__forgot">
                    <?= esc_html__('¿Olvidaste la contraseña?', 'woocommerce'); ?>
                </a>
            </div>

            <?php wp_nonce_field('woocommerce-login', 'woocommerce-login-nonce'); ?>
            <input type="hidden" name="_wp_http_referer" value="<?= esc_attr(wp_unslash($_SERVER['REQUEST_URI'])); ?>">

            <button type="submit" name="login" value="<?= esc_attr__('Acceder', 'woocommerce'); ?>"
                    class="account-form__submit ripple-btn" data-ripple-color="#D3C4AE" data-ripple-text="#40361F">
                <span>ACCEDER</span>
            </button>

            <?php do_action('woocommerce_login_form_end'); ?>
        </form>
    </div>

    <!-- ── Crear cuenta ────────────────────────────────────────────────────── -->
    <?php if ('yes' === get_option('woocommerce_enable_myaccount_registration')): ?>
    <div id="tab-register" role="tabpanel"
         class="account-tab-panel <?= $active_tab === 'register' ? 'account-tab-panel--active' : ''; ?>">

        <form method="post" class="account-form woocommerce-form woocommerce-form-register register">
            <?php do_action('woocommerce_register_form_start'); ?>

            <?php if ('no' === get_option('woocommerce_registration_generate_username')): ?>
            <div class="account-form__field">
                <label for="reg_username"><?= esc_html__('Nombre de usuario', 'woocommerce'); ?> <span class="required">*</span></label>
                <input type="text" id="reg_username" name="username" autocomplete="username"
                       value="<?= esc_attr(isset($_POST['username']) ? wp_unslash($_POST['username']) : ''); ?>" required>
            </div>
            <?php endif; ?>

            <div class="account-form__field">
                <label for="reg_email"><?= esc_html__('Email', 'woocommerce'); ?> <span class="required">*</span></label>
                <input type="email" id="reg_email" name="email" autocomplete="email"
                       value="<?= esc_attr(isset($_POST['email']) ? wp_unslash($_POST['email']) : ''); ?>" required>
            </div>

            <?php if ('no' === get_option('woocommerce_registration_generate_password')): ?>
            <div class="account-form__field account-form__field--password">
                <label for="reg_password"><?= esc_html__('Contraseña', 'woocommerce'); ?> <span class="required">*</span></label>
                <input type="password" id="reg_password" name="password" autocomplete="new-password" required>
            </div>
            <div class="account-form__field account-form__field--password">
                <label for="reg_password_confirm">Confirmar contraseña <span class="required">*</span></label>
                <input type="password" id="reg_password_confirm" name="password_confirm" autocomplete="new-password" required>
            </div>
            <?php else: ?>
            <p class="account-form__note">
                <?= esc_html__('Se generará automáticamente una contraseña y se enviará a tu email.', 'woocommerce'); ?>
            </p>
            <?php endif; ?>

            <?php do_action('woocommerce_register_form'); ?>

            <?php wp_nonce_field('woocommerce-register', 'woocommerce-register-nonce'); ?>
            <input type="hidden" name="_wp_http_referer" value="<?= esc_attr(wp_unslash($_SERVER['REQUEST_URI'])); ?>">

            <button type="submit" name="register" value="<?= esc_attr__('Registrarse', 'woocommerce'); ?>"
                    class="account-form__submit ripple-btn" data-ripple-color="#D3C4AE" data-ripple-text="#40361F">
                <span>CREAR CUENTA</span>
            </button>

            <?php do_action('woocommerce_register_form_end'); ?>
        </form>
    </div>
    <?php endif; ?>

</div><!-- .account-tabs-wrap -->

<?php do_action('woocommerce_after_customer_login_form'); ?>

<script>
(function () {
    document.querySelectorAll('.account-tab-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var tab = this.dataset.tab;
            document.querySelectorAll('.account-tab-btn').forEach(function (b) {
                b.classList.remove('account-tab-btn--active');
                b.setAttribute('aria-selected', 'false');
            });
            document.querySelectorAll('.account-tab-panel').forEach(function (p) {
                p.classList.remove('account-tab-panel--active');
            });
            this.classList.add('account-tab-btn--active');
            this.setAttribute('aria-selected', 'true');
            document.getElementById('tab-' + tab).classList.add('account-tab-panel--active');
        });
    });
}());
</script>
