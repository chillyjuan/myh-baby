<?php
/**
 * Plugin Name: M&H Baby – Albaranes y regalos
 * Description: Albarán en PDF por pedido (sin precios si el pedido es para regalo, editable antes de imprimir), descarga de albaranes en lote, columna "Regalo" en el listado de pedidos, informe de clientes en Excel subcategorías nuevas añadidas solas al menú principal y política de devoluciones en los emails de confirmación.
 * Version: 1.4.0
 * Author: Chillypills
 * Requires Plugins: woocommerce
 * Text Domain: mhbaby-albaranes
 */

defined('ABSPATH') || exit;

final class MHBaby_Albaranes {

    const ACTION     = 'mhbaby_albaran';
    const EDIT_META  = '_mhbaby_albaran';      // cambios del albarán de ese pedido
    const EDIT_NONCE = 'mhbaby_albaran_edit';

    public static function init(): void {
        // Endpoint que genera el PDF (solo usuarios del backoffice).
        add_action('admin_post_' . self::ACTION, [__CLASS__, 'handle_download']);

        // Cajas "Albarán" y "Editar albarán" en la ficha del pedido.
        add_action('add_meta_boxes', [__CLASS__, 'add_meta_box'], 30, 2);
        // Los cambios del albarán también se guardan al pulsar "Actualizar" en el pedido.
        add_action('woocommerce_process_shop_order_meta', [__CLASS__, 'save_from_order_form'], 60);

        // Columna "Regalo" en el listado de pedidos (HPOS y tabla clásica).
        add_filter('manage_woocommerce_page_wc-orders_columns', [__CLASS__, 'add_column']);
        add_action('manage_woocommerce_page_wc-orders_custom_column', [__CLASS__, 'render_column'], 10, 2);
        add_filter('manage_edit-shop_order_columns', [__CLASS__, 'add_column']);
        add_action('manage_shop_order_posts_custom_column', [__CLASS__, 'render_column_legacy'], 10, 2);

        // Botón en la columna "Acciones" del listado.
        add_filter('woocommerce_admin_order_actions', [__CLASS__, 'list_action'], 10, 2);

        // Acción en lote: "Descargar albaranes (PDF)".
        add_filter('bulk_actions-woocommerce_page_wc-orders', [__CLASS__, 'add_bulk_action']);
        add_filter('handle_bulk_actions-woocommerce_page_wc-orders', [__CLASS__, 'handle_bulk_action'], 10, 3);
        add_filter('bulk_actions-edit-shop_order', [__CLASS__, 'add_bulk_action']);
        add_filter('handle_bulk_actions-edit-shop_order', [__CLASS__, 'handle_bulk_action'], 10, 3);

        add_action('admin_head', [__CLASS__, 'admin_css']);
    }

    /* ── Helpers ─────────────────────────────────────────────────────────── */

    /** Pedido marcado como regalo en el checkout (envoltorio y/o nota). */
    public static function is_gift(\WC_Order $order): bool {
        $gift = $order->get_meta('_mhbaby_gift_wrap') === 'yes'
             || trim((string) $order->get_meta('_mhbaby_gift_note')) !== '';
        return (bool) apply_filters('mhbaby_albaran_is_gift', $gift, $order);
    }

    /**
     * URL del PDF. $prices: null = automático (sin precios si es regalo),
     * true/false = forzar con/sin precios.
     */
    public static function url(array $order_ids, ?bool $prices = null): string {
        $args = [
            'action' => self::ACTION,
            'orders' => implode(',', array_map('absint', $order_ids)),
        ];
        if ($prices !== null) $args['prices'] = $prices ? '1' : '0';
        return wp_nonce_url(add_query_arg($args, admin_url('admin-post.php')), self::ACTION);
    }

    /* ── Cambios del albarán por pedido ──────────────────────────────────── */

    /** Unidades de una línea que siguen en el pedido (descontando reembolsos). */
    private static function remaining_qty(\WC_Order $order, \WC_Order_Item $item): int {
        return max(0, (int) $item->get_quantity() - absint($order->get_qty_refunded_for_item($item->get_id())));
    }

    /** Dirección de envío del pedido en texto plano (una línea por renglón). */
    private static function default_address_text(\WC_Order $order): string {
        $html = $order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address();
        $text = wp_strip_all_tags(preg_replace('#<br\s*/?>#i', "\n", (string) $html));
        return trim(html_entity_decode($text, ENT_QUOTES, 'UTF-8'));
    }

