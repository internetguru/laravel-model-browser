# Laravel Model Browser (internetguru/laravel-model-browser)

Livewire lists of Eloquent models as a table or cards, with Gmail-style search, a filter panel, sorting, column statistics and CSV export. The full reference is `vendor/internetguru/laravel-model-browser/README.md`. Note the namespace: `Internetguru\ModelBrowser`, with a lowercase `g`.

## Usage

- Render a list with `<livewire:table-model-browser model="App\Models\Order@summary" … />`, or `base-model-browser` for cards. `@summary` names a static method on the model returning the base query. Put eager loading and joins there, or pass `with`.
- Main props:
  - `viewAttributes`: column key → translated label; dot paths reach relations
  - `exportAttributes`: extra CSV columns, to-one relations only
  - `formats`, `rawFormats`, `alignments`
  - `defaultSortColumn` / `defaultSortDirection`, `enableSort`
  - `filters` + `filterSessionKey`
  - `statsAttributes` (every column by default, `[]` for none) / `statsLimit`, `exportLimit`, `refreshInterval`
  - `title`: the list's translated name, heading each statistics menu
  - `statsTextAttributes`: columns of numeric-looking texts, such as order numbers, that get no numeric statistics
  - `perPageMax`: the most rows a page holds (150 by default); raise it with `perPage` to print every row
  - table only: `columnWidths`, `lightDarkStep`, `fullscreen` (the fullscreen switch; `model-browser.fullscreen` config for every table)
  - table only: `columnGroups` (group label → column keys of `viewAttributes`, each in one group only; a header row above the labels), `groupBy` (one of the columns; equal consecutive raw values form a banded row group, the value shown once; grouped only while sorted by the group column, or also by `defaultSortColumn` with `defaultSortGroups` when that sort keeps equal values together), `rowClass` (`Class::method` or function name: row → classes), `columnClasses` (column → classes on all its cells), `rowDetail` (a view under a row, opened in the browser by its chevron or a click on the row, by the chevron alone with `rowDetailOnClick` false, and loaded from the server without rendering the table again; gets `$row` and `$browser`; only rows keyed by their model open; static markup, not printed or exported (add its data to `exportAttributes`); override `rowVersion($row)` when the detail shows data the row does not)
- The CSV export and copying the page are the items `mb-csv` and `mb-copy` of laravel-common's share modal; buttons under the list are the fallback where the modal does not offer them. A test clicking an export opens the share modal first.
- The table prints as a table whose header repeats on every page, without its controls.
- Labels are translation calls in the view, such as `__('summary.created_at')`.

## Formatters

- `formats` and `rawFormats` map an attribute to the **name of a global function**, defined in the application's `app/Support/helpers.php`. Blade components cannot be used there.
- The function is called as `fn($value, $item)`. `$item` is `null` when formatting a column statistic such as `SUM`, so a formatter must cope without the row; a value in the statistics' list of values gets a row it came from. It is **not called at all when the value is `null`**, so handle "empty" in the view's default rather than in the formatter.
- A `formats` function returns HTML, echoed unescaped, so escape user data (`e()`). A value without a `formats` function is escaped, shown as text. For a label, return `toLabelHtml()` or `Label::html()` from laravel-common.
- A `rawFormats` function returns the plain value used for sorting and the CSV export. Give one to every column whose `formats` output is markup, including cast enums, so sorting and exports stay plain text.
- A column may name a to-one relation itself (`'author'`, `'payment.user'`); its value is then the related model, so one `formats` and one `rawFormats` function serve every column holding that kind of model. Always give such a column both, or it shows as JSON.

## Filters

- Filter names (the `filters` keys) are kebab case, such as `created-by`; any other name throws on mount.
- Each `filters` entry has:
  - `type`: `string`, `number`, `date`, `options` or `checkbox`
  - `label`, and optionally `rules`, `url`, `timezone`, `preprocessor` (a function name or a public static `Class::method` that turns the typed value into the stored form)
  - `column` (auto-applied), or `columns` for an OR group
  - `relation` (dot path, wrapped in `whereHas`)
  - `options` for the `options` type
- A `number` or `date` filter takes a range: `price:1000..2000`, `price:..1000`, `price:1000..`, or `price:1000` for exactly that value. A date bound spans the period it names: `created:2026` is the year, `created:2026-10` the month, `created:"3 days ago"` that day. Both bounds must hold for the same related row. Never define a pair of separate from/to filters.
- A filter without `column`/`columns` is not applied automatically. Read it in the model's summary method through the `HasModelBrowserFilters` trait, with `getModelBrowserFilterRange()` for the bounds of a range; the model's `$modelBrowserFilterSessionKey` must equal the component's `filterSessionKey`.
- The search syntax is `name:john`, `name:"John Doe"`, free text over the string filters, and a bare `name:` (or `name:""`) for rows with no value. The active query lives in the `q` URL parameter, so a list can be linked to with a filter applied.
- In laravel-common's safe mode a list ignores free text, offers no statistics or CSV export and limits paging; filters keep working.

## Views and assets

- Views are namespaced `model-browser::` and overridden in `resources/views/vendor/model-browser`. Sass comes from `@import 'ig::model-browser/main'`.
