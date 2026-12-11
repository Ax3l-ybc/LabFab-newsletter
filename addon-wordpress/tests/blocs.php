<?php
/**
 * Test des blocs « LabFab – … » et de la construction de la lettre par blocs.
 *
 * Le moteur de blocs de The Newsletter Plugin (NewsletterComposer) est simulé ici en reprenant
 * son fonctionnement (version 9.5.4 et 9.6) : chaque bloc est affiché par son block.php avec
 * $options, $context et $out, ses réglages sont rangés dans un attribut data-json, et
 * regenerate_blocks() réaffiche tous les blocs d'une lettre avec un nouveau contexte.
 *
 * Usage : php tests/blocs.php [dossier où écrire les lettres produites]
 */
define('ABSPATH', '/');
define('LABFAB_NL_VERSION', 'test');
define('LABFAB_NL_DIR', dirname(__DIR__) . '/newsletter-labfab');
define('NEWSLETTER_USERS_TABLE', 'wp_newsletter');
define('NEWSLETTER_EMAILS_TABLE', 'wp_newsletter_emails');
$SORTIE = $argv[1] ?? sys_get_temp_dir();

// ------------------------------------------------ WordPress simulé
$GLOBALS['options'] = ['admin_email' => 'admin@labfab.fr'];
$GLOBALS['maintenant'] = '2026-11-25 06:05';
function get_option($k, $d = false) { return $GLOBALS['options'][$k] ?? $d; }
function update_option($k, $v, $a = null) { $GLOBALS['options'][$k] = $v; return true; }
function wp_timezone() { return new DateTimeZone('Europe/Paris'); }
function current_datetime() { return new DateTimeImmutable($GLOBALS['maintenant'], wp_timezone()); }
function add_action(...$a) {}
function add_filter(...$a) {}
function is_admin() { return false; }
function wp_next_scheduled($h) { return true; }
function esc_html($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }
function esc_attr($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }
function esc_url($u) { return htmlspecialchars((string) $u, ENT_QUOTES, 'UTF-8'); }
function is_wp_error($x) { return $x instanceof WP_Error; }
class WP_Error { function __construct(public $c = '', public $m = '') {} function get_error_message() { return $this->m; } }
function sanitize_email($e) { return filter_var(trim($e), FILTER_VALIDATE_EMAIL) ?: ''; }
function sanitize_text_field($t) { return trim(strip_tags((string) $t)); }
function esc_url_raw($u) { return filter_var($u, FILTER_VALIDATE_URL) ?: ''; }
function wp_check_invalid_utf8($t) { return $t; }
function maybe_unserialize($v) { return is_string($v) && preg_match('/^a:\d+:/', $v) ? unserialize($v) : $v; }

