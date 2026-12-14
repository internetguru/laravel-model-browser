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

    /** The detail view of a row on the current page, rendered without rendering the table again. */
    #[Renderless]
    public function rowDetailHtml(string $key): string
    {
        if ($this->rowDetail === '') {
            return '';
        }
        $index = array_search($key, $this->rowKeys($this->rows), true);
        if ($index === false) {
            return '';
        }

        return view($this->rowDetail, ['row' => $this->rows->items()[$index], 'browser' => $this])->render();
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
        return view('model-browser::livewire.table');
    }
}
