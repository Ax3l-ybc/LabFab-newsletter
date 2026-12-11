<?php
defined('ABSPATH') || exit;
/** @var NewsletterFields $fields */
$fields->select('afficher_titre', 'Titre de la rubrique', ['oui' => 'Afficher', 'non' => 'Masquer']);
$fields->text('titre', 'Titre', ['description' => '{mois}, {mois_precedent} et {annee} sont remplacés automatiquement.']);
$fields->number('max', 'Nombre maximum d\'éléments', ['min' => 1, 'max' => 20]);
$fields->select('afficher_extrait', 'Extrait', ['oui' => 'Afficher', 'non' => 'Masquer']);
$fields->text('bouton', 'Texte du bouton');
$fields->select('si_vide', 'S\'il n\'y a aucun événement', ['message' => 'Afficher un message', 'masquer' => 'Masquer la rubrique']);
$fields->text('message_vide', 'Message');
