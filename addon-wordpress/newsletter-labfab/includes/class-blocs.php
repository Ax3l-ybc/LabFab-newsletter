<?php
/**
 * Blocs LabFab pour l'éditeur de The Newsletter Plugin.
 *
 * Chaque dossier de blocs/ est un bloc (block.php pour l'affichage, options.php pour ses réglages
 * dans l'éditeur). Cette classe les enregistre et regroupe ce qu'ils ont en commun : le mois de la
 * lettre, son contenu, et les éléments graphiques (cartes, pastilles, boutons) repris de la trame
 * « La lettre du LabFab ».
 *
 * Quand l'addon prépare la lettre d'un mois, il fait recalculer les blocs avec le contexte
 * ['type' => 'labfab', 'labfab_mois' => 'AAAA-MM']. Dans l'éditeur, sans ce contexte, les blocs
 * montrent la lettre du mois prochain.
 */

defined('ABSPATH') || exit;

class LabFab_NL_Blocs {

    const POLICE = "'VG5000',Arial,Helvetica,sans-serif";
    const FOND = '#f4f4f0';
    const LOGO = 'https://raw.githubusercontent.com/Ax3l-ybc/LabFab-newsletter/main/assets/logo-labfab-long.png';

    /** Mise en page utilisée quand aucune lettre modèle n'est choisie. */
    const PAR_DEFAUT = ['labfab-navigateur', 'labfab-entete', 'labfab-edito', 'labfab-passe', 'labfab-a-venir', 'labfab-texte', 'labfab-pied'];

    static function enregistrer() {
        foreach (glob(LABFAB_NL_DIR . '/blocs/*', GLOB_ONLYDIR) as $dossier) {
            if (class_exists('NewsletterComposer') && method_exists('NewsletterComposer', 'register_block')) {
                NewsletterComposer::register_block($dossier);
            } elseif (class_exists('TNP_Composer')) {
                TNP_Composer::register_block($dossier);
            }
        }
    }

    /** Réglages communs à tous les blocs LabFab (enrobage du plugin : marges nulles, fond beige). */
    static function defauts(array $propres) {
        return array_merge([
            'block_padding_top' => 0,
            'block_padding_bottom' => 0,
            'block_padding_left' => 0,
            'block_padding_right' => 0,
            'block_background' => self::FOND,
        ], $propres);
    }

    /** Mois de la lettre (AAAA-MM) : celui que l'addon prépare, sinon le mois prochain. */
    static function mois(array $context) {
        if (!empty($context['labfab_mois']) && preg_match('/^\d{4}-\d{2}$/', $context['labfab_mois'])) {
            return $context['labfab_mois'];
        }
        return current_datetime()->modify('first day of next month')->format('Y-m');
    }

    /** @return array|WP_Error Contenu de la lettre (voir LabFab_Newsletter_Addon::contenu()). */
    static function contenu(array $context) {
        if (!LabFab_Newsletter_Addon::$instance) {
            return new WP_Error('labfab', 'Addon LabFab non chargé.');
        }
        try {
            return LabFab_Newsletter_Addon::$instance->contenu(self::mois($context));
        } catch (Exception $e) {
            return new WP_Error('labfab', $e->getMessage());
        }
    }

    /** Remplace {mois}, {mois_precedent} et {annee} dans un texte de bloc. */
    static function remplacer($texte, array $context) {
        $p = LabFab_NL_Contenu::periode(self::mois($context));
        return strtr((string) $texte, [
            '{mois}' => LabFab_NL_Contenu::nom_mois($p['mois']),
            '{mois_precedent}' => LabFab_NL_Contenu::nom_mois($p['debut_passe']),
            '{annee}' => substr($p['mois'], 0, 4),
        ]);
    }

    // ------------------------------------------------------------ Éléments graphiques

    static function bouton($url, $libelle) {
        return '<a href="' . esc_url($url) . '" style="display:inline-block;background:#000000;color:#ffffff;font-family:' . self::POLICE
            . ';font-size:14px;line-height:20px;letter-spacing:1.6px;text-transform:uppercase;text-decoration:none;padding:6px 12px;border-radius:6px;">&#9654; '
            . esc_html($libelle) . '</a>';
    }

    static function pastille($texte) {
        return '<span style="display:inline-block;font-family:' . self::POLICE . ';font-weight:300;font-size:14px;line-height:1.5;color:#000000;'
            . 'background:#ffffff;border:1px solid #000000;border-radius:3rem;padding:5px 6px;margin:0 4px 4px 0;">' . esc_html($texte) . '</span>';
    }

    /** Titre de rubrique encadré (« À VENIR EN DÉCEMBRE »). */
    static function titre_section($texte) {
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>'
            . '<td class="lf-px" align="left" style="padding:0 24px 24px 24px;text-align:left;">'
            . '<h2 style="display:inline-block;margin:0;text-transform:uppercase;font-family:' . self::POLICE . ';font-weight:400;font-size:24px;'
            . 'color:#000000;padding:10px 15px;border:1px solid #000000;border-radius:6px;line-height:1;background:#ffffff;">'
            . esc_html($texte) . '</h2></td></tr></table>';
    }

