<div class="model-browser model-browser-table">
    <div
        wire:ignore.self
        class="table-wrapper"
        x-on:fullscreen="
            const fullscreen = $event.detail.fullscreen
            this.fullscreen = fullscreen
            $el.classList.toggle('fullscreen--active', fullscreen)
        "
        x-data="{
            sortColumn: function(column) {
                let currentColumn = $wire.sortColumn;
                let currentDirection = $wire.sortDirection;
                if (currentColumn === column) {
                    if (currentDirection === 'asc') {
                        $wire.set('sortDirection', 'desc');
                    } else {
                        $wire.set('sortColumn', '');
                        $wire.set('sortDirection', 'asc');
                    }
                } else {
                    $wire.set('sortColumn', column);
                    $wire.set('sortDirection', 'asc');
                }
            },
            {{-- Sorting can replace a row, its detail or both: what is open is kept here, by the detail's id --}}
            openDetails: {},
            restoreDetail(detail) {
                const kept = this.openDetails[detail.id];
                if (kept) {
                    detail.querySelector('.grid-row-detail-body').innerHTML = kept.html;
                    detail.hidden = false;
                    detail.classList.add('is-open', 'is-settled');
                }
            },
            rowDetail() {
                return {
                    open: false,
                    loading: false,
                    request: null,
                    requestVersion: null,
                    version: null,
                    settleTimer: null,
                    settleListener: null,
                    init() {
                        const kept = this.openDetails[this.detailId()];
                        if (kept) {
                            this.open = true;
                            this.version = kept.version;
                            this.$nextTick(() => this.refresh());
                        }
                        new MutationObserver(() => this.refresh()).observe(this.$root, { attributes: true, attributeFilter: ['data-row-version'] });
                    },
                    detail() {
                        return this.$root.nextElementSibling;
                    },
                    detailId() {
                        return this.$root.querySelector('.grid-row-toggle').getAttribute('aria-controls');
                    },
                    setOpen(open) {
                        this.open = open;
                        if (open) {
                            this.openDetails[this.detailId()] = { version: this.version, html: this.detail().querySelector('.grid-row-detail-body').innerHTML };
                        } else {
                            delete this.openDetails[this.detailId()];
                        }
                    },
                    async load() {
                        if (! this.request) {
                            this.requestVersion = this.$root.dataset.rowVersion;
                            this.request = Promise.race([
                                $wire.rowDetailHtml(this.$root.dataset.rowKey),
                                new Promise((resolve, reject) => setTimeout(reject, 15000)),
                            ]);
                        }
                        const request = this.request;
                        const version = this.requestVersion;
                        const slow = setTimeout(() => this.loading = true, 150);
                        try {
                            const html = await request;
                            if (! this.$root.isConnected) {
                                return true;
                            }
                            if (html === null) {
                                $wire.$refresh();
                                return false;
                            }
                            if (typeof html !== 'string') {
                                throw new Error('The row detail did not load.');
                            }
                            this.clearFailure();
                            this.detail().querySelector('.grid-row-detail-body').innerHTML = html;
                            this.version = version;
                            if (this.open) {
                                this.setOpen(true);
                            }
                        } catch {
                            if (this.$root.isConnected) {
                                this.showFailure();
                            }
                            return true;
                        } finally {
                            clearTimeout(slow);
                            this.loading = false;
                            if (this.request === request) {
                                this.request = null;
                            }
                        }
                        return this.version === this.$root.dataset.rowVersion || this.load();
                    },
                    clearFailure() {
                        this.detail().querySelector('.grid-row-detail-failure')?.remove();
                    },
                    showFailure() {
                        this.clearFailure();
                        const failure = this.$refs.rowDetailFailure.content.firstElementChild.cloneNode(true);
                        failure.querySelector('button').addEventListener('click', () => {
                            this.$root.querySelector('.grid-row-toggle').focus();
                            this.load();
                        });
                        this.detail().querySelector('.grid-row-detail-cell').prepend(failure);
                    },
                    async toggle(event = null) {
                        if (event && (event.defaultPrevented || getSelection().toString() !== '')) {
                            return;
                        }
                        const control = event?.target.closest('a, button, input, select, textarea, label, summary, [role=button], [role=link], [contenteditable], [tabindex], [data-bs-toggle], [wire\\:click], [x-on\\:click], [\\@click]');
                        if (control && control !== this.$root && this.$root.contains(control)) {
                            return;
                        }
                        this.setOpen(! this.open);
                        if (this.open && this.version !== this.$root.dataset.rowVersion && ! await this.load()) {
                            this.setOpen(false);
                        }
                        if (this.$root.isConnected) {
                            this.show();
                        }
                    },
                    show() {
                        const detail = this.detail();
                        clearTimeout(this.settleTimer);
                        detail.removeEventListener('transitionend', this.settleListener);
                        this.settleListener = (event) => {
                            if (event && event.target !== detail) {
                                return;
                            }
                            clearTimeout(this.settleTimer);
                            detail.removeEventListener('transitionend', this.settleListener);
                            this.open ? detail.classList.add('is-settled') : detail.hidden = true;
                        };
                        detail.classList.remove('is-settled');
                        if (this.open) {
                            detail.hidden = false;
                            detail.offsetHeight;
                        }
                        detail.classList.toggle('is-open', this.open);
                        detail.addEventListener('transitionend', this.settleListener);
                        this.settleTimer = setTimeout(this.settleListener, 300);
                    },
                    async refresh() {
                        if (this.open && this.version !== this.$root.dataset.rowVersion && ! await this.load()) {
                            this.setOpen(false);
                            this.show();
                        }
                    },
                };
            }
        }"
    >

        @if ($rowDetail !== '')
            <template x-ref="rowDetailFailure">
                <div class="grid-row-detail-failure" role="alert">
                    @lang('model-browser::global.row-detail-failed')
                    <button type="button" class="btn btn-link p-0 align-baseline">@lang('model-browser::global.row-detail-retry')</button>
                </div>
            </template>
        @endif

        @if ($fullscreen)
            <div class="model-browser__no-print d-flex justify-content-end align-items-center gap-3 mx-3 mt-3 mb-2">
                <x-model-browser::fullscreen-button />
            </div>
        @endif

        <x-model-browser::filters :$filterConfig :$filterValues :$searchQuery :search-name="$this->searchInputName()" :free-text-ignored="$this->ignoresFreeText()" />

        <x-model-browser::pagination :data="$this->rows" :$skip>
            <x-slot:count>
                @island(name: 'count', always: true)
                    @include('model-browser::partials.count')
                @endisland
            </x-slot:count>
        </x-model-browser::pagination>

        @if ($refreshInterval)
            <x-ig::watch :interval="$refreshInterval" />
        @endif

        <div class="table-responsive mb-4">
            <div
                class="grid-table"
                role="table"
                @if ($title) aria-label="{{ $title }}" @endif
                style="--grid-columns: {{ $this->generateGridColumns() }};"
            >
                <div class="grid-head" role="rowgroup">
                    {{-- A printed table cannot span cells: the --continued cells stand in for the spanned columns --}}
                    @if ($columnGroupCells = $this->columnGroupCells())
                        <div class="grid-header-groups" role="row">
                            @foreach ($columnGroupCells as $groupCell)
                                @php $span = count($groupCell['columns']); @endphp
                                <div
                                    @class([
                                        'grid-header-group',
                                        'grid-header-group--empty' => $groupCell['label'] === null,
                                    ])
                                    role="columnheader"
                                    @if ($span > 1) aria-colspan="{{ $span }}" style="--group-span: {{ $span }};" @endif
                                >@if ($groupCell['label'] !== null)<span class="grid-header-group-label">{{ $groupCell['label'] }}</span>@endif</div>
                                @for ($i = 1; $i < $span; $i++)
                                    <div class="grid-header-group grid-header-group--continued" aria-hidden="true"></div>
                                @endfor
                            @endforeach
                        </div>
                    @endif
                    <div class="grid-header" role="row">
                        {{--
                            The header sits in the "stats" island: the per-column statistics
                            load on their own and only these cells change when they arrive —
                            the (potentially expensive) data query below never re-runs.

                            Loading is what the island is for: `loadTotalStats` is called
                            scoped to it, so the component itself does not render. It is
                            `always` rendered otherwise — the cells carry the sort state
                            too, which has to follow every ordinary re-render.

                            They load when a menu is first opened, or right after the count
                            of a short list (both dispatch `mb-load-stats`), once per filter:
                            a load already on its way or done is not repeated.
                        --}}
                        @island(name: 'stats', always: true)
                            @if ($this->shownStatsAttributes())
                                <span
                                    style="display: none;"
                                    x-data="{ loading: false }"
                                    x-on:mb-load-stats.window="
                                        if (!loading && $wire.stats === null && !$wire.statsOverLimit) {
                                            loading = true;
                                            $wire.$island('stats').loadTotalStats().finally(() => {
                                                loading = false;
                                                $dispatch('mb-stats-loaded');
                                            });
                                        }
                                    "
                                ></span>
                            @endif
                            @php
                                $activeSortColumn = $this->getActiveSortColumn();
                                $activeSortDirection = $this->getActiveSortDirection();
                            @endphp
                            @foreach($viewAttributes as $column => $trans)
                                @php
                                    $hasStats = in_array($column, $statsAttributes, true);
                                    $columnStats = $this->columnStats($column);
                                    $isCurrentSortColumn = $activeSortColumn === $column;
                                    $columnClass = $this->columnClass($column);
                                @endphp
                                <div
                                    @class([
                                        'grid-header-cell',
                                        'grid-header-cell--stats' => $hasStats,
                                        $columnClass => $columnClass !== '',
                                    ])
                                    role="columnheader"
                                    @if ($enableSort && $isCurrentSortColumn) aria-sort="{{ $activeSortDirection === 'desc' ? 'descending' : 'ascending' }}" @endif
                                >
                                    <span class="d-flex align-items-center gap-1">
                                        @if ($enableSort)
                                            <button type="button" class="grid-sort" x-on:click="sortColumn('{{ $column }}')">
                                                @if ($isCurrentSortColumn)
                                                    <x-ig::icon :name="strtolower($activeSortDirection) === 'desc' ? 'fa-solid fa-fw fa-down-long' : 'fa-solid fa-fw fa-up-long'" />
                                                @else
                                                    <x-ig::icon name="fa-solid fa-fw fa-up-down" />
                                                @endif
                                                <span class="grid-header-label">{{ $trans }}</span>
                                            </button>
                                        @else
                                            <span class="grid-header-label">{{ $trans }}</span>
                                        @endif
                                        @if ($hasStats)
                                            <x-model-browser::column-stats
                                                :modal-id="'model-browser-stats-' . $this->getId() . '-' . \Illuminate\Support\Str::slug($column)"
                                                :label="$trans"
                                                :list-title="$title"
                                                :rows="$this->columnStatsRows($column)"
                                                :values="$this->columnValueRows($column)"
                                                :loaded="$columnStats !== null"
                                                :over-limit="$statsOverLimit"
                                                :timed-out="$statsTimedOut"
                                                :limit="$statsLimit"
                                                :inactive="$this->shownStatsAttributes() ? null : __('model-browser::global.stats.paused')"
                                            />
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        @endisland
                    </div>
                </div>

                @if ($this->rows->isNotEmpty())
                    @php
                        $rowKeys = $this->rowKeys($this->rows);
                        $rowItems = $this->rows->items();
                        $groupsRows = $this->groupsRows();
                    @endphp
                    @foreach ($this->rowGroups($this->rows) as $groupIndex => $group)
                        @if ($groupsRows)
                            <div
                                wire:key="mb-group-{{ $rowKeys[$group[0]] }}"
                                @class([
                                    'grid-group',
                                    'grid-group-light' => $groupIndex % 2 == 1,
                                ])
                                role="rowgroup"
                            >
                        @endif
                        @foreach ($group as $position => $index)
                            @php
                                $row = $rowItems[$index];
                                $rowClass = $this->rowClassFor($row);
                            @endphp
                            @php
                                $rowKey = $rowKeys[$index];
                                $expandable = $this->expandsRow($rowKey);
                                $detailId = $expandable ? $this->rowDetailId($rowKey) : '';
                                $labelId = $expandable ? $this->rowLabelId($rowKey) : '';
                            @endphp
                            <div
                                wire:key="{{ $rowKey }}"
                                @class([
                                    'grid-row',
                                    'grid-row-light' => ! $groupsRows && ($index / $lightDarkStep) % 2 == 1,
                                    'grid-row--group-start' => $groupsRows && $position === 0,
                                    'grid-row--expandable' => $expandable,
                                    'grid-row--toggle-only' => $expandable && ! $rowDetailOnClick,
                                    $rowClass => $rowClass !== '',
                                ])
                                role="row"
                                @if ($expandable)
                                    data-row-key="{{ $rowKey }}"
                                    data-row-version="{{ $this->rowVersion($row) }}"
                                    x-data="rowDetail()"
                                    x-bind:class="{ 'is-open': open }"
                                    @if ($rowDetailOnClick) x-on:click="toggle($event)" @endif
                                @endif
                            >
                                @foreach($viewAttributes as $column => $trans)
                                    @php
                                        $rawValue = $this->itemValueRaw($row, $column);
                                        $repeated = $groupsRows && $position > 0 && $column === $groupBy;
                                        $columnClass = $this->columnClass($column);
                                    @endphp
                                    <div
                                        @class([
                                            'grid-cell',
                                            'text-' . $this->getAlignment($column, Arr::get($row, $column)),
                                            'grid-cell--repeated' => $repeated,
                                            $columnClass => $columnClass !== '',
                                        ])
                                        role="cell"
                                        @if ($rawValue !== null) data-raw="{{ $rawValue }}" @endif
                                    >@if ($expandable && $loop->first)<button
                                        type="button"
                                        class="grid-row-toggle"
                                        aria-expanded="false"
                                        x-bind:aria-expanded="open"
                                        x-bind:class="{ 'is-loading': loading }"
                                        x-bind:aria-busy="loading"
                                        aria-controls="{{ $detailId }}"
                                        aria-describedby="{{ $labelId }}"
                                        x-on:click.stop="toggle()"
                                    ><span class="grid-row-toggle-icon" aria-hidden="true"></span><span class="grid-row-toggle-spinner" aria-hidden="true"></span><span class="visually-hidden">{{ __('model-browser::global.row-detail') }}</span></button>@endif<span @if ($expandable && $loop->first) id="{{ $labelId }}" @endif>@if ($repeated)<span class="visually-hidden">{!!
                                        $this->itemHtml($row, $column)
                                    !!}</span>@else{!!
                                        $this->itemHtml($row, $column)
                                    !!}@endif</span></div>
                                @endforeach
                            </div>
                            @if ($expandable)
                                <div wire:key="mb-detail-{{ $rowKey }}" id="{{ $detailId }}" class="grid-row-detail" role="row" x-init="restoreDetail($el)" wire:ignore hidden>
                                    <div class="grid-row-detail-cell" role="cell" aria-colspan="{{ count($viewAttributes) }}"><div class="grid-row-detail-body"></div></div>
                                </div>
                            @endif
                        @endforeach
                        @if ($groupsRows)
                            </div>
                        @endif
                    @endforeach
                @else
                    <div class="grid-no-results" role="row">
                        @php
                            $hasActiveFilters = filled($searchQuery)
                                || collect($filterValues)->filter(fn($value) => filled($value))->isNotEmpty();
                        @endphp
                        @if ($this->rowsTimedOut())
                            <div class="model-browser__timeout" role="cell">
                                @lang('model-browser::global.query-timeout')
                                @if ($hasActiveFilters)
                                    <button
                                        type="button"
                                        class="btn btn-link p-0 align-baseline"
                                        x-on:click="$dispatch('mb-clear-url-params'); $wire.clearFilters()"
                                    >@lang('model-browser::global.reset-filters')</button>
                                @endif
                            </div>
                        @elseif ($hasActiveFilters)
                            <div role="cell">
                                @lang('model-browser::global.no-results-filtered')
                                <button
                                    type="button"
                                    class="btn btn-link p-0 align-baseline"
                                    x-on:click="$dispatch('mb-clear-url-params'); $wire.clearFilters()"
                                >@lang('model-browser::global.reset-filters')</button>
                            </div>
                        @else
                            <div role="cell">@lang('model-browser::global.no-results')</div>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- The table's horizontal scrollbar, kept at the bottom of the window while the table is in sight --}}
        <div
            wire:ignore
            class="mb-scrollbar"
            aria-hidden="true"
            tabindex="-1"
            x-init="
                const table = $el.previousElementSibling;
                const fit = () => {
                    const style = getComputedStyle(table);
                    const scrolls = style.overflowX !== 'visible' && table.scrollWidth > table.clientWidth;
                    $el.style.margin = `-${style.marginBottom} ${style.marginRight} ${style.marginBottom} ${style.marginLeft}`;
                    $el.firstElementChild.style.width = scrolls ? `${table.scrollWidth}px` : 0;
                    $el.scrollLeft = table.scrollLeft;
                };
                const observer = new ResizeObserver(fit);
                observer.observe(table);
                observer.observe(table.firstElementChild);
                // The event of a scroll made here comes a frame late: answered, it would pull the dragged one back
                const sent = new Map();
                const lead = (from, to) => from.addEventListener('scroll', () => {
                    const echo = Math.abs(from.scrollLeft - sent.get(from)) < 1;
                    sent.delete(from);
                    if (!echo) {
                        to.scrollLeft = from.scrollLeft;
                        sent.set(to, to.scrollLeft);
                    }
                }, { passive: true });
                lead(table, $el);
                lead($el, table);
            "
        ><div></div></div>

        <x-model-browser::load-more :data="$this->rows" />

        <div class="model-browser__no-print d-flex justify-content-center align-items-start flex-wrap mt-3 gap-3">
            <x-model-browser::exports :list="$this->getId()" :$exportLimit />
        </div>

    </div>
</div>
