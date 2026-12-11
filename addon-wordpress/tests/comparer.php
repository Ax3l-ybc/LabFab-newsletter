<?php
// Compare le choix du contenu par l'addon PHP avec celui du programme Python, sur les vraies données.
define('ABSPATH', '/');
define('LABFAB_NL_DIR', dirname(__DIR__) . '/newsletter-labfab');
function esc_html($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }
function esc_attr($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }
function esc_url($u) { return htmlspecialchars((string) $u, ENT_QUOTES, 'UTF-8'); }
require LABFAB_NL_DIR . '/includes/class-contenu.php';

$d = json_decode(file_get_contents(__DIR__ . '/donnees-labfab.json'), true);
$tz = new DateTimeZone('Europe/Paris');
$echecs = 0;
foreach ($d['cas'] as $cas) {
    $c = LabFab_NL_Contenu::construire($cas['articles_entree'], $d['evenements'], $cas['mois'], $cas['aujourdhui'], $tz);
    $attendu = $cas['attendu'];
    $diff = [];
    // L'addon ajoute des détails aux éléments, pour les blocs (lieu, date de publication…) :
    // on ne compare que les informations que le programme Python produit.
    $garder = function ($liste, $modele) {
        return array_map(function ($e, $i) use ($modele) {
            return array_intersect_key($e, $modele[$i] ?? $e);
        }, $liste, array_keys($liste));
    };
    foreach (['articles', 'evenements'] as $cle) {
        $c[$cle] = $garder($c[$cle], $attendu[$cle]);
    }
    foreach ($attendu as $cle => $valeur) {
        if (json_encode($c[$cle], JSON_UNESCAPED_UNICODE) !== json_encode($valeur, JSON_UNESCAPED_UNICODE)) {
            $diff[] = $cle . "\n    PHP   : " . json_encode($c[$cle], JSON_UNESCAPED_UNICODE) . "\n    Python: " . json_encode($valeur, JSON_UNESCAPED_UNICODE);
        }
    }
    $ok = !$diff;
    $echecs += $ok ? 0 : 1;
    printf("%s (généré le %s) : %s — %d article(s) [%s], %d événement(s), lettre %s\n", $cas['mois'], $cas['aujourdhui'],
        $ok ? 'IDENTIQUE' : 'DIFFÉRENT', count($c['articles']), $c['source_passe'], count($c['evenements']),
        $c['a_envoyer'] ? 'oui' : 'non');
    foreach ($diff as $l) echo "  ✗ $l\n";
}
exit($echecs ? 1 : 0);
