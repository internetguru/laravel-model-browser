<?php

namespace Internetguru\ModelBrowser\Components;

use Closure;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Locked;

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

    /**
     * A header row above the column labels: group label => the column keys it spans.
     *
     * @var array<string, list<string>>
     */
    #[Locked]
    public array $columnGroups = [];

    /**
     * The column whose equal values in consecutive rows make one group of rows,
     * banded as one and with the value shown in its first row only.
     */
    #[Locked]
    public string $groupBy = '';

    /**
     * The name of a function (`'rowClass'` or `'App\Support\Report::rowClass'`) that
     * gets a row and returns extra classes for it.
     */
    #[Locked]
    public string $rowClass = '';

    /**
     * Extra classes on every cell of a column, its header included.
     *
     * @var array<string, string>
     */
    #[Locked]
    public array $columnClasses = [];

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
        $this->columnGroups = $columnGroups;
        $this->groupBy = $groupBy;
        $this->rowClass = $rowClass;
        $this->columnClasses = $columnClasses;
    }

    /**
     * The cells of the column group row, one per run of adjacent columns in the same
     * group, in the order of the columns: its label (null for columns in no group) and
     * the columns it spans. A group whose columns are apart heads each run of them.
     *
     * @return list<array{label: ?string, columns: list<string>}>
     */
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

    /**
     * Rows are grouped only while they are sorted by the default sort column or by the
     * group column itself; sorted by anything else, or not at all, equal values need not
     * be next to each other.
     */
    public function groupsRows(): bool
    {
        if ($this->groupBy === '') {
            return false;
        }
        $sortColumn = $this->enableSort ? $this->getActiveSortColumn() : $this->defaultSortColumn;

        // Without any sort the order is undefined, equal values need not be next to each other
        if ($sortColumn === '') {
            return false;
        }

        return $sortColumn === $this->defaultSortColumn || $sortColumn === $this->groupBy;
    }

    /**
     * The rows of the page split into runs of the same `groupBy` value, as lists of
     * their indexes; a single group of every row when the rows are not grouped.
     *
     * @param  iterable<int, mixed>  $rows
     * @return list<list<int>>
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

    /**
     * The classes the `rowClass` function gives a row.
     */
    public function rowClassFor(mixed $row): string
    {
        if ($this->rowClass === '' || ! is_callable($this->rowClass)) {
            return '';
        }

        return self::classTokens((string) call_user_func($this->rowClass, $row));
    }

    public function columnClass(string $column): string
    {
        return self::classTokens($this->columnClasses[$column] ?? '');
    }

    /**
     * Class names only: the classes are printed in an attribute unescaped, and a class made
     * of row data could otherwise close it and add attributes of its own.
     */
    protected static function classTokens(string $classes): string
    {
        return trim((string) preg_replace(['/[^\w\- ]+/u', '/ {2,}/'], ['', ' '], $classes));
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
