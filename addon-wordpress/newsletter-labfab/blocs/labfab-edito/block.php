<?php
/*
 * Name: LabFab – Édito
 * Section: content
 * Description: L'édito saisi dans Newsletter → LabFab automatique (masqué s'il est vide)
 */
defined('ABSPATH') || exit;
/** @var array $options */
/** @var array $context */
/** @var array $out */
$options = array_merge(LabFab_NL_Blocs::defauts(['texte' => '']), $options);
// Texte propre au bloc, sinon l'édito des réglages de l'addon
$texte = trim($options['texte']) !== '' ? $options['texte']
    : (LabFab_Newsletter_Addon::$instance ? LabFab_Newsletter_Addon::$instance->reglages()['edito'] : '');
if (trim($texte) === '') {
    LabFab_NL_Blocs::vide($context, $out, 'LabFab – Édito : vide pour l\'instant (saisissez-le dans Newsletter → LabFab automatique), masqué dans la lettre.');
    return;
}
?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
  <td class="lf-px" align="left" style="padding:0 24px 24px 24px;text-align:left;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate;"><tr>
      <td style="border:1px solid #000000;border-radius:6px;background:#ffffff;padding:16px;font-family:<?php echo LabFab_NL_Blocs::POLICE; ?>;font-weight:300;font-size:16px;line-height:1.5;color:#000000;text-align:left;">
        <?php echo LabFab_NL_Contenu::edito_en_html(LabFab_NL_Blocs::remplacer($texte, $context)); ?>
      </td>
    </tr></table>
  </td>
</tr></table>
