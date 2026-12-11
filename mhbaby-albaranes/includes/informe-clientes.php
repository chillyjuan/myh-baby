<?php
/**
 * Informe de clientes (WooCommerce → Informe de clientes).
 *
 * Filtros: periodo (meses), estados del pedido, ciudad, provincia y gasto mínimo.
 * Descarga en Excel (.xlsx) con tres hojas: Clientes (con gasto por mes),
 * Por ciudad y Por mes. Lee directamente las tablas HPOS para que sea rápido
 * con miles de pedidos.
 */

defined('ABSPATH') || exit;

final class MHBaby_Informe_Clientes {

    const SLUG   = 'mhbaby-informe-clientes';
    const ACTION = 'mhbaby_informe_clientes_xlsx';
    const CAP    = 'view_woocommerce_reports';

    public static function init(): void {
        add_action('admin_menu', [__CLASS__, 'menu'], 60);
        add_action('admin_post_' . self::ACTION, [__CLASS__, 'download']);
    }

    public static function menu(): void {
        add_submenu_page('woocommerce', 'Informe de clientes', 'Informe de clientes', self::CAP, self::SLUG, [__CLASS__, 'page']);
    }

    /* ── Filtros ─────────────────────────────────────────────────────────── */

    private static function filters(array $src): array {
        $tz       = wp_timezone();
        $now      = new DateTimeImmutable('now', $tz);
        $month_re = '/^\d{4}-\d{2}$/';

        $from = isset($src['desde']) && preg_match($month_re, $src['desde']) ? $src['desde'] : $now->modify('first day of -11 months')->format('Y-m');
        $to   = isset($src['hasta']) && preg_match($month_re, $src['hasta']) ? $src['hasta'] : $now->format('Y-m');
        if ($from > $to) [$from, $to] = [$to, $from];

        $valid    = array_keys(wc_get_order_statuses());
        $statuses = array_values(array_intersect((array) ($src['estados'] ?? ['wc-completed', 'wc-processing']), $valid));
        if (!$statuses) $statuses = ['wc-completed', 'wc-processing'];

        return [
            'desde'     => $from,
            'hasta'     => $to,
            'estados'   => $statuses,
            'ciudad'    => sanitize_text_field(wp_unslash($src['ciudad'] ?? '')),
            'provincia' => sanitize_text_field(wp_unslash($src['provincia'] ?? '')),
            'minimo'    => max(0.0, (float) str_replace(',', '.', (string) ($src['minimo'] ?? '0'))),
        ];
    }

    /** Clave para agrupar ciudades/provincias escritas de formas distintas (Córdoba / cordoba / CORDOBA). */
    private static function norm(?string $s): string {
        $s = trim(preg_replace('/\s+/u', ' ', (string) $s));
        return $s === '' ? '' : mb_strtolower(remove_accents($s));
    }

    /** Muestra bonita: si viene todo en mayúsculas o minúsculas, en formato título. */
    private static function pretty(string $s): string {
        $s = trim(preg_replace('/\s+/u', ' ', $s));
        if ($s === mb_strtoupper($s) || $s === mb_strtolower($s)) $s = mb_convert_case($s, MB_CASE_TITLE);
        return $s;
    }

    private static function state_name(string $country, string $state): string {
        if ($state === '' || !function_exists('WC')) return $state;
        $states = WC()->countries->get_states($country);
        return is_array($states) && isset($states[$state]) ? html_entity_decode($states[$state], ENT_QUOTES, 'UTF-8') : $state;
    }

    /* ── Datos ───────────────────────────────────────────────────────────── */

