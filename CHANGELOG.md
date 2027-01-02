# Change Log
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/)
and this project adheres to [Semantic Versioning](http://semver.org/).

## [Unreleased]

## [10.12.0] - 2027-01-01

_Stable release based on [10.12.0-rc.1]._

## [10.12.0-rc.1] - 2027-01-01

### Added

- A table wider than its place keeps its horizontal scrollbar at the bottom of the window, so it is at hand in the middle of a long list too.

## [10.11.0] - 2026-12-31

_Stable release based on [10.11.0-rc.1]._

## [10.11.0-rc.1] - 2026-12-31

### Changed

- In safe mode the column statistics and the CSV export stay in place, grayed out, and tell the reason in a tooltip.
- Require laravel-common `^15.2`.

## [10.10.0] - 2026-12-30

_Stable release based on [10.10.0-rc.1]._

## [10.10.0-rc.1] - 2026-12-30

### Added

- In laravel-common's safe mode a list ignores full text and says so, offers no column statistics or CSV export, and ends paging at 50 rows a page and 1000 rows in total (`safe_per_page_max`, `safe_max_depth`). Filters keep working.

### Changed

- Require laravel-common `^15.1`.

## [10.9.0] - 2026-12-30

_Stable release based on [10.9.0-rc.1]._

## [10.9.0-rc.1] - 2026-12-30

### Changed

- Works with laravel-common 15.

## [10.8.0] - 2026-12-30

_Stable release based on [10.8.0-rc.1]._

## [10.8.0-rc.1] - 2026-12-30

### Added

- `rowDetailOnClick` of the table; with `false` a row's detail opens only by its toggle, not by a click anywhere on the row.

## [10.7.0] - 2026-12-27

_Stable release based on [10.7.0-rc.1]._

## [10.7.0-rc.1] - 2026-12-27

## [10.6.1] - 2026-12-23

### Security

- The CSV download checks the access again like every other request of the list: the `auth` and `can` middleware of its page and the component's `boot()` and `hydrate()`. Before, whoever had once opened the list, or kept its page, could go on downloading the export after signing out or losing the permission.

## [10.6.0] - 2026-12-22

_Stable release based on [10.6.0-rc.1]._

## [10.6.0-rc.1] - 2026-12-22

### Changed

- The share modal, its link and its buttons are called "Share and export" on a page whose modal offers the exports of a list; needs laravel-common 14.6.

## [10.5.0] - 2026-12-22

_Stable release based on [10.5.0-rc.1]._

## [10.5.0-rc.1] - 2026-12-22

### Changed

- The CSV export and copying the page moved from the buttons under a list to laravel-common's share modal, as its items `mb-csv` and `mb-copy`. The buttons stay on a page without the modal, for an export the modal does not offer, in fullscreen, and for any further list of a page.
- Requires laravel-common 14.5.

## [10.4.0] - 2026-12-21

_Stable release based on [10.4.0-rc.1]._

## [10.4.0-rc.1] - 2026-12-21

### Added

- A filter's `preprocessor` may be a public static method, such as `App\Support\Codes::normalize`, besides a global function.

## [10.3.0] - 2026-12-20

_Stable release based on [10.3.0-rc.1]._

## [10.3.0-rc.1] - 2026-12-20

### Changed

- Works with laravel-common 14.

## [10.2.0] - 2026-12-20

_Stable release based on [10.2.0-rc.1]._

## [10.2.0-rc.1] - 2026-12-20

### Changed

- Works with laravel-common 13.

## [10.1.0] - 2026-12-17

_Stable release based on [10.1.0-rc.1]._

## [10.1.0-rc.1] - 2026-12-17

### Added

- A table opens a row to show a detail view under it (`rowDetail`) by a chevron at the row's start or a click; it opens in the browser, loads only the detail, not the whole table, says when it could not load, and is not printed.

## [10.0.0] - 2026-12-14

_Stable release based on [10.0.0-rc.1]._

## [10.0.0-rc.1] - 2026-12-14

Upgrading from 9.x, a major release:

- Give a column a `formats` function where its value is HTML to render; plain values are now escaped.
- Update styles and tests that rely on the old header markup or on the inline `grid-template-columns`, now the `--grid-columns` custom property.
- Wrap an application rule setting `display` on `.model-browser-table .grid-cell` in `@media screen`, so a printed table keeps its layout.
- Add the new parameters to a subclass overriding `TableModelBrowser::mount()`.
- Expect every table to look slightly different: sizes in `rem`, full-size pagination buttons and no faded states.

### Added

- A table groups its columns under a second header row (`columnGroups`) and its consecutive rows with the same value of a column (`groupBy`), shown once and banded per group; rows are grouped while sorted by that column, or by the default sort with `defaultSortGroups`.
- A table gives its rows classes from a function (`rowClass`) and the cells of a column classes of their own (`columnClasses`).
- A table prints as a table whose header repeats on every page, without its controls; `perPageMax` lets an application put more rows on one page, e.g. all of them for printing.
- A table has ARIA table roles, and a sortable column's label is a button.

### Changed

- **Breaking:** A value without a `formats` function is shown escaped, as text; give a column whose value is HTML a `formats` function.
- **Breaking:** `TableModelBrowser::mount()` takes the new `columnGroups`, `groupBy`, `defaultSortGroups`, `rowClass` and `columnClasses` parameters; a subclass overriding it must accept them.
- **Breaking:** A table's header rows are wrapped in `.grid-head`, no longer a direct child of `.grid-table`; grouped rows are wrapped in `.grid-group`; a column's sort switch is a `<button class="grid-sort">` holding its label. Update styles relying on the old structure.
- **Breaking:** The table's column layout is the `--grid-columns` custom property instead of an inline `grid-template-columns`; update tests asserting the inline style.
- Sizes are in relative units instead of pixels, and the table's column layout and the card view are styled in Sass instead of inline styles.

### Fixed

- The browser can no longer grow a page beyond the page limit by setting the rows added by "load more" itself.
- A table spread over the whole window prints in full.
- Text and controls are no smaller than the base font size: the statistics icon is full size and the pagination buttons are no longer small.
- The statistics icon of a list too long to count, and a disabled "load more", are readable instead of faded.

## [9.7.0] - 2026-12-12

_Stable release based on [9.7.0-rc.1]._

## [9.7.0-rc.1] - 2026-12-12

### Changed

- The lists render their icons (sorting, filters, pagination, statistics, export, fullscreen) with laravel-common's `x-ig::icon`, so an application no longer registers them in Font Awesome; requires laravel-common 11.3 and allows 12.

## [9.6.0] - 2026-12-01

_Stable release based on [9.6.0-rc.1]._

## [9.6.0-rc.1] - 2026-12-01

### Changed

- Supports laravel-common 11.

## [9.5.0] - 2026-11-26

_Stable release based on [9.5.0-rc.1]._

## [9.5.0-rc.1] - 2026-11-26

### Added

- A table can leave out its fullscreen switch: the `fullscreen` parameter, or the `model-browser.fullscreen` config for every table.

## [9.4.0] - 2026-11-25

_Stable release based on [9.4.0-rc.1]._

## [9.4.0-rc.1] - 2026-11-25

### Changed

- Show the column statistics in a modal that scrolls on its own, while the page behind it is dimmed and still, so the statistics stay readable on small screens.

## [9.3.1] - 2026-11-25

### Fixed

- Resolving a SQLite connection no longer opens it: the `unaccent`, `unicode_lower` and `query_deadline` functions are added once the connection is used, so commands can be listed without the database file, as in the shared PHPStan workflow.

## [9.3.0] - 2026-11-23

_Stable release based on [9.3.0-rc.1]._

## [9.3.0-rc.1] - 2026-11-23

### Added

- A date filter takes a month by its English name: `october` is the whole of October this year, `october 2025` that month in 2025.

## [9.2.0] - 2026-11-20

_Stable release based on [9.2.0-rc.1]._

## [9.2.0-rc.1] - 2026-11-20

### Changed

- `whereLikeUnaccented()` quotes the column name; pass an SQL expression as `DB::raw()`.
- Works with laravel-common 10.

## [9.1.1] - 2026-11-19

### Fixed

- A CSV export over the export limit stops at the limit also on Laravel before 13.40, where a list that eager loads relations used to export every row.

## [9.1.0] - 2026-11-14

_Stable release based on [9.1.0-rc.1]._

## [9.1.0-rc.1] - 2026-11-14

### Changed

- The CSV button reads "Download all", or "Download 10,000" when the export limit applies, and no longer looks disabled; its confirmation states how many of the rows will be exported. The copy button reads "Copy page".

### Fixed

- A CSV export or `data-raw` attribute no longer breaks on an array, collection, enum or other non-text value: it is written as JSON or its value. A value that cannot be turned into text, or a failing `rawFormats` callback, throws in debug mode and is logged as a warning otherwise.

### Security

- CSV export cells starting with `=`, `+`, `-` or `@` get a leading apostrophe so spreadsheets do not run them as formulas; numbers are left as they are.

## [9.0.0] - 2026-11-13

_Stable release based on [9.0.0-rc.1]._

## [9.0.0-rc.1] - 2026-11-13

### Changed

- **Breaking:** requires `internetguru/laravel-common` 9.1. Apps overriding the `table`, `base` or `count` views must replace their `wire:poll` with `<x-ig::watch />` and key their rows with `rowKeys()`, as the package views do.
- A list with `refreshInterval` re-renders only when its rows or total count changed, in one request instead of two polls, so an idle list no longer flickers.

## [8.4.0] - 2026-11-10

_Stable release based on [8.4.0-rc.1]._

## [8.4.0-rc.1] - 2026-11-10

### Changed

- Works with `internetguru/laravel-common` 9.

## [8.3.0] - 2026-10-30

_Stable release based on [8.3.0-rc.1]._

## [8.3.0-rc.1] - 2026-10-30

### Added

- A column can hold a related model, e.g. `'author'`, so one formatter serves every column of users; see the README.

## [8.2.4] - 2026-10-09

### Fixed

- Excel shows accented characters in a CSV export correctly.

## [8.2.3] - 2026-10-07

### Fixed

- The column statistics menu stays on a phone's screen when its statistics load after it has opened.

## [8.2.2] - 2026-09-28

### Fixed

- The column statistics icon sits at the right edge of the column header and no longer makes a narrow column break its heading mid-word.

## [8.2.1] - 2026-09-28

### Fixed

- The column statistics icon no longer shifts sideways when the page and its statistics load.

## [8.2.0] - 2026-09-28

_Stable release based on [8.2.0-rc.1]._

## [8.2.0-rc.1] - 2026-09-28

### Changed

- Supports `internetguru/laravel-common` `^8`, with which the list's numbers follow the application's locale.

### Fixed

- The export limit in the truncation prompt and the over-limit error is formatted as a number, e.g. `1,500`.

## [8.1.0] - 2026-09-27

_Stable release based on [8.1.0-rc.1]._

## [8.1.0-rc.1] - 2026-09-27

### Added

- Column statistics include `MEDIAN`, `MEDIANNZ` and `MAXNZ`.
- Column statistics show `DISTINCT`, `EMPTY` and `NON-EMPTY` for every column, `EARLIEST` and `LATEST` for a date column, and the column's ten most frequent values with their counts and shares, or a note saying why they are not listed. The values go through the column's formatter with a row they came from, so they keep their links, and are aligned as their column.
- The `statsTextAttributes` prop names the columns whose values only look like numbers, such as order numbers, so they get no numeric statistics.
- The `title` prop names the list in the heading of each column statistics menu, e.g. "Orders / Amount".
- The `model-browser.stats_auto_limit` config value (500) loads the column statistics of a list up to that many rows right after its count.

### Changed

- CSV exports are named after the list and the time of the export, e.g. `vouchers-2026-09-27-1430.csv`, without the sort; the new `exportName` prop sets the list's part.
- The Copy page button and the column statistics copy button copy the values as they are shown, not the plain ones the CSV export holds.
- The column statistics menu shows its numeric part, `COUNT` and `COUNTNZ` included, only for a numeric column: `SUM`, then each statistic with its non-zero counterpart beside it under a *Non-empty* / *Non-zero* header, or a single value when the column has no zeros. Its labels are translated, e.g. `SOUČET` and `PRŮMĚR` in Czech.
- Column statistics leave out empty values (null or `''`) rather than counting them as zeros: `COUNT` is the number of filled values, and `AVG` and `MEDIAN` are taken over those. `false` counts as a value.
- `statsAttributes` defaults to every column; pass `[]` to turn the column statistics off.
- Column statistics load when a menu is first opened, showing a spinner meanwhile, and stay loaded across pages until the filters change.
- The total count shows an ellipsis while it loads, also right after a filter change instead of the previous total, in room reserved for a five-digit number so the pagination line does not shift. Changing the page keeps the total.

### Fixed

- The Copy page button copies the header row without the column statistics.
- The browser suggests past searches per list: each search input is named after the list's `filterSessionKey`.

## [8.0.1] - 2026-09-26

### Changed

- Range filters are labelled by type: min/max for numbers, earliest/latest for dates.

## [8.0.0] - 2026-09-25

_Stable release based on [8.0.0-rc.1]._

## [8.0.0-rc.1] - 2026-09-25

### Added

- `HasModelBrowserFilters::getModelBrowserFilterRange()` returns the bounds of a `number` or `date` filter, and `BaseModelBrowser::parseDatePeriod()` the first and last moment of a date bound.

### Changed

- **Breaking:** Filter names must be kebab case, such as `created-by`, or the component throws an `InvalidArgumentException` on mount; rename keys like `createdBy` or `created_by` in `filters`, in `HasModelBrowserFilters` lookups and in saved `q` links.
- **Breaking:** A `number` or `date` filter takes a range, such as `price:1000..2000`, `price:..1000` or `price:1000..`, and the filter panel shows an input for each bound. A single value is matched exactly. A date bound covers the whole year, month or day it names, so `created:2026-10` is all of October, and relative bounds such as `"3 days ago"` or `"last month"` span the unit they name.
- The filter panel lists its inputs one under another, with the two bounds of a range side by side.
- A date filter shows an error for a bound that is not a date, instead of ignoring it.
- A bare `paid:` searches for the rows a filter has no value on, like `paid:""`, and the query built from the filter panel writes it that way. A `""` typed into the panel is valid for every filter type.

### Removed

- **Breaking:** The `date_from`, `date_to`, `number_from` and `number_to` filter types and the `from` and `to` translations are gone; merge each from/to pair into one `number` or `date` filter, and read its bounds in model scopes with `getModelBrowserFilterRange()`.

## [7.4.3] - 2026-09-24

### Fixed

- A from and a to filter over the same columns are one range: both bounds must hold for the same related row, so a row before the range and another after it no longer match.

## [7.4.2] - 2026-09-23

### Changed

- A column's statistics icon is blue once its statistics are in, light grey while they load, and dark grey when there are too many rows to count them.

## [7.4.1] - 2026-09-23

### Fixed

- The statistics limit note reads "To show stats, reduce results below 5,000 using filters.", with the number written the way the locale writes it.

## [7.4.0] - 2026-09-23

_Stable release based on [7.4.0-rc.1]._

## [7.4.0-rc.1] - 2026-09-23

### Changed

- A column's statistics icon is greyed out and disabled until its statistics are in, instead of a spinner showing in the header.
- `model-browser.stats_limit` defaults to 5000 rows.

### Removed

- A summarized column's header no longer shows how many of its rows have a value, e.g. "Ordered by (145)", and `showsCountOfFilledRows()` and the `model-browser::global.stats.filled` translation are gone with it.

### Fixed

- The statistics menu stays within the visible part of the screen on a phone, and its labels no longer break mid-word.
- Column statistics and CSV exports keep the relations a model's summary method eager loads, instead of loading them row by row.

## [7.3.1] - 2026-09-23

### Fixed

- Column statistics, their notes and the header counts read at full size in the body colour, and an empty cell mark and the sort icons are dark enough to see.

## [7.3.0] - 2026-09-23

_Stable release based on [7.3.0-rc.1]._

## [7.3.0-rc.1] - 2026-09-23

### Added

- Guidelines for AI agents: `php artisan boost:update` adds how to use this package to the instructions of an application using Laravel Boost.

### Fixed

- The readme's formatter examples take their arguments in the order they are passed: the value first, then the row.

## [7.2.0] - 2026-09-16

_Stable release based on [7.2.0-rc.1]._

## [7.2.0-rc.1] - 2026-09-16

### Added

- Column statistics ~ an icon in the headers named by `statsAttributes` opens SUM, AVG, MIN, MAX, COUNT, AVGNZ, MINNZ and COUNTNZ, with a button copying them to the clipboard. Only one column's menu is open at a time, and its icon says so.
- A summarized column's header shows how many of its rows have a value at all, e.g. "Ordered by (145)", whenever some of them are empty. The room for it is kept from the start, with a spinner in it while the statistics load, so columns do not jump when the counts arrive.
- `statsLimit` parameter and `model-browser.stats_limit` config (1500) ~ above that many rows nothing is summarized and the menu asks for narrower filters.

## [7.1.0] - 2026-09-15

_Stable release based on [7.1.0-rc.1]._

## [7.1.0-rc.1] - 2026-09-15

### Changed

- "Load more results" is a link rather than a button: asking for more of the rows already on the page is not an action on a par with the controls around the table.

## [7.0.0] - 2026-09-08

_Stable release based on [7.0.0-rc.1]._

## [7.0.0-rc.1] - 2026-09-08

### Added

- Declare what the search box and each filter hold, so internetguru/laravel-common can clean up what they submit. A number filter is treated as a number, a date filter as a date.

### Changed

- **Breaking.** Require Laravel 13 and internetguru/laravel-common 7. Support for Laravel 11, Laravel 12 and earlier laravel-common releases is dropped.

## [6.6.1] - 2026-09-07

### Fixed

- Move checkboxes to separate line.

## [6.6.0] - 2026-09-07

_Stable release based on [6.6.0-rc.1]._

## [6.6.0-rc.1] - 2026-09-07

### Added

- Add checkbox type.

## [6.5.0] - 2026-09-07

_Stable release based on [6.5.0-rc.1]._

## [6.5.0-rc.1] - 2026-09-07

### Added

- Search for the rows a filter has no value on with `attribute:""` ~ e.g. `ordered_by:""` finds the orders nobody is named on. Over a `relation` it finds the rows missing the relation altogether.
- "Load more results" button under the table ~ shows another 20 rows below the ones already there, without leaving the page.

### Changed

- The result window and the total count now share one line above the table, reading `1–20 of 176` next to the previous/next buttons.
- Previous and next always move by one page of 20 and drop the rows "load more" added ~ every page is the same size, however much was loaded into the one before it.
- Applications overriding the published `pagination` view have to follow ~ it now takes a `skip` prop and renders the total in a `count` slot.

### Removed

- The page-limit select, and with it the saved per-page preference (`PER_PAGE_PREFERENCE`) ~ a page holds 20 rows and grows on demand instead.

## [6.4.1] - 2026-09-07

### Fixed

- Minimize the vertical gaps before and after the filter bar in both the table and card browsers.

## [6.4.0] - 2026-09-02

_Stable release based on [6.4.0-rc.1]._

## [6.4.0-rc.1] - 2026-09-02

### Added

- `exportAttributes` parameter ~ columns that are hidden in the table but included in the CSV export, e.g. a related user's e-mail next to their name.

## [6.3.0] - 2026-09-02

_Stable release based on [6.3.0-rc.1]._

## [6.3.0-rc.1] - 2026-09-02

### Added

- Reflect the active filter in the URL via the `q` query parameter ~ browser-filter URLs are shareable and bookmarkable, and back/forward navigates between filter states.

### Changed

- Filter initialization priority is now per-filter `url` parameters > `q` > session. A `q` parameter fully describes the filter state, so session values are no longer merged into it.

## [6.2.0] - 2026-09-02

_Stable release based on [6.2.0-rc.1]._

## [6.2.0-rc.1] - 2026-09-02

### Added

- Filter config key `columns` ~ an OR group of columns for a single filter, so e.g. a name + e-mail pair can be collapsed into one input. Each entry may override `column`, `relation`, `preprocessor`, `ascii_fast`, `type` or `timezone` for that column only.

## [6.1.1] - 2026-08-31

### Changed

- Update composer packages and add support for laravel-common v6.

## [6.1.0] - 2026-08-26

_Stable release based on [6.1.0-rc.1]._

## [6.1.0-rc.1] - 2026-08-26

### Added

- **Copy page** button in both browser views ~ copies the current page's rows to the clipboard (plain-text TSV + HTML table) using the raw `data-raw` cell values.

## [6.0.1] - 2026-08-23

### Fixed

- Make search box remember history.

## [6.0.0] - 2026-08-23

_Stable release based on [6.0.0-rc.1]._

## [6.0.0-rc.1] - 2026-08-23

### Changed

- **BREAKING:** CSV export cells now use the raw underlying attribute value by default instead of the `formats`-rendered display value. If a column's exported value must keep its previous formatted representation, add a matching `rawFormats` entry for it. Major version bumped due to this behavior change.

### Added

- `data-raw` HTML attribute on cells (also used as the CSV export cell value) ~ defaults to the underlying attribute value (empty only when that value is empty/null), overridable per attribute via the optional `rawFormats` parameter.

## [5.3.3] - 2026-08-05

### Fixed

- Update no-match filter text.

## [5.3.2] - 2026-07-20

### Fixed

- Truncate export entries when over limit.

## [5.3.1] - 2026-07-09

### Fixed

- Explain the exceeded export limit in a JS alert on button click.

## [5.3.0] - 2026-07-09

_Stable release based on [5.3.0-rc.1]._

## [5.3.0-rc.1] - 2026-07-09

### Added

- Cap CSV exports at a configurable row limit ~ `exportLimit` parameter or `model-browser.export_limit` config, default 1500.

## [5.2.1] - 2026-07-08

### Fixed

- Lift the PHP execution time limit while streaming a CSV export.
- Add a top margin between the table and the CSV download button.
- Fix the CSV download button icon with FontAwesome SVG replacement.

## [5.2.0] - 2026-07-08

_Stable release based on [5.2.0-rc.1]._

## [5.2.0-rc.1] - 2026-07-08

### Changed

- Stream CSV exports directly to the browser through a dedicated endpoint (`model-browser/download-csv`) instead of Livewire's buffered, base64-encoded file downloads — large exports start immediately and no longer hold the whole file in memory.
- Read CSV export rows with a single streamed query (`cursor()`, or `lazy()` when eager loads are configured) instead of offset-based `chunk()`.

### Added

- Show a spinner on the CSV download button until the download starts (the button is disabled meanwhile).

## [5.1.1] - 2026-07-07

### Fixed

- Fix tests.

## [5.1.0] - 2026-07-07

_Stable release based on [5.1.0-rc.1]._

## [5.1.0-rc.1] - 2026-07-07

### Removed

- Remove the bottom pagination bar from the table and grid views, keeping only the top one.

## [5.0.0] - 2026-06-02

_Stable release based on [5.0.0-rc.1]._

## [5.0.0-rc.1] - 2026-06-02

### Changed

- **BREAKING:** Migrate to Livewire 4.
- Mark `downloadCsv()` as `#[Renderless]` to improve the performance.
- Expose the paginated rows as a computed property and load the total count inside a dedicated Livewire 4 "count" island, so loading/refreshing the count no longer re-runs the data query.
- Move the total result count out of each pagination bar into a single summary line (pagination bars now show the current range only).

### Removed

- Drop support for Livewire 3 and Laravel 9 / 10.
- Remove the non-functional `wire:lazy` attribute from the table component.

### Fixed

- Un-skip and fix the CSV download test.

## [4.2.1] - 2026-06-02

### Fixed

- Add support for livewire 4 and laravel 12 and 13.

## [4.2.0] - 2026-06-01

_Stable release based on [4.2.0-rc.1]._

## [4.2.0-rc.1] - 2026-06-01

## [4.1.7] - 2026-05-21

### Fixed

- Speed-up filtering and search.

## [4.1.6] - 2026-05-20

### Fixed

- Apply preprocessor also to free text search.

## [4.1.5] - 2026-05-20

### Fixed

- Fix no results to show filters not view attributes.
- Add preprocessor option for filters.

## [4.1.4] - 2026-05-20

### Fixed

- Show no results in which columns"

## [4.1.3] - 2026-05-12

### Fixed

- Fix pagination count for complex queries.

## [4.1.2] - 2026-04-07

### Fixed

- Add restrict option for options filter type, do not restrict by default.

## [4.1.1] - 2026-04-06

### Fixed

- Fix option select.

## [4.1.0] - 2026-03-11

_Stable release based on [4.1.0-rc.1]._

## [4.1.0-rc.1] - 2026-03-11

### Changed

- Separate HasSearchFilters Trait.

## [4.0.3] - 2026-03-11

### Fixed

- Allow decimal point numbers in number filters.

## [4.0.2] - 2026-03-11

### Fixed

- Make 'All' option configurable by noAll"

## [4.0.1] - 2026-03-11

### Fixed

- Make filters blade configurable ~ reusable.

## [4.0.0] - 2026-02-25

_Stable release based on [4.0.0-rc.1]._

## [4.0.0-rc.1] - 2026-02-25

### Changed

- Update major version to 4.

## [3.2.0] - 2026-02-25

_Stable release based on [3.2.0-rc.1]._

## [3.2.0-rc.1] - 2026-02-25

### Changed

- Update laravel-common to v5.

## [3.1.9] - 2026-02-25

### Fixed

- Fix readme.

## [3.1.8] - 2026-02-15

### Fixed

- Update date_to to interpret 00:00 as end of the day.

## [3.1.7] - 2026-02-15

### Fixed

- Make filter buttons clearable.

## [3.1.6] - 2026-02-14

### Fixed

- Skip editable for all filter forms.

## [3.1.5] - 2026-02-14

### Fixed

- Fix editable for filters.

## [3.1.4] - 2026-02-14

### Added

- Add timezone config for date filters.

### Fixed

- Fix updating table.
- Skip invalid filter values and treat unknown filters as fulltext.

## [3.1.3] - 2026-02-11

### Fixed

- Add search lr margin.
- Search also in option filters.
- Do not show sort arrow when sort is disabled.

### Changed

- Update pagination and show total results.
- Use AND in search instead of OR.

### Added

- Add refreshInterval init option.

## [3.1.2] - 2026-02-08

### Fixed

- Update README.

## [3.1.1] - 2026-02-08

### Fixed

- Do not auto-apply filters without specified column.

## [3.1.0] - 2026-02-07

_Stable release based on [3.1.0-rc.1]._

## [3.1.0-rc.1] - 2026-02-07

### Changed

- Add primary search box with configurable searchable columns.
- Show filters in overlay hidden by default.

## [3.0.9] - 2026-02-07

### Changed

- Add column and relation filter config keys and auto apply filters.

## [3.0.8] - 2026-02-07

### Fixed

- Fix register unaccent macro.

## [3.0.7] - 2026-02-07

### Fixed

- Do not show option filter with only one option.

## [3.0.6] - 2026-02-07

### Fixed

- URL filters clears other filters.

## [3.0.5] - 2026-02-07

### Fixed

- Rename filter buttons.

## [3.0.4] - 2026-02-07

### Fixed

- If search value contains accented characters, do an exact (accent-sensitive) match.

## [3.0.3] - 2026-02-07

### Added

- Add user per-page settings.
- `whereLikeUnaccented` query macro.

### Fixed

- Fix pagination number format.
- Design filters to be mobile-first.

## [3.0.2] - 2026-02-04

### Fixed

- Fix broken html structure.

## [3.0.1] - 2026-02-04

### Fixed

- Make some UI fixes.

## [3.0.0] - 2026-02-04

_Stable release based on [3.0.0-rc.1]._

## [3.0.0-rc.1] - 2026-02-04

### Changed

- Do not fetch all data from database at once use pagination, filtering and sorting on database level.
- Method from `model` attributte must return query builder instead of collection.

### Removed

- Remove default frontend filters.

## [2.0.6] - 2026-01-25

### Fixed

- Fix pushing workflow badges.

## [2.0.5] - 2026-01-25

### Fixed

- Fix github workflow is sometimes canceled.

## [2.0.4] - 2026-01-25

### Fixed

- Fix github workflow concurrecy.

## [2.0.3] - 2026-01-25

### Fixed

- Fix github workflow.

## [2.0.2] - 2026-01-25

### Changed

- Update license to CC BY-NC-SA 4.0.

## [2.0.1] - 2025-12-04

### Fixed

- Fix deprecated mb_convert_encoding.

## [2.0.0] - 2025-12-02

_Stable release based on [2.0.0-rc.1]._

## [2.0.0-rc.1] - 2025-12-02

### Changed

- Update laravel-common to v4.
- Update PHP requirement to ^8.4.

## [1.4.1] - 2025-11-14

### Changed

- Support laravel-common v3.

## [1.4.0] - 2025-08-25

_Stable release based on [1.4.0-rc.1]._

## [1.4.0-rc.1] - 2025-08-25

### Added

- Add danish translation.

## [1.3.0] - 2025-06-30

_Stable release based on [1.3.0-rc.1]._

## [1.3.0-rc.1] - 2025-06-30

### Changed

- Generate semantic export name.

## [1.2.0] - 2025-06-20

_Stable release based on [1.2.0-rc.1]._

## [1.2.0-rc.1] - 2025-06-20

## [1.1.2] - 2025-06-11

### Fixed

- Fix formatting composite keys.

## [1.1.1] - 2025-05-15

### Fixed

- Fix fuzzy match highlight.

## [1.1.0] - 2025-05-15

_Stable release based on [1.1.0-rc.1]._

## [1.1.0-rc.1] - 2025-05-15

### Changed

- Design empty cell background as empty string.
- Trim "fuzzy match" filter.

## [1.0.3] - 2025-05-15

### Fixed

- Support `laravel-common:^2`.

## [1.0.2] - 2025-05-14

### Fixed

- Export stripped values.

## [1.0.1] - 2025-05-14

### Fixed

- Export itemValue instead of stval.

## [1.0.0] - 2025-05-09

_Stable release based on [1.0.0-rc.1]._

## [1.0.0-rc.1] - 2025-05-09

### Changed

- Update `laravel-common` version to `^1`.

## [0.12.2] - 2025-04-25

### Fixed

- Fix empty data.

## [0.12.1] - 2025-04-25

### Fixed

- Change laravel-common version to `^0`.

## [0.12.0] - 2025-04-17

_Stable release based on [0.12.0-rc.1]._

## [0.12.0-rc.1] - 2025-04-17

### Changed

- Update laravel-common version to `^0.13`.

## [0.11.0] - 2025-04-16

_Stable release based on [0.11.0-rc.1]._

## [0.11.0-rc.1] - 2025-04-16

### Changed

- Update laravel-common version to `^0.12`.

## [0.10.0] - 2025-04-16

_Stable release based on [0.10.0-rc.1]._

## [0.10.0-rc.1] - 2025-04-16

### Changed

- Add quotation marks to support exact match in filter instead of fuzzy ansii match.
- Visualize empty cells with css instead of fallback to dash.

## [0.9.0] - 2025-04-16

_Stable release based on [0.9.0-rc.1]._

## [0.9.0-rc.1] - 2025-04-16

### Changed

- Update laravel-common version to `^0.11`.

## [0.8.6] - 2025-04-16

### Fixed

- Fix inactive sort arrow color.

## [0.8.5] - 2025-04-14

### Fixed

- Allow filter to dash (empty data).

## [0.8.4] - 2025-04-14

### Fixed

- Fix changing filter resets pagination.

## [0.8.3] - 2025-04-11

### Fixed

- Update laravel-common version to `^0.10`.

## [0.8.2] - 2025-04-09

### Fixed

- Update laravel-common version to `^0.9`.

## [0.8.1] - 2025-04-09

### Fixed

- Fix header cell has visible overflow.

## [0.8.0] - 2025-04-09

_Stable release based on [0.8.0-rc.1]._

## [0.8.0-rc.1] - 2025-04-09

### Added

- Set max height to table cell to 3 rows with ellipsis.
- Add `column-widths` livewire attribute to allow setting column widths.

### Changed

- Reimplement HTML table to CSS grid.

## [0.7.0] - 2025-04-07

_Stable release based on [0.7.0-rc.1]._

## [0.7.0-rc.1] - 2025-04-07

- Update laravel-common to `^0.8`.

## [0.6.5] - 2025-04-01

### Changed

- Update laravel-common to `^0.7`.

## [0.6.4] - 2025-03-14

### Fixed

- Fix filter button styles.

## [0.6.3] - 2025-03-14

### Changed

- Update laravel-common version to `0.6`.

## [0.6.3] - 2025-03-14

## [0.6.2] - 2025-03-13

### Changed

- Update laravel common version to `0.5`.

## [0.6.1] - 2025-03-13

### Fixed

- Make filter button more compact.

## [0.6.0] - 2025-03-04

_Stable release based on [0.6.0-rc.1]._

## [0.6.0-rc.1] - 2025-03-04

### Changed

- Do not run `->get()` when custom function is provided.

## [0.5.5] - 2025-03-03

### Fixed

- Fix sort and allow click only to sort ico.

## [0.5.4] - 2025-03-03

### Fixed

- Fix sort with default sort.

## [0.5.3] - 2025-03-03

### Fixed

- Fix filter select and styles.

## [0.5.2] - 2025-02-28

### Fixed

- Fix table view for empty data.

## [0.5.1] - 2025-02-27

### Fixed

- Fix styles for small screens.

## [0.5.0] - 2025-02-27

_Stable release based on [0.5.0-rc.1]._

## [0.5.0-rc.1] - 2025-02-27

### Added

- Allow to select filter column.

## [0.4.8] - 2025-02-26

### Fixed

- Fix sort with ascents.

## [0.4.7] - 2025-02-26

### Fixed

- Fix indicate only primary sort.

## [0.4.6] - 2025-02-26

### Fixed

- Fix indicate only primary sort.

## [0.4.5] - 2025-02-26

### Fixed

- Indicate only primary sort.

## [0.4.4] - 2025-02-25

### Fixed

- Fix custom sort comparator functions.

## [0.4.3] - 2025-02-25

### Fixed

- Support sort comparator function.

## [0.4.2] - 2025-02-24

### Fixed

- Fix missing filter highlight.

## [0.4.1] - 2025-02-24

### Fixed

- Fix base view.

## [0.4.0] - 2025-02-24

_Stable release based on [0.4.0-rc.1]._

## [0.4.0-rc.1] - 2025-02-24

### Added

- Allow multiple default sort entries applied after user sort.

### Changed

- Merge `deafultSortBy` and `defaultSortDirection` into `defaultSort` array attribute.

## [0.3.0] - 2025-02-23

_Stable release based on [0.3.0-rc.1]._

## [0.3.0-rc.1] - 2025-02-23

### Changed

- Refactor database filter, sort and pagination to PHP level.

## [0.2.3] - 2025-02-23

### Fixed

- Fix table extra margin.

## [0.2.2] - 2025-02-19

### Fixed

- Add missing fullscreen button styles, update look.

## [0.2.1] - 2025-02-19

### Fixed

- Fix laravel-common require version.

## [0.2.0] - 2025-02-19

_Stable release based on [0.2.0-rc.1]._

## [0.2.0-rc.1] - 2025-02-19

## [0.1.0] - 2024-10-21

_Stable release based on [0.1.0-rc.1]._

## [0.1.0-rc.1] - 2024-10-21

## [0.0.0] - 2024-10-21

### Added

- New changelog file.

[Unreleased]: https://github.com/internetguru/laravel-model-browser/compare/staging...dev
[10.12.0]: https://github.com/internetguru/laravel-model-browser/compare/v10.11.0...v10.12.0
[10.12.0-rc.1]: https://github.com/internetguru/laravel-model-browser/compare/v10.11.0...staging
[10.11.0]: https://github.com/internetguru/laravel-model-browser/compare/v10.10.0...v10.11.0
[10.11.0-rc.1]: https://github.com/internetguru/laravel-model-browser/compare/v10.10.0...staging
[10.10.0]: https://github.com/internetguru/laravel-model-browser/compare/v10.9.0...v10.10.0
[10.10.0-rc.1]: https://github.com/internetguru/laravel-model-browser/compare/v10.9.0...staging
[10.9.0]: https://github.com/internetguru/laravel-model-browser/compare/v10.8.0...v10.9.0
[10.9.0-rc.1]: https://github.com/internetguru/laravel-model-browser/compare/v10.8.0...staging
[10.8.0]: https://github.com/internetguru/laravel-model-browser/compare/v10.7.0...v10.8.0
[10.8.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v10.7.0
[10.7.0]: https://github.com/internetguru/laravel-model-browser/compare/v10.6.1...v10.7.0
[10.7.0-rc.1]: https://github.com/internetguru/laravel-model-browser/compare/v10.6.1...staging
[10.6.1]: https://github.com/internetguru/laravel-model-browser/compare/v10.6.0...v10.6.1
[10.6.0]: https://github.com/internetguru/laravel-model-browser/compare/v10.5.0...v10.6.0
[10.6.0-rc.1]: https://github.com/internetguru/laravel-model-browser/compare/v10.5.0...staging
[10.5.0]: https://github.com/internetguru/laravel-model-browser/compare/v10.4.0...v10.5.0
[10.5.0-rc.1]: https://github.com/internetguru/laravel-model-browser/compare/v10.4.0...staging
[10.4.0]: https://github.com/internetguru/laravel-model-browser/compare/v10.3.0...v10.4.0
[10.4.0-rc.1]: https://github.com/internetguru/laravel-model-browser/compare/v10.3.0...staging
[10.3.0]: https://github.com/internetguru/laravel-model-browser/compare/v10.2.0...v10.3.0
[10.3.0-rc.1]: https://github.com/internetguru/laravel-model-browser/compare/v10.2.0...staging
[10.2.0]: https://github.com/internetguru/laravel-model-browser/compare/v10.1.0...v10.2.0
[10.2.0-rc.1]: https://github.com/internetguru/laravel-model-browser/compare/v10.1.0...staging
[10.1.0]: https://github.com/internetguru/laravel-model-browser/compare/v10.0.0...v10.1.0
[10.1.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v10.0.0
[10.0.0]: https://github.com/internetguru/laravel-model-browser/compare/v9.7.0...v10.0.0
[10.0.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v9.7.0
[9.7.0]: https://github.com/internetguru/laravel-model-browser/compare/v9.6.0...v9.7.0
[9.7.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v9.6.0
[9.6.0]: https://github.com/internetguru/laravel-model-browser/compare/v9.5.0...v9.6.0
[9.6.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v9.5.0
[9.5.0]: https://github.com/internetguru/laravel-model-browser/compare/v9.4.0...v9.5.0
[9.5.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v9.4.0
[9.4.0]: https://github.com/internetguru/laravel-model-browser/compare/v9.3.1...v9.4.0
[9.4.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v9.3.1
[9.3.1]: https://github.com/internetguru/laravel-model-browser/compare/v9.3.0...v9.3.1
[9.3.0]: https://github.com/internetguru/laravel-model-browser/compare/v9.2.0...v9.3.0
[9.3.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v9.2.0
[9.2.0]: https://github.com/internetguru/laravel-model-browser/compare/v9.1.1...v9.2.0
[9.2.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v9.1.1
[9.1.1]: https://github.com/internetguru/laravel-model-browser/compare/v9.1.0...v9.1.1
[9.1.0]: https://github.com/internetguru/laravel-model-browser/compare/v9.0.0...v9.1.0
[9.1.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v9.0.0
[9.0.0]: https://github.com/internetguru/laravel-model-browser/compare/v8.4.0...v9.0.0
[9.0.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v8.4.0
[8.4.0]: https://github.com/internetguru/laravel-model-browser/compare/v8.3.0...v8.4.0
[8.4.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v8.3.0
[8.3.0]: https://github.com/internetguru/laravel-model-browser/compare/v8.2.4...v8.3.0
[8.3.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v8.2.4
[8.2.4]: https://github.com/internetguru/laravel-model-browser/compare/v8.2.3...v8.2.4
[8.2.3]: https://github.com/internetguru/laravel-model-browser/compare/v8.2.2...v8.2.3
[8.2.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v8.2.1...v8.2.2
[8.2.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v8.2.0...v8.2.1
[8.2.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v8.1.0...v8.2.0
[8.2.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v8.1.0
[8.1.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v8.0.1...v8.1.0
[8.1.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v8.0.1
[8.0.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v8.0.0...v8.0.1
[8.0.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v7.4.3...v8.0.0
[8.0.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v7.4.3
[7.4.3]: https://https://github.com/internetguru/laravel-model-browser/compare/v7.4.2...v7.4.3
[7.4.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v7.4.1...v7.4.2
[7.4.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v7.4.0...v7.4.1
[7.4.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v7.3.1...v7.4.0
[7.4.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v7.3.1
[7.3.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v7.3.0...v7.3.1
[7.3.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v7.2.0...v7.3.0
[7.3.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v7.2.0
[7.2.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v7.1.0...v7.2.0
[7.2.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v7.1.0
[7.1.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v7.0.0...v7.1.0
[7.1.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v7.0.0
[7.0.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v6.6.1...v7.0.0
[7.0.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v6.6.1
[6.6.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v6.6.0...v6.6.1
[6.6.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v6.5.0...v6.6.0
[6.6.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v6.5.0
[6.5.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v6.4.1...v6.5.0
[6.5.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v6.4.1
[6.4.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v6.4.0...v6.4.1
[6.4.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v6.3.0...v6.4.0
[6.4.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v6.3.0
[6.3.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v6.2.0...v6.3.0
[6.3.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v6.2.0
[6.2.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v6.1.1...v6.2.0
[6.2.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v6.1.1
[6.1.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v6.1.0...v6.1.1
[6.1.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v6.0.1...v6.1.0
[6.1.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v6.0.1
[6.0.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v6.0.0...v6.0.1
[6.0.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v5.3.3...v6.0.0
[6.0.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v5.3.3
[5.3.3]: https://https://github.com/internetguru/laravel-model-browser/compare/v5.3.2...v5.3.3
[5.3.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v5.3.1...v5.3.2
[5.3.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v5.3.0...v5.3.1
[5.3.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v5.2.1...v5.3.0
[5.3.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v5.2.1
[5.2.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v5.2.0...v5.2.1
[5.2.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v5.1.1...v5.2.0
[5.2.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v5.1.1
[5.1.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v5.1.0...v5.1.1
[5.1.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v5.0.0...v5.1.0
[5.1.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v5.0.0
[5.0.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v4.2.1...v5.0.0
[5.0.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v4.2.1
[4.2.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v4.2.0...v4.2.1
[4.2.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v4.1.7...v4.2.0
[4.2.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v4.1.7
[4.1.7]: https://https://github.com/internetguru/laravel-model-browser/compare/v4.1.6...v4.1.7
[4.1.6]: https://https://github.com/internetguru/laravel-model-browser/compare/v4.1.5...v4.1.6
[4.1.5]: https://https://github.com/internetguru/laravel-model-browser/compare/v4.1.4...v4.1.5
[4.1.4]: https://https://github.com/internetguru/laravel-model-browser/compare/v4.1.3...v4.1.4
[4.1.3]: https://https://github.com/internetguru/laravel-model-browser/compare/v4.1.2...v4.1.3
[4.1.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v4.1.1...v4.1.2
[4.1.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v4.1.0...v4.1.1
[4.1.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v4.0.3...v4.1.0
[4.1.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v4.0.3
[4.0.3]: https://https://github.com/internetguru/laravel-model-browser/compare/v4.0.2...v4.0.3
[4.0.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v4.0.1...v4.0.2
[4.0.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v4.0.0...v4.0.1
[4.0.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.2.0...v4.0.0
[4.0.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v3.2.0
[3.2.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.1.9...v3.2.0
[3.2.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v3.1.9
[3.1.9]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.1.8...v3.1.9
[3.1.8]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.1.7...v3.1.8
[3.1.7]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.1.6...v3.1.7
[3.1.6]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.1.5...v3.1.6
[3.1.5]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.1.4...v3.1.5
[3.1.4]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.1.3...v3.1.4
[3.1.3]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.1.2...v3.1.3
[3.1.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.1.1...v3.1.2
[3.1.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.1.0...v3.1.1
[3.1.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.0.9...v3.1.0
[3.1.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v3.0.9
[3.0.9]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.0.8...v3.0.9
[3.0.8]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.0.7...v3.0.8
[3.0.7]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.0.6...v3.0.7
[3.0.6]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.0.5...v3.0.6
[3.0.5]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.0.4...v3.0.5
[3.0.4]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.0.3...v3.0.4
[3.0.3]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.0.2...v3.0.3
[3.0.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.0.1...v3.0.2
[3.0.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v3.0.0...v3.0.1
[3.0.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v2.0.6...v3.0.0
[3.0.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v2.0.6
[2.0.6]: https://https://github.com/internetguru/laravel-model-browser/compare/v2.0.5...v2.0.6
[2.0.5]: https://https://github.com/internetguru/laravel-model-browser/compare/v2.0.4...v2.0.5
[2.0.4]: https://https://github.com/internetguru/laravel-model-browser/compare/v2.0.3...v2.0.4
[2.0.3]: https://https://github.com/internetguru/laravel-model-browser/compare/v2.0.2...v2.0.3
[2.0.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v2.0.1...v2.0.2
[2.0.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v2.0.0...v2.0.1
[2.0.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v1.4.1...v2.0.0
[2.0.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v1.4.1
[1.4.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v1.4.0...v1.4.1
[1.4.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v1.3.0...v1.4.0
[1.4.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v1.3.0
[1.3.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v1.2.0...v1.3.0
[1.3.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v1.2.0
[1.2.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v1.1.2...v1.2.0
[1.2.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v1.1.2
[1.1.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v1.1.1...v1.1.2
[1.1.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v1.1.0...v1.1.1
[1.1.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v1.0.3...v1.1.0
[1.1.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v1.0.3
[1.0.3]: https://https://github.com/internetguru/laravel-model-browser/compare/v1.0.2...v1.0.3
[1.0.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v1.0.1...v1.0.2
[1.0.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v1.0.0...v1.0.1
[1.0.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.12.2...v1.0.0
[1.0.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v0.12.2
[0.12.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.12.1...v0.12.2
[0.12.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.12.0...v0.12.1
[0.12.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.11.0...v0.12.0
[0.12.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v0.11.0
[0.11.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.10.0...v0.11.0
[0.11.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v0.10.0
[0.10.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.9.0...v0.10.0
[0.10.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v0.9.0
[0.9.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.8.6...v0.9.0
[0.9.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v0.8.6
[0.8.6]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.8.5...v0.8.6
[0.8.5]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.8.4...v0.8.5
[0.8.4]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.8.3...v0.8.4
[0.8.3]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.8.2...v0.8.3
[0.8.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.8.1...v0.8.2
[0.8.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.8.0...v0.8.1
[0.8.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.7.0...v0.8.0
[0.8.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v0.7.0
[0.7.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.6.5...v0.7.0
[0.7.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v0.6.5
[0.6.5]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.6.4...v0.6.5
[0.6.4]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.6.3...v0.6.4
[0.6.3]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.6.2...v0.6.3
[0.6.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.6.1...v0.6.2
[0.6.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.6.0...v0.6.1
[0.6.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.5.5...v0.6.0
[0.6.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v0.5.5
[0.5.5]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.5.4...v0.5.5
[0.5.4]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.5.3...v0.5.4
[0.5.3]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.5.2...v0.5.3
[0.5.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.5.1...v0.5.2
[0.5.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.5.0...v0.5.1
[0.5.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.4.8...v0.5.0
[0.5.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v0.4.8
[0.4.8]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.4.7...v0.4.8
[0.4.7]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.4.6...v0.4.7
[0.4.6]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.4.5...v0.4.6
[0.4.5]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.4.4...v0.4.5
[0.4.4]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.4.3...v0.4.4
[0.4.3]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.4.2...v0.4.3
[0.4.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.4.1...v0.4.2
[0.4.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.4.0...v0.4.1
[0.4.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.3.0...v0.4.0
[0.4.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v0.3.0
[0.3.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.2.3...v0.3.0
[0.3.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v0.2.3
[0.2.3]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.2.2...v0.2.3
[0.2.2]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.2.1...v0.2.2
[0.2.1]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.2.0...v0.2.1
[0.2.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.1.0...v0.2.0
[0.2.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v0.1.0
[0.1.0]: https://https://github.com/internetguru/laravel-model-browser/compare/v0.0.0...v0.1.0
[0.1.0-rc.1]: https://github.com/internetguru/laravel-model-browser/releases/tag/v0.0.0
[0.0.0]: git log v0.0.0
