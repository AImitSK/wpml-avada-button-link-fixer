<?php
/**
 * Plugin Name:       WPML Avada Button Link Fixer
 * Plugin URI:        https://github.com/AImitSK/wpml-avada-button-link-fixer
 * Description:       Automatically fixes Avada Fusion Builder button links in WPML-translated pages – resolves correct translated URLs including translated slugs.
 * Version:           2.0.0
 * Author:            SK Online Marketing
 * Author URI:        https://www.sk-online-marketing.de
 * Text Domain:       wpml-button-link-fixer
 * Requires at least: 5.0
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) exit;

define('WBLF_VERSION', '2.0.0');

// Dependency check: warn if WPML is not active
add_action('admin_init', function () {
    if (!defined('ICL_SITEPRESS_VERSION')) {
        add_action('admin_notices', function () {
            echo '<div class="notice notice-error"><p><strong>WPML Avada Button Link Fixer:</strong> WPML is required but not active.</p></div>';
        });
    }
});

/**
 * Get available WPML languages (excluding default language).
 */
function wblf_get_available_languages(string $default_lang): array {
    $wpml_languages = apply_filters('wpml_active_languages', null, ['skip_missing' => 0]);
    if (!is_array($wpml_languages)) {
        return [];
    }
    $languages = [];
    foreach ($wpml_languages as $code => $info) {
        if ($code === $default_lang) continue;
        $languages[$code] = [
            'name'     => $info['translated_name'] ?? $info['native_name'] ?? strtoupper($code),
            'flag_url' => $info['country_flag_url'] ?? '',
        ];
    }
    return $languages;
}

/**
 * Get all WPML language codes as regex alternation pattern.
 */
function wblf_get_lang_alternation(): string {
    $wpml_languages = apply_filters('wpml_active_languages', null, ['skip_missing' => 0]);
    if (!is_array($wpml_languages)) {
        return 'de|en';
    }
    return implode('|', array_map('preg_quote', array_keys($wpml_languages)));
}

add_action('admin_menu', function () {
    add_management_page(
        'WPML Button Link Fixer',
        'Button Link Fixer',
        'manage_options',
        'wpml-button-link-fixer',
        'wblf_render_admin_page'
    );
});

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'tools_page_wpml-button-link-fixer') return;
    wp_enqueue_style('wblf-admin', plugin_dir_url(__FILE__) . 'assets/css/admin.css', [], WBLF_VERSION);
});

