# Vehicula 1.2.0 — Rapport de vérification

## Campagne de publication 1.2.0 — 25 décembre 2026

- `npm run build`, `npm run l10n:check` et `npm test` : réussis.
- `npm audit --omit=dev --audit-level=high` : aucune vulnérabilité signalée après l’installation de SheetJS 0.20.3 vendorisé.
- `make test-quick` — rapport `be7011b2d616` : 3 tests Chromium réussis.
- `make test-migration` — rapport `0adcfaaaf351` : 5 tests réussis, 4 tests spécialisés ignorés hors Chromium.
- Nextcloud 31/SQLite — rapport `8fb0280eb984` : 5 tests réussis, 4 ignorés.
- Nextcloud 32/SQLite — rapport `608844d53f87` : 5 tests réussis, 4 ignorés.
- Les exports XLSX et ODS ont été relus avec leurs six feuilles et leurs en-têtes ; les archives ZIP et la protection CSV contre les formules ont été vérifiées.
- Une archive candidate non signée a été produite et contrôlée : racine unique `vehicula/`, métadonnées et fichiers requis présents, absence de `node_modules`, de `.git` et des fichiers de build.

### Limite de cette campagne

La matrice complète des 24 configurations n’a pas été validée pour la version 1.2.0. La campagne complète précédente s’est arrêtée sur un timeout de fermeture du contexte Chromium dans un test de transfert Nextcloud 32. Les anciennes lignes de résultats ne doivent donc pas être présentées comme une validation de cette version. La signature Nextcloud et la publication sur l’App Store ne sont pas incluses dans ces contrôles.

## Environnements testés

Les tests ont utilisé des données de démonstration et PHP 8.4 sous Linux. Les contrôles fonctionnels les plus détaillés ont été effectués sur Nextcloud 34.0.7 avec SQLite et Chromium.

| Nextcloud | Base de données | Contrôles |
| --- | --- | --- |
| 35.0.4 | SQLite | Installation neuve, PHP 8.4.27, contrôles API hors SMTP et deux parcours Chromium 148 (dont transfert, fichiers versionnés et calendrier). Migration, Firefox, WebKit, MariaDB et PostgreSQL non vérifiés sur cette version. |
| 31.0.14 | SQLite | Migration depuis 1.0.0 et consultation des données |
| 32.0.15 | SQLite | Installation neuve, création d’une flotte et enregistrement des réglages |
| 32.0.15 | SQLite | Sur une autre copie, désactivation de 1.0.0, remplacement, réactivation de 1.1.0 et contrôle des accès après migration |
| 33.0.12 | SQLite | Migration et consultation des données |
| 33.0.12 | MariaDB 11.8.9 | Migration, anciennes réservations, création de flotte et de véhicule, paramètres |
| 33.0.12 | PostgreSQL 17.12 | Migration, anciennes réservations, création de flotte et de véhicule, paramètres |
| 34.0.7 | SQLite | Migration, traitements en arrière-plan, tests de l’API et parcours dans Chromium |

Les tests ont accompagné le développement. Les différents environnements couvrent les scénarios indiqués dans le tableau. La migration finale des rôles et des périmètres vides a été vérifiée sur une copie de la base 1.0.0 de Nextcloud 32.0.15.

## Contrôles réussis

- Compilation de l’interface, syntaxe PHP et conformité de appinfo/info.xml au schéma Nextcloud.
- Séparation des flottes. Un administrateur Nextcloud extérieur à une nouvelle flotte ne reçoit pas automatiquement ses données.
- Invitation par courriel, refus avant acceptation, acceptation par le destinataire, rôles cumulables, restriction à un véhicule et révocation de droits.
- La suppression du dernier véhicule attribué n’étend pas le périmètre du membre. Une ancienne attribution vide reste restreinte après migration.
- Emprunteur « Moi » par défaut, titre facultatif, réservation pour soi, refus pour autrui sans permission et succès avec une permission supplémentaire.
- Type de véhicule personnalisé, enregistrement du propriétaire du véhicule, date de vente obligatoire et refus de réservation pour un véhicule vendu.
- Budget masqué dans les réponses aux comptes non autorisés. Seuils de 80 % et de 100 %, absence de doublons, préférences désactivées et immédiates, rappel hebdomadaire après simulation de l’intervalle.
- Appel des notifications internes et réception des invitations et alertes dans un serveur SMTP local de test.
- Dépense avec PDF, aperçu en plein écran, choix de la photo principale, ajout de version, restauration et comparaison octet par octet des fichiers téléchargés et de leur historique.
- Période inversée refusée, choix de dates dans la fiche d’un véhicule, génération du rapport en PDF, CSV, XLSX et ODS. Lecture des six feuilles XLSX et ODS et contrôle de l’archive CSV.
- Export de véhicules dans les cinq formats avec pièce jointe. Contrôle du JSON, lecture des classeurs et comparaison des pièces jointes au document original.
- Interface en français, anglais et allemand. Repli vers l’anglais vérifié avec un compte en espagnol. Affichage des paramètres contrôlé sur ordinateur et en largeur mobile.

## Portée

Les scénarios ci-dessus utilisent des instances locales. Les courriels ont été interceptés en local. La remise par votre fournisseur de messagerie dépend des réglages de votre instance. La limite applicative est de 200 Mo par fichier. Les transferts à cette taille et les très gros volumes d’export n’ont pas été testés. Les parcours généraux ont également été exécutés sur Firefox et WebKit dans les campagnes indiquées ; les tests spécialisés de transfert et de documents liés sont exécutés sous Chromium. Les liens de dons ne donnent lieu à aucune transaction pendant ces vérifications.
