# Vehicula — Vehicle & fleet management for Nextcloud

**Manage maintenance, bookings, documents and costs on your own Nextcloud server.**

Vehicula is a free, open-source app for family cars, company vans and shared fleets. Drivers can report faults, dispatchers can book vehicles for a team, and finance staff can track spending without giving every driver access to the budget. The interface follows the Nextcloud account language by default; each user can choose French, English or German under **Settings → Interface language**.

**Version 1.2.0** · **Nextcloud 31–35** · **English, French and German** · [AGPL-3.0-or-later](#license)

[Installation](#installation) · [Features](#features) · [Permissions](#sharing-and-permissions) · [Exports](#reports-and-exports) · [Roadmap](ROADMAP.md) · [Contributing](CONTRIBUTING.md)

[Documentation](vehicula/README.md) · [Français](vehicula/README.fr.md) · [Deutsch](vehicula/README.de.md) · [Security](SECURITY.md) · [Changelog](vehicula/CHANGELOG.md)

## Meet Orbit Services 🛸

Who booked Comet for Christmas Eve? Why is Glacier still in the hangar? And how much did we spend getting ice off the landing gear?

Orbit Services runs a fleet of four flying saucers with a very long commute. The screenshots show Vehicula 1.2.0 running in Nextcloud with fictional demo records and AI-generated vehicle photos. “Flying saucer” is a custom vehicle type you can add in Settings.

![Four flying saucers in the vehicle grid. Glacier is under repair, while Eclipse, Aurora and Comet are active.](docs/images/vehicles.png)

## Features

| What you need to do | How Vehicula helps |
| --- | --- |
| Find an available vehicle | See bookings and maintenance together. Overlapping bookings are blocked. |
| Keep up with servicing | Track dates and mileage, assign tasks and work through checklists. |
| Hand over a vehicle | Keep its history, photos, manuals and invoices together, including earlier file versions. |
| Attach paperwork to maintenance | Upload one or more documents directly from the maintenance window and find every linked file. |
| Work in your language | Follow the Nextcloud account language or choose a personal interface language in Settings. |
| Control spending | Compare costs across vehicles and get alerts at 80% and 100% of annual budgets. |
| Work across teams | Switch between private fleets, combine roles and restrict access to selected vehicles. |
| Prepare a report | Choose a date range and export a PDF or spreadsheet. |

## Your data stays on your Nextcloud instance

Vehicula uses existing Nextcloud accounts and the instance’s database. Photos, documents and their previous versions live in private app storage, outside the Files app. No separate Vehicula account or server is required.

For a complete backup, include the Nextcloud database, configuration and data directory. Vehicle exports contain only the current versions of selected files.

## The morning handover

Luna starts her shift with three active vehicles and one overdue job. Glacier is waiting for a liquid helium flush. The dashboard shows what needs attention, who’s been working on the fleet and how costs have changed over the past six months. Select an alert to open the relevant record.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/images/dashboard-dark.png">
  <img src="docs/images/dashboard.png" alt="Orbit Services dashboard: three active vehicles, Glacier in maintenance, one overdue task and a six-month cost chart.">
</picture>

[Light dashboard](docs/images/dashboard.png) · [Dark dashboard](docs/images/dashboard-dark.png)

<details>
<summary>View the dashboard on a phone</summary>

<img src="docs/images/mobile.png" width="340" alt="Mobile dashboard in dark mode with four summary cards and upcoming maintenance ordered by deadline.">

</details>

Each member can choose which maintenance and insurance reminders, issue alerts, booking updates and budget notifications to receive. Set Nextcloud notifications and email separately, with immediate, daily, weekly or off options for each.

## 827,340,196 km on the clock

Glacier is a rescue craft based in Iceland. At that mileage, the workshop wants to know exactly when the last crew replaced the coils. The answer travels with the vehicle, even when the crew changes.

![Glacier’s vehicle record with its odometer reading, location, insurance details and maintenance tabs.](docs/images/vehicle.png)

Each vehicle has its own history, maintenance schedule, photos, documents and costs. Add custom vehicle types, pick an icon and star a photo to use it as the cover. When a vehicle changes hands, mark it as sold and record the sale date to keep its history.

## Inside the workshop

> **COMET-51 · Electrical fault**
> The cloak hides the saucer but leaves the headlights visible.

Drivers can report an issue as soon as they spot it. The workshop can set a priority, assign a technician to the repair and work through a checklist.

Preventive maintenance can follow a date, an odometer reading or both. Aurora’s regolith filters are due on December 23 or at **385,000,000 km**, whichever comes first. With 598,080 km to spare, the crew can make it to the Moon. Getting back is the problem.

![Maintenance queue with a tractor beam calibration, regolith filter replacement, airlock checks and the cloaking fault.](docs/images/tasks.png)

## Who booked Comet for Christmas Eve?

Luna Ray reserved **Comet** for December 24–25 as a backup for Santa’s sleigh. Dispatch can see the borrower, the booking dates and scheduled maintenance in one calendar. Vehicula blocks overlapping reservations for the same vehicle.

![December calendar showing Luna Ray’s reservations, including Comet on December 24 and 25, alongside workshop appointments.](docs/images/calendar.png)

New bookings default to **Me**. The title is optional. Give dispatchers the **Book for another member** permission to let them reserve a vehicle for someone else in the fleet.

## The cost of keeping cool

Glacier’s superconducting coil rebuild cost **€216,000**. De-icing the landing gear added **€34,800**. That puts one rescue craft **€10,800 over its annual budget**, even though the fleet as a whole has used only 82% of its allowance.

![Fleet spending of €492,000 against a €600,000 annual budget. Glacier is over budget and Aurora is approaching its limit.](docs/images/costs.png)

Budget indicators turn orange at 80% and red at 100%. Members with budget access can opt into threshold alerts. Choose any date range to review costs by vehicle and category. Annual budgets always follow the calendar year.

## Paperwork and photos

Attach invoices, quotes and expense claims to individual expenses. Keep manuals, insurance policies, purchase records and sale documents with the vehicle. Open PDFs and images in full screen or a new tab. Download an older version or restore it while keeping the current one in the history.

<details>
<summary>See the fleet photo gallery</summary>

![Fleet photo gallery with two saucers on landing gear and two in flight. Stars mark the cover photos.](docs/images/photos.png)

</details>

## Sharing and permissions

At Orbit Services, the **Flight crew** role lets pilots read maintenance records and report faults. They can flag a broken cloaking device without seeing the annual budget or changing anyone’s access.

<img src="docs/images/permissions.png" width="420" alt="Flight crew role: vehicle and maintenance read access and issue creation enabled; fleet management, budget, booking for others and exports disabled.">

- Create multiple fleets and switch between them in the sidebar.
- Invite an existing user of your Nextcloud instance by email. They accept after signing in.
- Create custom roles and combine them for each member. Set separate permissions to read, create, edit and delete records in each category.
- Limit access to selected vehicles. Grant fleet administration, budget access, exports and booking on behalf of others separately.

**Before sending an invitation:** leaving the vehicle selection empty grants access to the whole fleet. Permissions from multiple roles add up. Only trusted members should manage roles and access.

## Reports and exports

Choose a date range or jump straight to the current month or year. The report covers vehicles, costs, expenses, issues and bookings. Include the maintenance list when you need the workshop detail.

| What to export | Available formats |
| --- | --- |
| Report for a selected period | PDF, CSV, XLSX, ODS |
| Costs and expenses | CSV, XLSX, ODS |
| One or more vehicles | CSV, XLSX, ODS, HTML, JSON |

Vehicle exports can include current photos and documents in a ZIP archive. CSV exports bundle the tables as separate files.

## Installation

Use **Nextcloud 31–35** with a PHP version supported by your Nextcloud release (at least PHP 8.1; PHP 8.3–8.5 for Nextcloud 35). Vehicula follows the account language by default; each user can choose a language under **Settings → Interface language**. The manual package includes prebuilt JavaScript and CSS. App Store releases require a code signature.

1. Download and extract the packaged Vehicula release for your server.
2. Place the `vehicula` folder in your instance’s app directory, usually `custom_apps/`. Check that it contains `vehicula/appinfo/info.xml` relative to the app directory.
3. Enable **Vehicula** in Nextcloud’s Apps menu.
4. Open Vehicula and create your first fleet or accept an invitation.

**Upgrading?** Back up your instance, disable Vehicula, replace the entire `vehicula` directory and enable the app again. Run `php occ upgrade` as the web server user from the Nextcloud root if prompted. When upgrading from 1.0.0, existing Nextcloud administrators become members of the migrated fleet. They do not automatically join newly created private fleets.

The upload limit is **200 MB per file**, subject to server settings. Configure Nextcloud background jobs (cron recommended) for reminders and your instance’s mail service for email delivery.

## Contributing

Found a bug or missing a feature? [Open an issue](https://github.com/VanmasFr/Vehicula-Nextcloud/issues) with your Nextcloud and Vehicula versions, what you tried and what you expected. Please remove private fleet data from screenshots and logs.

Documentation improvements and testing are welcome. Check the [roadmap](ROADMAP.md) and discuss larger changes in an issue before starting work so contributors can coordinate.

## Support Vehicula

If Vehicula saves you a few trips to the hangar, you can support development through [GitHub Sponsors](https://github.com/sponsors/VanmasFr), [PayPal](https://paypal.me/VanmasFR) or [Liberapay](https://liberapay.com/Vanmas/donate).

## License

[GNU AGPL version 3 or later](https://www.gnu.org/licenses/agpl-3.0.en.html)
