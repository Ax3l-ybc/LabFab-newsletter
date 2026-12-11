<?php
/*
 * Name: LabFab – Titre de rubrique
 * Section: content
 * Description: Titre encadré, avec {mois}, {mois_precedent} et {annee}
 */
defined('ABSPATH') || exit;
/** @var array $options */
/** @var array $context */
/** @var array $out */

$options = array_merge(LabFab_NL_Blocs::defauts(['titre' => 'À venir ce mois-ci']), $options);
echo LabFab_NL_Blocs::titre_section(LabFab_NL_Blocs::remplacer($options['titre'], $context));
