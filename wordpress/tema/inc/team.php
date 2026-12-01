<?php
/**
 * Il team: un tipo di contenuto «Team» con i suoi campi personalizzati.
 *
 * Ogni persona è una scheda (nome = titolo, ritratto = immagine in evidenza,
 * ordine = «Ordine» nel riquadro Attributi). I campi sono quelli che il sito
 * usava in dati.js: ruolo, reparto, avvicinamento e centro del volto per le
 * mezze figure; in più i due fondatori hanno qualifica, punti e nota.
 *
 * Non c'è un plugin di campi personalizzati sul sito: i campi sono registrati
 * qui (register_post_meta) e si compilano in un riquadro nella scheda.
 */
if (!defined('ABSPATH')) {
    exit;
}

const SPIT_REPARTI = [
    1 => 'Pubblicità',
    2 => 'Marketing',
    3 => 'Reclutamento',
    4 => 'Formazione',
    5 => 'Direzione',
];

/** I campi del riquadro «Dati della persona». */
function spit_team_campi(): array
{
    return [
        'ruolo' => [
            'etichetta' => 'Ruolo',
            'tipo' => 'text',
            'aiuto' => 'Come compare sotto il nome. Esempio: Media buyer.',
        ],
        'reparto' => [
            'etichetta' => 'Reparto',
            'tipo' => 'select',
            'opzioni' => SPIT_REPARTI,
            'aiuto' => 'Decide l\'etichetta sul ritratto e il filtro della pagina Team.',
        ],
        'zoom' => [
            'etichetta' => 'Avvicinamento del ritratto',
            'tipo' => 'number',
            'aiuto' => 'Vuoto = nessun avvicinamento. Per le mezze figure 1,4 – 1,6.',
        ],
        'offset' => [
            'etichetta' => 'Centro del volto',
            'tipo' => 'text',
            'aiuto' => 'Dove sta il volto nel quadrato, per l\'avvicinamento. Esempio: 52% 22%.',
        ],
        'fondatore' => [
            'etichetta' => 'Compare fra i fondatori',
            'tipo' => 'checkbox',
            'aiuto' => 'Spunta per mostrare la persona nella sezione «Due fondatori» della pagina Team.',
        ],
        'qualifica' => [
            'etichetta' => 'Qualifica del fondatore',
            'tipo' => 'text',
            'aiuto' => 'Solo per i fondatori. Esempio: Fondatore, Cofondatore.',
        ],
        'punti' => [
            'etichetta' => 'Punti del fondatore',
            'tipo' => 'textarea',
            'aiuto' => 'Solo per i fondatori: una riga per punto. Sono ammessi i link e il corsivo.',
        ],
        'nota' => [
            'etichetta' => 'Nota del fondatore',
            'tipo' => 'text',
            'aiuto' => 'Solo per i fondatori: la riga in piccolo sotto i punti (facoltativa).',
        ],
    ];
}

/** I tag HTML ammessi nei punti del fondatore. */
function spit_team_html_ammesso(): array
{
    return [
        'a' => ['href' => true, 'target' => true, 'rel' => true, 'class' => true],
        'em' => [],
        'strong' => [],
        'span' => ['class' => true],
    ];
}

add_action('init', function () {
    register_post_type('membro_team', [
        'labels' => [
            'name' => 'Team',
            'singular_name' => 'Persona del team',
            'add_new' => 'Aggiungi persona',
            'add_new_item' => 'Aggiungi una persona',
            'edit_item' => 'Modifica la persona',
            'new_item' => 'Nuova persona',
            'view_item' => 'Vedi la persona',
            'search_items' => 'Cerca nel team',
            'not_found' => 'Nessuna persona trovata',
            'not_found_in_trash' => 'Nessuna persona nel cestino',
            'all_items' => 'Tutto il team',
            'menu_name' => 'Team',
            'featured_image' => 'Ritratto',
            'set_featured_image' => 'Imposta il ritratto',
            'remove_featured_image' => 'Rimuovi il ritratto',
            'use_featured_image' => 'Usa come ritratto',
        ],
        'public' => false,            // niente pagina propria: il team vive nelle pagine Team e Home
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_rest' => true,
        'menu_position' => 21,
        'menu_icon' => 'dashicons-groups',
        'supports' => ['title', 'thumbnail', 'page-attributes'],
        'has_archive' => false,
        'rewrite' => false,
        'exclude_from_search' => true,
    ]);

    foreach (spit_team_campi() as $chiave => $c) {
        register_post_meta('membro_team', 'spit_' . $chiave, [
            'type' => $c['tipo'] === 'number' ? 'number' : ($c['tipo'] === 'checkbox' ? 'boolean' : 'string'),
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => function ($valore) use ($chiave, $c) {
                if ($c['tipo'] === 'checkbox') {
                    return $valore ? '1' : '';
                }
                if ($c['tipo'] === 'number') {
                    $valore = str_replace(',', '.', (string) $valore);
                    return $valore === '' ? '' : (string) (float) $valore;
                }
                if ($c['tipo'] === 'select') {
                    return isset($c['opzioni'][(int) $valore]) ? (string) (int) $valore : '';
                }
                if ($chiave === 'punti') {
                    return wp_kses((string) $valore, spit_team_html_ammesso());
                }
                return sanitize_text_field((string) $valore);
            },
            'auth_callback' => function () {
                return current_user_can('edit_posts');
            },
        ]);
    }
});

