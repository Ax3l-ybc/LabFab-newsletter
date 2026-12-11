<?php
defined('ABSPATH') || exit;
/** @var NewsletterFields $fields */
$fields->select('afficher_titre', 'Titre de la rubrique', ['oui' => 'Afficher', 'non' => 'Masquer']);
$fields->text('titre', 'Titre', ['description' => '{mois}, {mois_precedent} et {annee} sont remplacés automatiquement.']);
$fields->number('max', 'Nombre maximum d\'éléments', ['min' => 1, 'max' => 20]);
$fields->select('afficher_extrait', 'Extrait', ['oui' => 'Afficher', 'non' => 'Masquer']);
$fields->text('bouton', 'Texte du bouton');
