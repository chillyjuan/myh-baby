/**
 * M&H Baby – Gutenberg sidebar panel for homepage text fields.
 * Appears only when the page uses the "Inicio — M&H Baby" template.
 * Reads/writes post meta via the REST API using wp.coreData.useEntityProp.
 */
(function (wp) {
    'use strict';

    if (!wp || !wp.plugins || !wp.editPost || !wp.components || !wp.element || !wp.coreData || !wp.data) {
        return;
    }

    var el              = wp.element.createElement;
    var registerPlugin  = wp.plugins.registerPlugin;
    var Panel           = wp.editPost.PluginDocumentSettingPanel;
    var TextControl     = wp.components.TextControl;
    var TextareaControl = wp.components.TextareaControl;
    var useEntityProp   = wp.coreData.useEntityProp;
    var useSelect       = wp.data.useSelect;

    var HOME_TEMPLATE = 'page-templates/template-home.php';

    var DEFAULTS = {
        mhbaby_hero_label:        'Nueva colección · Verano 2025',
        mhbaby_hero_title:        "Prendas hechas\ncon mimo y algodón",
        mhbaby_hero_btn:          'Ver colección',
        mhbaby_feat_1:            'Envío gratis +50€',
        mhbaby_feat_2:            'Cambios y devoluciones fáciles',
        mhbaby_feat_3:            'Producción nacional',
        mhbaby_feat_4:            'Envíos internacionales',
        mhbaby_home_cats_title:   'Categorías principales',
        mhbaby_home_tab_featured: 'Productos destacados',
        mhbaby_home_tab_looks:    'Looks destacados',
        mhbaby_home_tab_all:      'Ver todos',
        mhbaby_home_nina_title:   'Niñas',
        mhbaby_home_nina_sub:     '12m - 5 años',
        mhbaby_home_nino_title:   'Niños',
        mhbaby_home_nino_sub:     '12m - 5 años',
        mhbaby_home_col_label:    'Colecciones',
        mhbaby_home_col_title:    "Estampados únicos,\ndiseño español",
        mhbaby_home_col_desc:     'Diseñamos y fabricamos en España. Materiales naturales, acabados cuidados y tallas desde recién nacido hasta 5 años.',
        mhbaby_home_col_btn:      'Explorar colecciones',
    };

    function MHBabyHomePlugin() {
        var template = useSelect(function (s) {
            return s('core/editor').getEditedPostAttribute('template');
        });

        if (template !== HOME_TEMPLATE) {
            return null;
        }

        var ref     = useEntityProp('postType', 'page', 'meta');
        var meta    = ref[0] || {};
        var setMeta = ref[1];

        function v(k) {
            var stored = meta[k];
            return (stored !== undefined && stored !== null && stored !== '') ? stored : (DEFAULTS[k] || '');
        }

        function s(k) {
            return function (val) {
                var patch = {};
                patch[k] = val;
                setMeta(patch);
            };
        }

        return [
            el(Panel, { key: 'mhb-hero', name: 'mhbaby-hero', title: 'Hero' },
                el(TextControl,     { label: 'Etiqueta superior',             value: v('mhbaby_hero_label'),        onChange: s('mhbaby_hero_label') }),
                el(TextareaControl, { label: 'Título (Enter = salto de línea)', value: v('mhbaby_hero_title'),        onChange: s('mhbaby_hero_title'),        rows: 2 }),
                el(TextControl,     { label: 'Texto del botón',               value: v('mhbaby_hero_btn'),          onChange: s('mhbaby_hero_btn') })
            ),
            el(Panel, { key: 'mhb-feat', name: 'mhbaby-features', title: 'Barra de características' },
                el(TextControl, { label: 'Característica 1', value: v('mhbaby_feat_1'), onChange: s('mhbaby_feat_1') }),
                el(TextControl, { label: 'Característica 2', value: v('mhbaby_feat_2'), onChange: s('mhbaby_feat_2') }),
                el(TextControl, { label: 'Característica 3', value: v('mhbaby_feat_3'), onChange: s('mhbaby_feat_3') }),
                el(TextControl, { label: 'Característica 4', value: v('mhbaby_feat_4'), onChange: s('mhbaby_feat_4') })
            ),
            el(Panel, { key: 'mhb-cats', name: 'mhbaby-cats', title: 'Categorías y Productos' },
                el(TextControl, { label: 'Título "Categorías"',  value: v('mhbaby_home_cats_title'),   onChange: s('mhbaby_home_cats_title') }),
                el(TextControl, { label: 'Tab 1',                value: v('mhbaby_home_tab_featured'), onChange: s('mhbaby_home_tab_featured') }),
                el(TextControl, { label: 'Tab 2',                value: v('mhbaby_home_tab_looks'),    onChange: s('mhbaby_home_tab_looks') }),
                el(TextControl, { label: 'Enlace "Ver todos"',   value: v('mhbaby_home_tab_all'),      onChange: s('mhbaby_home_tab_all') })
            ),
            el(Panel, { key: 'mhb-banners', name: 'mhbaby-banners', title: 'Banners Niña / Niño' },
                el(TextControl, { label: 'Niñas – Título',    value: v('mhbaby_home_nina_title'), onChange: s('mhbaby_home_nina_title') }),
                el(TextControl, { label: 'Niñas – Subtítulo', value: v('mhbaby_home_nina_sub'),   onChange: s('mhbaby_home_nina_sub') }),
                el(TextControl, { label: 'Niños – Título',    value: v('mhbaby_home_nino_title'), onChange: s('mhbaby_home_nino_title') }),
                el(TextControl, { label: 'Niños – Subtítulo', value: v('mhbaby_home_nino_sub'),   onChange: s('mhbaby_home_nino_sub') })
            ),
            el(Panel, { key: 'mhb-col', name: 'mhbaby-colecciones', title: 'Sección Colecciones' },
                el(TextControl,     { label: 'Etiqueta',                        value: v('mhbaby_home_col_label'), onChange: s('mhbaby_home_col_label') }),
                el(TextareaControl, { label: 'Título (Enter = salto de línea)', value: v('mhbaby_home_col_title'), onChange: s('mhbaby_home_col_title'), rows: 2 }),
                el(TextareaControl, { label: 'Descripción',                     value: v('mhbaby_home_col_desc'),  onChange: s('mhbaby_home_col_desc'),  rows: 3 }),
                el(TextControl,     { label: 'Texto del botón',                 value: v('mhbaby_home_col_btn'),   onChange: s('mhbaby_home_col_btn') })
            ),
        ];
    }

    registerPlugin('mhbaby-homepage', { render: MHBabyHomePlugin, icon: 'edit' });

}(window.wp));