function wblf_render_admin_page() {
    if (!current_user_can('manage_options')) wp_die('Kein Zugriff.');

    $base_url     = rtrim(home_url(), '/');
    $wpml_default = apply_filters('wpml_default_language', 'de');

    $available_languages = wblf_get_available_languages($wpml_default);

    if (empty($available_languages)) {
        echo '<div class="wrap wblf-wrap"><div class="wblf-header"><div style="font-size:2.2em;line-height:1;">🔧</div><div><h1>WPML Button Link Fixer</h1></div></div>';
        echo '<div class="wblf-card"><div class="wblf-notice-warn"><strong>WPML ist nicht aktiv oder es sind keine zusätzlichen Sprachen konfiguriert.</strong><br>Dieses Plugin benötigt WPML mit mindestens einer sekundären Sprache.</div></div></div>';
        return;
    }

    $mode    = '';
    $results = null;

    if (isset($_POST['wblf_action']) && check_admin_referer('wblf_run_action')) {
        $mode           = sanitize_text_field($_POST['wblf_action']);
        $selected_langs = isset($_POST['wblf_languages']) ? (array)$_POST['wblf_languages'] : [];
        $selected_langs = array_intersect(array_keys($available_languages), $selected_langs);
        if (!empty($selected_langs)) {
            $results = wblf_run($mode === 'live', $selected_langs, $wpml_default, $base_url);
        }
    }
    ?>
    <div class="wrap wblf-wrap">

        <div class="wblf-header">
            <div style="font-size:2.2em;line-height:1;">🔧</div>
            <div>
                <h1>WPML Button Link Fixer <span class="wblf-version">v2.0</span></h1>
                <p>Ersetzt Button-Links in Avada-Übersetzungsseiten durch die korrekten WPML-übersetzten Ziel-URLs – inkl. übersetzter Slugs.</p>
            </div>
        </div>

        <?php if (empty($results)): ?>

        <div class="wblf-card">
            <h2>ℹ️ Wie funktioniert v2.0?</h2>
            <div class="wblf-notice-info">
                <strong>Das Plugin löst jetzt das echte Problem:</strong><br><br>
                Wenn ein Button auf <code>/service/online-preisanfragen/anfrage-spannwellen/</code> zeigt,
                sucht das Plugin in der WPML-Datenbank nach der <strong>übersetzten Version dieser Seite</strong>
                und trägt deren korrekte URL ein – z.B. <code>/en/service/online-price-inquiries/</code>.<br><br>
                Einfaches Prefix-Setzen (<code>/en/service/online-preisanfragen/</code>) würde <strong>nicht funktionieren</strong>,
                weil die Slugs ebenfalls übersetzt sind.
            </div>
        </div>

        <div class="wblf-card">
            <h2>⚙️ Konfiguration</h2>
            <p><strong>WordPress-URL:</strong> <code><?= esc_html($base_url) ?></code></p>
            <p><strong>Standard-Sprache (wird nicht angefasst):</strong> <code><?= esc_html(strtoupper($wpml_default)) ?></code></p>
        </div>

        <form method="post" id="wblf-form">
            <?php wp_nonce_field('wblf_run_action'); ?>

            <div class="wblf-card">
                <h2>🌍 Sprachen</h2>
                <div class="wblf-lang-grid">
                    <?php foreach ($available_languages as $code => $lang): ?>
                    <div class="wblf-lang-item">
                        <input type="checkbox" name="wblf_languages[]" value="<?= esc_attr($code) ?>"
                               id="lang_<?= $code ?>" checked>
                        <label for="lang_<?= $code ?>">
                            <?php if (!empty($lang['flag_url'])): ?>
                                <img src="<?= esc_url($lang['flag_url']) ?>" alt="" style="width:18px;height:12px;vertical-align:middle;">
                            <?php endif; ?>
                            <?= esc_html($lang['name']) ?>
                        </label>
                        <span class="wblf-lang-code"><?= esc_html($code) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="wblf-card">
                <h2>🚀 Ausführen</h2>
                <div class="wblf-notice-dry" style="margin-bottom:16px;">
                    <strong>Empfehlung:</strong> Zuerst <em>Dry-Run</em> – Vorschau prüfen – dann <em>Live ausführen</em>.
                </div>
                <div class="wblf-actions">
                    <button type="submit" name="wblf_action" value="dry" class="wblf-btn wblf-btn-dry">🔍 Dry-Run (Vorschau)</button>
                    <button type="button" class="wblf-btn wblf-btn-live"
                            onclick="document.getElementById('wblf-confirm-overlay').classList.add('active')">
                        ⚡ Live ausführen
                    </button>
                </div>
            </div>
        </form>

        <div id="wblf-confirm-overlay">
            <div id="wblf-confirm-box">
                <h3>⚠️ Datenbank wird geändert!</h3>
                <p>Bitte vorher ein <strong>Datenbank-Backup</strong> erstellen (UpdraftPlus).</p>
                <p>Sicher fortfahren?</p>
                <div class="actions">
                    <button onclick="document.getElementById('wblf-confirm-overlay').classList.remove('active')"
                            class="button button-secondary">Abbrechen</button>
                    <button onclick="submitLive()" class="wblf-btn wblf-btn-live">Ja, jetzt ausführen</button>
                </div>
            </div>
        </div>
        <script>
        function submitLive() {
            var i = document.createElement('input');
            i.type='hidden'; i.name='wblf_action'; i.value='live';
            document.getElementById('wblf-form').appendChild(i);
            document.getElementById('wblf-form').submit();
        }
        </script>

        <?php else: ?>

        <?php $is_live = ($mode === 'live'); ?>

        <div class="wblf-card">
            <h2><?= $is_live ? '✅ Live-Durchlauf abgeschlossen' : '🔍 Dry-Run Vorschau' ?></h2>
            <?php if (!$is_live): ?>
            <div class="wblf-notice-dry" style="margin-bottom:16px;">
                <strong>Dry-Run – nichts wurde gespeichert.</strong> Prüfe die Vorschau und führe dann Live aus.
            </div>
            <?php else: ?>
            <div class="wblf-notice-live" style="margin-bottom:16px;">
                <strong>Fertig! Links wurden in der Datenbank aktualisiert.</strong>
            </div>
            <?php endif; ?>

            <div class="wblf-stats">
                <div class="wblf-stat"><div class="num"><?= $results['stats']['pages_checked'] ?></div><div class="lbl">Seiten geprüft</div></div>
                <div class="wblf-stat"><div class="num green"><?= $results['stats']['pages_changed'] ?></div><div class="lbl">Seiten <?= $is_live ? 'geändert' : 'würden geändert' ?></div></div>
                <div class="wblf-stat"><div class="num"><?= $results['stats']['links_replaced'] ?></div><div class="lbl">Links <?= $is_live ? 'ersetzt' : 'würden ersetzt' ?></div></div>
                <div class="wblf-stat"><div class="num orange"><?= $results['stats']['links_not_found'] ?></div><div class="lbl">Keine Übersetzung gefunden</div></div>
                <div class="wblf-stat"><div class="num gray"><?= $results['stats']['pages_skipped'] ?></div><div class="lbl">Übersprungen</div></div>
            </div>

            <?php if ($results['stats']['links_not_found'] > 0): ?>
            <div class="wblf-notice-warn">
                <strong>⚠️ <?= $results['stats']['links_not_found'] ?> Links konnten nicht aufgelöst werden</strong> –
                weil die Ziel-Seite in dieser Sprache noch nicht übersetzt wurde oder der Link auf eine externe URL zeigt.
                Diese werden in der Detailansicht mit 🟡 markiert.
            </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($results['details'])): ?>
        <div class="wblf-card">
            <h2>📋 Details</h2>
            <?php foreach ($results['details'] as $lang_code => $pages): ?>
            <div>
                <h3>
                    <?php if (!empty($available_languages[$lang_code]['flag_url'])): ?>
                        <img src="<?= esc_url($available_languages[$lang_code]['flag_url']) ?>" alt="" style="width:18px;height:12px;vertical-align:middle;">
                    <?php endif; ?>
                    <?= esc_html($available_languages[$lang_code]['name'] ?? strtoupper($lang_code)) ?> (<?= esc_html($lang_code) ?>)
                </h3>
                <?php foreach ($pages as $page): ?>
                <div class="wblf-page <?= $page['changed'] ? 'changed' : ($page['has_unresolved'] ? 'notfound' : 'skipped') ?>">
                    <div class="wblf-page-title">
                        <?= $page['changed'] ? '✅' : ($page['has_unresolved'] ? '🟡' : '⏭') ?>
                        <?= esc_html($page['title']) ?>
                        <small style="color:#646970;">(ID: <?= $page['id'] ?>)</small>
                    </div>
                    <?php foreach ($page['changes'] as $c): ?>
                        <?php if ($c['type'] === 'replaced'): ?>
                        <div class="wblf-link-change">
                            <div class="wblf-link-old">ALT: <?= esc_html($c['old']) ?></div>
                            <div class="wblf-link-new">NEU: <?= esc_html($c['new']) ?></div>
                        </div>
                        <?php elseif ($c['type'] === 'not_found'): ?>
                        <div class="wblf-link-change">
                            <div class="wblf-link-notfound">🟡 Keine Übersetzung: <?= esc_html($c['old']) ?></div>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if ($is_live && $page['changed']): ?>
                        <div class="<?= $page['saved'] ? 'wblf-saved' : 'wblf-error' ?>">
                            <?= $page['saved'] ? '💾 Gespeichert' : '❌ Fehler beim Speichern' ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($is_live): ?>
        <div class="wblf-card">
            <h2>🎯 Nächste Schritte</h2>
            <ol>
                <li><strong>Cache leeren:</strong> WP Rocket → Cache leeren</li>
                <li><strong>Seiten testen:</strong> Buttons in allen Sprachen im Frontend klicken</li>
                <li><strong>Nicht aufgelöste Links</strong> (🟡) manuell in den Übersetzungsseiten nachtragen</li>
            </ol>
        </div>
        <?php else: ?>
        <div class="wblf-card">
            <div class="wblf-actions">
                <a href="<?= esc_url(admin_url('tools.php?page=wpml-button-link-fixer')) ?>" class="wblf-btn wblf-btn-dry">← Zurück</a>
            </div>
        </div>
        <?php endif; ?>

        <?php endif; ?>
    </div>
    <?php
}

