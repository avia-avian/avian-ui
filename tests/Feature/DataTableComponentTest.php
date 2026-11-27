<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

it('leaves a plain table without the data-table wrapper', function () {
    $html = Blade::render('<x-avian::table :headers="[\'A\']"><tr><td>1</td></tr></x-avian::table>');

    expect($html)->not->toContain('aui-data-table')
        ->not->toContain('auiTable(');
});

it('renders a search box and page size picker in a get form that keeps the query', function () {
    Route::get('/orders', fn () => Blade::render(
        '<x-avian::table :headers="[\'Order\']" search :per-page="[10, 25]"><tr><td>1</td></tr></x-avian::table>',
    ))->middleware('web');

    $html = $this->get('/orders?search=abc&per_page=25&sort=number&filter[status]=open&page=3')->getContent();

    expect($html)->toContain('class="aui-data-table"')
        ->toContain('<form method="GET" action="http://localhost/orders" class="aui-table-filters" role="search">')
        ->toContain('<input type="hidden" name="sort" value="number">')
        ->toContain('<input type="hidden" name="filter[status]" value="open">')
        ->not->toContain('name="page"')
        ->toMatch('/type="search"[^>]*name="search"\s+value="abc"/')
        ->toContain('<label for="aui-per-page">Per page</label>')
        ->toContain('aui-combobox')
        ->toMatch('/type="hidden"[^>]*name="per_page"[^>]*value="25"/')
        ->toContain('form.requestSubmit')
        ->toMatch('/class="aui-combobox-search aui-sr-only"/');
});

it('binds the search and page size to livewire properties', function () {
    $html = Blade::render('<x-avian::table :headers="[\'Order\']" search-model="search" :per-page="[10, 25]" per-page-model="perPage" search-placeholder="Find an order"><tr><td>1</td></tr></x-avian::table>');

    expect($html)->toContain('wire:model.live.debounce.300ms="search"')
        ->toMatch('/type="hidden"[^>]*wire:model.live="perPage"/')
        ->toContain('<label for="aui-perPage">Per page</label>')
        ->toContain('placeholder="Find an order"')
        ->not->toContain('<form');
});

it('adds a select-all heading, row checkboxes and the bulk bar to a selectable table', function () {
    $html = Blade::render(<<<'BLADE'
        <x-avian::table :headers="['Order', 'Total']" selectable>
            <x-slot:bulk>
                <button type="button">Archive</button>
            </x-slot:bulk>
            <tr>
                <x-avian::table.select :value="7" />
                <td>ORD-7</td>
                <td>10</td>
            </tr>
        </x-avian::table>
        BLADE);

    expect($html)->toContain('aui-table-selectable')
        ->toContain('aria-label="Select all rows"')
        ->toContain('x-on:change="toggleAll($event.target.checked)"')
        ->toContain('name="selected[]"')
        ->toContain('value="7"')
        ->toContain('x-model="selected"')
        ->toContain('class="aui-table-bulk"')
        ->toContain('<button type="button">Archive</button>')
        ->toContain('Clear selection');
});

it('counts the select column in the empty state and detail rows', function () {
    expect(Blade::render('<x-avian::table :headers="[\'A\', \'B\']" selectable />'))->toContain('colspan="3"');
});

it('binds the selection to livewire and leaves the checkbox names off', function () {
    $html = Blade::render(<<<'BLADE'
        <x-avian::table :headers="['Order']" selectable selection-model="selectedIds" selection-name="ids">
            <tr><x-avian::table.select value="1" /><td>1</td></tr>
        </x-avian::table>
        BLADE);

    expect($html)->toContain('x-modelable="selected" wire:model="selectedIds"')
        ->not->toContain('name="ids[]"');
});

it('uses a custom selection name', function () {
    $html = Blade::render('<x-avian::table :headers="[\'Order\']" selectable selection-name="ids"><tr><x-avian::table.select value="1" /><td>1</td></tr></x-avian::table>');

    expect($html)->toContain('name="ids[]"');
});

it('lists the hideable columns in the column menu, shifted past the select column', function () {
    $html = Blade::render(<<<'BLADE'
        <x-avian::table
            :headers="['Order', ['label' => 'Notes', 'hidden' => true], ['label' => 'Actions', 'hideable' => false], '']"
            selectable
            column-toggle
            column-storage="orders"
        >
            <tr><td></td></tr>
        </x-avian::table>
        BLADE);

    expect($html)->toContain('x-on:change="toggleColumn(1)"')
        ->toContain('x-on:change="toggleColumn(2)"')
        ->not->toContain('toggleColumn(3)')
        ->not->toContain('toggleColumn(4)')
        ->toContain('<span class="aui-check-label">Notes</span>')
        ->toMatch('/hidden.{1,8}:\[2\]/')
        ->toMatch('/storage.{1,8}:.{1,8}orders/');
});

it('adds the toolbar slot next to the tools', function () {
    expect(Blade::render('<x-avian::table :headers="[\'A\']"><x-slot:toolbar><a href="/export">Export</a></x-slot:toolbar></x-avian::table>'))
        ->toContain('<div class="aui-table-toolbar-end">')
        ->toContain('<a href="/export">Export</a>');
});

it('ships the data-table behaviour and styles', function () {
    expect(file_get_contents(__DIR__.'/../../public/js/avian-ui.js'))->toContain('toggleAll: function')
        ->toContain('toggleColumn: function')
        ->and(file_get_contents(__DIR__.'/../../public/css/avian-ui.css'))->toContain('.aui-table-bulk {');
});
