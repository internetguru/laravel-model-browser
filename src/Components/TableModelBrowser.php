<?php

namespace Internetguru\ModelBrowser\Components;

use Closure;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;

class TableModelBrowser extends BaseModelBrowser
{
    #[Locked]
    public int $lightDarkStep;

    /** @var array<string, string> */
    #[Locked]
    public array $columnWidths;

    /** Offers the switch that spreads the table over the whole window. */
    #[Locked]
    public bool $fullscreen = true;

    /** @var array<string, list<string>> group label => its column keys */
    #[Locked]
    public array $columnGroups = [];

    #[Locked]
    public string $groupBy = '';

    /** The default sort keeps equal `groupBy` values together, so rows are grouped under it too. */
    #[Locked]
    public bool $defaultSortGroups = false;

    /** @var ''|callable-string e.g. `'App\Support\Report::rowClass'`: a row => its classes */
    #[Locked]
    public string $rowClass = '';

    /** @var array<string, string> column => classes of its cells, header included */
    #[Locked]
    public array $columnClasses = [];

    /** A view shown under a row once it is opened, given the row as `$row` and the browser as `$browser`. */
    #[Locked]
    public string $rowDetail = '';

    /** A click anywhere on the row opens its detail; false leaves that to the toggle alone. */
    #[Locked]
    public bool $rowDetailOnClick = true;

    /**
     * @param  array<string, string>  $viewAttributes
     * @param  array<string, string>  $exportAttributes
     * @param  array<string, callable>  $formats
     * @param  array<string, callable>  $rawFormats
     * @param  array<string, string>  $alignments
     * @param  array<string, array<string, mixed>>  $filters
     * @param  array<int|string, string|Closure>  $with
     * @param  list<string>|null  $statsAttributes
     * @param  list<string>  $statsTextAttributes
     * @param  array<string, string>  $columnWidths
     * @param  array<string, list<string>>  $columnGroups
     * @param  array<string, string>  $columnClasses
     * @return void
     */
    public function mount(
        string $model,
        array $viewAttributes = [],
        array $exportAttributes = [],
        array $formats = [],
        array $rawFormats = [],
        array $alignments = [],
        string $defaultSortColumn = '',
        string $defaultSortDirection = 'asc',
        bool $enableSort = true,
        array $filters = [],
        string $filterSessionKey = '',
        int $refreshInterval = 0,
        array $with = [],
        ?int $exportLimit = null,
        ?array $statsAttributes = null,
        ?int $statsLimit = null,
        string $exportName = '',
        array $statsTextAttributes = [],
        string $title = '',
        int $lightDarkStep = 1,
        array $columnWidths = [],
        ?bool $fullscreen = null,
        array $columnGroups = [],
        string $groupBy = '',
        string $rowClass = '',
        array $columnClasses = [],
        bool $defaultSortGroups = false,
    ) {
        parent::mount($model, $viewAttributes, $exportAttributes, $formats, $rawFormats, $alignments, $defaultSortColumn, $defaultSortDirection, $enableSort, $filters, $filterSessionKey, $refreshInterval, $with, $exportLimit, $statsAttributes, $statsLimit, $exportName, $statsTextAttributes, $title);
        $this->lightDarkStep = $lightDarkStep;
        $this->columnWidths = $columnWidths;
        $this->fullscreen = $fullscreen ?? (bool) config('model-browser.fullscreen');
        if ($rowClass !== '' && ! is_callable($rowClass)) {
            throw new InvalidArgumentException("rowClass '{$rowClass}' is not callable.");
        }
        if ($groupBy !== '' && ! array_key_exists($groupBy, $this->viewAttributes)) {
            throw new InvalidArgumentException("groupBy '{$groupBy}' is not a column of the table.");
        }
        if ($defaultSortGroups && ($groupBy === '' || $this->defaultSortColumn === '')) {
            throw new InvalidArgumentException('defaultSortGroups needs both groupBy and defaultSortColumn.');
        }
        $this->columnGroups = $columnGroups ?: $this->columnGroups;
        $this->validateColumnGroups($this->columnGroups);
        $this->groupBy = $groupBy;
        $this->rowClass = $rowClass;
        $this->columnClasses = $columnClasses;
        $this->defaultSortGroups = $defaultSortGroups;
    }

    /** @param  array<mixed>  $columnGroups */
    protected function validateColumnGroups(array $columnGroups): void
    {
        $groupOf = [];
        foreach ($columnGroups as $label => $columns) {
            if (! is_array($columns)) {
                throw new InvalidArgumentException("columnGroups '{$label}' must be a list of columns.");
            }
            foreach ($columns as $column) {
                if (! is_string($column)) {
                    throw new InvalidArgumentException("columnGroups '{$label}' must list columns by name.");
                }
                if (! array_key_exists($column, $this->viewAttributes)) {
                    throw new InvalidArgumentException("columnGroups '{$label}' column '{$column}' is not a column of the table.");
                }
                if (($groupOf[$column] ?? $label) !== $label) {
                    throw new InvalidArgumentException("columnGroups column '{$column}' is in both '{$groupOf[$column]}' and '{$label}'.");
                }
                $groupOf[$column] = $label;
            }
        }
    }

