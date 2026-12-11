<?php
/*
 * Name: LabFab – Texte et bouton
 * Section: content
 * Description: Paragraphe avec un bouton noir (édito, présentation du réseau…)
 */
defined('ABSPATH') || exit;
/** @var array $options */
/** @var array $context */
/** @var array $out */

$options = array_merge(LabFab_NL_Blocs::defauts([
    'texte' => 'Le LabFab réunit les Fab Labs et lieux de fabrication de Rennes et de sa métropole pour que chacun et chacune puisse apprendre, créer et réparer ensemble.',
    'bouton' => 'Le site du LabFab',
    'lien' => 'https://labfab.fr',
]), $options);
$texte = LabFab_NL_Blocs::remplacer($options['texte'], $context);
?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
  <td class="lf-px" align="left" style="padding:0 24px 24px 24px;text-align:left;">
    <?php if (trim($texte) !== '') : ?>
    <p style="margin:0;font-family:<?php echo LabFab_NL_Blocs::POLICE; ?>;font-weight:300;font-size:16px;line-height:1.5;color:#000000;text-align:left;"><?php echo nl2br(esc_html($texte)); ?></p>
    <?php endif; ?>
    <?php if (trim($options['bouton']) !== '' && trim($options['lien']) !== '') : ?>
    <p style="margin:16px 0 0 0;text-align:left;"><?php echo LabFab_NL_Blocs::bouton($options['lien'], $options['bouton']); ?></p>
    <?php endif; ?>
  </td>
</tr></table>
