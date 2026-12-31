{{--
    The statistics menu of one column: an info icon in the header that opens
    the statistics in the groups of BaseModelBrowser::STATS_GROUPS, divided by
    a line, then the column's most frequent values (or why they are not
    listed), with a button copying the lot to the clipboard. The modal's title
    names the list and the column, so a copy says what it is about.

    Each row is a term, a value and a second value: a share of the rows, or
    the value without zeros under the header row of the numeric group. A wide
    value takes both columns, and a full row (a header saying there are no
    zeros) all three. When the column
    has no zero, a note stands in for the non-zero group.

    The rows are rendered server-side (see BaseModelBrowser::columnStatsRows
    and columnValueRows) inside the header's "stats" island, so they arrive
    with the statistics and without re-running the data query. Opening a menu
    before they have asks for them, and the menu shows a spinner meanwhile;
    the island morph then fills it in, leaving the modal's own attributes
    (whether it is open) alone, so its id must not change between renders.
--}}
@props(['modalId', 'label' => '', 'listTitle' => '', 'rows' => [], 'values' => ['message' => null, 'rows' => [], 'align' => 'start'], 'loaded' => false, 'overLimit' => false, 'timedOut' => false, 'limit' => 0, 'inactive' => null])

@if ($inactive)
    <span class="model-browser__stats">
        <x-ig::inactive :hint="$inactive" class="model-browser__stats-toggle"><x-ig::icon name="fa-solid fa-chart-simple" /><span class="visually-hidden">{{ trim(__('model-browser::global.stats.title') . ' — ' . strip_tags((string) $label), ' —') }}</span></x-ig::inactive>
    </span>
@else

<span
    class="model-browser__stats"
    x-data="{
        open: false,
        copied: false,
        {{--
            Copied as shown. Tabs and newlines are the row/column structure of
            the copied text, and non-breaking spaces become plain ones. A row is
            a term and every description up to the next one, under the title.
        --}}
        text() {
            const plain = (element) => element.textContent.replace(/\s+/g, ' ').trim();
            const cells = (term) => {
                const row = [plain(term)];
                for (let cell = term.nextElementSibling; cell && cell.tagName === 'DD'; cell = cell.nextElementSibling) {
                    row.push(plain(cell));
                }
                return row.join('\t');
            };

            return [
                plain($refs.menu.querySelector('.modal-title')),
                ...[...$refs.menu.querySelectorAll('dt')].map(cells),
            ].join('\n');
        },
        {{--
            execCommand is the fallback for insecure contexts (plain http),
            where navigator.clipboard is unavailable.
        --}}
        copyLegacy(text) {
            const field = document.createElement('textarea');
            field.style.position = 'fixed';
            field.style.left = '-9999px';
            field.value = text;
            document.body.appendChild(field);
            field.select();

            let copied = false;
            try {
                copied = document.execCommand('copy');
            } catch (error) {
                console.error('Failed to copy stats:', error);
            }

            field.remove();

            return copied;
        },
        async copy() {
            const text = this.text();

            let copied = false;
            if (window.isSecureContext && navigator.clipboard) {
                try {
                    await navigator.clipboard.writeText(text);
                    copied = true;
                } catch (error) {
                    console.error('Failed to copy stats:', error);
                }
            }

            if (! copied) {
                copied = this.copyLegacy(text);
            }

            if (! copied) return;

            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        },
    }"
    x-on:ig-modal-opened="open = true"
    x-on:ig-modal-closed="open = false"
    x-on:mb-refresh-stats.window="window.igModal.close(@js($modalId))"
>
    <button
        type="button"
        @class([
            'model-browser__stats-toggle',
            'model-browser__stats-toggle--ready' => $loaded && ! $overLimit,
            'model-browser__stats-toggle--unavailable' => $overLimit || $timedOut,
        ])
        x-bind:class="{ 'active': open }"
        x-ref="toggle"
        x-on:click.stop="window.igModal.open(@js($modalId)); $dispatch('mb-load-stats')"
        title="{{ trim(__('model-browser::global.stats.title') . ' — ' . strip_tags((string) $label), ' —') }}"
    >
        <x-ig::icon name="fa-solid fa-chart-simple" />
    </button>

    <x-ig::modal
        :id="$modalId"
        :title="trim(($listTitle ? $listTitle . ' / ' : '') . strip_tags((string) $label))"
        centered
        class="model-browser__stats-menu"
        x-ref="menu"
        wire:ignore.self
    >
        @if ($overLimit)
            <p class="model-browser__stats-note">@lang('model-browser::global.stats.limit-exceeded', ['limit' => Illuminate\Support\Number::format($limit)])</p>
        @elseif ($timedOut)
            <p class="model-browser__stats-note">@lang('model-browser::global.query-timeout')</p>
        @elseif ($loaded)
            <dl class="model-browser__stats-list">
                @foreach ($rows as $row)
                    @php($cell = ['model-browser__stats-group-start' => ! $loop->first && $row['group'] !== $rows[$loop->index - 1]['group'], 'model-browser__stats-header' => $row['header']])
                    <dt @class([...$cell, 'model-browser__stats-full' => $row['full']])>{{ $row['label'] }}</dt>
                    @if ($row['wide'])
                        <dd @class([...$cell, 'model-browser__stats-wide' => true])>{!! $row['display'] !!}</dd>
                    @elseif (! $row['full'])
                        <dd @class($cell)>{!! $row['display'] !!}</dd>
                        <dd @class($cell)>{!! $row['second'] !!}</dd>
                    @endif
                @endforeach
            </dl>
            @if ($values['message'])
                <p class="model-browser__stats-note model-browser__stats-note--group">{{ $values['message'] }}</p>
            @elseif ($values['rows'])
                <dl class="model-browser__stats-list model-browser__stats-values text-{{ $values['align'] }}">
                    @foreach ($values['rows'] as $row)
                        <dt title="{{ $row['title'] }}">{!! $row['label'] !!}</dt>
                        <dd>{{ $row['count'] }}</dd>
                        <dd>{{ $row['share'] }}</dd>
                    @endforeach
                </dl>
            @endif
            <button type="button" class="model-browser__stats-copy" x-on:click="copy()">
                <span x-show="!copied"><x-ig::icon name="fa-solid fa-fw fa-copy" class="pe-1" />@lang('model-browser::global.stats.copy')</span>
                <span x-show="copied" style="display: none"><x-ig::icon name="fa-solid fa-fw fa-check" class="text-success pe-1" />@lang('model-browser::global.stats.copied')</span>
            </button>
        @else
            <div class="model-browser__stats-loading">
                <span class="spinner-border spinner-border-sm" role="status">
                    <span class="visually-hidden">@lang('model-browser::global.stats.loading')</span>
                </span>
            </div>
        @endif
    </x-ig::modal>
</span>
@endif
