# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## 1.2.0 - 2026-12-25

### Added

- Support for Nextcloud 35 while retaining Nextcloud 31–34 compatibility.
- Personal interface-language selection in Settings, with Nextcloud account language as the default.
- Configurable columns for vehicle, maintenance, document, cost and user tables.
- Calendar filters for categories, borrowers and booking creators, plus completion dates for maintenance.
- Vehicle transfers between fleets owned by the same account, including history, files and reservations.
- Direct upload of one or more documents from a maintenance window, with document type selection and a complete linked-file list.
- JSON-based text sources and validation to simplify a future Weblate integration.

### Changed

- Improved contrast, link readability, maintenance-photo proportions and the support/release-notes pages.
- Updated spreadsheet exports to vendorized SheetJS 0.20.3.
- Updated English, French and German documentation.

### Fixed

- Prevented concurrent language-preference saves from overwriting a newer choice.
- Displayed all documents linked to a maintenance record instead of relying on the previous limited presentation.
- Avoided conflicts between custom JSON text files and Nextcloud’s native `l10n/` loader.

### Security

- Replaced SheetJS 0.18.5 with the official SheetJS 0.20.3 archive, vendored with a recorded SHA-256 hash.
