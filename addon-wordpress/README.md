# Addon WordPress « Newsletter LabFab automatique »

Extension pour **The Newsletter Plugin**, à installer sur le WordPress de labfab.fr. Elle s'appuie sur **votre template** de **Newsletter → Templates**, celui que vous modifiez par blocs, et fait tout le travail **dans WordPress** :

1. **Le 25 de chaque mois**, elle copie le template et le **règle pour le mois suivant** : mois de l'en-tête, titres, période des blocs de contenu. Ensuite, The Newsletter Plugin **recalcule tous les blocs** avec leur propre code.
2. Elle crée la lettre dans **Newsletter → Newsletters** et la **programme pour le 28 du mois à 9 h**, juste avant le début du mois de la lettre.
3. Elle vous envoie **un exemplaire de test** et un mail récapitulatif, avec le lien pour relire, modifier ou annuler la lettre.
4. **Le 28**, The Newsletter Plugin l'envoie à toutes les abonné·es confirmé·es, avec les liens de désinscription et les statistiques habituelles.

S'il ne s'est rien passé le mois précédent et que rien n'est prévu, aucune lettre n'est créée et vous recevez un mail « Pas de newsletter pour … ».

Les jours, l'heure, l'objet, le logo et l'adresse de test sont réglables. Si le jour d'envoi vient **après** le jour de préparation (par ex. 25 puis 28), la lettre part à la fin du mois en cours. S'il vient **avant** (par ex. 25 puis 1), elle part au début du mois de la lettre.

**Envoi automatique ou non** : avec la case **« Envoyer automatiquement »** décochée, l'addon prépare quand même la lettre et vous envoie le test, mais la laisse en **brouillon**. C'est vous qui l'envoyez depuis Newsletter → Newsletters.

## Le template et l'addon

La mise en page vient **entièrement du template** : l'ordre des blocs, les textes, les images et le design se modifient dans l'éditeur par blocs de Newsletter → Templates, comme d'habitude. L'addon ne fait que **régler le template pour le mois de la lettre** avant de faire recalculer ses blocs.

**Des mots-clés à écrire dans les champs des blocs du template :**

| Mot-clé | Remplacé par (lettre de décembre 2026) |
|---|---|
| `{mois}` / `{annee}` | « décembre » / « 2026 ». Par exemple, la date de l'en-tête : `{mois} {annee}` |
| `{mois_precedent}` | « novembre », pour un titre « Ce qui s'est passé en {mois_precedent} » |
| `{edito}` | L'édito saisi dans Newsletter → LabFab automatique, à mettre dans un bloc texte |
| `{debut_mois}` / `{fin_mois}` | 2026-12-01 / 2026-12-31 |
| `{debut_mois_precedent}` / `{fin_mois_precedent}` | 2026-11-01 / 2026-11-30 |

**L'en-tête des blocs lfnb** (`lfnb-header`) : si sa date est écrite à la main (« novembre 2026 »), l'addon la remplace automatiquement par le mois de la lettre. Pour un autre texte, utilisez les mots-clés, par exemple `Hiver {annee}`.