    /**
     * @return array{customers: array, cities: array, months: array, month_keys: string[], totals: array}
     */
    private static function build(array $f): array {
        global $wpdb;
        $tz     = wp_timezone();
        $utc    = new DateTimeZone('UTC');
        $start  = (new DateTimeImmutable($f['desde'] . '-01 00:00:00', $tz))->setTimezone($utc)->format('Y-m-d H:i:s');
        $end    = (new DateTimeImmutable($f['hasta'] . '-01 00:00:00', $tz))->modify('+1 month')->setTimezone($utc)->format('Y-m-d H:i:s');
        $orders = $wpdb->prefix . 'wc_orders';
        $addr   = $wpdb->prefix . 'wc_order_addresses';

        $in   = implode(',', array_fill(0, count($f['estados']), '%s'));
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT o.id, o.total_amount, o.billing_email, o.customer_id, o.date_created_gmt,
                    a.first_name, a.last_name, a.phone, a.city, a.state, a.postcode, a.country
               FROM {$orders} o
          LEFT JOIN {$addr} a ON a.order_id = o.id AND a.address_type = 'billing'
              WHERE o.type = 'shop_order' AND o.status IN ($in)
                AND o.date_created_gmt >= %s AND o.date_created_gmt < %s
           ORDER BY o.date_created_gmt ASC",
            array_merge($f['estados'], [$start, $end])
        ), ARRAY_A);

        // Reembolsos parciales/totales registrados como pedidos de reembolso.
        $refunds = [];
        if ($rows) {
            foreach (array_chunk(array_column($rows, 'id'), 1000) as $chunk) {
                $ids = implode(',', array_map('intval', $chunk));
                foreach ($wpdb->get_results("SELECT parent_order_id, SUM(ABS(total_amount)) r FROM {$orders} WHERE type = 'shop_order_refund' AND parent_order_id IN ($ids) GROUP BY parent_order_id", ARRAY_A) as $r) {
                    $refunds[(int) $r['parent_order_id']] = (float) $r['r'];
                }
            }
        }

        // Meses del periodo (columnas del Excel).
        $month_keys = [];
        for ($m = new DateTimeImmutable($f['desde'] . '-01', $tz); $m->format('Y-m') <= $f['hasta']; $m = $m->modify('+1 month')) {
            $month_keys[] = $m->format('Y-m');
        }

        $city_key  = self::norm($f['ciudad']);
        $state_key = self::norm($f['provincia']);
        $customers = [];
        $orders_by_city = $orders_by_month = [];
        $variants  = []; // formas escritas de cada ciudad, para elegir la más frecuente

        foreach ($rows as $r) {
            $country = (string) $r['country'];
            $state   = self::state_name($country, (string) $r['state']);
            $ck      = self::norm($r['city']);
            if ($city_key !== '' && $ck !== $city_key) continue;
            if ($state_key !== '' && self::norm($state) !== $state_key) continue;

            $spent = (float) $r['total_amount'] - ($refunds[(int) $r['id']] ?? 0.0);
            $date  = (new DateTimeImmutable($r['date_created_gmt'], $utc))->setTimezone($tz);
            $month = $date->format('Y-m');
            $email = strtolower(trim((string) $r['billing_email']));
            $key   = $email !== '' ? $email : 'pedido-' . $r['id'];

            if ($ck !== '') $variants[$ck][trim((string) $r['city'])] = ($variants[$ck][trim((string) $r['city'])] ?? 0) + 1;

            if (!isset($customers[$key])) {
                $customers[$key] = [
                    'email' => $email, 'registrado' => false, 'pedidos' => 0, 'gasto' => 0.0,
                    'primer' => $date, 'ultimo' => $date, 'meses' => [], 'ciudades' => [],
                ];
            }
            $c = &$customers[$key];
            // Los datos de contacto y dirección se toman del pedido más reciente.
            $c['nombre']    = trim($r['first_name'] . ' ' . $r['last_name']);
            $c['telefono']  = (string) $r['phone'];
            $c['ciudad_k']  = $ck;
            $c['provincia'] = self::pretty($state);
            $c['cp']        = (string) $r['postcode'];
            $c['pais']      = $country;
            $c['registrado'] = $c['registrado'] || (int) $r['customer_id'] > 0;
            $c['pedidos']++;
            $c['gasto'] += $spent;
            $c['ultimo'] = $date;
            $c['meses'][$month] = ($c['meses'][$month] ?? 0.0) + $spent;
            $c['ciudades'][$ck] = true;
            unset($c);

            $orders_by_city[$ck][] = [$key, $spent];
            $orders_by_month[$month][] = [$key, $spent];
        }

        // Gasto mínimo en el periodo.
        if ($f['minimo'] > 0) {
            $customers = array_filter($customers, fn($c) => $c['gasto'] >= $f['minimo']);
        }

        $city_label = function (string $k) use ($variants): string {
            if ($k === '') return '(sin ciudad)';
            arsort($variants[$k]);
            return self::pretty((string) array_key_first($variants[$k]));
        };

        // Agregados por ciudad y por mes (solo clientes que pasan los filtros).
        $cities = [];
        foreach ($orders_by_city as $ck => $list) {
            $row = ['ciudad' => $city_label($ck), 'provincia' => '', 'clientes' => [], 'pedidos' => 0, 'gasto' => 0.0];
            foreach ($list as [$key, $spent]) {
                if (!isset($customers[$key])) continue;
                $row['clientes'][$key] = true;
                $row['pedidos']++;
                $row['gasto'] += $spent;
                if ($ck !== '' && $row['provincia'] === '') $row['provincia'] = $customers[$key]['provincia'];
            }
            if ($row['pedidos']) { $row['clientes'] = count($row['clientes']); $cities[] = $row; }
        }
        usort($cities, fn($a, $b) => $b['gasto'] <=> $a['gasto']);

        $months = [];
        foreach ($month_keys as $mk) {
            $row = ['mes' => $mk, 'clientes' => [], 'pedidos' => 0, 'gasto' => 0.0];
            foreach ($orders_by_month[$mk] ?? [] as [$key, $spent]) {
                if (!isset($customers[$key])) continue;
                $row['clientes'][$key] = true;
                $row['pedidos']++;
                $row['gasto'] += $spent;
            }
            $row['clientes'] = count($row['clientes']);
            $months[] = $row;
        }

        foreach ($customers as &$c) $c['ciudad'] = $c['ciudad_k'] === '' ? '' : $city_label($c['ciudad_k']);
        unset($c);
        uasort($customers, fn($a, $b) => $b['gasto'] <=> $a['gasto']);

        return [
            'customers'  => $customers,
            'cities'     => $cities,
            'months'     => $months,
            'month_keys' => $month_keys,
            'totals'     => [
                'clientes' => count($customers),
                'pedidos'  => array_sum(array_column($months, 'pedidos')),
                'gasto'    => array_sum(array_column($months, 'gasto')),
            ],
            'city_options' => array_map($city_label, array_keys($variants)),
        ];
    }

    private static function month_label(string $ym): string {
        return ucfirst(date_i18n('M Y', strtotime($ym . '-01')));
    }

    /* ── Página ──────────────────────────────────────────────────────────── */

    public static function page(): void {
        if (!current_user_can(self::CAP)) wp_die('Sin permiso.');
        $f    = self::filters($_GET);
        $data = self::build($f);
        $money = fn($v) => wp_strip_all_tags(wc_price($v));
        ?>
        <div class="wrap">
            <h1>Informe de clientes</h1>
            <p>Gasto de cada cliente por mes y ciudad. Se agrupa por email de facturación (incluye compras como invitado); la ciudad es la de facturación del pedido. Los reembolsos se descuentan.</p>

            <form method="get" style="background:#fff;border:1px solid #dcdcde;padding:14px 16px;margin:16px 0;max-width:980px">
                <input type="hidden" name="page" value="<?= esc_attr(self::SLUG); ?>">
                <p style="display:flex;flex-wrap:wrap;gap:18px;align-items:flex-end;margin:0 0 12px">
                    <label>Desde<br><input type="month" name="desde" value="<?= esc_attr($f['desde']); ?>"></label>
                    <label>Hasta<br><input type="month" name="hasta" value="<?= esc_attr($f['hasta']); ?>"></label>
                    <label>Ciudad<br><input type="text" name="ciudad" list="mhbaby-ciudades" value="<?= esc_attr($f['ciudad']); ?>" placeholder="Todas"></label>
                    <label>Provincia<br><input type="text" name="provincia" value="<?= esc_attr($f['provincia']); ?>" placeholder="Todas"></label>
                    <label>Gasto mínimo en el periodo (€)<br><input type="number" step="0.01" min="0" name="minimo" value="<?= esc_attr($f['minimo'] ?: ''); ?>" style="width:110px"></label>
                </p>
                <datalist id="mhbaby-ciudades"><?php foreach (array_unique($data['city_options']) as $c): ?><option value="<?= esc_attr($c); ?>"><?php endforeach; ?></datalist>
                <p style="margin:0 0 12px"><strong>Estados del pedido:</strong>
                    <?php foreach (wc_get_order_statuses() as $k => $label): ?>
                        <label style="margin-left:10px"><input type="checkbox" name="estados[]" value="<?= esc_attr($k); ?>" <?php checked(in_array($k, $f['estados'], true)); ?>> <?= esc_html($label); ?></label>
                    <?php endforeach; ?>
                </p>
                <p style="margin:0">
                    <button class="button">Ver resumen</button>
                    <button class="button button-primary" formaction="<?= esc_url(admin_url('admin-post.php')); ?>" name="action" value="<?= esc_attr(self::ACTION); ?>">Descargar Excel</button>
                    <?php wp_nonce_field(self::ACTION, '_mhbnonce', false); ?>
                </p>
            </form>

            <h2>Resumen: <?= esc_html(self::month_label($f['desde']) . ' – ' . self::month_label($f['hasta'])); ?></h2>
            <p style="font-size:14px"><strong><?= number_format_i18n($data['totals']['clientes']); ?></strong> clientes ·
                <strong><?= number_format_i18n($data['totals']['pedidos']); ?></strong> pedidos ·
                <strong><?= esc_html($money($data['totals']['gasto'])); ?></strong> de gasto</p>

            <div style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start">
                <table class="widefat striped" style="max-width:520px">
                    <thead><tr><th>Ciudad (top 15)</th><th>Provincia</th><th>Clientes</th><th>Pedidos</th><th>Gasto</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($data['cities'], 0, 15) as $c): ?>
                        <tr><td><?= esc_html($c['ciudad']); ?></td><td><?= esc_html($c['provincia']); ?></td><td><?= (int) $c['clientes']; ?></td><td><?= (int) $c['pedidos']; ?></td><td><?= esc_html($money($c['gasto'])); ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <table class="widefat striped" style="max-width:420px">
                    <thead><tr><th>Mes</th><th>Clientes</th><th>Pedidos</th><th>Gasto</th></tr></thead>
                    <tbody>
                    <?php foreach ($data['months'] as $m): ?>
                        <tr><td><?= esc_html(self::month_label($m['mes'])); ?></td><td><?= (int) $m['clientes']; ?></td><td><?= (int) $m['pedidos']; ?></td><td><?= esc_html($money($m['gasto'])); ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }

    /* ── Excel ───────────────────────────────────────────────────────────── */

    public static function download(): void {
        if (!current_user_can(self::CAP)) wp_die('Sin permiso.', 403);
        if (!wp_verify_nonce($_GET['_mhbnonce'] ?? '', self::ACTION)) wp_die('El enlace ha caducado. Vuelve a la página del informe.', 403);

        @set_time_limit(300);
        wp_raise_memory_limit('admin');

        $f    = self::filters($_GET);
        $data = self::build($f);

        require_once dirname(__DIR__) . '/vendor/autoload.php';
        $xlsx = self::spreadsheet($f, $data);

        $name = 'clientes-' . $f['desde'] . '_' . $f['hasta'] . ($f['ciudad'] !== '' ? '-' . sanitize_title($f['ciudad']) : '') . '.xlsx';
        nocache_headers();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($xlsx))->save('php://output');
        exit;
    }

    public static function spreadsheet(array $f, array $data): \PhpOffice\PhpSpreadsheet\Spreadsheet {
        $eur  = '#,##0.00 [$€-es-ES]';
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $book->getProperties()->setCreator('M&H Baby')->setTitle('Informe de clientes ' . $f['desde'] . ' – ' . $f['hasta']);

        // Hoja 1: Clientes
        $head = ['Email', 'Nombre', 'Teléfono', 'Ciudad', 'Provincia', 'C.P.', 'País', 'Registrado', 'Nº pedidos', 'Gasto total', 'Ticket medio', 'Primer pedido', 'Último pedido'];
        foreach ($data['month_keys'] as $mk) $head[] = self::month_label($mk);
        $rows = [];
        foreach ($data['customers'] as $c) {
            $row = [
                $c['email'], $c['nombre'], $c['telefono'], $c['ciudad'], $c['provincia'], $c['cp'], $c['pais'],
                $c['registrado'] ? 'Sí' : 'No', $c['pedidos'], round($c['gasto'], 2), round($c['gasto'] / max(1, $c['pedidos']), 2),
                \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel($c['primer']),
                \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel($c['ultimo']),
            ];
            foreach ($data['month_keys'] as $mk) $row[] = isset($c['meses'][$mk]) ? round($c['meses'][$mk], 2) : null;
            $rows[] = $row;
        }
        $sheet = $book->getActiveSheet()->setTitle('Clientes');
        self::fill($sheet, $head, $rows);
        $last = count($rows) + 1;
        $sheet->getStyle("J2:K{$last}")->getNumberFormat()->setFormatCode($eur);
        $sheet->getStyle("L2:M{$last}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sheet->getStyle('C2:C' . $last)->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('F2:F' . $last)->getNumberFormat()->setFormatCode('@');
        if ($data['month_keys']) {
            $first = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(14);
            $lastc = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(13 + count($data['month_keys']));
            $sheet->getStyle("{$first}2:{$lastc}{$last}")->getNumberFormat()->setFormatCode($eur);
        }

        // Hoja 2: Por ciudad
        $sheet = $book->createSheet()->setTitle('Por ciudad');
        $rows  = array_map(fn($c) => [$c['ciudad'], $c['provincia'], $c['clientes'], $c['pedidos'], round($c['gasto'], 2), round($c['gasto'] / max(1, $c['clientes']), 2)], $data['cities']);
        self::fill($sheet, ['Ciudad', 'Provincia', 'Clientes', 'Pedidos', 'Gasto total', 'Gasto medio por cliente'], $rows);
        $sheet->getStyle('E2:F' . (count($rows) + 1))->getNumberFormat()->setFormatCode($eur);

        // Hoja 3: Por mes
        $sheet = $book->createSheet()->setTitle('Por mes');
        $rows  = array_map(fn($m) => [self::month_label($m['mes']), $m['clientes'], $m['pedidos'], round($m['gasto'], 2), $m['pedidos'] ? round($m['gasto'] / $m['pedidos'], 2) : 0], $data['months']);
        self::fill($sheet, ['Mes', 'Clientes', 'Pedidos', 'Gasto total', 'Ticket medio'], $rows);
        $sheet->getStyle('D2:E' . (count($rows) + 1))->getNumberFormat()->setFormatCode($eur);

        // Hoja 4: Filtros usados
        $sheet = $book->createSheet()->setTitle('Filtros');
        $labels = wc_get_order_statuses();
        self::fill($sheet, ['Filtro', 'Valor'], [
            ['Periodo', self::month_label($f['desde']) . ' – ' . self::month_label($f['hasta'])],
            ['Estados', implode(', ', array_map(fn($s) => $labels[$s] ?? $s, $f['estados']))],
            ['Ciudad', $f['ciudad'] ?: 'Todas'],
            ['Provincia', $f['provincia'] ?: 'Todas'],
            ['Gasto mínimo', $f['minimo'] ? $f['minimo'] . ' €' : '—'],
            ['Generado', wp_date('d/m/Y H:i')],
        ]);

        $book->setActiveSheetIndex(0);
        return $book;
    }

    private static function fill(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $head, array $rows): void {
        $sheet->fromArray($head, null, 'A1');
        if ($rows) $sheet->fromArray($rows, null, 'A2', true);
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($head));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '40361F']],
        ]);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastCol}" . max(2, count($rows) + 1));
        // Ancho según cabecera y primeras filas (autoSize es muy lento con miles de filas).
        $sample = array_slice($rows, 0, 300);
        foreach (array_values($head) as $i => $h) {
            $w = mb_strlen((string) $h);
            foreach ($sample as $row) {
                $v = $row[$i] ?? '';
                $w = max($w, is_float($v) && $v > 40000 && $v < 60000 ? 10 : mb_strlen(is_float($v) ? number_format($v, 2) . ' €' : (string) $v));
            }
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1))->setWidth(min(45, $w + 3));
        }
    }
}

MHBaby_Informe_Clientes::init();
