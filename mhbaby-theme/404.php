<?php get_header(); ?>
<div style="text-align:center;padding:160px 40px 80px;font-family:var(--font-body);color:var(--color-dark);">
    <h1 style="font-family:var(--font-display);font-weight:300;font-size:64px;margin-bottom:16px;color:var(--color-dark);">404</h1>
    <p style="font-size:18px;margin-bottom:32px;opacity:.65;">Esta página no existe.</p>
    <a href="<?= esc_url(home_url('/')); ?>" style="display:inline-block;padding:14px 32px;background:var(--color-dark);color:#fff;border-radius:8px;text-decoration:none;font-size:14px;letter-spacing:.1em;">
        Volver al inicio
    </a>
</div>
<?php get_footer(); ?>