    /**
     * Cambios guardados: prices (auto|1|0), address (vacío = la del pedido),
     * notes (observaciones) y qty (id de línea => unidades en el albarán).
     */
    public static function get_edits(\WC_Order $order): array {
        $e = $order->get_meta(self::EDIT_META);
        $e = is_array($e) ? $e : [];
        return [
            'prices'  => in_array($e['prices'] ?? 'auto', ['auto', '1', '0'], true) ? ($e['prices'] ?? 'auto') : 'auto',
            'address' => (string) ($e['address'] ?? ''),
            'notes'   => (string) ($e['notes'] ?? ''),
            'qty'     => array_map('intval', (array) ($e['qty'] ?? [])),
        ];
    }

    public static function has_edits(\WC_Order $order): bool {
        $e = self::get_edits($order);
        return $e['prices'] !== 'auto' || $e['address'] !== '' || $e['notes'] !== '' || $e['qty'];
    }

    /** Guarda los cambios a partir de los campos "mhbaby_albaran_*" enviados. */
    public static function save_edits(\WC_Order $order, array $src): void {
        $prices = (string) ($src['mhbaby_albaran_prices'] ?? 'auto');
        $prices = in_array($prices, ['auto', '1', '0'], true) ? $prices : 'auto';

        $address = trim(str_replace("\r", '', sanitize_textarea_field(wp_unslash($src['mhbaby_albaran_address'] ?? ''))));
        if ($address === str_replace("\r", '', self::default_address_text($order))) $address = '';

        $notes = trim(sanitize_textarea_field(wp_unslash($src['mhbaby_albaran_notes'] ?? '')));

        // Solo se guardan las líneas cuya cantidad cambia respecto al pedido.
        $qty    = [];
        $posted = (array) ($src['mhbaby_albaran_qty'] ?? []);
        foreach ($order->get_items() as $item_id => $item) {
            if (!isset($posted[$item_id]) || $posted[$item_id] === '') continue;
            $max = self::remaining_qty($order, $item);
            $val = min($max, max(0, (int) $posted[$item_id]));
            if ($val !== $max) $qty[$item_id] = $val;
        }

        $edits = ['prices' => $prices, 'address' => $address, 'notes' => $notes, 'qty' => $qty];
        if ($prices === 'auto' && $address === '' && $notes === '' && !$qty) {
            $order->delete_meta_data(self::EDIT_META);
        } else {
            $order->update_meta_data(self::EDIT_META, $edits);
        }
        $order->save();
    }

    public static function save_from_order_form($order_id): void {
        if (!isset($_POST['mhbaby_albaran_nonce']) || !wp_verify_nonce($_POST['mhbaby_albaran_nonce'], self::EDIT_NONCE)) return;
        if (!current_user_can('edit_shop_orders')) return;
        $order = wc_get_order($order_id);
        if ($order instanceof \WC_Order) self::save_edits($order, $_POST);
    }

    /* ── Backoffice ──────────────────────────────────────────────────────── */

    public static function add_meta_box($screen_id, $post_or_order): void {
        $screens = ['shop_order'];
        if (function_exists('wc_get_page_screen_id')) $screens[] = wc_get_page_screen_id('shop-order');
        if (!in_array($screen_id, $screens, true)) return;

        add_meta_box('mhbaby-albaran', 'Albarán', function ($obj) {
            $order = $obj instanceof \WC_Order ? $obj : wc_get_order($obj->ID ?? 0);
            if (!$order) return;
            $gift = self::is_gift($order);
            echo '<p><a class="button button-primary" target="_blank" href="' . esc_url(self::url([$order->get_id()])) . '">Descargar albarán (PDF)</a></p>';
            if (self::has_edits($order)) {
                echo '<p class="mhbaby-albaran-edited">✎ Este albarán tiene cambios propios (ver «Editar albarán» más abajo).</p>';
            } elseif ($gift) {
                echo '<p><strong>Pedido para regalo:</strong> el albarán sale <strong>sin precios</strong>.</p>';
            }
            echo '<p><a href="#mhbaby-albaran-edit">Editar este albarán</a></p>';
        }, $screen_id, 'side', 'high');

        add_meta_box('mhbaby-albaran-edit', 'Editar albarán', [__CLASS__, 'render_edit_box'], $screen_id, 'normal', 'low');
    }

