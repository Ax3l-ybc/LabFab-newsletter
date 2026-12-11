<?php
/**
 * Addon « LabFab automatique » pour The Newsletter Plugin.
 *
 * Chaque jour, une tâche programmée vérifie si c'est le moment de préparer la lettre du mois
 * suivant. Si oui, l'addon choisit le contenu, remplit le modèle, crée la lettre dans
 * The Newsletter Plugin et la programme : c'est le moteur du plugin qui l'envoie ensuite
 * aux abonné·es confirmé·es, avec ses liens de désinscription et ses statistiques.
 */

defined('ABSPATH') || exit;

class LabFab_Newsletter_Addon extends NewsletterAddon {

    const TACHE = 'labfab_newsletter_quotidien';
    const OPTION_REGLAGES = 'labfab_newsletter_reglages';
    const OPTION_HISTORIQUE = 'labfab_newsletter_historique';
    const PAGE = 'newsletter_labfab_index';

    /** @var LabFab_Newsletter_Addon */
    static $instance;

    // Pas d'appel hebdomadaire aux serveurs de l'éditeur : cet addon n'est pas un addon officiel.
    var $weekly_check = false;

    function __construct($dir) {
        self::$instance = $this;
        parent::__construct('labfab', LABFAB_NL_VERSION, $dir);
        add_action(self::TACHE, [$this, 'tache_quotidienne']);
    }

    function init() {
        parent::init();
        if (!wp_next_scheduled(self::TACHE)) {
            // Tous les jours vers 6 h (heure du site).
            $demain_6h = current_datetime()->setTime(6, 0)->modify('+1 day');
            wp_schedule_event($demain_6h->getTimestamp(), 'daily', self::TACHE);
        }
    }

    function deactivate() {
        parent::deactivate();
        wp_clear_scheduled_hook(self::TACHE);
    }

    // ------------------------------------------------------------------ Réglages

    static function reglages_par_defaut() {
        return [
            'actif' => false,
            'envoi_auto' => false,
            'jour_preparation' => 25,
            'jour_envoi' => 28,
            'heure_envoi' => 9,
            'email_test' => get_option('admin_email'),
            'sujet' => 'La lettre du LabFab – {mois} {annee}',
            'edito' => '',
            'template_id' => 0,
        ];
    }

    function reglages() {
        return array_merge(self::reglages_par_defaut(), (array) get_option(self::OPTION_REGLAGES, []));
    }

    /** Toutes les actions de l'addon, de la plus récente à la plus ancienne. */
    function historique() {
        return array_values((array) get_option(self::OPTION_HISTORIQUE, []));
    }

    private function noter($mois, array $entree) {
        $entree = ['mois' => $mois] + $entree + ['date' => current_datetime()->format('Y-m-d H:i')];
        $historique = $this->historique();
        array_unshift($historique, $entree);
        update_option(self::OPTION_HISTORIQUE, array_slice($historique, 0, 40), false);
        return $entree;
    }

    /**
     * La lettre de ce mois a-t-elle déjà été traitée ? Oui si elle a été programmée (même à la main,
     * même si elle a été annulée depuis), ou si la préparation automatique a déjà eu lieu.
     * Une erreur, elle, est réessayée le lendemain ; un brouillon fait à la main ne compte pas.
     */
    function deja_traitee($mois) {
        foreach ($this->historique() as $h) {
            if ($h['mois'] === $mois && ($h['resultat'] === 'programmee'
                    || (($h['declencheur'] ?? '') === 'automatique' && $h['resultat'] !== 'erreur'))) {
                return true;
            }
        }
        return false;
    }

    // ------------------------------------------------------------------ Contenu

    /** Contenus déjà calculés pendant cette page (les blocs le demandent chacun). */
    private $memo = [];

    /** Contenu complet de la lettre du mois $mois (AAAA-MM). */
    function contenu($mois) {
        if (!isset($this->memo[$mois])) {
            $this->memo[$mois] = $this->calculer_contenu($mois);
        }
        return $this->memo[$mois];
    }

    function oublier_contenu() {
        $this->memo = [];
    }

