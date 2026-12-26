# SheetJS vendorisé

`xlsx-0.20.3.tgz` est l’archive officielle SheetJS Community Edition 0.20.3, utilisée pour les exports XLSX, ODS et CSV.

- Source : https://cdn.sheetjs.com/xlsx-0.20.3/xlsx-0.20.3.tgz
- Version : 0.20.3
- Licence : Apache-2.0
- SHA-256 : `8dc73fc3b00203e72d176e85b50938627c7b086e607c682e8d3c22c02bb99fe8`
- Taille : 2 409 319 octets

Cette version corrige les avis CVE-2023-30533 et CVE-2024-22363. Le paquet npm historique 0.18.5 n’est plus utilisé.

L’archive est conservée dans le dépôt pour que `npm ci` et les builds hors ligne utilisent exactement le même fichier. L’application ne charge pas SheetJS depuis un CDN pendant son exécution.

Pour vérifier l’archive :

```bash
sha256sum vendor/xlsx-0.20.3.tgz
```

La valeur obtenue doit correspondre à l’empreinte indiquée ci-dessus.
