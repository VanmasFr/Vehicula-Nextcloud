# Vehicula 1.2.0 pour Nextcloud

Gestion de plusieurs flottes, véhicules, entretiens, signalements, réservations, budgets et documents. Interface en français, anglais et allemand. Elle suit la langue du compte Nextcloud par défaut ; dans **Paramètres → Langue de l’interface**, chaque utilisateur peut choisir sa langue puis cliquer sur **Enregistrer**. Les autres langues utilisent l’anglais.

[English](README.md) · [Deutsch](README.de.md)

## Installation ou mise à jour

1. Utilisez Nextcloud **31 à 35**, avec une version de PHP compatible avec votre version de Nextcloud, au minimum PHP 8.1 (PHP 8.3 à 8.5 pour Nextcloud 35).
2. Pour mettre à jour la version 1.0.0, sauvegardez d’abord la base de données, la configuration et le stockage Nextcloud, puis désactivez Vehicula.
3. Décompressez l’archive et placez le dossier **vehicula** entier dans le répertoire d’applications personnalisées déjà déclaré sur votre instance, généralement **custom_apps/**. Remplacez l’ancien dossier lors d’une mise à jour. Avec Docker officiel, le chemin habituel est **/var/www/html/custom_apps/vehicula/**. Évitez un double dossier vehicula/vehicula.
4. Activez Vehicula depuis **Applications**. Si Nextcloud demande une mise à niveau, exécutez-la depuis son interface. En ligne de commande, depuis la racine Nextcloud avec le compte du serveur web, utilisez `php occ app:enable vehicula`, puis `php occ upgrade` si Nextcloud le demande.
5. Ouvrez Vehicula. Lors d’une installation neuve, chaque utilisateur peut créer sa première flotte depuis la barre latérale. Une invitation reçue doit être acceptée après connexion.

Les fichiers JavaScript et CSS sont déjà compilés. Aucun changement de code, installation de dépendances ou service supplémentaire propre à Vehicula n’est nécessaire. Les permissions de fichiers sont celles des autres applications de votre instance. Le paquet privé est non signé, destiné à une installation manuelle. L’accès à l’application peut également être limité par les groupes autorisés dans Nextcloud.

## Flottes et accès

Chaque compte peut créer plusieurs flottes et passer de l’une à l’autre dans la barre latérale. Le créateur possède tous les droits sur sa flotte. Être administrateur Nextcloud ne donne pas automatiquement accès aux nouvelles flottes privées.

Dans **Utilisateurs**, créez des rôles et cochez leurs permissions. Un membre peut avoir plusieurs rôles ; leurs permissions s’additionnent. La consultation, la création, la modification et la suppression sont séparées pour chaque type de donnée. La gestion de la flotte et de ses accès, la visibilité du budget, l’export et la réservation pour un autre membre ont chacun une permission distincte. Un gestionnaire des accès peut modifier les rôles ; ce droit doit donc être attribué à une personne de confiance.

Une invitation par adresse courriel vise un compte actif **existant sur la même instance**, avec une adresse unique. L’application ne crée pas de compte. L’invitation apparaît dans Vehicula et dans les notifications Nextcloud ; un courriel est également envoyé si la messagerie Nextcloud fonctionne. Le membre accepte après connexion. Les rôles peuvent être modifiés ensuite. Une sélection vide de véhicules donne accès à toute la flotte ; sinon le membre ne voit que les véhicules sélectionnés. La suppression du dernier véhicule attribué n’élargit pas automatiquement cet accès.

L’emprunteur proposé pour une nouvelle réservation est **Moi**. Les membres qui possèdent la permission **Réserver pour un autre membre** peuvent choisir un autre membre accepté ayant accès au véhicule. Le calendrier affiche l’emprunteur et conserve un titre facultatif. Le créateur reste enregistré séparément des modifications. Les dates de début et fin sont inclusives ; les réservations d’un véhicule ne peuvent pas se chevaucher.

### Transfert, calendrier et affichage

Si vous possédez les deux flottes, ouvrez la fiche du véhicule, choisissez **Transférer le véhicule**, sélectionnez la destination et confirmez. Les dépenses, le budget du véhicule, les réservations, l’historique et les fichiers avec leurs versions suivent le véhicule. Les droits de la destination s’appliquent. Une plaque déjà présente ou une réservation en cours ou à venir pour un emprunteur sans accès bloque le transfert.

Dans **Calendrier**, cliquez sur une catégorie pour la masquer ou la réafficher. Le filtre par emprunteur ou auteur limite la vue aux réservations. L’échéance et la réalisation d’un entretien apparaissent séparément si les dates diffèrent.

Utilisez **Colonnes** dans la liste des véhicules, les entretiens, les documents, les coûts par véhicule et les utilisateurs. Les choix sont conservés par compte dans ce navigateur. **Réinitialiser** rétablit l’affichage par défaut.

## Rapports, coûts et budgets

Un rapport unique permet de choisir deux dates, avec les raccourcis **ce mois** et **année en cours**. Il rassemble véhicules, coûts, dépenses, signalements et réservations ; la liste des entretiens est facultative. Les dépenses réelles des entretiens terminés restent comptées dans les coûts. Formats disponibles : PDF, CSV, XLSX et ODS. Le CSV contient un fichier par tableau, réunis dans un ZIP.

**Coûts et budget** utilise également une période personnalisée, y compris dans la fiche d’un véhicule. La moyenne mensuelle divise les dépenses par le nombre de mois calendaires inclus, même partiellement. Les montants sont en euros. Les estimations d’entretiens non terminés ne sont pas comptées ; évitez de saisir deux fois une facture déjà comptabilisée dans un entretien.

Les budgets restent **annuels**, du 1er janvier au 31 décembre de l’année courante, indépendamment de la période du rapport. Ils passent en orange dès 80 % et en rouge dès 100 %. Seuls les rôles autorisés voient les budgets et reçoivent leurs alertes. Le budget global est réservé aux membres ayant accès à toute la flotte ; les membres avec un périmètre restreint voient les budgets de leurs véhicules. Les seuils de notification sont mémorisés par année, véhicule et canal afin d’éviter les doublons.

Depuis **Véhicules**, sélectionnez un ou plusieurs véhicules et les catégories de données à exporter, puis CSV, XLSX, ODS, HTML ou JSON. Les fichiers actifs accessibles peuvent être joints dans un ZIP. Les exports utilisent les droits de lecture du membre. JSON conserve les identifiants et les données structurées ; ce n’est pas un mécanisme d’import ni une sauvegarde complète de Nextcloud. Les anciennes versions de fichiers restent consultables dans l’application.

## Documents et véhicules

- Les dépenses acceptent plusieurs pièces jointes, classées **Facture**, **Devis** ou **Note de frais**.
- Dans une fenêtre **Entretien**, **Ajouter un document** permet de charger un ou plusieurs fichiers et de choisir leur type. Après **Enregistrer**, tous les documents liés sont listés avec leur nombre et ouvrent leur aperçu.
- Tous les documents et photos conservent leurs versions. **Ajouter une nouvelle version** remplace le contenu actif ; **Rendre active** restaure une version antérieure en conservant aussi celle qui était active. Le téléchargement de chaque version est possible.
- Les PDF et images disposent d’un aperçu, d’un bouton plein écran et d’une ouverture dans un nouvel onglet. Échap quitte le plein écran. Les documents bureautiques se téléchargent pour être ouverts avec un logiciel compatible.
- La limite applicative est **200 Mo par fichier**. PHP, le serveur web et le proxy de votre instance doivent aussi autoriser cette taille. Formats pris en charge : JPEG, PNG, GIF, WebP, PDF, Word, Excel, PowerPoint et OpenDocument.
- Une étoile dans l’onglet Photos choisit la photo principale du véhicule. Sans photo principale accessible, l’icône du type est utilisée.
- Les paramètres permettent de créer des types de véhicules avec un nom et une icône parmi les choix proposés.
- Le statut **Vendu** exige une date de vente. Il conserve l’historique, retire le véhicule des rappels d’entretien et d’assurance et interdit de nouvelles réservations. Les documents peuvent être classés **Achat** et **Vente**.
- Supprimer un document efface toutes ses versions. Supprimer un véhicule efface ses opérations et pièces jointes après confirmation. Préférez un changement de statut pour conserver l’historique.

## Notifications et dons

Dans **Paramètres → Mes notifications**, chaque utilisateur choisit indépendamment les notifications Nextcloud et les courriels pour les échéances, budgets, signalements et réservations : désactivés, immédiats, quotidiens ou hebdomadaires. Ces préférences personnelles s’appliquent à toutes ses flottes, sous réserve de ses droits. Les courriels personnels utilisent l’adresse du compte Nextcloud.

« Immédiat » signifie au prochain passage du traitement d’arrière-plan, programmé toutes les cinq minutes. Les fréquences quotidienne et hebdomadaire regroupent les événements ; les échéances et signalements non résolus peuvent être rappelés après cet intervalle. Les franchissements de budget ne sont signalés qu’une fois par seuil, année et canal ; les réservations sont signalées à leur emprunteur quand elles entrent dans le préavis configuré, puis lors de leurs modifications. Les messages indiquent la catégorie et le nombre d’alertes avec un lien vers la flotte.

L’**Adresse de notification** des paramètres de flotte est une adresse commune facultative recevant un résumé quotidien des échéances. Elle est distincte des préférences personnelles. Les invitations sont des messages d’accès, envoyés indépendamment des préférences d’alertes. Les tâches d’arrière-plan Nextcloud doivent fonctionner ; cron est recommandé. La messagerie SMTP doit être configurée dans Nextcloud pour les courriels.

Consultez les **Notes de version** pour découvrir les nouveautés. **Soutenir Vehicula** propose les liens vers le projet, GitHub Sponsors, PayPal et Liberapay. Aucun script de paiement distant n’est chargé.

## Données, migration et maintenance

Les enregistrements restent dans la base de données Nextcloud. Les documents et leurs versions restent dans le stockage privé de l’application via IAppData ; ils n’apparaissent pas dans Fichiers Nextcloud. Sauvegardez ensemble base, configuration et stockage. Désactiver puis réactiver l’application conserve les données.

La migration depuis 1.0.0 conserve les données dans une flotte existante et convertit les anciens rôles. Les administrateurs Nextcloud existants deviennent explicitement membres de cette flotte pour préserver leurs accès. Les rôles administrateur et gestionnaire conservent les budgets. Vous pouvez accorder ce droit aux autres rôles dans Utilisateurs. Les nouvelles flottes proposent un rôle Conducteur pour les réservations personnelles et les signalements. La version 1.0.0 n’enregistrait pas d’emprunteur distinct ; les anciennes réservations sont donc marquées **Emprunteur non renseigné** jusqu’à leur mise à jour par un membre autorisé. Aucun emprunteur n’est inventé.

Les conflits d’édition sont détectés : actualisez avant de réappliquer une modification refusée pour conflit. Les paramètres et rôles sont propres à chaque flotte ; les préférences de notifications sont propres à chaque utilisateur. Avant de supprimer un compte propriétaire dans Nextcloud, assurez-vous qu’un autre membre dispose de la gestion des accès.

Licence AGPL-3.0-or-later, voir COPYING et THIRD-PARTY.txt. Sources incluses dans src/ et lib/. Pour reconstruire dans une copie de développement : Node.js 22 ou 24, `npm ci`, puis `npm run build`. Ne déployez pas node_modules. Le rapport VERIFICATION.md décrit les contrôles effectivement exécutés pour ce paquet.

Les exports sont préparés dans le navigateur. Pour de très grandes pièces jointes, répartissez les véhicules en plusieurs exports afin de limiter la mémoire utilisée.
