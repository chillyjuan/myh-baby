<?php
/**
 * Categorías de producto ↔ menú principal, automáticamente.
 *
 * - Al CREAR una subcategoría cuyo padre está en la barra superior del
 *   "Menú principal" (Bebé, Niña…), se añade al final de ese desplegable.
 * - Al CAMBIAR DE PADRE una categoría, su elemento se mueve del desplegable del
 *   padre anterior al del nuevo (al final, conservando el nombre que tuviera en
 *   el menú). Si el nuevo padre no está en la barra superior, o la categoría
 *   pasa a ser principal, se quita del desplegable antiguo. Si no estaba en el
 *   menú, se añade en el nuevo sitio como si se acabara de crear.
 *
 * Después todo se puede mover, renombrar o quitar con normalidad en
 * Apariencia → Menús: solo se actúa al crear la categoría o al cambiarla de
 * padre; editar su nombre, descripción, etc. no toca el menú.
 *
 * Las categorías principales (sin padre) NO se añaden solas: la barra superior
 * tiene el ancho justo y un elemento más la descuadra en ordenador. Esas se
 * añaden a mano si se quieren arriba.
 */

defined('ABSPATH') || exit;

final class MHBaby_Menu_Categorias {

    /** Padre de cada categoría antes de editarla (term_id => parent). */
    private static array $old_parent = [];

    public static function init(): void {
        add_action('created_product_cat', [__CLASS__, 'on_created'], 20, 1);
        add_action('edit_terms', [__CLASS__, 'remember_parent'], 10, 2);
        add_action('edited_product_cat', [__CLASS__, 'on_edited'], 20, 1);
    }

    public static function on_created($term_id): void {
        $term = get_term((int) $term_id, 'product_cat');
        if ($term instanceof \WP_Term && (int) $term->parent !== 0) {
            self::add_to_menu($term);
        }
    }

    /** Se ejecuta justo antes de guardar la categoría: apunta su padre actual. */
    public static function remember_parent($term_id, $taxonomy = ''): void {
        if ($taxonomy !== 'product_cat') return;
        $term = get_term((int) $term_id, 'product_cat');
        if ($term instanceof \WP_Term) self::$old_parent[(int) $term_id] = (int) $term->parent;
    }

    public static function on_edited($term_id): void {
        $term_id = (int) $term_id;
        if (!array_key_exists($term_id, self::$old_parent)) return;
        $old = self::$old_parent[$term_id];
        unset(self::$old_parent[$term_id]);

        clean_term_cache($term_id, 'product_cat');
        $term = get_term($term_id, 'product_cat');
        if (!$term instanceof \WP_Term || (int) $term->parent === $old) return;
        self::move($term, $old);
    }

    /** ID del menú asignado a la ubicación "primary" (0 si no hay). */
    public static function menu_id(): int {
        $locations = get_nav_menu_locations();
        return (int) ($locations['primary'] ?? 0);
    }

    private static function items(int $menu_id): array {
        return wp_get_nav_menu_items($menu_id, ['post_status' => 'publish']) ?: [];
    }

    /** Elemento de la barra superior que corresponde a una categoría. */
    private static function top_item(array $items, int $cat_id): ?\WP_Post {
        if ($cat_id <= 0) return null;
        foreach ($items as $it) {
            if ((int) $it->menu_item_parent === 0 && $it->object === 'product_cat' && (int) $it->object_id === $cat_id) return $it;
        }
        return null;
    }

    /** Elemento de una categoría dentro del desplegable de $top. */
    private static function child_item(array $items, \WP_Post $top, int $cat_id): ?\WP_Post {
        foreach ($items as $it) {
            if ((int) $it->menu_item_parent === (int) $top->ID && $it->object === 'product_cat' && (int) $it->object_id === $cat_id) return $it;
        }
        return null;
    }

    /**
     * Deja un hueco en el orden justo detrás del último elemento del
     * desplegable de $top (para que en Apariencia → Menús salga dentro de su
     * desplegable y no al final del todo). Devuelve la posición libre.
     */
    private static function make_room(array $items, \WP_Post $top, int $skip_id = 0): int {
        $last = (int) $top->menu_order;
        foreach ($items as $it) {
            if ((int) $it->menu_item_parent === (int) $top->ID && (int) $it->ID !== $skip_id) $last = max($last, (int) $it->menu_order);
        }
        $position = $last + 1;

        global $wpdb;
        foreach ($items as $it) {
            if ((int) $it->ID !== $skip_id && (int) $it->menu_order >= $position) {
                $wpdb->query($wpdb->prepare("UPDATE {$wpdb->posts} SET menu_order = menu_order + 1 WHERE ID = %d", $it->ID));
                clean_post_cache((int) $it->ID);
            }
        }
        return $position;
    }

    /**
     * Añade la subcategoría bajo el elemento de su categoría padre.
     * Devuelve el ID del elemento creado, o un texto con el motivo si no se añade.
     *
     * @return int|string
     */
    public static function add_to_menu(\WP_Term $term) {
        $menu_id = self::menu_id();
        if (!$menu_id) return 'no hay menú principal asignado';

        $items = self::items($menu_id);
        $top   = self::top_item($items, (int) $term->parent);
        if (!$top) return 'su categoría padre no está en la barra superior del menú';
        if (self::child_item($items, $top, (int) $term->term_id)) return 'ya estaba en el menú';

        $item_id = wp_update_nav_menu_item($menu_id, 0, [
            'menu-item-object-id' => (int) $term->term_id,
            'menu-item-object'    => 'product_cat',
            'menu-item-type'      => 'taxonomy',
            'menu-item-parent-id' => (int) $top->ID,
            'menu-item-position'  => self::make_room($items, $top),
            'menu-item-status'    => 'publish',
        ]);
        return is_wp_error($item_id) ? $item_id->get_error_message() : (int) $item_id;
    }

    /**
     * La categoría ha cambiado de padre: mueve (o quita/añade) su elemento.
     *
     * @return int|string
     */
    public static function move(\WP_Term $term, int $old_parent) {
        $menu_id = self::menu_id();
        if (!$menu_id) return 'no hay menú principal asignado';

        $items   = self::items($menu_id);
        $old_top = self::top_item($items, $old_parent);
        $new_top = self::top_item($items, (int) $term->parent);
        $item    = $old_top ? self::child_item($items, $old_top, (int) $term->term_id) : null;

        // Nuevo padre fuera de la barra superior (o ahora es principal): fuera del desplegable antiguo.
        if (!$new_top) {
            if ($item) wp_delete_post($item->ID, true);
            return $item ? 'quitada del desplegable antiguo' : 'nada que hacer';
        }

        // Ya estaba en el desplegable nuevo: se quita el duplicado del antiguo.
        if (self::child_item($items, $new_top, (int) $term->term_id)) {
            if ($item) wp_delete_post($item->ID, true);
            return 'ya estaba en el desplegable nuevo';
        }

        if (!$item) return self::add_to_menu($term);

        // Mover el mismo elemento (conserva su título y clases personalizados).
        $position = self::make_room($items, $new_top, (int) $item->ID);
        update_post_meta($item->ID, '_menu_item_menu_item_parent', (string) $new_top->ID);
        global $wpdb;
        $wpdb->update($wpdb->posts, ['menu_order' => $position], ['ID' => $item->ID]);
        clean_post_cache((int) $item->ID);
        return (int) $item->ID;
    }
}

MHBaby_Menu_Categorias::init();
