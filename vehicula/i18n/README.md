# Préparation des traductions

Les fichiers de ce répertoire sont la source des textes de l’interface. `en.json` est la langue source. `fr.json` et `de.json` contiennent les traductions actuelles. Le fichier `i18n.json`, à la racine de l’application, indique la langue source, la langue de repli et les langues disponibles.

## Commandes

```bash
npm run l10n
npm run l10n:check
npm run build
```

`npm run l10n` valide les fichiers JSON, met à jour `i18n.json` et régénère `src/strings.js`. `npm run l10n:check` vérifie que ces fichiers générés sont à jour sans les modifier. `npm run build` exécute automatiquement la synchronisation avant de compiler l’interface.

Ne pas modifier `src/strings.js` manuellement : ce fichier est généré.

## Ajout d’une langue

1. Ajouter `i18n/<code>.json`, par exemple `i18n/es.json`.
2. Utiliser les mêmes clés que dans `en.json`.
3. Exécuter `npm run l10n`.

Le script ajoute la langue à `i18n.json` et au module JavaScript. Le PHP lit ce manifeste pour accepter la nouvelle langue. Les clés absentes ou les valeurs vides dans une langue cible utilisent la langue de repli, actuellement l’anglais. Les clés inconnues et les valeurs non textuelles font échouer la validation.

## Intégration Weblate ultérieure

Créer un composant avec les paramètres suivants :

- format : JSON monolingue ;
- langue source : anglais ;
- fichier de base : `i18n/en.json` ;
- masque de fichiers : `i18n/*.json` ;
- dépôt : le dépôt GitHub de Vehicula ;
- publication : pull request, avec relecture avant fusion.

Le manifeste `i18n.json` est volontairement hors du masque `i18n/*.json` et du chargeur natif `l10n/` de Nextcloud. Après l’ajout d’une langue par Weblate, exécuter `npm run l10n` pour mettre à jour le manifeste et le module généré, puis valider avec `npm run l10n:check` et `npm run build`.

Conserver les identifiants de clés stables. Ne pas traduire les noms de variables, les identifiants techniques ou les données propres à une flotte.