// ------------------------------------------------ The Newsletter Plugin simulé
class TNP_Email { const STATUS_DRAFT = 'new'; const STATUS_SENDING = 'sending'; const EDITOR_HTML = 1; const EDITOR_COMPOSER = 2; }
class NewsletterAddon {
    var $weekly_check = true;
    function __construct($name, $version = '', $dir = '') {}
    function init() {}
}
class Newsletter {
    static $i; var $emails = [];
    static function instance() { return self::$i ??= new Newsletter(); }
    function get_email($id) { return $this->emails[$id] ?? null; }
}
class NewsletterComposer {
    static $i; static $dossiers = [];
    static function instance() { return self::$i ??= new NewsletterComposer(); }
    static function register_block($dossier) { self::$dossiers[basename($dossier)] = $dossier; return true; }
    static function extract_composer_options($email) {
        $c = ['width' => 600];
        foreach ($email->options as $k => $v) if (strpos($k, 'composer_') === 0) $c[substr($k, 9)] = $v;
        return $c;
    }
    function render_block($block_id = null, $wrapper = false, $options = [], $context = [], $composer = []) {
        $dossier = self::$dossiers[$block_id] ?? null;
        if (!$dossier) { echo '<p>Ops, this block type is not avalable.</p>'; return; }
        $out = ['subject' => '', 'return_empty_message' => false, 'stop' => false, 'skip' => false];
        ob_start();
        include $dossier . '/block.php';
        $content = trim(ob_get_clean());
        $options['block_id'] = $block_id;
        $data = base64_encode(json_encode($options, JSON_HEX_TAG | JSON_HEX_AMP));
        if ($wrapper) echo '<table role="presentation" align="center" width="100%" style="width:100%" class="tnpc-row tnpc-row-block" data-id="', esc_attr($block_id), '"><tr><td align="center" class="edit-block">';
        echo '<table role="presentation" type="options" data-json="', esc_attr($data), '" class="tnpc-block-content" width="100%" style="max-width:600px"><tr>',
            '<td style="padding:', (int) ($options['block_padding_top'] ?? 0), 'px 0;background-color:', esc_attr($options['block_background'] ?? ''), '">', $content, '</td></tr></table>';
        if ($wrapper) echo '</td></tr></table>';
        return $out;
    }
    function regenerate_blocks($content, $context = [], $composer = [], $wp_error = false) {
        $result = ['content' => '', 'subject' => ''];
        preg_match_all('/data-json="(.*?)"/m', $content, $m);
        foreach ($m[1] as $match) {
            $options = json_decode(base64_decode(html_entity_decode($match, ENT_QUOTES, 'UTF-8')), true);
            if (empty(self::$dossiers[$options['block_id']])) continue; // bloc inconnu : ignoré, comme le plugin
            ob_start();
            $out = $this->render_block($options['block_id'], true, $options, $context, $composer);
            $html = ob_get_clean();
            if (is_array($out)) {
                if ($out['return_empty_message'] || $out['stop']) return false;
                if ($out['skip']) continue;
            }
            $result['content'] .= $html;
        }
        return $result;
    }
    static function update_email_message($email, $content) {
        $css = '';
        foreach (self::$dossiers as $d) if (is_file("$d/style.css")) $css .= file_get_contents("$d/style.css");
        $bg = $email->options['composer_background'] ?? '';
        $email->message = '<!DOCTYPE html><html><head><title>{email_subject}</title><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1"><style>body{margin:0}' . $css . '</style></head><body>'
            . '<table cellpadding="0" cellspacing="0" border="0" width="100%"><tr><td bgcolor="' . esc_attr($bg) . '" style="background:' . esc_attr($bg) . '" align="center" valign="top">'
            . $content . '</td></tr></table></body></html>';
    }
}

// ------------------------------------------------ Source simulée : vraies données de labfab.fr
class LabFab_NL_Source {
    static $donnees;
    static function articles($debut, $fin) {
        foreach (self::$donnees['cas'] as $c) {
            if (LabFab_NL_Contenu::periode($c['mois'])['debut_passe'] === $debut) {
                return array_map(fn($a) => $a + ['publie_le' => '10 septembre 2026'], $c['articles_entree']);
            }
        }
        return [];
    }
    static function evenements() { return self::$donnees['evenements']; }
}
LabFab_NL_Source::$donnees = json_decode(file_get_contents(__DIR__ . '/donnees-labfab.json'), true);

require LABFAB_NL_DIR . '/includes/class-contenu.php';
require LABFAB_NL_DIR . '/includes/class-addon.php';
require LABFAB_NL_DIR . '/includes/class-blocs.php';

