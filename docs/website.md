# Website

[← README](../README.md)

<img src="screenshots/overview.jpg" alt="The vehicle overview: categories with icons, filters and vehicle cards (illustration)" width="860">

- [Pages that work out of the box](#pages-that-work-out-of-the-box)
- [Consumption and emissions](#consumption-and-emissions)
- [Gallery and sharing](#gallery-and-sharing)
- [Filtering](#filtering)
- [Shortcodes](#shortcodes)
- [Blocks](#blocks)
- [Templates](#templates)
- [Styling](#styling)
- [Logos and emission stickers](#logos-and-emission-stickers)
- [Structured data and social previews](#structured-data-and-social-previews)
- [Google vehicle ads](#google-vehicle-ads)
- [FacetWP](#facetwp)

## Pages that work out of the box

| Address | Shows |
|---|---|
| `/fahrzeuge/` | every vehicle in stock, with the filter bar and pagination |
| `/fahrzeuge/audi-a4-avant/` | one vehicle: gallery, key facts, equipment, enquiry form, similar vehicles |
| `/fahrzeuge/<a vehicle that is gone>/` | the overview, filtered by its make, with a note that it is no longer available |

The address is set under *Settings → Website → Address*, or in code with the
`wmds_slug` filter. Old links are not redirected when it changes.

**Similar vehicles** at the end of a vehicle page are the same make first,
then the closest in price within 30 percent. They can be switched off under
*Settings → Website*.

## Consumption and emissions

A vehicle page states consumption and emissions the way the Pkw-EnVKV asks
for them since 2024, from the WLTP values the dealer enters at mobile.de:

- **combustion engines**: combined consumption and the four WLTP phases (city
  centre, suburban, country road, motorway), CO₂ emissions and the CO₂ class
  A–G on its colour scale; in kg/100 km for natural gas and hydrogen
- **electric cars**: combined power consumption and its phases, the electric
  range, CO₂ class A
- **plug-in hybrids**: the weighted combined values, the values with a
  discharged battery, the electric range (EAER) and both CO₂ classes, each on
  its own scale

Below them sit the costs the dealer entered: energy costs at 15,000 km a year
with the fuel and power prices behind them, the CO₂ costs over the next ten
years at a low, middle and high CO₂ price, and the vehicle tax. Then the
statutory note on the DAT guide. The key values also appear in the price box
and on every card in the overview, so they are visible wherever a price is.

What the dealer did not enter is left out rather than shown as zero. A
vehicle without any of these values shows no section at all.

## Gallery and sharing

A click on the photo opens it **full screen**: arrows, a strip of thumbnails,
the arrow keys and Esc, swiping on a phone. Focus stays inside while it is
open and returns to the photo when it closes. Without JavaScript the photo is
a plain link to the full-size image.

Below the price box sits a row of **share buttons** — WhatsApp, Facebook,
e-mail, and *Copy link*. They are plain links: nothing is loaded from those
services until a visitor clicks, so they need no consent banner. On a phone a
*More* button opens the system's own share sheet. They can be switched off
under *Settings → Website*, and `wmds_share_links` adds, removes or reorders
them.

## Price signals

Three signals help a visitor spot a good offer. Each can be switched off under
*Settings → Website → Price signals*.

**Price rating.** mobile.de rates every price against the market: *very good*,
*good*, *fair*, *increased* or *high*. The rating shows above the price on the
card and under it on the vehicle page, with a five-step meter, and the filter offers it as
checkboxes. Only the three favourable ratings are shown; *increased* and *high*
stay in the data but never on the page (`wmds_price_rating_badges` changes
that). The label comes in the site's language like every other label, so a
change takes effect with the next full sync.

**Price reduced.** When a price goes down, the card and the vehicle page show
the new price in red with the previous one struck through and a *Price
reduced* badge, for 30 days (`wmds_price_reduced_days`). The struck-through
price is the lowest price of the 30 days before the reduction, as § 11 of the
German Price Indication Ordinance (PAngV) requires, and the vehicle page says
so in words. It is taken from the prices this site has seen, so a reduction is
shown only when the site watched the vehicle for the full 30 days before it:
on a new installation, the first reductions appear after 30 days. A price that
rises again ends the reduction at once. So does a gap: a vehicle that left the
site and comes back, or one that had no price for a while, starts a new
history, because a price nobody could buy at is no reference.

**Just arrived.** A vehicle that went online on mobile.de in the last seven days
carries a *Just arrived* badge (`wmds_new_vehicle_days`).

*Price reduced* and *Just arrived* are decided when a page is built, from
today's date. So that a page cache does not show them past their end, the
daily full sync saves a vehicle again once one of its badges has run out,
which is what cache plugins listen for. A cache that does not react to a
saved post, a CDN with a fixed lifetime for example, needs a lifetime of a
day or less.

The badges come from `WMDS_Vehicle::signals()`, which `wmds_vehicle_signals`
can extend; the rating from `price_rating()`, the struck-through price from
`previous_price()`.

## Filtering

The inventory filters itself. `[vehicle-filter]` renders one component per
field the feed fills:

| Component | Fields |
|---|---|
| Tiles with icons | vehicle category (car, van, truck, construction machine …), body type |
| Search box | title and description |
| Dropdown | make, model |
| Radio buttons | condition |
| Checkboxes | fuel, transmission, exterior colour, price rating |
| Range slider | price, mileage, power, first registration |
| Sort | price, mileage, first registration, power, newest |

```text
[vehicle-filter]
[vehicle-filter layout="sidebar" facets="make,price,fuel"]
[vehicles filters="yes" pagination="yes" posts_per_page="12"]
```

The bundled archive template already carries the bar, so `/fahrzeuge/` filters
without a shortcode anywhere.

The vehicle category and the body type come first, as tiles with an icon, the
name and the count. A component only appears when the inventory offers a
choice, so a dealer who sells only cars sees no vehicle category. Once it is
there it stays while the visitor filters: a choice the rest of the selection
leaves nothing for is greyed out instead of disappearing, and a chosen value
stays in its tile or dropdown even when it finds nothing, so the bar shows why
a list is empty. The body type shows as
tiles when every type on offer has an icon — the body types of a car do; the
dozens of types mobile.de lists for trucks or construction machines do not, and
then it is a dropdown. Several tiles can be chosen at once. On a large screen
the tiles are single-line pills, and *More filters*, the sort order and the
buttons share one row, so the first vehicles stay in view.

On a phone the filters sit behind one *Filters* button that counts the active
filters. It opens them full screen: every filter in one column, the active
ones as chips under the button, *Reset* and *Show vehicles* fixed at the
bottom. Escape or the close button returns to the list. Without JavaScript the
form stays where it is, as on a large screen.

Every option states how many vehicles are behind it, counted against the rest
of the selection rather than against the whole inventory — an option that
would leave nothing says so rather than promising a result it cannot keep.
The counts follow the form as it is filled in: ticking a body type or picking
a make updates every other count and the button (*Show 3 vehicles*, *No
matching vehicles*) before the form is sent, through
`admin-ajax.php?action=wmds_facet_counts`. Counts and slider bounds are cached for ten minutes and dropped whenever a
vehicle changes.

Filters and pages change without reloading the page. On a large screen a
ticked tile, a chosen make, a moved slider or a new sort order shows its
vehicles at once; the search applies with Enter or *Show vehicles*, and on a
phone the full-screen filters apply with *Show vehicles*. Page numbers, the
chips and *Reset* work the same way, and a new page scrolls back to the top of
the list. The address follows along, so the back button, a bookmark or a
shared link lead to the same list. The page asks the server for the very
address a reload would, so page caches serve it as usual. A list that cannot
be loaded this way — an error, or a filter bar on another page that points to
the overview — is opened as an ordinary page.

The bar is a plain GET form. Without JavaScript the sliders fall back to the
number fields they mirror, the counts change when the form is sent and every
filter and page loads a new page; nothing else changes — the filters live in
the URL, so a filtered list can be linked, bookmarked, paginated and cached.

`[vehicle-count]` prints how many vehicles the current filters leave;
`[vehicle-count filtered="no"]` prints the size of the whole inventory.

## Shortcodes

```text
[vehicles posts_per_page="6" orderby="date" order="DESC"]
```

| Attribute | Does |
|---|---|
| `posts_per_page`, `orderby`, `order`, `meta_key` | steer the query |
| `columns` | 2, 3 or 4 |
| `layout` | `grid` or `list` |
| `pagination` | `yes` for page links |
| `filters` | `yes` for the filter bar above the list |
| `heading` | `h2`, `h3` or `h4` for the card titles |
| anything else | filters on the meta key of the same name |

```text
[vehicles make="Audi" fuel="Diesel" interior_type="Teilleder"]
```

An attribute that names a filter (`make`, `model`, `fuel` …) is a filter the
visitor starts with, so `[vehicles make="BMW" filters="yes"]` offers the BMW
models with the right counts.

| Shortcode | Renders |
|---|---|
| `[vehicles]` | a list or grid of vehicles |
| `[vehicle-filter]` | the filter components |
| `[vehicle-count]` | how many vehicles match |
| `[vehicle-enquiry]` | the enquiry form — see [Enquiries](enquiries.md) |
| `[vehicle-logo make="BMW" width="40"]` | a manufacturer logo |
| `[emission-sticker width="40"]` | the emission sticker of the vehicle in the loop |

## Blocks

Under **mobile.de Sync** in the block inserter. Each block renders the
shortcode it stands for, and its sidebar controls map onto the attributes.

| Block | Shortcode |
|---|---|
| Vehicles | `[vehicles]` |
| Vehicle filter | `[vehicle-filter]` |
| Vehicle count | `[vehicle-count]` |
| Vehicle enquiry | `[vehicle-enquiry]` |

## Templates

Every template is resolved through the same hierarchy, first match wins:

1. `wp-mobile-de-sync/<file>` in the child theme, then in the parent theme
2. `<file>` in the child theme, then in the parent theme
3. the bundled file under `templates/`

| File | Rendered for |
|---|---|
| `single-fahrzeuge.php` | the detail page |
| `archive-fahrzeuge.php` | the vehicle archive |
| `vehicle-list.php` | `[vehicles]` |
| `parts/vehicle-card.php` | one card, used by the last two |
| `parts/vehicle-gallery.php` | the photos on the detail page |
| `parts/vehicle-energy.php` | consumption, emissions, CO₂ class and costs on the detail page |
| `parts/share-buttons.php` | the share buttons on the detail page |
| `parts/price-rating.php` | the mobile.de price rating under a price; reads `$args['vehicle']` |
| `parts/filter-bar.php` | the filter components |
| `parts/enquiry-form.php` | the enquiry form |
| `parts/similar-vehicles.php` | similar vehicles at the end of the detail page |

The card is a part of its own, so a theme can restyle the grid item without
copying the loop around it. It reads `$args['heading']` (`h2` to `h4`) and
`$args['warnings']`.

A page template opens with `WMDS_Templates::header()` and closes with
`WMDS_Templates::footer()` rather than `get_header()` / `get_footer()`: in a
classic theme they are the same thing, in a block theme — which has no
`header.php` — they wrap the page in the theme's header and footer parts.
Where a classic theme expects its own content container around a page, the
two open and close it: Salient's is built in, because its revealed footer
covers anything outside it; any other comes through `wmds_theme_wrapper`.

A theme that overrides `parts/filter-bar.php` talks to `WMDS_Facets` and
nothing else.

## Styling

The bundled stylesheet loads on the vehicle archive, on a detail page and on
any post whose content renders a shortcode; the shortcode enqueues it as well
when it runs, which covers widgets and page builders.

The templates take the font and the text colour from the theme and bring
everything else: sizes, spacing, cards, controls. They undo what themes do to
content inside them — bullets on lists, oversized headings, restyled selects
(select2 included) — so they look the same in any theme.

### The Design tab

*Vehicles → Sync Settings → Design* sets the look without CSS, with a preview
beside the form that changes as you pick:

| Setting | Changes |
|---|---|
| **Colour scheme** | light or dark; dark suits a theme with a dark background and light text, and puts `wmds-dark` on `<body>` |
| **Primary colour** | buttons, chosen filters, the price slider and the focus outline |
| **Text on the primary colour** | left empty, white or black, whichever is easier to read on the primary colour |
| **Cards and fields** | background of the vehicle cards, the filter bar, the price box and the form fields; filter chips sit a shade off it |
| **Borders** | outlines of cards and fields; field borders are drawn a little stronger |
| **Corners** | square, slightly rounded, rounded (the default) or strongly rounded — cards, buttons, fields and pictures; filter chips stay round |

An empty colour keeps the plugin's own. In a theme with a colour palette
(`theme.json` or `editor-color-palette`), its colours are offered below each
colour picker. The preview points out a card colour the scheme's text would be
hard to read on. Only what you changed is printed, as custom properties right
after the stylesheet; with a page cache, clear it after saving.

### In CSS

Colours and radii are custom properties, and a handful of them restyle the
lot. Your own CSS for them wins over the Design tab when its selector is more
specific than `.wmds-scope` or it loads later:

```css
.wmds-scope {
	--wmds-accent: #c8102e;     /* buttons, active filters, slider */
	--wmds-on-accent: #fff;     /* text on the accent */
	--wmds-radius: 6px;         /* cards; -md and -sm for controls */
	--wmds-line: #d8d8d8;       /* borders */
	--wmds-surface: #fafafa;    /* cards and controls */
	--wmds-sticky-top: 7rem;    /* where the price box sticks below a fixed header */
}
```

A dark set of values ships with it and is opt-in: choose the dark scheme on
the Design tab, or put the class `wmds-dark` on any wrapper for a dark section
of an otherwise light site. Colours set on the Design tab apply in both sets.
It deliberately does not follow
`prefers-color-scheme` — that describes the visitor's system, not the theme.

## Logos and emission stickers

32 manufacturer logos ship with the plugin, from Abarth to Volvo, output via
`[vehicle-logo]`, on every card and detail page and beside the chosen make in
the filter bar. For a missing make, drop a
file into `wp-content/uploads/wmds-logos/` named after the make (`Tesla.png`).
Case, spaces and special characters do not matter — the lookup normalises both
sides, and `VW` finds `Volkswagen`.

The three German emission stickers ship as SVG, named after the colour the
feed reports: `assets/emission-stickers/{red,yellow,green}.svg`. Group 1
carries no sticker and resolves to nothing. Inside the loop the shortcode reads
`emissionSticker_key` from the vehicle; pass `sticker="EMISSIONSSTICKER_GREEN"`
to force one. `WMDS_Stickers::url()` and `$vehicle->emission_sticker_url()`
return the file for a template.

The consumption disclaimer on the detail page is prescribed verbatim by the
Pkw-EnVKV, so the German catalogue carries the statutory wording rather than a
translation of the English source.

## Structured data and social previews

A vehicle page carries a complete `Car` node in JSON-LD: make as a `Brand`,
model, body type, colour, fuel, transmission, doors, seats, previous owners,
first registration as a date, CO₂, and engine power and displacement as
quantities with their UN/CEFACT unit codes — `KWT`, `CMQ`, `KMT` — so a number
is read as a number rather than as text. The price, the currency, the
availability and the dealer sit in an `Offer`. The archive carries an
`ItemList` of the vehicles on the page.

**What the feed does not state is left out.** No brand is invented for a
vehicle without a make, no offer is claimed for a vehicle without a price, and
an engine power of zero is not an engine specification.

Open Graph and Twitter cards go out alongside, so a link shared anywhere shows
the photo, the title and the price. They are **suppressed automatically** when
Yoast, Rank Math, SEOPress, AIOSEO or The SEO Framework is active: two sets of
`og:` tags on one page are worse than none. The JSON-LD stays either way,
since those plugins do not describe a vehicle.

## Google vehicle ads

The plugin provides a feed of the inventory for **Google Merchant Center**,
the source of vehicle ads: picture, price, mileage and the dealership's
location right in Google Search, linked to the vehicle page. It is switched on
under *Settings → Embedding → Google vehicle ads*, together with the store
code of the dealership's Google Business Profile.

The tab then shows the feed's address. In Merchant Center it is added as a
primary data source for vehicle ads, fetched daily. The address carries a key,
because the feed lists vehicle identification numbers; *New feed address*
replaces the key, and the old address stops working.

The feed lists passenger cars with title, description, all pictures, price,
condition, make, model, year, mileage, VIN, colour, body style, engine, first
registration, fuel or power consumption, CO₂, electric range, emission
standard, the CO₂ class as WLTP certification, and the equipment. It follows
every change the sync makes.

Below the address a **checklist** names every vehicle that lacks something:

- without a picture, price, make, model, year, mileage or colour, a vehicle is
  **left out** — Google would reject it anyway
- without a VIN, or a new or nearly new car without a CO₂ class, it is listed,
  with a hint

What Merchant Center rejects beyond that it names under *Products → Needs
attention*. `wmds_merchant_row` changes a vehicle's line before it goes out,
for example to give each branch its own store code.

Vehicle ads in Germany and the rest of Europe are an **open beta**: Google
enables them for a Merchant Center account on request. The feed is ready for
it; the request is the dealer's.

## FacetWP

The plugin filters on its own and needs FacetWP for nothing. A site that was
built on FacetWP keeps working all the same:

- the meta keys appear in the facet source list under **mobile.de** with
  readable labels, instead of being typed as `cf/price_raw` from memory
- the sort orders the filter bar offers are offered to a FacetWP template too
- a vehicle is re-indexed once the import has finished writing it

The last one is a fix, not a convenience. FacetWP indexes when a post is
saved; the import saves the post first and writes the meta afterwards, so what
FacetWP indexed on its own was the state *before* the update. It can be
switched off under *Embedding* where the index is maintained elsewhere.
