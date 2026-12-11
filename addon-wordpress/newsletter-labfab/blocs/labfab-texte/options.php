<?php
defined('ABSPATH') || exit;
/** @var NewsletterFields $fields */
$fields->textarea('texte', 'Texte', ['description' => '{mois}, {mois_precedent} et {annee} sont remplacés automatiquement.']);
$fields->text('bouton', 'Texte du bouton (vide : pas de bouton)');
$fields->url('lien', 'Lien du bouton');
