<?php
/**
 * "APARECER EN EL MENÚ" — interruptor en cada categoría de producto.
 *
 * Desactivado, la categoría (y su desplegable, si es de la barra superior)
 * deja de salir en el menú de la web, en ordenador y en móvil, pero sigue
 * existiendo: su página, sus productos y su enlace funcionan igual.
 *
 * No borra nada de Apariencia → Menús: el elemento se queda allí y solo se
 * oculta al pintar el menú (header.php). Al volver a activarlo, reaparece en
 * el mismo sitio y con el mismo nombre.
 *
 * Se guarda en el meta de la categoría "mhbaby_in_menu" = 'no' (desactivada).
 * Sin meta = activada (todas las categorías que ya existían).
 */

defined('ABSPATH') || exit;

/** ¿Sale esta categoría en el menú? */
function mhbaby_cat_in_menu($term): bool {
    $id = $term instanceof WP_Term ? $term->term_id : (int) $term;
    return $id <= 0 || get_term_meta($id, 'mhbaby_in_menu', true) !== 'no';
}

/** El interruptor (mismo HTML en "Añadir" y "Editar"). */
function mhbaby_cat_menu_switch(bool $on): void {
    ?>
    <input type="hidden" name="mhbaby_in_menu_field" value="1">
    <label class="mhbaby-switch">
        <input type="checkbox" name="mhbaby_in_menu" value="yes" <?php checked($on); ?>
               onchange="this.closest('.mhbaby-switch').querySelector('.mhbaby-switch__state').textContent = this.checked ? 'Activado' : 'Desactivado';">
        <span class="mhbaby-switch__track" aria-hidden="true"><span class="mhbaby-switch__knob"></span></span>
        <span class="mhbaby-switch__state"><?= $on ? 'Activado' : 'Desactivado'; ?></span>
    </label>
    <?php
}

add_action('product_cat_add_form_fields', function (): void {
    ?>
    <div class="form-field">
        <label>Aparecer en el menú</label>
        <?php mhbaby_cat_menu_switch(true); ?>
        <p>Desactívalo para que la categoría no salga en el menú de la web. La categoría sigue existiendo y su página funciona igual.</p>
    </div>
    <?php
}, 5);

add_action('product_cat_edit_form_fields', function (WP_Term $term): void {
    ?>
    <tr class="form-field">
        <th scope="row">Aparecer en el menú</th>
        <td>
            <?php mhbaby_cat_menu_switch(mhbaby_cat_in_menu($term)); ?>
            <p class="description">
                Desactívalo para que la categoría no salga en el menú de la web (ni en ordenador ni en móvil).
                <?php if ($term->parent === 0): ?>Al ser una categoría principal, también se oculta su desplegable.<?php endif; ?>
                La categoría sigue existiendo: su página, sus productos y sus enlaces funcionan igual. Al volver a activarlo, reaparece en el mismo sitio del menú.
            </p>
        </td>
    </tr>
    <?php
}, 5);

// Solo se guarda si el formulario traía el interruptor (la "Edición rápida"
// del listado no lo trae y no debe cambiarlo).
$mhbaby_save_in_menu = function (int $term_id): void {
    if (empty($_POST['mhbaby_in_menu_field'])) return;
    if (isset($_POST['mhbaby_in_menu'])) delete_term_meta($term_id, 'mhbaby_in_menu');
    else update_term_meta($term_id, 'mhbaby_in_menu', 'no');
};
add_action('created_product_cat', $mhbaby_save_in_menu);
add_action('edited_product_cat', $mhbaby_save_in_menu);

// Columna "Menú" en el listado de categorías.
add_filter('manage_edit-product_cat_columns', function (array $cols): array {
    $out = [];
    foreach ($cols as $k => $v) {
        $out[$k] = $v;
        if ($k === 'name') $out['mhbaby_menu'] = 'Menú';
    }
    return $out;
});
add_filter('manage_product_cat_custom_column', function ($content, string $column, int $term_id) {
    if ($column !== 'mhbaby_menu') return $content;
    return mhbaby_cat_in_menu($term_id)
        ? '<span class="mhbaby-menu-flag is-on">Sí</span>'
        : '<span class="mhbaby-menu-flag is-off">Oculta</span>';
}, 10, 3);

add_action('admin_head-edit-tags.php', 'mhbaby_cat_menu_admin_css');
add_action('admin_head-term.php', 'mhbaby_cat_menu_admin_css');
function mhbaby_cat_menu_admin_css(): void {
    if (($_GET['taxonomy'] ?? '') !== 'product_cat') return;
    ?>
    <style>
        .mhbaby-switch { display:inline-flex; align-items:center; gap:10px; cursor:pointer; user-select:none; }
        .mhbaby-switch input { position:absolute; opacity:0; width:1px; height:1px; }
        .mhbaby-switch__track { position:relative; width:40px; height:22px; border-radius:11px; background:#c3c4c7; transition:background .15s; flex-shrink:0; }
        .mhbaby-switch__knob { position:absolute; top:3px; left:3px; width:16px; height:16px; border-radius:50%; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,.25); transition:transform .15s; }
        .mhbaby-switch input:checked + .mhbaby-switch__track { background:#2271b1; }
        .mhbaby-switch input:checked + .mhbaby-switch__track .mhbaby-switch__knob { transform:translateX(18px); }
        .mhbaby-switch input:focus-visible + .mhbaby-switch__track { box-shadow:0 0 0 2px #fff, 0 0 0 4px #2271b1; }
        .mhbaby-switch__state { font-weight:600; min-width:90px; }
        .column-mhbaby_menu { width:70px; }
        .mhbaby-menu-flag { display:inline-block; font-size:12px; padding:1px 8px; border-radius:9px; }
        .mhbaby-menu-flag.is-on { background:#edfaef; color:#1d7a3a; }
        .mhbaby-menu-flag.is-off { background:#f0f0f1; color:#787c82; }
    </style>
    <?php
}
