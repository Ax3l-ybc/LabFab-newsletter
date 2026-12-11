# Addon WordPress « Newsletter LabFab automatique »

Extension pour **The Newsletter Plugin**, à installer sur le WordPress de labfab.fr. Elle fait tout le travail **dans WordPress**, sans GitHub ni PC :

1. **Le 25 de chaque mois**, elle prépare la lettre du mois suivant à partir des articles et des événements du site. Elle applique les mêmes règles que le programme Python du dépôt.
2. Elle crée la lettre dans **Newsletter → Newsletters** et la **programme pour le 28 du mois à 9 h**, juste avant le début du mois de la lettre.
3. Elle vous envoie **un exemplaire de test** et un mail récapitulatif, avec le lien pour relire ou annuler la lettre.
4. **Le 28**, The Newsletter Plugin l'envoie à toutes les abonné·es confirmé·es, avec les liens de désinscription et les statistiques habituelles.

S'il ne s'est rien passé le mois précédent et que rien n'est prévu, aucune lettre n'est créée et vous recevez un mail « Pas de newsletter pour … ».

Les jours, l'heure, l'objet, le logo et l'adresse de test sont réglables. Si le jour d'envoi vient **après** le jour de préparation (par ex. 25 puis 28), la lettre part à la fin du mois en cours. S'il vient **avant** (par ex. 25 puis 1), elle part au début du mois de la lettre.

**Envoi automatique ou non** : avec la case **« Envoyer automatiquement »** décochée, l'addon prépare quand même la lettre et vous envoie le test, mais la laisse en **brouillon**. C'est vous qui l'envoyez depuis Newsletter → Newsletters.

## Une lettre faite de blocs

La lettre est construite avec **l'éditeur par blocs** de The Newsletter Plugin, dans le style de la trame « La lettre du LabFab » (fond beige, cartes noires et blanches, police VG5000). L'addon ajoute à l'éditeur ses propres blocs, qui **se remplissent tout seuls** :

| Bloc | Contenu |
|---|---|
| **LabFab – Voir dans le navigateur** | Bandeau noir avec le lien vers la version en ligne |
| **LabFab – En-tête** | « La lettre du », **mois de la lettre calculé automatiquement**, logo, slogan |
| **LabFab – Édito** | L'édito saisi dans Newsletter → LabFab automatique (masqué s'il est vide) |
| **LabFab – Ce qui s'est passé** | Articles du mois précédent, ou à défaut les événements qui ont eu lieu (masqué s'il n'y a rien) |
| **LabFab – À venir** | Événements du mois, avec leurs vraies dates, horaires et lieux |
| **LabFab – Titre de rubrique** | Titre encadré libre |
| **LabFab – Texte et bouton** | Paragraphe avec bouton (présentation du réseau, appel à participer…) |
| **LabFab – Pied de page** | Bandeau noir avec les liens personnels de désinscription et de version en ligne |

Dans les titres et les textes, `{mois}`, `{mois_precedent}` et `{annee}` sont remplacés automatiquement.

**Par défaut**, l'addon utilise ces blocs dans cet ordre : bandeau, en-tête, édito, Ce qui s'est passé, À venir, présentation du réseau, pied de page.

**Pour personnaliser la lettre** (ordre des blocs, textes, blocs en plus, comme une image ou un texte libre) :
1. Dans **Newsletter → Newsletters**, créez une newsletter avec l'**éditeur par blocs** et composez-la avec les blocs « LabFab – … » et les autres blocs du plugin. Dans l'éditeur, une rubrique vide reste visible avec une note grisée : elle ne sera masquée que dans la lettre préparée.
2. Enregistrez-la, sans l'envoyer : ce sera votre **lettre modèle**.
3. Dans **Newsletter → LabFab automatique → Réglages**, choisissez-la dans **Lettre modèle**.

Chaque mois, l'addon copie la lettre modèle et recalcule ses blocs pour le bon mois. La lettre préparée reste modifiable dans l'éditeur par blocs avant son envoi : si elle est déjà programmée, mettez-la d'abord en **Pause**.

## Installation

Il faut être **administrateur·rice** du WordPress et avoir **The Newsletter Plugin** (version 8 ou plus récente) installé et activé.

1. Téléchargez **`newsletter-labfab.zip`** (dans ce dossier, sur GitHub : cliquez sur le fichier, puis sur le bouton de téléchargement).
2. Dans WordPress : **Extensions → Ajouter une extension → Téléverser une extension**, choisissez le ZIP, puis **Installer maintenant** et **Activer**.
3. Ouvrez **Newsletter → LabFab automatique**.
4. Vérifiez les réglages, en particulier l'**adresse de test**. Cliquez sur **Voir l'aperçu** pour contrôler la lettre du mois prochain.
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
| Ajouter un **édito** | Newsletter → LabFab automatique → champ « Édito de la prochaine lettre », **avant le 25**. Il est vidé une fois la lettre programmée |
| Refaire la lettre après une annulation | Bouton **Préparer et programmer l'envoi** |
| Voir ce qui s'est passé les mois précédents | Tableau **Historique** en bas de la page |

## Sécurités

