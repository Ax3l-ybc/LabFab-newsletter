<?php
/*
 * Name: LabFab – Ce qui s'est passé
 * Section: content
 * Description: Articles publiés le mois précédent, ou à défaut les événements qui ont eu lieu (automatique)
 */
defined('ABSPATH') || exit;
/** @var array $options */
/** @var array $context */
/** @var array $out */

$options = array_merge(LabFab_NL_Blocs::defauts([
    'afficher_titre' => 'oui',
    'titre' => 'Ce qui s\'est passé en {mois_precedent}',
    'max' => 6,
    'afficher_extrait' => 'oui',
    'bouton' => 'Lire la suite',
]), $options);
$c = LabFab_NL_Blocs::contenu($context);
if (is_wp_error($c)) {
    echo LabFab_NL_Blocs::erreur($c->get_error_message());
    return;
}
if (!$c['articles']) {
    // Rien à raconter : la rubrique disparaît de la lettre (elle reste visible dans l'éditeur)
    LabFab_NL_Blocs::vide($context, $out, 'LabFab – Ce qui s\'est passé : rien ce mois-ci, cette rubrique sera masquée dans la lettre.');
    return;
}
echo LabFab_NL_Blocs::rubrique(LabFab_NL_Blocs::remplacer($options['titre'], $context), $c['articles'], $options);
