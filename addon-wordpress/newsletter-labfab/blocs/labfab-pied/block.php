<?php
/*
 * Name: LabFab – Pied de page
 * Section: footer
 * Description: Bandeau noir avec les liens de désinscription et de version en ligne
 */
defined('ABSPATH') || exit;
/** @var array $options */
/** @var array $context */
/** @var array $out */

$options = array_merge(LabFab_NL_Blocs::defauts([
    'texte' => 'Vous recevez cet e-mail car vous êtes inscrit·e à la newsletter du LabFab.',
    'desinscription' => 'Se désinscrire',
    'navigateur' => 'Voir dans le navigateur',
]), $options);
$style = 'font-family:' . LabFab_NL_Blocs::POLICE . ';font-weight:300;font-size:14px;line-height:1.5;color:#ffffff;';
?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
  <td align="center" bgcolor="#000000" style="padding:24px;text-align:center;background:#000000;">
    <p style="margin:0;<?php echo $style; ?>text-align:center;">
      <?php echo esc_html($options['texte']); ?><br>
      <!-- Balises remplacées par The Newsletter Plugin à l'envoi, avec le lien personnel de chaque abonné·e -->
      <a href="{unsubscription_url}" style="<?php echo $style; ?>text-decoration:underline;padding:0 12px;"><?php echo esc_html($options['desinscription']); ?></a> |
      <a href="{email_url}" style="<?php echo $style; ?>text-decoration:underline;padding:0 12px;"><?php echo esc_html($options['navigateur']); ?></a>
    </p>
  </td>
</tr></table>
