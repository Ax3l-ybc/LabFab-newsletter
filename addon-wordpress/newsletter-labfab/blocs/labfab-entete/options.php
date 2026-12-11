<?php
defined('ABSPATH') || exit;
/** @var NewsletterFields $fields */
$fields->text('titre', 'Titre');
$fields->text('date', 'Date affichée', ['description' => 'Laisser vide pour le mois de la lettre, calculé automatiquement. Accepte {mois} et {annee}.']);
$fields->url('logo', 'Adresse du logo (PNG)');
$fields->text('logo_alt', 'Texte du logo si l\'image ne s\'affiche pas');
$fields->url('logo_lien', 'Lien du logo');
$fields->text('slogan', 'Slogan');