    /** Extrait sans adresses web brutes (« https://flic.kr/… »), qui encombrent les cartes. */
    static function extrait_propre($texte) {
        $texte = preg_replace('#\bhttps?://\S+#u', '', (string) $texte);
        $texte = preg_replace('/^[\s:;,\-–]+/u', '', $texte);
        return trim(preg_replace('/\s+/u', ' ', $texte));
    }

    /**
     * Carte d'un article ou d'un événement : image à gauche, texte à droite (l'un sous l'autre sur
     * téléphone).
     *
     * @param array $e Élément du contenu : titre, url, image_url, extrait, et selon le cas
     *                 lieu, date_affichee, horaires (événements) ou categorie, publie_le (articles).
     */
    static function carte(array $e, array $o) {
        $est_evenement = isset($e['date_affichee']);
        $pastille = $est_evenement ? ($e['lieu'] ?? '') : ($e['categorie'] ?? '');
        if ($est_evenement) {
            $date = $e['date_affichee'] . (!empty($e['horaires']) ? ' · ' . $e['horaires'] : '');
        } else {
            $date = $e['publie_le'] ?? '';
        }
        $extrait = ($o['afficher_extrait'] ?? 'oui') === 'oui' ? self::extrait_propre($e['extrait'] ?? '') : '';
        $petit = 'font-family:' . self::POLICE . ';font-weight:300;font-size:14px;line-height:1.5;color:#000000;text-align:left;';

        $html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>'
            . '<td class="lf-px" align="left" style="padding:0 24px 24px 24px;text-align:left;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate;"><tr>'
            . '<td class="lf-carte" style="border:1px solid #000000;border-radius:6px;background:#ffffff;box-shadow:5px 5px 0 #000000;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>';
        if (!empty($e['image_url'])) {
            $html .= '<td class="lf-stack lf-img-cell" width="220" valign="top" style="padding:12px;">'
                . '<a href="' . esc_url($e['url']) . '" style="text-decoration:none;">'
                . '<img src="' . esc_url($e['image_url']) . '" width="196" alt="' . esc_attr($e['titre']) . '" class="lf-img" '
                . 'style="display:block;width:196px;max-width:100%;height:auto;border:1px solid #000000;border-radius:6px;"></a></td>';
        }
        $html .= '<td class="lf-stack lf-txt" valign="top" align="left" style="padding:12px;text-align:left;">';
        if ($pastille !== '' && $pastille !== null) {
            $html .= '<p style="margin:5px 0 10px 0;text-align:left;">' . self::pastille($pastille) . '</p>';
        }
        $html .= '<h2 style="margin:0 0 8px 0;font-family:' . self::POLICE . ';font-weight:normal;font-size:20px;line-height:1.25;color:#000000;text-align:left;">'
            . '<a href="' . esc_url($e['url']) . '" style="color:#000000;text-decoration:none;">' . esc_html($e['titre']) . '</a></h2>';
        if ($date !== '') {
            $html .= '<p style="margin:0 0 8px 0;' . $petit . '">' . esc_html($date) . '</p>';
        }
        if ($extrait !== '') {
            $html .= '<p style="margin:0 0 16px 0;' . $petit . '">' . esc_html($extrait) . '</p>';
        }
        $html .= '<p style="margin:0;text-align:left;">' . self::bouton($e['url'], $o['bouton'] ?? 'Lire la suite') . '</p>'
            . '</td></tr></table></td></tr></table></td></tr></table>';
        return $html;
    }

    /** La lettre est-elle en train d'être préparée par l'addon (et non affichée dans l'éditeur) ? */
    static function en_preparation(array $context) {
        return ($context['type'] ?? '') === 'labfab';
    }

    /**
     * Bloc sans rien à afficher : dans la lettre préparée, il disparaît ($out['skip']) ; dans
     * l'éditeur, il reste visible avec une note, pour qu'on puisse le garder dans la lettre modèle.
     */
    static function vide(array $context, array &$out, $note) {
        if (self::en_preparation($context)) {
            $out['skip'] = true;
            return;
        }
        echo '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>'
            . '<td style="padding:12px 24px;font-family:Arial,sans-serif;font-size:13px;color:#777777;text-align:left;border:1px dashed #bbbbbb;">'
            . esc_html($note) . '</td></tr></table>';
    }

    /** Message visible seulement dans l'éditeur, quand le contenu n'a pas pu être lu. */
    static function erreur($message) {
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>'
            . '<td style="padding:12px 24px;font-family:Arial,sans-serif;font-size:14px;color:#b32d2e;text-align:left;">'
            . 'Bloc LabFab : ' . esc_html($message) . '</td></tr></table>';
    }

    /** Rubrique d'éléments (articles ou événements), utilisée par les blocs « passé » et « à venir ». */
    static function rubrique($titre, array $elements, array $o) {
        $html = ($o['afficher_titre'] ?? 'oui') === 'oui' ? self::titre_section($titre) : '';
        foreach (array_slice($elements, 0, max(1, (int) ($o['max'] ?? 6))) as $e) {
            $html .= self::carte($e, $o);
        }
        return $html;
    }
}