    public static function render_edit_box($obj): void {
        $order = $obj instanceof \WC_Order ? $obj : wc_get_order($obj->ID ?? 0);
        if (!$order) return;
        $e       = self::get_edits($order);
        $gift    = self::is_gift($order);
        $address = $e['address'] !== '' ? $e['address'] : self::default_address_text($order);
        wp_nonce_field(self::EDIT_NONCE, 'mhbaby_albaran_nonce');
        ?>
        <div class="mhbaby-albaran-edit" data-order="<?= (int) $order->get_id(); ?>">
            <p class="description">Estos cambios solo afectan al albarán impreso: <strong>el pedido no se modifica</strong> (ni stock, ni importes, ni la dirección del cliente). Se guardan y se usan cada vez que se descarga el albarán de este pedido, también en las descargas en lote.</p>

            <div class="mhbaby-albaran-edit__grid">
                <div>
                    <h4>Precios</h4>
                    <label><input type="radio" name="mhbaby_albaran_prices" value="auto" data-default="1" <?php checked($e['prices'], 'auto'); ?>> Automático <span class="description">(<?= $gift ? 'es regalo → sin precios' : 'con precios'; ?>)</span></label><br>
                    <label><input type="radio" name="mhbaby_albaran_prices" value="1" <?php checked($e['prices'], '1'); ?>> Con precios</label><br>
                    <label><input type="radio" name="mhbaby_albaran_prices" value="0" <?php checked($e['prices'], '0'); ?>> Sin precios</label>

                    <h4>Dirección que sale en el albarán</h4>
                    <textarea name="mhbaby_albaran_address" rows="6" data-default="<?= esc_attr(self::default_address_text($order)); ?>"><?= esc_textarea($address); ?></textarea>
                </div>
                <div>
                    <h4>Observaciones <span class="description">(salen impresas en el albarán)</span></h4>
                    <textarea name="mhbaby_albaran_notes" rows="4" data-default="" placeholder="Ej.: El resto del pedido se enviará en un segundo paquete."><?= esc_textarea($e['notes']); ?></textarea>

                    <h4>Productos y cantidades <span class="description">(0 = no sale en el albarán)</span></h4>
                    <table class="widefat striped">
                        <thead><tr><th>Producto</th><th style="width:70px">Pedido</th><th style="width:90px">En albarán</th></tr></thead>
                        <tbody>
                        <?php foreach ($order->get_items() as $item_id => $item):
                            $max = self::remaining_qty($order, $item);
                            if ($max <= 0) continue;
                            $val = $e['qty'][$item_id] ?? $max; ?>
                            <tr>
                                <td><?= esc_html($item->get_name()); ?></td>
                                <td><?= (int) $max; ?></td>
                                <td><input type="number" min="0" max="<?= (int) $max; ?>" step="1" style="width:70px" name="mhbaby_albaran_qty[<?= (int) $item_id; ?>]" value="<?= (int) $val; ?>" data-default="<?= (int) $max; ?>"></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <p>
                <button type="button" class="button button-primary" id="mhbabyAlbaranSave">Guardar y ver albarán</button>
                <button type="button" class="button" id="mhbabyAlbaranReset">Restablecer (albarán original)</button>
                <span class="description">También se guarda al pulsar «Actualizar» en el pedido.</span>
            </p>
        </div>
        <script>
        (function () {
            var box = document.querySelector('.mhbaby-albaran-edit');
            if (!box) return;
            // Envía solo los campos del albarán a una pestaña nueva (el formulario del pedido no se toca).
            document.getElementById('mhbabyAlbaranSave').addEventListener('click', function () {
                var f = document.createElement('form');
                f.method = 'post';
                f.action = <?= wp_json_encode(admin_url('admin-post.php')); ?>;
                f.target = '_blank';
                var add = function (n, v) { var i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; f.appendChild(i); };
                add('action', <?= wp_json_encode(self::ACTION); ?>);
                add('orders', box.getAttribute('data-order'));
                box.querySelectorAll('[name^="mhbaby_albaran"]').forEach(function (el) {
                    if (el.type === 'radio' && !el.checked) return;
                    add(el.name, el.value);
                });
                document.body.appendChild(f);
                f.submit();
                f.remove();
                var side = document.querySelector('#mhbaby-albaran .mhbaby-albaran-edited');
                if (!side) {
                    var p = document.createElement('p');
                    p.className = 'mhbaby-albaran-edited';
                    p.textContent = '✎ Cambios del albarán guardados.';
                    var inside = document.querySelector('#mhbaby-albaran .inside');
                    if (inside) inside.appendChild(p);
                }
            });
            document.getElementById('mhbabyAlbaranReset').addEventListener('click', function () {
                if (!confirm('¿Quitar todos los cambios y volver al albarán original del pedido?')) return;
                box.querySelectorAll('[data-default]').forEach(function (el) {
                    if (el.type === 'radio') { el.checked = true; return; }
                    el.value = el.getAttribute('data-default');
                });
                document.getElementById('mhbabyAlbaranSave').click();
            });
        })();
        </script>
        <?php
    }