$ok = 0; $ko = 0;
function verifier($nom, $c, $detail = '') {
    global $ok, $ko;
    if ($c) { $ok++; echo "  ✓ $nom\n"; } else { $ko++; echo "  ✗ $nom" . ($detail !== '' ? " — $detail" : '') . "\n"; }
}
function texte($html) { return preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8')); }

$addon = new LabFab_Newsletter_Addon(LABFAB_NL_DIR);
LabFab_NL_Blocs::enregistrer();

echo "Enregistrement\n";
verifier('8 blocs enregistrés dans le moteur', count(NewsletterComposer::$dossiers) === 8, implode(', ', array_keys(NewsletterComposer::$dossiers)));
verifier('le moteur de blocs est reconnu', LabFab_Newsletter_Addon::blocs_disponibles());

echo "\nLettre de décembre 2026 (préparée le 25 novembre), mise en page par défaut\n";
$c = $addon->contenu('2026-12');
$l = $addon->construire('2026-12', $c);
file_put_contents("$SORTIE/lettre-blocs-2026-12.html", $l['message']);
$t = texte($l['message']);
verifier('lettre modifiable dans l\'éditeur par blocs', $l['editor'] === TNP_Email::EDITOR_COMPOSER && substr_count($l['message'], 'data-json=') === 5,
    substr_count($l['message'], 'data-json=') . ' blocs');
verifier('mois de l\'en-tête automatique', str_contains($t, 'La lettre du décembre 2026'));
verifier('« Ce qui s\'est passé » masqué (rien en novembre)', !str_contains($t, 'Ce qui s\'est passé'));
verifier('édito masqué quand il est vide', !str_contains($l['message'], 'data-id="labfab-edito"'));
verifier('« À venir en décembre » avec l\'Atelier Presse DIY', str_contains($t, 'À venir en décembre') && str_contains($t, 'Atelier Presse DIY'));
verifier('date et horaires sur la carte', str_contains($t, 'mer. 9 déc. · 10h – 12h30'));
verifier('lieu en pastille', str_contains($t, 'Edulab Rennes 2'));
verifier('liens personnels de désinscription et de version en ligne', str_contains($l['message'], 'href="{unsubscription_url}"') && str_contains($l['message'], 'href="{email_url}"'));
verifier('aucune balise {mois} oubliée', !preg_match('/\{(mois|mois_precedent|annee)\}/', $l['message']));
verifier('logo en PNG', str_contains($l['message'], 'logo-labfab-long.png') && !str_contains($l['message'], '.svg'));
verifier('police servie par labfab.fr', str_contains($l['message'], 'labfab.fr/wp-content/themes/labfab-theme-test2/fonts/VG5000-Regular.woff2') && !str_contains($l['message'], 'bitumas'));
verifier('texte d\'aperçu de la boîte de réception', $l['options']['preheader'] === 'Au programme : 1 rendez-vous en décembre.', $l['options']['preheader']);
verifier('fond beige de la trame', $l['options']['composer_background'] === '#f4f4f0');

echo "\nLettre de novembre 2026, avec un édito\n";
update_option(LabFab_Newsletter_Addon::OPTION_REGLAGES, ['edito' => "Bonjour à toutes et tous !\n\nBonne lecture <3"]);
$addon->oublier_contenu();
$c = $addon->contenu('2026-11');
$l = $addon->construire('2026-11', $c);
file_put_contents("$SORTIE/lettre-blocs-2026-11.html", $l['message']);
$t = texte($l['message']);
verifier('édito affiché, échappé', str_contains($l['message'], 'Bonjour à toutes et tous !<br><br>Bonne lecture &lt;3'));
verifier('« Ce qui s\'est passé en octobre » : événements passés', str_contains($t, 'Ce qui s\'est passé en octobre') && str_contains($t, 'Atelier Mesh') && str_contains($t, 'Itinérance'));
verifier('événement passé : date, horaires et lieu', str_contains($t, 'lun. 19 oct. · 10h – 18h') && str_contains($t, 'IMT Atlantique'));
verifier('événement sans date : « Tout le mois »', str_contains($t, 'Les ateliers de novembre au LabFab IMT Atlantique') && str_contains($t, 'Tout le mois'));
verifier('adresses web retirées des extraits', !str_contains($t, 'https://flic.kr') && !str_contains($t, 'https://edulab'));
verifier('ordre : en-tête, édito, passé, à venir, texte, pied',
    preg_match('/labfab-navigateur.*labfab-entete.*labfab-edito.*labfab-passe.*labfab-a-venir.*labfab-texte.*labfab-pied/s', $l['message']) === 1);
update_option(LabFab_Newsletter_Addon::OPTION_REGLAGES, []);
$addon->oublier_contenu();

echo "\nLettre modèle composée dans l'éditeur, recalculée pour janvier 2027\n";
// Le modèle : la lettre de décembre, dont on a personnalisé un bloc et à laquelle on a ajouté un bloc d'une autre extension
$modele_html = (function () use ($addon) {
    // Rendu « éditeur » : sans contexte LabFab, les blocs vides restent en place avec une note
    $moteur = NewsletterComposer::instance();
    ob_start();
    foreach (LabFab_NL_Blocs::PAR_DEFAUT as $bloc) {
        $moteur->render_block($bloc, true, [], [], ['width' => 600]);
    }
    $l = ['message' => ob_get_clean()];
    // Titre personnalisé dans le bloc « À venir » (réglage modifié dans l'éditeur)
    return preg_replace_callback('/data-json="([^"]*)"/', function ($m) {
        $o = json_decode(base64_decode(html_entity_decode($m[1])), true);
        if ($o['block_id'] === 'labfab-a-venir') {
            $o['titre'] = 'Au programme en {mois}';
            $o['si_vide'] = 'masquer';
        }
        return 'data-json="' . esc_attr(base64_encode(json_encode($o))) . '"';
    }, $l['message']) . '<table data-json="' . esc_attr(base64_encode(json_encode(['block_id' => 'lfnb-header']))) . '"></table>';
})();
Newsletter::instance()->emails[14] = (object) ['id' => 14, 'editor' => 2, 'message' => $modele_html,
    'options' => ['composer_background' => '#f4f4f0', 'composer_width' => 600]];
update_option(LabFab_Newsletter_Addon::OPTION_REGLAGES, ['modele_id' => 14]);
$GLOBALS['maintenant'] = '2026-12-25 06:05';
$addon->oublier_contenu();
$l = $addon->construire('2027-01', $addon->contenu('2027-01'));
file_put_contents("$SORTIE/lettre-blocs-2027-01.html", $l['message']);
$t = texte($l['message']);
verifier('mois mis à jour : janvier 2027', str_contains($t, 'La lettre du janvier 2027') && !str_contains($t, 'décembre 2026'));
verifier('« Ce qui s\'est passé en décembre » réapparaît avec l\'Atelier Presse DIY', str_contains($t, 'Ce qui s\'est passé en décembre') && str_contains($t, 'Atelier Presse DIY'));
verifier('réglage personnalisé du modèle conservé (rubrique vide masquée)', !str_contains($t, 'Au programme en') && !str_contains($t, 'restez à l\'affût'));
verifier('bloc d\'une autre extension non installée : ignoré sans erreur', !str_contains($l['message'], 'Ops'));

verifier('les notes de l\'éditeur n\'apparaissent pas dans la lettre', !str_contains($t, 'cette rubrique sera masquée') && !str_contains($t, 'Édito : vide'));

echo "\nDans l'éditeur, les blocs vides restent visibles\n";
verifier('le modèle garde ses 7 blocs', substr_count($modele_html, 'data-id="labfab-') === 7, (string) substr_count($modele_html, 'data-id="labfab-'));
verifier('note grisée pour l\'édito vide', str_contains($modele_html, 'LabFab – Édito : vide pour l&#039;instant'));

echo "\nUn bloc du modèle demande de ne pas envoyer\n";
NewsletterComposer::register_block(sys_get_temp_dir() . '/bloc-stop');
@mkdir(sys_get_temp_dir() . '/bloc-stop');
file_put_contents(sys_get_temp_dir() . '/bloc-stop/block.php', '<?php $out["stop"] = true;');
Newsletter::instance()->emails[14]->message .= '<table data-json="' . esc_attr(base64_encode(json_encode(['block_id' => 'bloc-stop']))) . '"></table>';
$addon->oublier_contenu();
verifier('pas de lettre', $addon->construire('2027-01', $addon->contenu('2027-01')) === null);

echo "\nModèle supprimé ou introuvable\n";
update_option(LabFab_Newsletter_Addon::OPTION_REGLAGES, ['modele_id' => 999]);
$addon->oublier_contenu();
$l = $addon->construire('2027-01', $addon->contenu('2027-01'));
verifier('repli sur la mise en page par défaut', $l && str_contains($l['message'], 'data-id="labfab-entete"'));

echo "\n$ok réussis, $ko échoués\n";
exit($ko ? 1 : 0);