// ============================================================
// KERN-LOGIK v2.0 – nutzt WPML für korrekte Ziel-URLs
// ============================================================

function wblf_run(bool $live, array $languages, string $default_lang, string $base_url): array {
    global $wpdb;

    $stats = [
        'pages_checked'  => 0,
        'pages_changed'  => 0,
        'links_replaced' => 0,
        'links_not_found'=> 0,
        'pages_skipped'  => 0,
    ];
    $details = [];

    // URL-Übersetzungs-Cache (vermeidet wiederholte DB-Abfragen)
    $url_cache = [];

    // Dynamische Sprach-Alternation für Regex
    $lang_alternation = wblf_get_lang_alternation();

    foreach ($languages as $lang_code) {

        // Alle veröffentlichten übersetzten Seiten dieser Sprache laden
        $pages = $wpdb->get_results($wpdb->prepare(
            "SELECT p.ID, p.post_title, p.post_content
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->prefix}icl_translations t
                 ON t.element_id = p.ID
                 AND t.element_type = 'post_page'
             WHERE t.language_code = %s
               AND t.source_language_code IS NOT NULL
               AND p.post_status = 'publish'
             ORDER BY p.post_title ASC",
            $lang_code
        ));

        $details[$lang_code] = [];

        foreach ((array)$pages as $page) {
            $stats['pages_checked']++;

            $original       = $page->post_content;
            $updated        = $original;
            $changes        = [];
            $has_unresolved = false;

            // Alle link="..." Werte aus Fusion-Builder-Shortcodes extrahieren
            $base_escaped = preg_quote($base_url, '/');
            preg_match_all(
                '/link="(' . $base_escaped . '\/[^"]+|\/[^"#][^"]*)"/',
                $original,
                $matches,
                PREG_SET_ORDER
            );

            foreach ($matches as $match) {
                $original_link = $match[1];

                // Bereits mit Sprach-Prefix? Überspringen.
                if (preg_match('#^(' . $base_escaped . ')?\/' . preg_quote($lang_code, '/') . '\/#', $original_link)) {
                    continue;
                }

                // Schon in einem anderen Sprachpfad? Überspringen (z.B. /de/).
                if (preg_match('#^(' . $base_escaped . ')?\/('. $lang_alternation .')\/#', $original_link)) {
                    continue;
                }

                // Cache-Schlüssel
                $cache_key = $lang_code . '::' . $original_link;

                if (!array_key_exists($cache_key, $url_cache)) {
                    $url_cache[$cache_key] = wblf_resolve_translated_url($original_link, $lang_code, $base_url);
                }

                $translated_url = $url_cache[$cache_key];

                if ($translated_url && $translated_url !== $original_link) {
                    // Link im Content ersetzen
                    $updated = str_replace(
                        'link="' . $original_link . '"',
                        'link="' . $translated_url . '"',
                        $updated
                    );
                    $changes[] = ['type' => 'replaced', 'old' => $original_link, 'new' => $translated_url];
                } else {
                    // Keine Übersetzung gefunden
                    $changes[] = ['type' => 'not_found', 'old' => $original_link];
                    $has_unresolved = true;
                    $stats['links_not_found']++;
                }
            }

            // Duplikate in changes entfernen
            $unique_changes = [];
            $seen = [];
            foreach ($changes as $c) {
                $key = $c['type'] . $c['old'];
                if (!isset($seen[$key])) {
                    $unique_changes[] = $c;
                    $seen[$key] = true;
                }
            }
            $changes = $unique_changes;

            $replaced_count = count(array_filter($changes, fn($c) => $c['type'] === 'replaced'));
            $has_changes    = $updated !== $original && $replaced_count > 0;

            $page_entry = [
                'id'             => $page->ID,
                'title'          => $page->post_title,
                'changed'        => $has_changes,
                'has_unresolved' => $has_unresolved,
                'changes'        => $changes,
                'saved'          => false,
            ];

            if ($has_changes) {
                $stats['pages_changed']++;
                $stats['links_replaced'] += $replaced_count;

                if ($live) {
                    $result = $wpdb->update(
                        $wpdb->posts,
                        ['post_content' => $updated],
                        ['ID' => $page->ID],
                        ['%s'],
                        ['%d']
                    );
                    $page_entry['saved'] = ($result !== false);
                    clean_post_cache($page->ID);
                }
            } else {
                $stats['pages_skipped']++;
            }

            // Nur Seiten mit Änderungen oder ungelösten Links anzeigen
            if ($has_changes || $has_unresolved) {
                $details[$lang_code][] = $page_entry;
            }
        }
    }

    return ['stats' => $stats, 'details' => $details];
}