    private function calculer_contenu($mois) {
        $p = LabFab_NL_Contenu::periode($mois);
        $c = LabFab_NL_Contenu::construire(
            LabFab_NL_Source::articles($p['debut_passe'], $p['fin_passe']),
            LabFab_NL_Source::evenements(),
            $mois,
            current_datetime()->format('Y-m-d'),
            wp_timezone()
        );
        return $c;
    }

    /** Le moteur de blocs (« composer ») de The Newsletter Plugin est-il disponible ? */
    static function blocs_disponibles() {
        return class_exists('NewsletterComposer') && method_exists('NewsletterComposer', 'update_email_message')
            && method_exists('NewsletterComposer', 'extract_composer_options')
            && method_exists(NewsletterComposer::instance(), 'regenerate_blocks');
    }

    /** Templates de Newsletter → Templates (les plus récents d'abord). */
    function templates_possibles() {
        global $wpdb;
        return (array) $wpdb->get_results("select id, subject from " . NEWSLETTER_EMAILS_TABLE
            . " where type='composer_template' order by id desc limit 50");
    }

    /** Template choisi dans les réglages, ou null s'il n'y en a pas (ou s'il a été supprimé). */
    function template() {
        $id = (int) $this->reglages()['template_id'];
        $email = $id ? Newsletter::instance()->get_email($id) : null;
        if (!$email) {
            return null;
        }
        return ((int) $email->editor === TNP_Email::EDITOR_COMPOSER || ($email->type ?? '') === 'composer_template') ? $email : null;
    }

    /** Explication quand aucun template n'est utilisable. */
    function raison_sans_template() {
        $id = (int) $this->reglages()['template_id'];
        if (!$id) {
            return 'Aucun template choisi : choisissez-en un dans Newsletter → LabFab automatique, « Aperçu et préparation à la main ».';
        }
        return Newsletter::instance()->get_email($id)
            ? "Le template n°$id n'a pas été fait avec l'éditeur par blocs : choisissez un template de Newsletter → Templates."
            : "Le template n°$id n'existe plus (supprimé ?) : choisissez-en un autre dans Newsletter → LabFab automatique.";
    }

    /**
     * Valeurs que l'addon glisse dans le template pour le mois de la lettre.
     *
     * Dans les champs texte des blocs : {mois}, {annee}, {mois_precedent}, {annee_mois_precedent}, {edito}.
     * Dans les champs de date : {debut_mois}, {fin_mois}, {debut_mois_precedent}, {fin_mois_precedent}.
     */
    function valeurs_du_mois($mois) {
        $p = LabFab_NL_Contenu::periode($mois);
        $edito = $this->reglages()['edito'];
        return [
            '{mois}' => LabFab_NL_Contenu::nom_mois($p['mois']),
            '{annee}' => substr($p['mois'], 0, 4),
            '{mois_precedent}' => LabFab_NL_Contenu::nom_mois($p['debut_passe']),
            '{annee_mois_precedent}' => substr($p['debut_passe'], 0, 4),
            '{debut_mois}' => $p['mois'],
            '{fin_mois}' => $p['fin_mois'],
            '{debut_mois_precedent}' => $p['debut_passe'],
            '{fin_mois_precedent}' => $p['fin_passe'],
            '{edito}' => trim($edito) !== '' ? LabFab_NL_Contenu::edito_en_html($edito) : '',
        ];
    }