**Les périodes des blocs de contenu** (bloc « Articles (requête) » de l'extension LabFab – Blocs Newsletter) : l'addon règle leur période sur **« custom »** et remplit `date_from` / `date_to` avec **le premier et le dernier jour du mois de la lettre**. Les autres périodes du bloc (« upcoming », « this_month », « next_month ») partent de la date du jour, pas du mois de la lettre. Pour un bloc qui doit montrer le mois précédent, écrivez `{debut_mois_precedent}` et `{fin_mois_precedent}` dans ses dates.

**Attention : ce bloc ne filtre par période que les événements.** Les articles (type « post ») sont toujours les plus récents, quelle que soit la période. Pour la rubrique « À venir », réglez donc ses types de contenu sur `evenement` seulement. Sinon, un ancien article comme « Portes ouvertes Fablab » peut s'y glisser.

**L'objet du mail** se règle dans Newsletter → LabFab automatique (`{mois}` et `{annee}` acceptés). S'il est vide, c'est l'objet du template qui est utilisé.

## Installation

Il faut être **administrateur·rice** du WordPress et avoir **The Newsletter Plugin** (version 8 ou plus récente) installé et activé.

1. Téléchargez **`newsletter-labfab.zip`** (dans ce dossier, sur GitHub : cliquez sur le fichier, puis sur le bouton de téléchargement).
2. Dans WordPress : **Extensions → Ajouter une extension → Téléverser une extension**, choisissez le ZIP, puis **Installer maintenant** et **Activer**.
3. Ouvrez **Newsletter → LabFab automatique**.
4. Dans « Aperçu et préparation à la main », choisissez votre **template** dans la liste, puis cliquez sur **Voir l'aperçu** : le template est enregistré et vous voyez la lettre du mois prochain. Dans les réglages, vérifiez l'**adresse de test**.
5. Quand tout vous convient, cochez **Préparer automatiquement la lettre chaque mois**, et, si vous le souhaitez, **Envoyer automatiquement la lettre**. Puis enregistrez.

À l'installation, les deux cases sont **décochées** : rien n'est préparé ni envoyé tant que vous ne les avez pas cochées.

### Premier essai conseillé

Avant d'activer l'automatisation :
1. Cliquez sur **Créer un brouillon** : la lettre apparaît dans Newsletter → Newsletters, sans être envoyée.
2. Ouvrez-la et envoyez-vous un test avec le bouton **Test** du plugin.
3. Vérifiez l'affichage, les liens et le lien de désinscription, puis supprimez ce brouillon.

## Au quotidien

| Je veux… | Comment |
|---|---|
| Relire la lettre programmée | Le mail récapitulatif contient le lien « Relire, modifier ou annuler » |
| **Annuler** l'envoi | Newsletter → Newsletters → ouvrir la lettre → **Pause**, ou la supprimer. Elle ne sera pas recréée automatiquement |
| Ajouter un **édito** | Newsletter → LabFab automatique → champ « Édito de la prochaine lettre », **avant le 25**. Il remplace `{edito}` dans le template, puis il est vidé une fois la lettre programmée |
| Changer la mise en page | Newsletter → Templates → modifier le template choisi : les lettres suivantes en tiendront compte |
| Refaire la lettre après une annulation | Bouton **Préparer et programmer l'envoi** |
| Voir ce qui s'est passé les mois précédents | Tableau **Historique** en bas de la page |

## Sécurités

- **Pas de double envoi** : l'addon refuse de programmer une lettre si une lettre du même mois est déjà en attente dans The Newsletter Plugin.
- **En cas d'erreur** (pas de template choisi, template supprimé…), rien n'est créé, vous recevez un mail, et l'addon réessaie le lendemain.
- **Pas de lettre s'il n'y a rien** : l'addon vérifie de son côté les articles et les événements (mêmes règles que le programme Python). Si rien ne s'est passé le mois précédent et que rien n'est prévu, il ne crée pas de lettre.
- **Contenu non vérifié** : si l'addon n'arrive pas à lire les dates des événements, il prépare quand même la lettre à partir du template, mais la laisse **en brouillon** au lieu de la programmer, avec un avertissement.
- **Préparation en retard** : si la date d'envoi est déjà passée, la lettre est créée en brouillon au lieu de partir.
- Le formulaire de réglages est réservé aux administrateur·rices et protégé contre les envois de formulaire frauduleux.

## Bon à savoir

- **Les tâches programmées de WordPress se déclenchent lors des visites du site.** Si personne ne visite le site un jour donné, la préparation est décalée à la visite suivante. The Newsletter Plugin fonctionne de la même façon pour ses envois.
- **Les dates des événements** (pour la règle « pas de lettre s'il n'y a rien » et le récapitulatif) sont lues **directement dans les champs de l'extension Agenda LABFAB** (`_evenement_date_type`, `_evenement_dates`, `_evenement_recurrence`, `_evenement_horaires`, `_evenement_lieu`, `_evenement_antennes`), exactement comme les blocs de la lettre. Quand l'extension LabFab – Blocs Newsletter est active, l'addon utilise même ses fonctions. Sans ces champs, il se rabat sur l'export calendrier du thème (`/wp-json/labfab/v1/ics`), qu'il interroge **de l'intérieur de WordPress**, sans passer par le réseau, car l'hébergeur de labfab.fr bloque les requêtes du site vers lui-même (erreur 503). Si cette lecture interne ne marche pas, il essaie l'adresse publique, puis l'adresse locale du serveur, et en dernier recours il cherche les dates directement dans les champs de l'événement enregistrés dans la base de données. Sur labfab.fr, c'est la lecture des champs de l'extension agenda qui sert. Le bouton **Tester la lecture des dates** montre, pour chaque événement, la date lue et la méthode utilisée.
- **Ce blocage de l'hébergeur peut aussi gêner les tâches programmées de WordPress**, dont les envois de The Newsletter Plugin. Vérifiez **Newsletter → System → Scheduler** : si le plugin y signale un problème, demandez à l'hébergeur d'autoriser les requêtes de bouclage, ou d'ajouter une tâche cron qui appelle `wp-cron.php` toutes les 5 minutes.
- **L'addon dépend de The Newsletter Plugin.** Il s'appuie sur la base prévue par l'éditeur pour les extensions, mais ce n'est pas une extension officielle. Après une **mise à jour majeure** du plugin, faites un aperçu et un brouillon de test pour vérifier que tout fonctionne.
- **Le logo du template** doit être une image PNG : Gmail et Outlook n'affichent pas le SVG. Une version PNG du logo allongé est dans ce dépôt : `assets/logo-labfab-long.png`, à l'adresse `https://raw.githubusercontent.com/Ax3l-ybc/LabFab-newsletter/main/assets/logo-labfab-long.png`. Il ne contacte pas les serveurs de l'éditeur du plugin.
- **Si vous désinstallez l'addon**, ses réglages et son historique sont effacés. Les lettres déjà créées restent dans The Newsletter Plugin.

## Organisation du code

| Fichier | Rôle |
|---|---|
| `newsletter-labfab/labfab.php` | Point d'entrée : démarre l'addon quand The Newsletter Plugin est chargé |
| `newsletter-labfab/includes/class-contenu.php` | Règles de sélection et mise en forme (équivalent de `newsletter/contenu.py`) |
| `newsletter-labfab/includes/class-source.php` | Lecture des articles, des événements et de leurs dates dans WordPress |
| `newsletter-labfab/includes/class-addon.php` | Tâche quotidienne, réglage du template pour le mois, création et programmation de la lettre, test, notifications |
| `newsletter-labfab/admin/page.php` | Page Newsletter → LabFab automatique |
| `tests/` | Tests (voir ci-dessous) |

## Tests

```bash
php addon-wordpress/tests/comparer.php
```
Compare le choix du contenu par l'addon et par le programme Python, sur 9 mois de vraies données du site : tout doit être « IDENTIQUE ».

```bash
php addon-wordpress/tests/simulation.php
```
Simule WordPress et The Newsletter Plugin, avec un template comme celui du LabFab, pour vérifier tout le fonctionnement : réglage du template pour le mois (mots-clés, périodes), tâche quotidienne, programmation, test, absence de doublon, annulation, contenu non vérifié, erreurs, page d'administration.

```bash
php addon-wordpress/tests/source.php
```
Vérifie la lecture des dates des événements : lecture interne, repli sur le réseau, lecture dans les champs de l'événement (différents formats de date), erreurs, export calendrier qui arrête PHP.

Pour rafraîchir l'instantané des données du site (`tests/donnees-labfab.json`) :

```bash
python3 addon-wordpress/tests/exporter_donnees.py addon-wordpress/tests
```

**Si vous modifiez les règles du programme Python**, reportez le changement dans l'addon, puis relancez `comparer.php`.

## Refaire le ZIP

```bash
cd addon-wordpress && rm -f newsletter-labfab.zip && zip -r newsletter-labfab.zip newsletter-labfab
```
