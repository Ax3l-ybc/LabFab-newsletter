<?php
/*
 * Name: LabFab – Voir dans le navigateur
 * Section: header
 * Description: Bandeau noir avec le lien vers la version en ligne
 */
defined('ABSPATH') || exit;
/** @var array $options */
/** @var array $context */
/** @var array $out */

$options = array_merge(LabFab_NL_Blocs::defauts(['texte' => 'Voir cette newsletter dans votre navigateur']), $options);
?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
  <td align="center" bgcolor="#000000" style="padding:8px 24px;text-align:center;background:#000000;border-radius:0 0 6px 6px;">
    <a href="{email_url}" style="font-family:<?php echo LabFab_NL_Blocs::POLICE; ?>;font-weight:300;font-size:14px;line-height:1.5;color:#ffffff;text-decoration:underline;"><?php echo esc_html($options['texte']); ?></a>
  </td>
</tr></table>