    /**
     * Règle les réglages d'un bloc du template pour le mois de la lettre :
     *  - les mots-clés ({mois}…) sont remplacés dans tous les champs texte ;
     *  - les champs « date_from » / « date_to » (période d'un bloc de contenu) reçoivent le premier
     *    et le dernier jour du mois de la lettre, sauf s'ils contiennent un mot-clé (ex.
     *    {debut_mois_precedent} pour une rubrique « Ce qui s'est passé »).
     */
    static function regler_bloc(array $options, array $valeurs) {
        // Bloc de contenu « Articles (requête) » des blocs lfnb : sa période doit être « custom »
        // pour utiliser date_from / date_to (« upcoming », « this_month » et « next_month » partent
        // de la date du jour, pas du mois de la lettre).
        if (isset($options['period']) && array_key_exists('date_from', $options)) {
            $options['period'] = 'custom';
        }
        // En-tête des blocs lfnb : la date affichée (« novembre 2026 ») est écrite à la main dans le
        // template. Sans mot-clé, on la remplace par le mois de la lettre (« décembre 2026 »).
        if (($options['block_id'] ?? '') === 'lfnb-header' && isset($options['date']) && strpos((string) $options['date'], '{') === false) {
            $options['date'] = '{mois} {annee}';
        }
        foreach ($options as $cle => $valeur) {
            if (is_array($valeur)) {
                $options[$cle] = self::regler_bloc($valeur, $valeurs);
            } elseif (is_string($valeur) && strpos($valeur, '{') !== false) {
                $options[$cle] = strtr($valeur, $valeurs);
            } elseif ($cle === 'date_from') {
                $options[$cle] = $valeurs['{debut_mois}'];
            } elseif ($cle === 'date_to') {
                $options[$cle] = $valeurs['{fin_mois}'];
            }
        }
        return $options;
    }