    public static function add_column(array $columns): array {
        $new = [];
        foreach ($columns as $key => $label) {
            $new[$key] = $label;
            if ($key === 'order_status') $new['mhbaby_gift'] = 'Regalo';
        }
        if (!isset($new['mhbaby_gift'])) $new['mhbaby_gift'] = 'Regalo';
        return $new;
    }

    public static function render_column($column, $order): void {
        if ($column !== 'mhbaby_gift') return;
        if (!$order instanceof \WC_Order) $order = wc_get_order($order);
        if (!$order) return;
        if (!self::is_gift($order)) {
            echo '<span class="mhbaby-gift-no" aria-label="No">–</span>';
            return;
        }
        $wrap   = $order->get_meta('_mhbaby_gift_wrap') === 'yes';
        $note   = trim((string) $order->get_meta('_mhbaby_gift_note'));
        $detail = [];
        if ($wrap) $detail[] = 'Envolver';
        if ($note !== '') $detail[] = 'Nota';
        printf(
            '<mark class="mhbaby-gift-yes" title="%s"><span class="dashicons dashicons-buddicons-community" aria-hidden="true"></span> Sí</mark><br><small>%s</small>',
            esc_attr($note),
            esc_html(implode(' · ', $detail))
        );
    }

    public static function render_column_legacy($column, $post_id): void {
        self::render_column($column, wc_get_order($post_id));
    }

    public static function list_action(array $actions, \WC_Order $order): array {
        $actions['mhbaby_albaran'] = [
            'url'    => self::url([$order->get_id()]),
            'name'   => 'Albarán PDF',
            'action' => 'mhbaby-albaran',
        ];
        return $actions;
    }

    public static function add_bulk_action(array $actions): array {
        $actions['mhbaby_albaranes'] = 'Descargar albaranes (PDF)';
        return $actions;
    }

    public static function handle_bulk_action($redirect, $action, $ids) {
        if ($action !== 'mhbaby_albaranes' || empty($ids)) return $redirect;
        // Redirige al endpoint del PDF con todos los pedidos seleccionados.
        return self::url(array_map('absint', (array) $ids));
    }

