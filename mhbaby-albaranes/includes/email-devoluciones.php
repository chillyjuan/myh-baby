<?php
/**
 * Política de devoluciones y cambios en los emails de confirmación de compra.
 *
 * El texto sale de la página "Políticas de devoluciones y cambios"
 * (opción mhbaby_returns_page_id, /devoluciones/): si se edita la página,
 * los emails cambian solos. Solo en los emails al cliente que confirman la
 * compra: pedido en proceso (pagado) y en espera (transferencia).
 */

defined('ABSPATH') || exit;

final class MHBaby_Email_Devoluciones {

    public static function init(): void {
        add_action('woocommerce_email_customer_details', [__CLASS__, 'render'], 50, 4);
    }

    /** IDs de email donde va la política (filtrable). */
    public static function email_ids(): array {
        return (array) apply_filters('mhbaby_returns_email_ids', ['customer_processing_order', 'customer_on_hold_order']);
    }

    public static function page(): ?\WP_Post {
        $id   = (int) get_option('mhbaby_returns_page_id');
        $page = $id ? get_post($id) : get_page_by_path('devoluciones');
        return ($page instanceof \WP_Post && $page->post_status === 'publish') ? $page : null;
    }

    public static function render($order, $sent_to_admin = false, $plain_text = false, $email = null): void {
        if ($sent_to_admin || !$email || !in_array($email->id ?? '', self::email_ids(), true)) return;
        $page = self::page();
        if (!$page) return;

        $html = do_blocks($page->post_content);
        $html = preg_replace('/<!--.*?-->/s', '', $html);

        if ($plain_text) {
            $text = preg_replace(['#<br\s*/?>#i', '#</(p|li)>#i', '#<li[^>]*>#i'], ["\n", "\n\n", '- '], $html);
            echo "\n" . mb_strtoupper(get_the_title($page)) . "\n\n";
            $text = html_entity_decode(wp_strip_all_tags($text), ENT_QUOTES, 'UTF-8');
            $text = preg_replace(['/[ \t]+\n/', '/\n[ \t]+/', '/\n{3,}/'], ["\n", "\n", "\n\n"], $text);
            echo trim($text) . "\n";
            echo get_permalink($page) . "\n\n";
            return;
        }
        ?>
        <div class="mhbaby-email-returns" style="margin:24px 0 8px;padding:16px 18px;border:1px solid #e0d6c8;border-radius:4px;background:#faf7f2">
            <h2 style="margin:0 0 10px;font-size:16px"><?= esc_html(get_the_title($page)); ?></h2>
            <?= wp_kses_post($html); ?>
            <p style="margin:10px 0 0"><a href="<?= esc_url(get_permalink($page)); ?>">Ver en la web</a></p>
        </div>
        <?php
    }
}

MHBaby_Email_Devoluciones::init();