/* ── Il riquadro nella scheda ─────────────────────────────────────────── */
add_action('add_meta_boxes', function () {
    add_meta_box('spit_team_dati', 'Dati della persona', function (WP_Post $post) {
        wp_nonce_field('spit_team_salva', 'spit_team_nonce');
        echo '<style>.spit-campi{display:grid;gap:14px}.spit-campi label{font-weight:600;display:block;margin-bottom:4px}.spit-campi input[type=text],.spit-campi input[type=number],.spit-campi select,.spit-campi textarea{width:100%;max-width:560px}.spit-campi .description{margin:4px 0 0}</style>';
        echo '<div class="spit-campi">';
        foreach (spit_team_campi() as $chiave => $c) {
            $nome = 'spit_' . $chiave;
            $valore = get_post_meta($post->ID, $nome, true);
            echo '<div><label for="' . esc_attr($nome) . '">' . esc_html($c['etichetta']) . '</label>';
            switch ($c['tipo']) {
                case 'select':
                    echo '<select id="' . esc_attr($nome) . '" name="' . esc_attr($nome) . '"><option value="">—</option>';
                    foreach ($c['opzioni'] as $v => $et) {
                        echo '<option value="' . (int) $v . '"' . selected((string) $valore, (string) $v, false) . '>' . esc_html($et) . '</option>';
                    }
                    echo '</select>';
                    break;
                case 'checkbox':
                    echo '<input type="checkbox" id="' . esc_attr($nome) . '" name="' . esc_attr($nome) . '" value="1"' . checked((string) $valore, '1', false) . '>';
                    break;
                case 'textarea':
                    echo '<textarea id="' . esc_attr($nome) . '" name="' . esc_attr($nome) . '" rows="6">' . esc_textarea((string) $valore) . '</textarea>';
                    break;
                case 'number':
                    echo '<input type="number" step="0.05" min="1" max="3" id="' . esc_attr($nome) . '" name="' . esc_attr($nome) . '" value="' . esc_attr((string) $valore) . '">';
                    break;
                default:
                    echo '<input type="text" id="' . esc_attr($nome) . '" name="' . esc_attr($nome) . '" value="' . esc_attr((string) $valore) . '">';
            }
            echo '<p class="description">' . esc_html($c['aiuto']) . '</p></div>';
        }
        echo '</div>';
    }, 'membro_team', 'normal', 'high');
});

