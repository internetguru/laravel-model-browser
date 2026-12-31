{{--
    The exports of a list are items of the page's share modal. The modal takes
    those of one list; any other keeps its buttons.
--}}
@props(['list', 'exportLimit'])
@php
    $shareMenu = app(\InternetGuru\LaravelCommon\Support\ShareMenu::class);
@endphp
@if (! $shareMenu->isOnPage('mb-csv'))
    <x-ig::share-item name="mb-csv" :title="__('model-browser::global.share-title')" data-testid="mb-csv" :id="'mb-csv-' . $list">
        <x-model-browser::csv-buttons :$list :$exportLimit menu />
    </x-ig::share-item>
@endif
@if (! $shareMenu->isOnPage('mb-copy'))
    <x-ig::share-item name="mb-copy" :title="__('model-browser::global.share-title')" data-testid="mb-copy" :id="'mb-copy-' . $list">
        <x-model-browser::copy-page-button :$list menu />
    </x-ig::share-item>
@endif
<x-model-browser::csv-buttons :$list :$exportLimit />
<x-model-browser::copy-page-button :$list />