- **Pas de double envoi** : l'addon refuse de programmer une lettre si une lettre du même mois est déjà en attente dans The Newsletter Plugin.
- **En cas d'erreur** (par exemple le site qui ne répond pas), rien n'est créé, vous recevez un mail, et l'addon réessaie le lendemain.
- **Préparation en retard** : si la date d'envoi est déjà passée, la lettre est créée en brouillon au lieu de partir.
- Le formulaire de réglages est réservé aux administrateur·rices et protégé contre les envois de formulaire frauduleux.

## Bon à savoir

- **Les tâches programmées de WordPress se déclenchent lors des visites du site.** Si personne ne visite le site un jour donné, la préparation est décalée à la visite suivante. The Newsletter Plugin fonctionne de la même façon pour ses envois.
- **Les dates des événements** sont lues dans l'export calendrier du thème du site (`/wp-json/labfab/v1/ics`). L'addon l'interroge **de l'intérieur de WordPress**, sans passer par le réseau, car l'hébergeur de labfab.fr bloque les requêtes du site vers lui-même (erreur 503). Si cette lecture interne ne marche pas, il essaie l'adresse publique, puis l'adresse locale du serveur, et en dernier recours il cherche les dates directement dans les champs de l'événement enregistrés dans la base de données. Sur labfab.fr, c'est cette dernière méthode qui sert : le réseau est bloqué, et l'export calendrier du thème arrête la page quand on l'appelle de l'intérieur. Le bouton **Tester la lecture des dates** montre, pour chaque événement, la date lue et la méthode utilisée.
- **Ce blocage de l'hébergeur peut aussi gêner les tâches programmées de WordPress**, dont les envois de The Newsletter Plugin. Vérifiez **Newsletter → System → Scheduler** : si le plugin y signale un problème, demandez à l'hébergeur d'autoriser les requêtes de bouclage, ou d'ajouter une tâche cron qui appelle `wp-cron.php` toutes les 5 minutes.
- **L'addon dépend de The Newsletter Plugin.** Il s'appuie sur la base prévue par l'éditeur pour les extensions, mais ce n'est pas une extension officielle. Après une **mise à jour majeure** du plugin, faites un aperçu et un brouillon de test pour vérifier que tout fonctionne.
- **Les lettres chargent deux éléments extérieurs** : le logo, depuis GitHub (adresse modifiable dans le bloc En-tête), et la police VG5000, depuis labfab.fr. Gmail et Outlook ignorent cette police et affichent de l'Arial. Il ne contacte pas les serveurs de l'éditeur du plugin.
- **Si vous désinstallez l'addon**, ses réglages et son historique sont effacés. Les lettres déjà créées restent dans The Newsletter Plugin.

## Organisation du code

| Fichier | Rôle |
|---|---|
| `newsletter-labfab/labfab.php` | Point d'entrée : démarre l'addon quand The Newsletter Plugin est chargé |
| `newsletter-labfab/includes/class-contenu.php` | Règles de sélection et mise en forme (équivalent de `newsletter/contenu.py`) |
| `newsletter-labfab/includes/class-source.php` | Lecture des articles, des événements et de leurs dates dans WordPress |
| `newsletter-labfab/includes/class-addon.php` | Tâche quotidienne, création et programmation de la lettre, test, notifications |
| `newsletter-labfab/includes/class-blocs.php` | Enregistrement des blocs, et éléments communs (cartes, pastilles, boutons) |
| `newsletter-labfab/blocs/labfab-…/` | Un dossier par bloc : `block.php` (affichage), `options.php` (réglages dans l'éditeur) |
| `newsletter-labfab/admin/page.php` | Page Newsletter → LabFab automatique |
| `newsletter-labfab/templates/lettre.php` | Ancien modèle fixe, utilisé seulement si l'éditeur par blocs du plugin n'est pas disponible |
| `tests/` | Tests (voir ci-dessous) |

## Tests

```bash
php addon-wordpress/tests/comparer.php
```
Compare l'addon au programme Python sur 9 mois de vraies données du site (contenu choisi et lettre produite) : tout doit être « IDENTIQUE ».

```bash
php addon-wordpress/tests/simulation.php
```
Simule WordPress et The Newsletter Plugin pour vérifier tout le fonctionnement : tâche quotidienne, programmation, test, absence de doublon, annulation, erreurs, page d'administration.

```bash
php addon-wordpress/tests/source.php
```
Vérifie la lecture des dates des événements : lecture interne, repli sur le réseau, lecture dans les champs de l'événement (différents formats de date), erreurs, export calendrier qui arrête PHP.

```bash
php addon-wordpress/tests/blocs.php
```
Simule le moteur de blocs de The Newsletter Plugin et vérifie les lettres construites par blocs : mois automatique, rubriques masquées, liens de désinscription, lettre modèle recalculée pour un autre mois, bloc qui demande de ne pas envoyer.

Pour rafraîchir l'instantané des données du site (`tests/donnees-labfab.json`) :

```bash
python3 addon-wordpress/tests/exporter_donnees.py addon-wordpress/tests
```

**Si vous modifiez `templates/template.html` ou les règles du programme Python**, reportez le changement dans l'addon, puis relancez `comparer.php`.

## Refaire le ZIP

```bash
cd addon-wordpress && rm -f newsletter-labfab.zip && zip -r newsletter-labfab.zip newsletter-labfab
```