/**
 * Löst eine URL in ihre übersetzte Version auf.
 * Nutzt WPML's icl_translations-Tabelle.
 */
function wblf_resolve_translated_url(string $url, string $lang_code, string $base_url): ?string {
    global $wpdb;

    // Absolute → relative URL
    $relative = $url;
    if (strpos($url, $base_url) === 0) {
        $relative = substr($url, strlen($base_url));
    }
    $relative = '/' . trim($relative, '/') . '/';
    $relative = preg_replace('#/+#', '/', $relative);

    // Post-ID anhand des Pfades finden
    // Wir suchen in wp_posts nach einer Seite mit passendem post_name (Slug)

    // Versuch 1: Über get_page_by_path (WordPress-Funktion)
    $page = get_page_by_path(trim($relative, '/'), OBJECT, ['page', 'post']);

    if (!$page) {
        // Versuch 2: Letzen Slug aus dem Pfad extrahieren
        $parts = array_filter(explode('/', $relative));
        $last_slug = end($parts);
        if ($last_slug) {
            $page = get_page_by_path($last_slug, OBJECT, ['page', 'post']);
        }
    }

    if (!$page) return null;

    // WPML: Übersetzte Post-ID finden
    $translated_id = apply_filters('wpml_object_id', $page->ID, $page->post_type, false, $lang_code);

    if (!$translated_id || $translated_id == $page->ID) {
        // Direkte Suche in icl_translations
        $source_trid = $wpdb->get_var($wpdb->prepare(
            "SELECT trid FROM {$wpdb->prefix}icl_translations
             WHERE element_id = %d AND element_type = %s",
            $page->ID,
            'post_' . $page->post_type
        ));

        if ($source_trid) {
            $translated_id = $wpdb->get_var($wpdb->prepare(
                "SELECT element_id FROM {$wpdb->prefix}icl_translations
                 WHERE trid = %d AND language_code = %s",
                $source_trid,
                $lang_code
            ));
        }
    }

    if (!$translated_id) return null;

    // Permalink der Übersetzung holen
    // Kurz in die Zielsprache wechseln für den Permalink
    do_action('wpml_switch_language', $lang_code);
    $translated_url = get_permalink($translated_id);
    do_action('wpml_switch_language', null);

    return $translated_url ?: null;
}
