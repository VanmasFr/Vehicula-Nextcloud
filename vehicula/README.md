# Vehicula 1.2.0

Multiple fleets, vehicles, maintenance, issues, bookings, costs and versioned documents for Nextcloud 31–35. The interface is available in French, English and German. It follows the Nextcloud account language by default; each user can choose a language under **Settings → Interface language** and click **Save**. Other languages fall back to English.

## Install or upgrade

Back up the Nextcloud database, configuration and data directory before upgrading. Disable the previous Vehicula version, extract the archive and replace the entire **vehicula** application directory inside your configured **custom_apps/** or **apps/** directory. The official Docker image normally uses **/var/www/html/custom_apps/vehicula/**. Enable Vehicula in Nextcloud Apps and complete the Nextcloud upgrade if prompted. CLI equivalents, run as the web server user from the Nextcloud root, are `php occ app:enable vehicula` and, when requested, `php occ upgrade`.

JavaScript and CSS are already built. No source changes, npm installation or additional service is required. This manually distributed app is unsigned. Use a PHP version supported by your Nextcloud version, at least PHP 8.1. Normal Nextcloud app filesystem permissions apply.

## Use

- Every account can create multiple fleets and switch between them in the sidebar. The creator owns the fleet. Nextcloud administrators do not automatically gain access to new private fleets.
- Create roles in Users. Multiple roles are additive. Read, create, update and delete permissions are separate for each data category. Fleet administration, budgets, export and booking for others have separate permissions. Access managers can change roles and therefore must be trusted.
- Email invitations require an existing, enabled account on the same instance and a unique email address. Invitations must be accepted after login. No account is created. A Nextcloud notification and an email are sent when the corresponding Nextcloud services work. Select vehicles to restrict a member; an empty selection grants the entire fleet. Deleting a restricted member’s last vehicle never widens access.
- New bookings default to **Me**. Members with **Book for another member** can select another accepted member who can access that vehicle. The title is optional; the calendar displays the borrower. The creator is retained separately. Start and end dates are inclusive, and overlapping bookings are rejected.
- Reports use a date range with current-month and current-year shortcuts. Vehicle, cost, expense, issue and booking data are included; the maintenance list is optional. Export PDF, CSV, XLSX or ODS. CSV tables are grouped in a ZIP. Maintenance costs are still included in actual spending when a completed task has a cost.
- Costs, including vehicle-specific costs, use the selected date range. Monthly averages divide spending by included calendar months, including partial months. Amounts are in euros. Do not count the same invoice both as an expense and as a completed maintenance cost.
- Budgets are annual for the current calendar year, independent of report dates. Orange starts at 80%, red at 100%. Budget permission controls visibility and alerts. Global budget information requires access to the entire fleet; restricted members see vehicle budgets. Alert thresholds are deduplicated per year and channel.
- Select one or more vehicles and data categories for CSV, XLSX, ODS, HTML or JSON export. Accessible active photos and documents can be included in a ZIP. JSON preserves structured data and identifiers; there is no import function. Exports are generated in the browser, so use smaller selections for very large attachments. Full backup requires the Nextcloud database and storage, including historical file versions.
- Expenses accept multiple attachments classified as Invoice, Quote or Expense claim. All photos and documents have version history, downloads and restoration. Restoring an old version preserves the previously active version. Deleting a file deletes all its versions.
- In a maintenance window, **Add a document** uploads one or more files with a selected type. After **Save**, every linked document is listed with its count and opens its preview.
- PDF/image previews have full-screen and new-tab buttons. Escape exits full screen. Office files download for opening in compatible software. The app limit is **200 MB per file**, subject to PHP, web server and proxy limits. JPEG, PNG, GIF, WebP, PDF, Word, Excel, PowerPoint and OpenDocument are supported.
- A star in Photos selects the vehicle cover image. Otherwise, its type icon is used. Fleet settings allow custom vehicle type names and a choice of icons.
- Sold vehicles require a sale date. History is preserved, maintenance/insurance reminders stop and new bookings are blocked. Purchase and Sale document categories are available. Deleting a vehicle deletes its related data and files after confirmation.
- My notifications configures each event category and each channel independently: off, immediate, daily or weekly. Preferences are personal across fleets and respect permissions. Immediate means the next background job run, scheduled every five minutes. Unresolved deadlines/issues can recur daily or weekly; budget crossings are sent once per threshold/year/channel. Upcoming bookings notify their borrower when entering the configured reminder window and after modifications. Personal emails use the Nextcloud account address.
- The optional shared fleet notification address receives a daily deadline summary separately from personal preferences. Invitations are separate access messages. Nextcloud background jobs and SMTP must work; cron is recommended.
- If you own both fleets, use **Transfer vehicle** on the vehicle record. Costs, the vehicle budget, bookings, history and all file versions move with it. Destination permissions apply. Duplicate plates and active or upcoming bookings for borrowers without access block the transfer.
- Click a calendar category to hide or show it. Borrower and booking creator filters narrow the view to bookings. Maintenance deadlines and completion dates appear separately when they differ.
- Use **Columns** in the vehicle list, maintenance, documents, vehicle costs and users. Choices are saved per account in this browser. **Reset** restores the defaults.
- See **Release notes** for changes. **Support Vehicula** links to the project, GitHub Sponsors, PayPal and Liberapay. No external payment script is loaded.

## Data and migration

Records remain in the Nextcloud database; attachments and all versions remain in private IAppData storage, not in Nextcloud Files. Disabling and re-enabling keeps data. Concurrent editing conflicts require refreshing and reapplying your change.

Upgrading from 1.0.0 keeps the previous fleet and converts its roles. Existing Nextcloud administrators become explicit members of that fleet to preserve access. Administrators and managers retain budget access. You can grant it to other roles in Users. New fleets include a Driver role for personal bookings and issues. Old bookings had no separate borrower field and therefore display **Borrower not specified** until an authorized member assigns one. No borrower is invented. Before deleting a fleet owner’s Nextcloud account, ensure another member has fleet administration rights.

AGPL-3.0-or-later; see COPYING and THIRD-PARTY.txt. Sources are included. Developers can rebuild with Node.js 22/24, `npm ci` and `npm run build`; do not deploy node_modules. See VERIFICATION.md for the tests performed on this release.