    /** @return list<array{label: ?string, columns: list<string>}> a group whose columns are apart heads each run */
    public function columnGroupCells(): array
    {
        if (empty($this->columnGroups)) {
            return [];
        }

        $groupOf = [];
        foreach ($this->columnGroups as $label => $columns) {
            foreach ($columns as $column) {
                $groupOf[$column] ??= (string) $label;
            }
        }

        $cells = [];
        $last = null;
        foreach (array_keys($this->viewAttributes) as $column) {
            $label = $groupOf[$column] ?? null;
            if ($label !== null && $last !== null && $cells[$last]['label'] === $label) {
                $cells[$last]['columns'][] = $column;

                continue;
            }
            $cells[] = ['label' => $label, 'columns' => [$column]];
            $last = array_key_last($cells);
        }

        return $cells;
    }

    /** Under any other order than `groupBy` (or an opted-in default) equal values need not be adjacent. */
    public function groupsRows(): bool
    {
        if ($this->groupBy === '') {
            return false;
        }
        $sortColumn = $this->enableSort ? $this->getActiveSortColumn() : $this->defaultSortColumn;
        if ($sortColumn === '') {
            return false;
        }

        return $sortColumn === $this->groupBy
            || ($this->defaultSortGroups && $sortColumn === $this->defaultSortColumn);
    }

    /**
     * @param  iterable<int, mixed>  $rows
     * @return list<list<int>> runs of the same `groupBy` value; one run of every row when ungrouped
     */
    public function rowGroups(iterable $rows): array
    {
        $grouped = $this->groupsRows();
        $groups = [];
        $previous = null;
        foreach ($rows as $index => $row) {
            $value = $grouped ? $this->itemValueRaw($row, $this->groupBy) : null;
            if ($groups === [] || $value !== $previous) {
                $groups[] = [];
            }
            $groups[array_key_last($groups)][] = $index;
            $previous = $value;
        }

        return $groups;
    }

    public function rowClassFor(mixed $row): string
    {
        if ($this->rowClass === '') {
            return '';
        }

        return self::classTokens((string) call_user_func($this->rowClass, $row));
    }

    /**
     * The detail view of a row on the current page, rendered without rendering the table again.
     *
     * @return string|false|null null once the row has left the page, false when reading the page ran out of time
     */
    #[Renderless]
    public function rowDetailHtml(string $key): string|false|null
    {
        if (! $this->expandsRow($key)) {
            return null;
        }
        $rowKeys = $this->rowKeys($this->rows);
        if ($this->rowsTimedOut()) {
            return false;
        }
        $index = array_search($key, $rowKeys, true);
        if ($index === false) {
            return null;
        }

        /** @var view-string $view checked by render() */
        $view = $this->rowDetail;

        return view($view, ['row' => $this->rows->items()[$index], 'browser' => $this])->render();
    }

    /** Only a row keyed by its model opens: a row keyed by its position would show another record's detail once the page changes. */
    public function expandsRow(string $key): bool
    {
        return $this->rowDetail !== '' && str_starts_with($key, 'mb-row-k');
    }

    /**
     * Changes with what the row shows, so an opened detail loads again when its row does.
     * Override it when the detail shows data the row does not.
     */
    public function rowVersion(mixed $row): string
    {
        $shown = [];
        foreach (array_keys($this->viewAttributes) as $column) {
            $shown[] = [$this->itemValueRaw($row, $column), $this->itemHtml($row, $column)];
        }

        // Keyed, so the hash in the page cannot be used to guess a value
        return substr(hash_hmac('sha256', (string) json_encode($shown, JSON_PARTIAL_OUTPUT_ON_ERROR), (string) config('app.key')), 0, 16);
    }

    /** An element id of a row's detail, unique on the page whatever the row's key holds. */
    public function rowDetailId(string $key): string
    {
        return $this->getId() . '-' . md5($key) . '-detail';
    }

    /** An element id of a row's first value, which names the row's toggle. */
    public function rowLabelId(string $key): string
    {
        return $this->getId() . '-' . md5($key) . '-label';
    }

    public function columnClass(string $column): string
    {
        return self::classTokens($this->columnClasses[$column] ?? '');
    }

    /** Class names only: printed unescaped in an attribute, row data could otherwise add attributes. */
    protected static function classTokens(string $classes): string
    {
        return implode(' ', preg_grep('/^[\w-]+$/u', preg_split('/\s+/u', $classes, -1, PREG_SPLIT_NO_EMPTY) ?: []) ?: []);
    }

    /**
     * Generate grid template columns CSS value
     */
    public function generateGridColumns(): string
    {
        if (empty($this->viewAttributes)) {
            return '';
        }

        $columns = [];
        foreach (array_keys($this->viewAttributes) as $column) {
            $columns[] = $this->columnWidths[$column] ?? 'minmax(4em, 1fr)';
        }

        return implode(' ', $columns);
    }

    /**
     * @return View
     */
    public function render()
    {
        if ($this->rowDetail !== '' && ! view()->exists($this->rowDetail)) {
            throw new InvalidArgumentException("rowDetail view '{$this->rowDetail}' does not exist.");
        }

        return view('model-browser::livewire.table');
    }
}
