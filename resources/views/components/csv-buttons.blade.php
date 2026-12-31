{{--
    Downloads the CSV through the dedicated streaming endpoint instead of a
    Livewire action: the component's signed snapshot is POSTed as a plain form
    submission, so the browser handles the response as a native (streamed)
    file download. A client-generated token is echoed back as a cookie by the
    server, which is how the spinner knows the download has started.
--}}
@props(['list' => null, 'exportLimit' => (int) config('model-browser.export_limit'), 'menu' => false])
@php($pausedHint = \InternetGuru\LaravelCommon\Support\SafeMode::active() ? __('model-browser::global.download-csv.paused') : null)
<div
    @if (! $menu)
        class="d-flex justify-content-center d-none"
        x-bind:class="{ 'd-none': ! fallback }"
        x-on:fullscreen.window="fullscreen = $event.detail.fullscreen"
    @endif
    x-data="{
        @include('model-browser::partials.export-list', ['item' => 'mb-csv'])
        downloading: false,
        pollTimer: null,
        currentToken: null,
        exportLimit: @js($exportLimit),
        {{--
            totalCount loads asynchronously inside the 'count' island, so the
            over-limit state must be read reactively from the list rather than
            rendered server-side (this markup is outside that island).
        --}}
        get overLimit() {
            return this.exportLimit > 0 && this.list !== undefined
                && (this.list.countTimedOut || (this.list.totalCount !== null && this.list.totalCount > this.exportLimit));
        },
        download() {
            if (this.downloading || ! this.list) return;
            if (this.overLimit) {
                {{-- The total is only known here, so the server fills in a token for it. --}}
                const total = this.list.countTimedOut ? '?' : new Intl.NumberFormat(document.documentElement.lang || undefined).format(this.list.totalCount);
                if (!confirm(@js(trans('model-browser::global.download-csv.confirm-limit', ['limit' => Illuminate\Support\Number::format($exportLimit), 'total' => '__TOTAL__'])).replace('__TOTAL__', total))) {
                    return;
                }
            }
            this.downloading = true;
            const token = Date.now().toString(36) + Math.random().toString(36).slice(2);
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = @js(route('model-browser.download-csv'));
            form.style.display = 'none';
            const add = (name, value) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                form.appendChild(input);
            };
            add('_token', @js(csrf_token()));
            add('snapshot', this.list.__instance.snapshotEncoded);
            add('token', token);
            add('truncate', this.overLimit ? '1' : '0');
            document.body.appendChild(form);
            form.submit();
            form.remove();
            this.currentToken = token;
            const stop = () => {
                if (this.currentToken !== token) return;
                clearInterval(this.pollTimer);
                this.downloading = false;
            };
            this.pollTimer = setInterval(() => {
                if (document.cookie.includes('mb_csv_download=' + token)) {
                    document.cookie = 'mb_csv_download=; Max-Age=0; path=/';
                    stop();
                }
            }, 250);
            setTimeout(stop, 120000);
        }
    }"
>
    {{--
        Over the export limit the label shows the number of rows the download
        holds; the confirm in download() adds the total.
    --}}
    @if ($pausedHint)
        <x-ig::inactive :hint="$pausedHint" :class="$menu ? 'text-nowrap pe-1' : 'btn btn-icon btn-white btn-shadow'">
            <span class="pe-2"><x-ig::icon name="fa-solid fa-fw fa-download" /></span>@lang($menu ? 'model-browser::global.download-csv.menu' : 'model-browser::global.download-csv.label')
        </x-ig::inactive>
    @elseif ($menu)
        <a
            href="javascript:void(0)"
            class="text-nowrap link-ico"
            x-on:click.prevent="download()"
            x-bind:class="{ 'disabled': downloading }"
            x-bind:aria-disabled="downloading"
        >
            <span x-show="!downloading"><x-ig::icon name="fa-solid fa-fw fa-download" /></span>
            <span x-show="downloading" x-cloak><x-ig::icon name="fa-solid fa-fw fa-hourglass-half" /></span>
            <span x-show="!overLimit">@lang('model-browser::global.download-csv.menu')</span>
            <span x-show="overLimit" x-cloak>@lang('model-browser::global.download-csv.menu-limited', ['limit' => Illuminate\Support\Number::format($exportLimit)])</span>
        </a>
    @else
        <button
            class="btn btn-icon btn-white btn-shadow"
            x-on:click="download()"
            x-bind:disabled="downloading"
        >
            {{--
                The pe-2 spacing sits on the span, not the icon — padding on the
                icon itself would offset the fa-spin rotation center.
            --}}
            <span class="pe-2" x-show="!downloading"><x-ig::icon name="fa-solid fa-fw fa-download" /></span>
            <span class="pe-2" x-show="downloading" style="display: none"><x-ig::icon name="fa-solid fa-fw fa-spinner fa-spin" /></span>
            <span x-show="!overLimit">@lang('model-browser::global.download-csv.label')</span>
            <span x-show="overLimit" style="display: none">@lang('model-browser::global.download-csv.label-limited', ['limit' => Illuminate\Support\Number::format($exportLimit)])</span>
        </button>
    @endif
</div>