    public static function admin_css(): void {
        ?>
        <style>
            .column-mhbaby_gift { width: 80px; }
            .mhbaby-gift-yes { background: #f4efe8; color: #40361f; border-radius: 4px; padding: 2px 6px; font-weight: 600; white-space: nowrap; }
            .mhbaby-gift-yes .dashicons { font-size: 16px; width: 16px; height: 16px; vertical-align: text-bottom; }
            .mhbaby-gift-no { color: #b5afa8; }
            .wc-action-button-mhbaby-albaran::after { content: "\f497" !important; font-family: dashicons !important; }
            .mhbaby-albaran-edited { color: #40361f; background: #f4efe8; padding: 6px 8px; border-radius: 4px; }
            .mhbaby-albaran-edit__grid { display: grid; grid-template-columns: 1fr 1.4fr; gap: 24px; }
            .mhbaby-albaran-edit h4 { margin: 14px 0 6px; }
            .mhbaby-albaran-edit textarea { width: 100%; }
            @media (max-width: 960px) { .mhbaby-albaran-edit__grid { grid-template-columns: 1fr; } }
        </style>
        <?php
    }

    /* ── Generación del PDF ──────────────────────────────────────────────── */

    public static function handle_download(): void {
        if (!current_user_can('edit_shop_orders')) wp_die('No tienes permiso para ver albaranes.', 403);

        // POST = "Guardar y ver albarán" desde la caja de edición (un pedido).
        $is_edit = isset($_POST['mhbaby_albaran_nonce']);
        if ($is_edit) {
            if (!wp_verify_nonce($_POST['mhbaby_albaran_nonce'], self::EDIT_NONCE)) wp_die('El formulario ha caducado. Recarga el pedido.', 403);
            $ids    = [absint($_POST['orders'] ?? 0)];
            $forced = null;
        } else {
            check_admin_referer(self::ACTION);
            $ids    = array_filter(array_map('absint', explode(',', (string) ($_GET['orders'] ?? ''))));
            $forced = isset($_GET['prices']) ? ($_GET['prices'] === '1') : null;
        }

        $orders = [];
        foreach ($ids as $id) {
            $order = wc_get_order($id);
            if ($order instanceof \WC_Order && !$order instanceof \WC_Order_Refund) $orders[] = $order;
        }
        if (!$orders) wp_die('No se ha encontrado ningún pedido.');

        if ($is_edit) self::save_edits($orders[0], $_POST);

        $pages = [];
        foreach ($orders as $order) {
            $pages[] = self::render_order($order, $forced);
        }

        $html = self::document(implode('<div class="page-break"></div>', $pages));

        require_once __DIR__ . '/vendor/autoload.php';
        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->setChroot([ABSPATH, __DIR__]);
        $options->setTempDir(get_temp_dir());
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        $filename = count($orders) === 1
            ? 'albaran-' . $orders[0]->get_order_number() . '.pdf'
            : 'albaranes-' . gmdate('Y-m-d-His') . '.pdf';

        nocache_headers();
        $dompdf->stream($filename, ['Attachment' => false]);
        exit;
    }

    private static function logo_data_uri(): string {
        $path = apply_filters('mhbaby_albaran_logo_path', get_template_directory() . '/assets/images/logo.png');
        if (!is_readable($path)) return '';
        return 'data:image/png;base64,' . base64_encode((string) file_get_contents($path));
    }

    private static function money(float $amount, \WC_Order $order): string {
        return wp_strip_all_tags(wc_price($amount, ['currency' => $order->get_currency()]));
    }

    /**
     * HTML del albarán de un pedido. $forced: null = según lo guardado en
     * "Editar albarán" (o automático), true/false = forzar con/sin precios.
     */
    public static function render_order(\WC_Order $order, ?bool $forced = null): string {
        $gift  = self::is_gift($order);
        $edits = self::get_edits($order);
        $show_prices = $forced ?? ($edits['prices'] === 'auto' ? !$gift : $edits['prices'] === '1');

        $logo     = self::logo_data_uri();
        $shipping = $edits['address'] !== ''
            ? nl2br(esc_html($edits['address']))
            : ($order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address());
        $created  = $order->get_date_created();

        // Líneas que salen y con cuántas unidades.
        $lines   = [];
        $partial = false;
        foreach ($order->get_items() as $item_id => $item) {
            $max = self::remaining_qty($order, $item);
            if ($max <= 0) continue;
            $qty = isset($edits['qty'][$item_id]) ? min($max, max(0, (int) $edits['qty'][$item_id])) : $max;
            if ($qty !== $max) $partial = true;
            if ($qty > 0) $lines[] = [$item, $qty];
        }

        ob_start();
        ?>
        <table class="head">
            <tr>
                <td class="brand">
                    <?php if ($logo): ?><img src="<?= esc_attr($logo); ?>" alt="" height="42"><?php else: ?><strong><?= esc_html(get_bloginfo('name')); ?></strong><?php endif; ?>
                    <div class="store"><?= wp_kses_post(apply_filters('mhbaby_albaran_store_info', wp_specialchars_decode(get_bloginfo('name')) . '<br>' . esc_html(wp_parse_url(home_url(), PHP_URL_HOST)))); ?></div>
                </td>
                <td class="doc">
                    <h1>Albarán</h1>
                    <table class="meta">
                        <tr><th>Pedido</th><td>#<?= esc_html($order->get_order_number()); ?></td></tr>
                        <tr><th>Fecha</th><td><?= $created ? esc_html($created->date_i18n('d/m/Y')) : ''; ?></td></tr>
                        <?php if ($order->get_shipping_method()): ?>
                            <tr><th>Envío</th><td><?= esc_html($order->get_shipping_method()); ?></td></tr>
                        <?php endif; ?>
                        <?php if ($partial): ?>
                            <tr><th></th><td>Envío parcial</td></tr>
                        <?php endif; ?>
                    </table>
                </td>
            </tr>
        </table>

        <table class="addresses">
            <tr>
                <td>
                    <h3>Enviar a</h3>
                    <?= wp_kses_post($shipping); ?>
                    <?php if (!$gift && $order->get_billing_phone()): ?><br><?= esc_html($order->get_billing_phone()); ?><?php endif; ?>
                </td>
                <td>
                    <?php if ($gift): ?>
                        <div class="gift-badge">Pedido para regalo</div>
                    <?php else: ?>
                        <h3>Cliente</h3>
                        <?= esc_html($order->get_formatted_billing_full_name()); ?><br>
                        <?= esc_html($order->get_billing_email()); ?>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <table class="items">
            <thead>
                <tr>
                    <th class="l">Producto</th>
                    <th class="l">Ref.</th>
                    <th class="c">Cant.</th>
                    <?php if ($show_prices): ?>
                        <th class="r">Precio</th>
                        <th class="r">Total</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php $lines_total = 0.0;
            foreach ($lines as [$item, $qty]):
                /** @var \WC_Order_Item_Product $item */
                $product = $item->get_product();
                $meta = wc_display_item_meta($item, ['echo' => false, 'before' => '', 'after' => '', 'separator' => ' · ', 'autop' => false, 'label_before' => '', 'label_after' => ': ']);
                $unit = (float) $order->get_item_subtotal($item, true, false);
                $lines_total += $unit * $qty;
                ?>
                <tr>
                    <td class="l">
                        <?= esc_html($item->get_name()); ?>
                        <?php if ($meta): ?><div class="item-meta"><?= wp_kses_post($meta); ?></div><?php endif; ?>
                    </td>
                    <td class="l sku"><?= esc_html($product ? $product->get_sku() : ''); ?></td>
                    <td class="c"><?= (int) $qty; ?></td>
                    <?php if ($show_prices): ?>
                        <td class="r"><?= esc_html(self::money($unit, $order)); ?></td>
                        <td class="r"><?= esc_html(self::money($unit * $qty, $order)); ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($show_prices && $partial): ?>
            <!-- Envío parcial: los totales del pedido no cuadrarían con las líneas, se muestra solo lo incluido. -->
            <table class="totals">
                <tr class="order_total">
                    <th>Total artículos incluidos</th>
                    <td><?= esc_html(self::money($lines_total, $order)); ?></td>
                </tr>
            </table>
        <?php elseif ($show_prices): ?>
            <table class="totals">
                <?php foreach ($order->get_order_item_totals() as $key => $total):
                    if ($key === 'payment_method') continue; ?>
                    <tr class="<?= esc_attr($key); ?>">
                        <th><?= esc_html(rtrim(wp_strip_all_tags($total['label']), ':')); ?></th>
                        <td><?= esc_html(html_entity_decode(wp_strip_all_tags($total['value']), ENT_QUOTES, 'UTF-8')); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <?php if ($edits['notes'] !== ''): ?>
            <div class="note"><strong>Observaciones:</strong><br><?= nl2br(esc_html($edits['notes'])); ?></div>
        <?php endif; ?>

        <?php if (!$gift && $order->get_customer_note()): ?>
            <div class="note"><strong>Nota del cliente:</strong><br><?= nl2br(esc_html($order->get_customer_note())); ?></div>
        <?php endif; ?>

        <?= self::returns_block($order); ?>

        <p class="thanks"><?= esc_html(apply_filters('mhbaby_albaran_footer', $gift ? 'Un regalo con cariño de M&H Baby.' : '¡Gracias por tu compra!', $order)); ?></p>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * "En caso de devolución": plazo (punto 5) y pautas (punto 6) de las condiciones de
     * compra (myhbaby.com/es/paginas/condiciones-de-compra). Sale en todos los
     * albaranes, también en los de regalo (sirve para cambiar la talla).
     * Se puede cambiar con el filtro mhbaby_albaran_returns.
     */
    private static function returns_block(\WC_Order $order): string {
        ob_start();
        ?>
        <div class="returns">
            <h3>En caso de devolución o cambio</h3>
            <p>Tienes <strong>30 días naturales desde que recibes el pedido</strong> para devolverlo, conservando el embalaje original. Puedes devolver o cambiar los artículos comprados en la web de dos formas:</p>
            <ol>
                <li><strong>En una tienda m&amp;h:</strong> puedes cambiarlos por otro artículo, por un vale sin fecha de caducidad para compras en tienda, o devolverlos y te reembolsamos el importe en la tarjeta (nunca en efectivo).</li>
                <li><strong>Por envío a nuestras oficinas</strong> (C/ Castelló 104, 28006 Madrid): cuando recibamos los artículos, te devolveremos el importe en la tarjeta con la que se hizo el pedido.</li>
            </ol>
            <p>Los gastos de envío de la devolución corren a cargo del cliente.</p>
            <p><strong>Artículo dañado o error en el envío:</strong> si hay stock, te lo cambiamos; si no, nos hacemos cargo de los gastos de envío y devolución. Incluye en el paquete el justificante de pago del envío, el embalaje original y la etiqueta. Una vez recibido y comprobado, te devolvemos el importe en la misma cuenta con la que se hizo el pedido.</p>
            <p class="returns-more">Condiciones completas: www.myhbaby.com/es/paginas/condiciones-de-compra</p>
        </div>
        <?php
        return (string) apply_filters('mhbaby_albaran_returns', ob_get_clean(), $order);
    }

    private static function document(string $body): string {
        return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><style>
            @page { margin: 18mm 16mm; }
            body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; color: #2a2320; }
            table { border-collapse: collapse; width: 100%; }
            h1 { font-size: 20pt; margin: 0 0 6px; color: #40361f; text-transform: uppercase; letter-spacing: 2px; text-align: right; }
            h3 { font-size: 8pt; margin: 0 0 4px; color: #8a8178; text-transform: uppercase; letter-spacing: 1px; }
            .head td { vertical-align: top; }
            .brand .store { margin-top: 6px; color: #8a8178; font-size: 8.5pt; }
            .doc { width: 45%; }
            .meta th { text-align: right; color: #8a8178; font-weight: normal; padding: 1px 8px 1px 0; }
            .meta td { text-align: right; font-weight: bold; padding: 1px 0; width: 45%; }
            .addresses { margin: 22px 0 18px; }
            .addresses td { vertical-align: top; width: 50%; padding: 12px 14px; background: #f4efe8; border: 4px solid #fff; }
            .gift-badge { font-size: 12pt; font-weight: bold; color: #40361f; text-align: center; padding: 14px 0; }
            .items th { background: #40361f; color: #fff; font-size: 8pt; text-transform: uppercase; letter-spacing: .5px; padding: 7px 8px; }
            .items td { border-bottom: 1px solid #dbd3c8; padding: 8px; vertical-align: top; }
            .item-meta { color: #8a8178; font-size: 8pt; margin-top: 2px; }
            .item-meta p { margin: 0; display: inline; }
            .sku { color: #8a8178; font-size: 8.5pt; }
            .l { text-align: left; } .c { text-align: center; } .r { text-align: right; white-space: nowrap; }
            .totals { width: 50%; margin: 14px 0 0 50%; }
            .totals th { text-align: left; font-weight: normal; color: #6b625a; padding: 4px 8px; }
            .totals td { text-align: right; padding: 4px 8px; }
            .totals tr.order_total th, .totals tr.order_total td { border-top: 2px solid #40361f; font-weight: bold; font-size: 11pt; color: #40361f; padding-top: 8px; }
            .note { margin-top: 22px; padding: 10px 12px; border: 1px solid #dbd3c8; }
            .returns { margin-top: 26px; padding: 10px 14px; background: #f4efe8; font-size: 8pt; line-height: 1.45; color: #4a423c; page-break-inside: avoid; }
            .returns h3 { margin-bottom: 6px; color: #40361f; }
            .returns p { margin: 0 0 5px; }
            .returns ol { margin: 0 0 5px; padding-left: 16px; }
            .returns li { margin-bottom: 3px; }
            .returns .returns-more { margin: 6px 0 0; color: #8a8178; }
            .thanks { margin-top: 34px; text-align: center; color: #8a8178; }
            .page-break { page-break-after: always; }
        </style></head><body>' . $body . '</body></html>';
    }
}

add_action('plugins_loaded', function () {
    if (!class_exists('WooCommerce')) return;
    MHBaby_Albaranes::init();
    require_once __DIR__ . '/includes/informe-clientes.php';
    require_once __DIR__ . '/includes/menu-categorias.php';
    require_once __DIR__ . '/includes/email-devoluciones.php';
});
