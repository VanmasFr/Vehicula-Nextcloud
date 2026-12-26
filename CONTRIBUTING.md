# Contributing to Vehicula

Thank you for helping improve Vehicula.

## Workflow

1. Open an issue to discuss bugs, features and larger changes.
2. Create a branch from the current `main` branch.
3. Keep changes focused and include tests or a manual verification scenario.
4. Open a pull request with a summary, test results and any remaining limitations.
5. Do not force-push over `main` or publish a release without maintainer approval.

## Development setup

Use Node.js 22 or 24:

```bash
npm ci
npm run l10n
npm run l10n:check
npm run build
npm test
npm audit --omit=dev --audit-level=high
```

`npm run build` synchronizes the JSON text files, regenerates `src/strings.js`, and compiles the JavaScript and CSS. `src/strings.js`, `js/main.js`, `css/main.css` and `THIRD-PARTY.txt` are generated files: update their sources rather than editing them manually.

Text sources are in `i18n/en.json`, `i18n/fr.json` and `i18n/de.json`. Keep keys stable and run `npm run l10n` after changing them. The release checks reject unknown keys and invalid values.

## Release checks

Before proposing a release:

- update `package.json`, `appinfo/info.xml` and `vehicula/CHANGELOG.md` together;
- run the complete available test matrix or document exactly what was not run;
- verify XLSX, ODS, CSV, PDF, JSON and HTML exports;
- check light, dark and mobile layouts;
- review the release archive for secrets, `node_modules`, development files and incorrect paths;
- obtain the required Nextcloud code signature before an App Store upload.

The private integration laboratory is not part of the public repository. Contributors should describe any additional manual tests in the pull request.

## Security

Report vulnerabilities privately using the instructions in `SECURITY.md`. Do not include credentials, private fleet data or exploit details in a public issue.