add_action('save_post_membro_team', function (int $post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!isset($_POST['spit_team_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['spit_team_nonce'])), 'spit_team_salva')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    foreach (spit_team_campi() as $chiave => $c) {
        $nome = 'spit_' . $chiave;
        $grezzo = isset($_POST[$nome]) ? wp_unslash($_POST[$nome]) : '';
        if ($c['tipo'] === 'checkbox') {
            $grezzo = isset($_POST[$nome]) ? '1' : '';
        }
        // il filtro di register_post_meta (sanitize_callback) pulisce il valore
        if ($grezzo === '' || $grezzo === null) {
            delete_post_meta($post_id, $nome);
        } else {
            update_post_meta($post_id, $nome, $grezzo);
        }
    }
});

/* ── L'elenco in amministrazione ──────────────────────────────────────── */
add_filter('manage_membro_team_posts_columns', function (array $col) {
    return [
        'cb' => $col['cb'],
        'spit_foto' => 'Ritratto',
        'title' => 'Nome',
        'spit_ruolo' => 'Ruolo',
        'spit_reparto' => 'Reparto',
        'menu_order' => 'Ordine',
    ];
});
add_action('manage_membro_team_posts_custom_column', function (string $col, int $id) {
    switch ($col) {
        case 'spit_foto':
            echo get_the_post_thumbnail($id, [48, 48]) ?: '—';
            break;
        case 'spit_ruolo':
            echo esc_html((string) get_post_meta($id, 'spit_ruolo', true));
            break;
        case 'spit_reparto':
            $r = (int) get_post_meta($id, 'spit_reparto', true);
            echo esc_html(SPIT_REPARTI[$r] ?? '—');
            break;
        case 'menu_order':
            echo (int) get_post_field('menu_order', $id);
            break;
    }
}, 10, 2);
add_action('pre_get_posts', function (WP_Query $q) {
    if (is_admin() && $q->is_main_query() && $q->get('post_type') === 'membro_team' && !$q->get('orderby')) {
        $q->set('orderby', ['menu_order' => 'ASC', 'date' => 'ASC']);
    }
});

/* ── Dati per il sito ─────────────────────────────────────────────────── */

/** Il team, nella forma che dati.js si aspetta (VOLTI). In cache finché qualcuno non salva. */
function spit_team_dati(): array
{
    $cache = get_transient('spit_team_dati');
    if (is_array($cache)) {
        return $cache;
    }
    $q = new WP_Query([
        'post_type' => 'membro_team',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'],
        'no_found_rows' => true,
    ]);
    $dati = [];
    foreach ($q->posts as $p) {
        $ha_foto = has_post_thumbnail($p);
        $voce = [
            'nome' => get_the_title($p),
            'ruolo' => (string) get_post_meta($p->ID, 'spit_ruolo', true),
            'rep' => max(1, min(5, (int) get_post_meta($p->ID, 'spit_reparto', true) ?: 5)),
            'f' => $ha_foto ? $p->post_name : null,
        ];
        $zoom = get_post_meta($p->ID, 'spit_zoom', true);
        if ($zoom !== '' && (float) $zoom > 1) {
            $voce['z'] = (float) $zoom;
            $voce['o'] = (string) (get_post_meta($p->ID, 'spit_offset', true) ?: '50% 25%');
        }
        if ($ha_foto) {
            $voce['u400'] = (string) get_the_post_thumbnail_url($p, 'spit-team-400');
            $voce['u640'] = (string) get_the_post_thumbnail_url($p, 'spit-team-640');
        }
        $dati[] = $voce;
    }
    set_transient('spit_team_dati', $dati, DAY_IN_SECONDS);
    return $dati;
}

function spit_team_json(): string
{
    return wp_json_encode(spit_team_dati(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
}

// La cache si svuota quando cambia una scheda del team, il suo ritratto o un campo.
add_action('save_post_membro_team', function () {
    delete_transient('spit_team_dati');
}, 20);
add_action('deleted_post', function ($id) {
    if (get_post_type($id) === 'membro_team') {
        delete_transient('spit_team_dati');
    }
});
add_action('trashed_post', function ($id) {
    if (get_post_type($id) === 'membro_team') {
        delete_transient('spit_team_dati');
    }
});
add_action('updated_post_meta', function ($mid, $post_id, $chiave) {
    if ($chiave === '_thumbnail_id' && get_post_type($post_id) === 'membro_team') {
        delete_transient('spit_team_dati');
    }
}, 10, 3);
add_action('added_post_meta', function ($mid, $post_id, $chiave) {
    if ($chiave === '_thumbnail_id' && get_post_type($post_id) === 'membro_team') {
        delete_transient('spit_team_dati');
    }
}, 10, 3);

/** La sezione «Due fondatori» della pagina Team (stesso markup del sito statico). */
function spit_render_fondatori(): void
{
    $q = new WP_Query([
        'post_type' => 'membro_team',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'meta_key' => 'spit_fondatore',
        'meta_value' => '1',
        'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'],
        'no_found_rows' => true,
    ]);
    echo '<div class="fondatori">';
    foreach ($q->posts as $p) {
        $nome = get_the_title($p);
        $qualifica = (string) get_post_meta($p->ID, 'spit_qualifica', true);
        $punti = preg_split('/\R/u', trim((string) get_post_meta($p->ID, 'spit_punti', true)));
        $nota = (string) get_post_meta($p->ID, 'spit_nota', true);
        echo '<article class="fondatore">';
        if (has_post_thumbnail($p)) {
            $u400 = get_the_post_thumbnail_url($p, 'spit-team-400');
            $u640 = get_the_post_thumbnail_url($p, 'spit-team-640');
            echo '<img class="fondatore__foto" src="' . esc_url($u400) . '" srcset="' . esc_url($u400) . ' 400w, ' . esc_url($u640) . ' 640w" sizes="(max-width: 700px) 40vw, 200px" alt="' . esc_attr($nome) . '" width="640" height="640" loading="lazy" decoding="async">';
        }
        echo '<div class="fondatore__txt"><h3 class="fondatore__nome">' . esc_html($nome) . '</h3>';
        if ($qualifica !== '') {
            echo '<p class="fondatore__ruolo">' . esc_html($qualifica) . '</p>';
        }
        echo '<ul class="lista t-piccolo">';
        foreach ($punti as $riga) {
            $riga = trim($riga);
            if ($riga !== '') {
                echo '<li><span>' . wp_kses($riga, spit_team_html_ammesso()) . '</span></li>';
            }
        }
        echo '</ul>';
        if ($nota !== '') {
            echo '<p class="t-piccolo fondatore__nota">' . esc_html($nota) . '</p>';
        }
        echo '</div></article>';
    }
    echo '</div>';
}
