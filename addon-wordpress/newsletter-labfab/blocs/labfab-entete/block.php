<?php
/*
 * Name: LabFab – En-tête
 * Section: header
 * Description: « La lettre du », mois de la lettre (automatique), logo et slogan
 */
defined('ABSPATH') || exit;
/** @var array $options */
/** @var array $context */
/** @var array $out */

$options = array_merge(LabFab_NL_Blocs::defauts([
    'titre' => 'La lettre du',
    'date' => '',
    'logo' => LabFab_NL_Blocs::LOGO,
    'logo_alt' => 'LabFab',
    'logo_lien' => 'https://labfab.fr',
    'slogan' => 'Réseau des Fab Labs de Rennes Métropole',
]), $options);
// Vide : le mois de la lettre, calculé automatiquement (« décembre 2026 »)
$date = trim($options['date']) !== '' ? LabFab_NL_Blocs::remplacer($options['date'], $context)
    : LabFab_NL_Blocs::remplacer('{mois} {annee}', $context);
$police = LabFab_NL_Blocs::POLICE;
?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
  <td class="lf-px lf-entete" align="left" style="padding:24px 24px 32px 24px;text-align:left;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
      <td valign="middle" align="left" style="text-align:left;">
        <h1 class="lf-h1" style="text-transform:uppercase;font-family:<?php echo $police; ?>;font-weight:400;font-size:32px;line-height:1.1;color:#000000;margin:0 0 16px 0;text-align:left;"><?php echo esc_html($options['titre']); ?></h1>
      </td>
      <td valign="middle" align="right" style="white-space:nowrap;padding:0 0 16px 12px;text-align:right;">
        <span class="lf-pastille-date" style="display:inline-block;text-transform:uppercase;font-family:<?php echo $police; ?>;font-weight:400;color:#000000;border:1px solid #000000;border-radius:5rem;line-height:1;background:#ffffff;font-size:20px;padding:5px 10px;"><?php echo esc_html($date); ?></span>
      </td>
    </tr></table>
    <a href="<?php echo esc_url($options['logo_lien']); ?>" style="text-decoration:none;"><img src="<?php echo esc_url($options['logo']); ?>" width="552" alt="<?php echo esc_attr($options['logo_alt']); ?>" style="display:block;width:552px;max-width:100%;height:auto;border:0;font-family:<?php echo $police; ?>;font-size:24px;letter-spacing:1.6px;text-transform:uppercase;color:#000000;"></a>
    <?php if (trim($options['slogan']) !== '') : ?>
    <div style="font-family:<?php echo $police; ?>;font-weight:300;font-size:14px;line-height:1.5;color:#000000;padding-top:12px;text-align:left;"><?php echo esc_html($options['slogan']); ?></div>
    <?php endif; ?>
  </td>
</tr></table>
