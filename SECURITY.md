# Security Policy

## Supported versions

The current release line is **1.2.x**. Security fixes are applied to the current release line. Older versions should be upgraded to a supported release.

## Reporting a vulnerability

Please report security issues privately to **vanmas@ecomail.fr** or through [GitHub Security Advisories](https://github.com/VanmasFr/Vehicula-Nextcloud/security/advisories/new).

Do not open a public issue for an unpatched vulnerability. Include:

- the Vehicula, Nextcloud and PHP versions;
- the steps needed to reproduce the issue;
- the expected and actual impact;
- relevant logs with passwords, tokens, personal data and fleet data removed.

Please allow the maintainer time to investigate and prepare a fix before public disclosure.

## Scope

This policy covers the Vehicula application and its official release archives. Vulnerabilities in third-party dependencies should also be reported so they can be assessed and tracked.

## Data protection

Fleet records and attachments are intended to remain on the Nextcloud instance. Exports are generated in the user’s browser. Vehicula does not include a telemetry service. Do not include private fleet data, credentials or other secrets in a public report.

Disabling or uninstalling the app does not intentionally erase fleet records or attachments. Make a backup before removing the app or its data. Data-retention and deletion requests should be discussed with the maintainer so that historical data is not destroyed accidentally.
