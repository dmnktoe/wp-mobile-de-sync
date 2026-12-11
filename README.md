<div align="center">

<img src="docs/icon.svg" alt="" width="72" height="72">

# mobile.de Sync

**A dealer's mobile.de inventory on a WordPress site — synced, searchable and ready for enquiries.**

[![Release](https://img.shields.io/github/v/release/dmnktoe/wp-mobile-de-sync?label=release&color=21759b)](https://github.com/dmnktoe/wp-mobile-de-sync/releases/latest)
[![CI](https://img.shields.io/github/actions/workflow/status/dmnktoe/wp-mobile-de-sync/ci.yml?branch=main&label=CI)](https://github.com/dmnktoe/wp-mobile-de-sync/actions/workflows/ci.yml)
[![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-21759b)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.0%2B-777bb4)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](https://www.gnu.org/licenses/gpl-2.0.html)

[Project page](https://dmnktoe.github.io/wp-mobile-de-sync/) ·
[Download](https://github.com/dmnktoe/wp-mobile-de-sync/releases/latest) ·
[Changelog](CHANGELOG.md) ·
[Documentation](#documentation)

<br>

<img src="docs/screenshots/cover.jpg" alt="mobile.de Sync: a vehicle card on the dealer's own site, in sync with mobile.de" width="860">

</div>

<br>

The plugin reads a dealer's inventory from the **mobile.de Search API** on a
schedule and keeps it in WordPress as ordinary posts: every listing becomes a
vehicle page, every sold vehicle disappears again. It brings its own vehicle
overview with filters, a detail page with gallery and enquiry form, blocks and
shortcodes — and works with any theme, including block themes.

## Highlights

**[Sync that looks after itself](docs/sync.md)**
- **Changes only, on a schedule.** Every 5 minutes to once a day, plus a full reconciliation daily.
- **Sold means gone.** A vehicle taken off mobile.de leaves the site with the next run.
- **Any size of inventory.** Large inventories run in batches across several runs; nothing times out.
- **Guarded.** Three guards against mass deletion, a lock, a log and an e-mail when the sync stops.

<p align="center"><img src="docs/screenshots/sync.jpg" alt="A listing gone from mobile.de passes three guards before the vehicle leaves the site (illustration)" width="860"></p>

**[A website that is ready](docs/website.md)**
- **Vehicle overview with filters.** Category tiles, search, dropdowns and range sliders with counts at `/fahrzeuge/` — no FacetWP needed.
- **A vehicle page with everything on it.** Full-screen gallery, key facts, equipment, emission sticker and similar vehicles.
- **Pkw-EnVKV included.** Consumption, CO₂ class and costs as required since 2024, electric cars and plug-in hybrids included.
- **Price signals.** The mobile.de price rating as a badge and a filter, reductions with the previous price struck through, new arrivals marked.
- **Share buttons.** WhatsApp, Facebook, e-mail and copy link — plain links, no tracking.
- **No dead ends.** The address of a removed vehicle leads to the overview, not to "page not found".
- **Structured data.** `Car` / `Offer` in JSON-LD, Open Graph and Twitter cards.
- **Google vehicle ads.** A Merchant Center feed with a checklist of what each vehicle is missing.
- **Your theme, your look.** Primary colour, cards, borders, corners and a dark scheme on a Design tab with a live preview; every template can be overridden in the theme, and colours and radii are CSS custom properties.

<p align="center"><img src="docs/screenshots/overview.jpg" alt="The vehicle overview: categories with icons, filters and vehicle cards (illustration)" width="860"></p>

<p align="center"><img src="docs/screenshots/vehicle.jpg" alt="A vehicle page: photo, price, key facts, CO₂ class and enquiry button (illustration)" width="860"></p>

<p align="center"><img src="docs/screenshots/filters-phone.jpg" alt="Full-screen filters on a phone and body types as icon tiles (illustration)" width="860"></p>

**[Enquiries that do not get lost](docs/enquiries.md)**
- **A form on every vehicle page.** The mail names the vehicle; replies go to the enquirer.
- **Stored, not just mailed.** Every enquiry is kept in WordPress, marked new until answered.
- **Spam protection without captcha.** Honeypot, proof of work and a blocklist that learns — spam is mailed to nobody.
- **Contact Form 7 and mail checks.** Works with Contact Form 7; a test mail checks that mail is delivered.

<p align="center"><img src="docs/screenshots/enquiries.jpg" alt="The enquiry form with its unnoticed spam check, and the stored enquiries (illustration)" width="860"></p>

**[An admin that tells you what is going on](docs/admin.md)**
- **One health verdict everywhere.** Admin bar, dashboard widget, notice and overview tab tell the same story.
- **Five tabs.** Overview · Settings · Enquiries · Embedding · Tools & system.
- **WP-CLI.** For the initial import and for scripts.

<p align="center"><img src="docs/screenshots/admin.jpg" alt="One health verdict for the overview, the admin bar and the alert mail (illustration)" width="860"></p>

## Requirements

| | |
|---|---|
| WordPress | 5.8 or newer — classic and block themes |
| PHP | 7.0 or newer (CI runs 7.0, 7.4 and 8.3) |
| PHP extensions | `json`, `curl` or `allow_url_fopen`, `gd` or `imagick` |
| mobile.de | Search API access (username, password) and the dealer's seller ID |
| Network | outbound HTTPS to `services.mobile.de` |

## Getting started

1. **Install.** Download `wp-mobile-de-sync.zip` from the [latest release](https://github.com/dmnktoe/wp-mobile-de-sync/releases/latest) and upload it under *Plugins → Add New → Upload Plugin*. Updates then arrive like any other plugin update.
2. **Connect.** Under *Vehicles → Sync Settings → Settings*: API username, password and seller ID.
3. **Test.** *Tools & system → Test connection* should answer *Connection OK – N vehicles in the inventory*.
4. **Import.** *Overview → Sync now*, or for a large inventory on the command line:
   ```sh
   wp wmds sync --full --all
   ```
5. **Done.** The vehicles are at `/fahrzeuge/`, and the schedule keeps them current.

The overview carries a checklist through these steps until the first import
has run. Deactivate any other mobile.de importer first: two importers on the
same post type overwrite each other.

## How the sync works

```mermaid
flowchart LR
    A[Scheduled run] --> B[Listings changed<br>since the last run]
    B --> C{Same number of vehicles<br>as on mobile.de?}
    C -- yes --> D[Write the changes]
    C -- no --> E[Read the full listing]
    E --> F[Remove what is gone<br>and write the changes]
    D --> G[(Vehicles in WordPress)]
    F --> G
```

A run fetches only what changed since the last one, then asks mobile.de for
the size of the whole inventory in one small request. If the site would not
hold the same number afterwards, the run reads the full listing and removes
the vehicles that are gone — so a sold vehicle leaves the site with the next
scheduled run. Once a day a full reconciliation runs in any case. Removed
vehicles go to the trash and their pictures are deleted.

More in **[docs/sync.md](docs/sync.md)**: scheduling with a real cron job,
the safety guards, error handling and the e-mail alerts.

## On your site

The overview at `/fahrzeuge/` and every vehicle page work without anything to
set up. To place vehicles anywhere else:

| Block (inserter → *mobile.de Sync*) | Shortcode |
|---|---|
| Vehicles | `[vehicles posts_per_page="6" columns="3"]` |
| Vehicle filter | `[vehicle-filter layout="sidebar"]` |
| Vehicle count | `[vehicle-count]` |
| Vehicle enquiry | `[vehicle-enquiry]` |

```text
[vehicles filters="yes" pagination="yes" posts_per_page="12"]
[vehicles make="Audi" fuel="Diesel"]
[vehicle-logo make="BMW" width="40"]
```

Templates, styling, filters and structured data: **[docs/website.md](docs/website.md)**.

## Documentation

| | |
|---|---|
| [Sync](docs/sync.md) | schedule, cron, removal guards, error handling, alerts, WP-CLI, limits |
| [Website](docs/website.md) | templates, styling, filters, shortcodes, blocks, logos, structured data |
| [Enquiries](docs/enquiries.md) | the enquiry form, status and replies, Contact Form 7, mail delivery |
| [Admin](docs/admin.md) | the settings tabs, admin bar, dashboard widget, vehicle list |
| [Hooks](docs/hooks.md) | every filter and action the plugin offers |
| [Development](docs/development.md) | architecture, tests, translations, releasing |

## Language

The plugin is written in English and ships with a **German translation**.
Vehicle labels (fuel, transmission, colours …) come from mobile.de in the
language set under *Settings*, by default the site language.

## Development

```sh
sh tests/run.sh               # all tests — no WordPress, PHPUnit or Composer needed
sh tests/integration/run.sh   # end to end against a real WordPress and a mock API
composer install && composer lint
```

See **[docs/development.md](docs/development.md)** for how the code is put together,
and **[AGENTS.md](AGENTS.md)** for the rules every change follows.

## License

[GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html) ·
made by [Domenik Töfflinger](https://github.com/dmnktoe)

<sub>Not affiliated with mobile.de. Access to the Search API is arranged with mobile.de directly.</sub>
