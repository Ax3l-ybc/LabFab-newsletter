<?php
/*
 * Name: LabFab – À venir
 * Section: content
 * Description: Événements du mois de la lettre, avec leurs vraies dates (automatique)
 */
defined('ABSPATH') || exit;
/** @var array $options */
/** @var array $context */
/** @var array $out */

$options = array_merge(LabFab_NL_Blocs::defauts([
    'afficher_titre' => 'oui',
    'titre' => 'À venir en {mois}',
    'max' => 8,
    'afficher_extrait' => 'oui',
    'bouton' => 'Lire la suite',
    'si_vide' => 'message',
    'message_vide' => 'Pas d\'événement programmé pour l\'instant, restez à l\'affût !',
]), $options);
$c = LabFab_NL_Blocs::contenu($context);
if (is_wp_error($c)) {
    echo LabFab_NL_Blocs::erreur($c->get_error_message());
    return;
}
$titre = LabFab_NL_Blocs::remplacer($options['titre'], $context);
if (!$c['evenements']) {
    if ($options['si_vide'] === 'masquer') {
        LabFab_NL_Blocs::vide($context, $out, 'LabFab – À venir : aucun événement ce mois-ci, cette rubrique sera masquée dans la lettre.');
        return;
    }
    echo ($options['afficher_titre'] === 'oui' ? LabFab_NL_Blocs::titre_section($titre) : '')
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>'
        . '<td class="lf-px" align="left" style="padding:0 24px 24px 24px;font-family:' . LabFab_NL_Blocs::POLICE
        . ';font-weight:300;font-size:16px;line-height:1.5;color:#000000;text-align:left;">'
        . esc_html($options['message_vide']) . ' <a href="https://labfab.fr/agenda/" style="color:#000000;">L\'agenda du réseau</a></td></tr></table>';
    return;
}
echo LabFab_NL_Blocs::rubrique($titre, $c['evenements'], $options);