    /**
     * Construit la lettre du mois $mois à partir du template choisi : chaque bloc est réglé pour le
     * mois (voir regler_bloc), puis The Newsletter Plugin recalcule tous les blocs avec leur propre
     * code. La lettre obtenue reste modifiable dans l'éditeur par blocs.
     *
     * @return array{message:string, options:array, sujet:string}|null null si un bloc du template a
     *         demandé de ne pas envoyer de lettre.
     * @throws RuntimeException sans template ou sans éditeur par blocs.
     */
    function construire($mois) {
        if (!self::blocs_disponibles()) {
            throw new RuntimeException("L'éditeur par blocs de The Newsletter Plugin n'est pas disponible.");
        }
        $template = $this->template();
        if (!$template) {
            throw new RuntimeException($this->raison_sans_template());
        }
        $valeurs = $this->valeurs_du_mois($mois);
        $html = preg_replace_callback('/data-json="(.*?)"/s', function ($m) use ($valeurs) {
            $options = json_decode(base64_decode(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8')), true);
            if (!is_array($options)) {
                return $m[0];
            }
            $options = self::regler_bloc($options, $valeurs);
            return 'data-json="' . esc_attr(base64_encode(wp_json_encode($options, JSON_HEX_TAG | JSON_HEX_AMP))) . '"';
        }, (string) $template->message);

        $resultat = NewsletterComposer::instance()->regenerate_blocks($html,
            ['type' => 'labfab', 'labfab_mois' => $mois, 'last_run' => 0], NewsletterComposer::extract_composer_options($template));
        if ($resultat === false || is_wp_error($resultat)) {
            return null;
        }

        $options = self::regler_bloc((array) $template->options, $valeurs); // texte d'aperçu, réglages généraux…
        $options['labfab_mois'] = $mois;
        $sujet = trim($this->reglages()['sujet']) !== '' ? $this->reglages()['sujet'] : (string) $template->subject;
        $lettre = new stdClass();
        $lettre->subject = strtr($sujet, $valeurs);
        $lettre->options = $options;
        NewsletterComposer::update_email_message($lettre, $resultat['content']);
        return ['message' => $lettre->message, 'options' => $options, 'sujet' => $lettre->subject];
    }

    /**
     * Date d'envoi prévue pour la lettre du mois $mois.
     *
     * Si le jour d'envoi vient après le jour de préparation (ex. préparation le 25, envoi le 28),
     * la lettre part à la fin du mois précédent ; sinon (ex. envoi le 1er), au début de son mois.
     */
    function date_envoi($mois) {
        $r = $this->reglages();
        $mois_envoi = new DateTimeImmutable($mois . '-01', wp_timezone());
        if ((int) $r['jour_envoi'] >= (int) $r['jour_preparation']) {
            $mois_envoi = $mois_envoi->modify('-1 month');
        }
        return $mois_envoi->setDate((int) $mois_envoi->format('Y'), (int) $mois_envoi->format('n'), (int) $r['jour_envoi'])
            ->setTime((int) $r['heure_envoi'], 0);
    }

    /** Ex. « 1er décembre à 9h », ou « mardi 1er décembre 2026 à 9h » avec $complete. */
    static function date_lisible($horodatage, $complete = false) {
        $jour = (int) wp_date('j', $horodatage);
        $texte = ($jour === 1 ? '1er' : $jour) . ' ' . wp_date('F', $horodatage);
        if ($complete) {
            $texte = wp_date('l', $horodatage) . ' ' . $texte . ' ' . wp_date('Y', $horodatage);
        }
        return $texte . ' à ' . wp_date('G', $horodatage) . 'h';
    }

    /** Résumé lisible du contenu, pour l'historique et les mails de notification. */
    static function resume(array $c) {
        $lignes = [];
        $lignes[] = ($c['source_passe'] === 'articles' ? 'Articles publiés' : 'Aucun article : événements passés')
            . ' en ' . $c['mois_precedent'] . ' : ' . count($c['articles']);
        foreach ($c['articles'] as $a) {
            $lignes[] = '  - ' . $a['titre'];
        }
        $lignes[] = 'Événements en ' . $c['mois_suivant'] . ' : ' . count($c['evenements']);
        foreach ($c['evenements'] as $e) {
            $lignes[] = '  - ' . $e['date_affichee'] . ' : ' . $e['titre'];
        }
        return implode("\n", $lignes);
    }

    // ------------------------------------------------------------------ Préparation

    /** Tâche quotidienne : prépare la lettre du mois prochain le jour prévu (ou dès que possible après). */
    function tache_quotidienne() {
        $r = $this->reglages();
        if (!$r['actif']) {
            return;
        }
        $maintenant = current_datetime();
        if ((int) $maintenant->format('j') < (int) $r['jour_preparation']) {
            return;
        }
        $mois = $maintenant->modify('first day of next month')->format('Y-m');
        if ($this->deja_traitee($mois)) {
            return;
        }
        // Sans envoi automatique, la lettre est seulement créée en brouillon.
        $this->preparer($mois, $r['envoi_auto'] ? 'programmer' : 'brouillon', 'automatique');
    }

    /**
     * Lettre de ce mois en attente d'envoi (ou en cours d'envoi) dans The Newsletter Plugin.
     * On interroge le plugin lui-même : c'est la seule garantie contre un double envoi.
     */
    function lettre_programmee($mois) {
        global $wpdb;
        $lignes = $wpdb->get_results($wpdb->prepare(
            'select id, options from ' . NEWSLETTER_EMAILS_TABLE . ' where status=%s', TNP_Email::STATUS_SENDING));
        foreach ((array) $lignes as $ligne) {
            $options = maybe_unserialize($ligne->options);
            if (is_array($options) && ($options['labfab_mois'] ?? '') === $mois) {
                return (int) $ligne->id;
            }
        }
        return null;
    }

    /**
     * Prépare la lettre du mois $mois.
     *
     * @param string $mode        'programmer' (envoi automatique à la date prévue) ou 'brouillon'
     * @param string $declencheur 'automatique' ou 'manuel'
     * @return array L'entrée ajoutée à l'historique.
     */
    function preparer($mois, $mode, $declencheur) {
        $r = $this->reglages();

        if ($mode === 'programmer' && $this->lettre_programmee($mois)) {
            return ['resultat' => 'erreur', 'message' => 'Une lettre est déjà programmée pour ce mois. '
                . 'Mettez-la en pause ou supprimez-la dans Newsletter → Newsletters avant d\'en programmer une autre.'];
        }

        if (!$this->template()) {
            $message = $this->raison_sans_template();
            $entree = $this->noter($mois, ['resultat' => 'erreur', 'declencheur' => $declencheur, 'message' => $message]);
            $this->notifier("Erreur : la newsletter de $mois n'a pas pu être préparée", $message);
            return $entree;
        }

        // Vérification du contenu (articles et événements), pour la règle « pas de lettre s'il n'y a rien ».
        // Si les dates ne peuvent pas être lues, on prépare quand même la lettre, mais en brouillon.
        $c = null;
        $doute = '';
        try {
            $c = $this->contenu($mois);
        } catch (Exception $e) {
            $doute = 'Le contenu n\'a pas pu être vérifié (' . $e->getMessage() . ').';
        }
        $nom = LabFab_NL_Contenu::nom_mois($mois . '-01') . ' ' . substr($mois, 0, 4);

        if ($c && !$c['a_envoyer']) {
            $entree = $this->noter($mois, ['resultat' => 'rien', 'declencheur' => $declencheur,
                'message' => 'Rien ne s\'est passé en ' . $c['mois_precedent'] . ' et aucun événement n\'est prévu en '
                    . $c['mois'] . ' : pas de lettre.', 'resume' => self::resume($c)]);
            $this->notifier('Pas de newsletter pour ' . $c['mois'] . ' ' . $c['annee'], $entree['message']
                . "\n\nSi des événements sont ajoutés sur le site, vous pouvez la préparer à la main : "
                . admin_url('admin.php?page=' . self::PAGE));
            return $entree;
        }

        $resume = $c ? self::resume($c) : 'Contenu non vérifié.';
        try {
            $construite = $this->construire($mois);
        } catch (Exception $e) {
            $entree = $this->noter($mois, ['resultat' => 'erreur', 'declencheur' => $declencheur, 'message' => $e->getMessage()]);
            $this->notifier("Erreur : la newsletter de $nom n'a pas pu être préparée", $e->getMessage()
                . "\n\nElle sera retentée demain. Vous pouvez aussi la préparer à la main : " . admin_url('admin.php?page=' . self::PAGE));
            return $entree;
        }
        if ($construite === null) {
            $entree = $this->noter($mois, ['resultat' => 'rien', 'declencheur' => $declencheur,
                'message' => 'Un bloc du template a demandé de ne pas envoyer de lettre ce mois-ci.', 'resume' => $resume]);
            $this->notifier('Pas de newsletter pour ' . $nom, $entree['message']);
            return $entree;
        }

        $envoi = $this->date_envoi($mois);
        $note = '';
        if ($mode === 'programmer' && $envoi->getTimestamp() <= current_datetime()->getTimestamp()) {
            $mode = 'brouillon';
            $note = ' La date d\'envoi prévue étant dépassée, la lettre a été créée en brouillon.';
        }
        if ($mode === 'programmer' && $doute) {
            $mode = 'brouillon';
            $note = ' ' . $doute . ' Elle a donc été créée en brouillon : relisez-la avant de l\'envoyer.';
        }

        $newsletter = Newsletter::instance();
        $requete = "select * from " . NEWSLETTER_USERS_TABLE . " where status='C'";
        global $wpdb;
        $email = $newsletter->save_email([
            'subject' => $construite['sujet'],
            'message' => $construite['message'],
            'message_text' => NewsletterModuleBase::get_email_default_text_part(),
            'type' => 'message',
            'editor' => TNP_Email::EDITOR_COMPOSER,
            'status' => $mode === 'programmer' ? TNP_Email::STATUS_SENDING : TNP_Email::STATUS_DRAFT,
            'send_on' => $mode === 'programmer' ? $envoi->getTimestamp() : current_datetime()->getTimestamp(),
            'track' => $newsletter->get_option('track'),
            'token' => NewsletterModuleBase::get_token(),
            'query' => $requete,
            'total' => (int) $wpdb->get_var(str_replace('*', 'count(*)', $requete)),
            'options' => $construite['options'],
        ]);

        if (!$email || is_wp_error($email)) {
            $message = is_wp_error($email) ? $email->get_error_message() : 'enregistrement refusé par la base de données';
            $entree = $this->noter($mois, ['resultat' => 'erreur', 'declencheur' => $declencheur,
                'message' => 'The Newsletter Plugin n\'a pas pu enregistrer la lettre : ' . $message]);
            $this->notifier("Erreur : la newsletter de $mois n'a pas pu être créée", $entree['message']);
            return $entree;
        }

        $lien = admin_url('admin.php?page=newsletter_emails_edit&id=' . (int) $email->id);
        if ($mode === 'programmer') {
            $quand = self::date_lisible($envoi->getTimestamp(), true);
            $message = 'Lettre programmée : elle partira le ' . $quand . ', pour ' . (int) $email->total . ' abonné·es.';
            if (trim($r['edito']) !== '') {
                $this->enregistrer_reglages(['edito' => ''] + $r); // l'édito ne sert qu'une fois
            }
        } else {
            $message = 'Lettre créée en brouillon : à relire et envoyer depuis Newsletter → Newsletters.' . $note;
        }

        $entree = $this->noter($mois, ['resultat' => $mode === 'programmer' ? 'programmee' : 'brouillon',
            'declencheur' => $declencheur, 'email_id' => (int) $email->id, 'message' => $message,
            'resume' => $resume]);

        $test = $this->envoyer_test($email, $mode === 'programmer' ? $envoi : null);
        $this->notifier($message, $message . "\n\n" . $resume . "\n\n"
            . ($test === true ? 'Un exemplaire de test vient de vous être envoyé.' : 'Le test n\'a pas pu être envoyé : ' . $test)
            . "\n\nRelire, modifier ou annuler la lettre : " . $lien
            . ($mode === 'programmer' ? "\nPour l'annuler : ouvrez-la puis cliquez sur « Pause », ou supprimez-la." : ''));
        return $entree;
    }

    /** Envoie un exemplaire de la lettre à l'adresse de test, via The Newsletter Plugin. */
    function envoyer_test($email, $envoi = null) {
        $adresse = $this->reglages()['email_test'];
        if (!is_email($adresse)) {
            return 'aucune adresse de test valide dans les réglages';
        }
        $newsletter = Newsletter::instance();
        $destinataire = $newsletter->get_user($adresse);
        if (!$destinataire) {
            $destinataire = $newsletter->get_dummy_user();
            $destinataire->email = $adresse;
        }
        $copie = clone $email;
        $copie->subject = ($envoi ? '[Test – envoi le ' . self::date_lisible($envoi->getTimestamp()) . '] ' : '[Test] ')
            . $email->subject;
        $resultat = $newsletter->send($copie, [$destinataire], true);
        return is_wp_error($resultat) ? $resultat->get_error_message() : true;
    }

    private function notifier($sujet, $texte) {
        $adresse = $this->reglages()['email_test'];
        if (is_email($adresse)) {
            wp_mail($adresse, '[Newsletter LabFab] ' . $sujet, $texte);
        }
    }

    function enregistrer_reglages(array $valeurs) {
        $defaut = self::reglages_par_defaut();
        $propre = [
            'actif' => !empty($valeurs['actif']),
            'envoi_auto' => !empty($valeurs['envoi_auto']),
            'jour_preparation' => min(28, max(1, (int) ($valeurs['jour_preparation'] ?? $defaut['jour_preparation']))),
            'jour_envoi' => min(28, max(1, (int) ($valeurs['jour_envoi'] ?? $defaut['jour_envoi']))),
            'heure_envoi' => min(23, max(0, (int) ($valeurs['heure_envoi'] ?? $defaut['heure_envoi']))),
            'email_test' => sanitize_email($valeurs['email_test'] ?? ''),
            'sujet' => sanitize_text_field($valeurs['sujet'] ?? ''),
            'template_id' => isset($valeurs['template_id']) ? max(0, (int) $valeurs['template_id']) : (int) $this->reglages()['template_id'],
            // Texte brut gardé tel quel : il est échappé au moment de construire la lettre.
            'edito' => trim(str_replace("\r\n", "\n", wp_check_invalid_utf8((string) ($valeurs['edito'] ?? '')))),
        ];
        update_option(self::OPTION_REGLAGES, $propre, false);
        $this->oublier_contenu();
        return $propre;
    }

    /**
     * Essaie de lire les dates de tous les événements et dit, pour chacun, comment ça s'est passé.
     */
    function diagnostic() {
        $lignes = [];
        $posts = get_posts(['post_type' => LabFab_NL_Source::TYPE_EVENEMENT, 'post_status' => 'publish', 'posts_per_page' => -1]);
        foreach ($posts as $post) {
            $ligne = ['id' => $post->ID, 'titre' => LabFab_NL_Contenu::texte_brut(get_the_title($post)),
                'methode' => '', 'resultat' => '', 'erreur' => ''];
            try {
                $ics = LabFab_NL_Source::calendrier($post->ID);
                $ligne['methode'] = LabFab_NL_Source::$methode;
                if ($ics === null) {
                    $ligne['resultat'] = 'sans date';
                } else {
                    $lu = LabFab_NL_Contenu::lire_ics($ics, wp_timezone());
                    $ligne['resultat'] = $lu
                        ? implode(', ', array_filter(LabFab_NL_Contenu::affichage_dates($lu))) . ($lu['lieu'] ? ' — ' . $lu['lieu'] : '')
                        : 'fichier calendrier illisible';
                }
            } catch (Exception $e) {
                $ligne['erreur'] = $e->getMessage();
            }
            $lignes[] = $ligne;
        }
        // Détails pour comprendre d'où viennent les dates : un événement daté (l'Atelier Presse DIY s'il existe)
        $exemple = null;
        foreach ($posts as $post) {
            if ($post->ID === 1993 || ($exemple === null && $lignes && LabFab_NL_Source::dates_en_base($post->ID))) {
                $exemple = $post;
            }
        }
        $exemple = $exemple ?? ($posts[0] ?? null);
        return [
            'lignes' => $lignes,
            'champs_utilises' => LabFab_NL_Source::$base_champs,
            'base_trouvees' => LabFab_NL_Source::$base_trouvees,
            'exemple' => $exemple ? ['id' => $exemple->ID, 'titre' => LabFab_NL_Contenu::texte_brut(get_the_title($exemple))]
                + LabFab_NL_Source::details($exemple->ID) : null,
        ];
    }

    // ------------------------------------------------------------------ Administration

    function admin_menu() {
        add_submenu_page('newsletter_main_index', 'LabFab automatique', 'LabFab automatique',
            'manage_options', self::PAGE, [$this, 'page']);
    }

    function newsletter_menu() {
        $this->add_newsletters_menu_page('LabFab automatique', '?page=' . self::PAGE);
    }

    function page() {
        if (!current_user_can('manage_options')) {
            wp_die('Accès refusé.');
        }
        $avis = [];
        $apercu = null;
        $diagnostic = null;
        $action = isset($_POST['labfab_action']) ? sanitize_key($_POST['labfab_action']) : '';
        $mois = isset($_POST['mois']) && preg_match('/^\d{4}-\d{2}$/', $_POST['mois'])
            ? $_POST['mois'] : current_datetime()->modify('first day of next month')->format('Y-m');

        if ($action) {
            check_admin_referer('labfab_newsletter');
            // Le template choisi avec l'aperçu ou la préparation à la main est enregistré aussitôt
            if ($action !== 'enregistrer' && isset($_POST['reglages']['template_id'])) {
                $this->enregistrer_reglages(['template_id' => (int) $_POST['reglages']['template_id']] + $this->reglages());
            }
            if ($action === 'enregistrer') {
                $this->enregistrer_reglages(wp_unslash($_POST['reglages'] ?? []));
                $avis[] = ['success', 'Réglages enregistrés.'];
            } elseif ($action === 'apercu') {
                $apercu = ['contenu' => null, 'doute' => '', 'lettre' => null, 'erreur' => ''];
                try {
                    $apercu['contenu'] = $this->contenu($mois);
                } catch (Exception $e) {
                    $apercu['doute'] = $e->getMessage();
                }
                try {
                    $apercu['lettre'] = $this->construire($mois);
                } catch (Exception $e) {
                    $apercu['erreur'] = $e->getMessage();
                }
            } elseif ($action === 'diagnostic') {
                $diagnostic = $this->diagnostic();
            } elseif ($action === 'reessayer') {
                LabFab_NL_Source::reinitialiser();
                $diagnostic = $this->diagnostic();
            } elseif ($action === 'brouillon' || $action === 'programmer') {
                $entree = $this->preparer($mois, $action, 'manuel');
                $avis[] = [$entree['resultat'] === 'erreur' ? 'error' : ($entree['resultat'] === 'rien' ? 'warning' : 'success'),
                    $entree['message']];
            }
        }

        include LABFAB_NL_DIR . '/admin/page.php';
    }
}
