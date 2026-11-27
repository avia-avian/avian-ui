{{--
    A styled table, with optional data-table tools above it:

        <x-avian::table
            :headers="[['label' => 'Order', 'sort' => 'number'], 'Customer', ['label' => 'Notes', 'hidden' => true]]"
            :paginator="$orders"
            search
            :per-page="[10, 25, 50]"
            selectable
            column-toggle
        >
            <x-slot:bulk>
                <x-avian::button size="sm" variant="danger" type="submit" formaction="/orders/bulk-delete">Delete</x-avian::button>
            </x-slot:bulk>

            @foreach ($orders as $order)
                <tr>
                    <x-avian::table.select :value="$order->id" />
                    ...
                </tr>
            @endforeach
        </x-avian::table>

    `search` (or a query parameter name) adds a search box, and `per-page`
    a page-size picker; both submit a GET form that keeps the other query
    parameters and starts again from page 1. Under Livewire, bind them with
    `search-model` / `per-page-model` instead.

    `selectable` adds a checkbox column (see `table.select`) and a bar with
    the `bulk` slot that shows while rows are chosen. Alpine's `selected`
    holds the chosen values, for `x-on:click="$wire.archive(selected)"`;
    `selection-model` binds them to a Livewire property.

    `column-toggle` adds a menu to show and hide columns, remembered in the
    browser. A heading given as an array can start `hidden`, or opt out of
    the menu with `'hideable' => false`. The `toolbar` slot adds your own
    controls (filters, an export button) to the same row.
--}}
@props([
    'headers' => [],
    'hover' => true,
    'striped' => false,
    'size' => null,
    'paginator' => null,
    'empty' => null,
    'emptyText' => null,
    'emptyIcon' => 'fas fa-inbox',
    'columns' => null,
    'sortBy' => null,
    'sortDirection' => null,
    'sortParam' => 'sort',
    'directionParam' => 'direction',
    'livewire' => null,
    'stickyHeader' => false,
    'stickyFooter' => false,
    'stickyColumns' => 0,
    'stickyColumnsEnd' => 0,
    'maxHeight' => null,
    'search' => false,
    'searchModel' => null,
    'searchPlaceholder' => null,
    'perPage' => null,
    'perPageParam' => 'per_page',
    'perPageModel' => null,
    'selectable' => false,
    'selectionName' => 'selected',
    'selectionModel' => null,
    'columnToggle' => false,
    'columnStorage' => null,
])

@php
    $showEmpty = $empty !== false && ! $slot->hasActualContent();

    $headers = $headers instanceof \Illuminate\Support\Collection ? $headers->all() : (array) $headers;
    $selectOffset = $selectable && filled($headers) ? 1 : 0;
    $emptyColumns = $columns ?? max(count($headers) + $selectOffset, 1);

    $stickyColumns = max(0, (int) $stickyColumns);
    $stickyColumnsEnd = max(0, (int) $stickyColumnsEnd);
    $sticky = $stickyHeader || $stickyFooter || $stickyColumns > 0 || $stickyColumnsEnd > 0;

    // A frozen header or footer sticks to the edge of the scroll box, so the
    // box needs a height to scroll in: without one, cap it at 70% of the screen.
    $maxHeight ??= $stickyHeader || $stickyFooter ? '70vh' : null;
    $maxHeight = is_int($maxHeight) || (is_string($maxHeight) && is_numeric($maxHeight)) ? $maxHeight.'px' : $maxHeight;

    // Data-table tools.
    $searchParam = is_string($search) && $search !== '' ? $search : 'search';
    $hasSearch = $search !== false && $search !== null || filled($searchModel);
    $perPageOptions = $perPage instanceof \Illuminate\Support\Collection ? $perPage->all() : (is_array($perPage) ? $perPage : []);
    $hasPerPage = count($perPageOptions) > 0;
    $perPageChoices = collect($perPageOptions)->mapWithKeys(fn ($option) => [(string) $option => (string) $option])->all();
    $perPageId = 'aui-'.str_replace(['[', ']', '.', '_'], '-', (string) ($perPageModel ?? $perPageParam));
    $hasToolbar = $hasSearch || $hasPerPage || $columnToggle || isset($toolbar);
    $dataTable = $hasToolbar || $selectable || isset($bulk);

    $pageName = $paginator instanceof \Illuminate\Contracts\Pagination\Paginator ? $paginator->getPageName() : 'page';
    $currentPerPage = $paginator instanceof \Illuminate\Contracts\Pagination\Paginator ? $paginator->perPage() : request()->query($perPageParam);

    // The other query parameters ride along in the GET form as hidden fields,
    // so a search keeps the current sort and filters.
    $keep = [];

    foreach (\Illuminate\Support\Arr::dot(\Illuminate\Support\Arr::except(request()->query(), [$searchParam, $perPageParam, $pageName])) as $key => $queryValue) {
        if (is_scalar($queryValue)) {
            $segments = explode('.', (string) $key);
            $keep[array_shift($segments).implode('', array_map(fn ($segment) => '['.$segment.']', $segments))] = $queryValue;
        }
    }

    // Columns the toggle menu lists: [index => label], shifted past the select column.
    $toggleColumns = [];
    $hiddenColumns = [];

    foreach (array_values($headers) as $index => $header) {
        $headerLabel = is_array($header) ? ($header['label'] ?? '') : $header;

        if (is_array($header) && ($header['hidden'] ?? false)) {
            $hiddenColumns[] = $index + $selectOffset;
        }

        if (filled($headerLabel) && (! is_array($header) || ($header['hideable'] ?? true))) {
            $toggleColumns[$index + $selectOffset] = strip_tags((string) $headerLabel);
        }
    }

    $columnStorage ??= $columnToggle ? 'aui-table:'.request()->path().':'.md5(implode('|', $toggleColumns)) : null;

    $tableConfig = [
        'start' => $stickyColumns,
        'end' => $stickyColumnsEnd,
        'hidden' => $hiddenColumns,
        'storage' => $columnToggle ? $columnStorage : null,
        'selectedLabel' => __('avian-ui::messages.table_selected'),
    ];
@endphp

@if ($dataTable)
<div
    class="aui-data-table"
    x-data="auiTable({{ Illuminate\Support\Js::from($tableConfig) }})"
    @if (filled($selectionModel)) x-modelable="selected" wire:model="{{ $selectionModel }}" @endif
>
    @if ($hasToolbar)
        <div class="aui-table-toolbar">
            @if ($hasSearch || $hasPerPage)
                @if ($searchModel || $perPageModel)
                    <div class="aui-table-filters">
                @else
                    <form method="GET" action="{{ url()->current() }}" class="aui-table-filters" role="search">
                        @foreach ($keep as $keepName => $keepValue)
                            <input type="hidden" name="{{ $keepName }}" value="{{ $keepValue }}">
                        @endforeach
                @endif

                @if ($hasSearch)
                    <div class="aui-input-group aui-input-group-icon aui-table-search">
                        <div class="aui-input-control">
                            <i class="aui-input-icon fas fa-magnifying-glass" aria-hidden="true"></i>
                            <input
                                type="search"
                                class="aui-input aui-input-sm"
                                placeholder="{{ $searchPlaceholder ?? __('avian-ui::messages.search') }}"
                                aria-label="{{ $searchPlaceholder ?? __('avian-ui::messages.search') }}"
                                @if ($searchModel)
                                    wire:model.live.debounce.300ms="{{ $searchModel }}"
                                @else
                                    name="{{ $searchParam }}"
                                    value="{{ request()->query($searchParam) }}"
                                @endif
                            >
                        </div>
                    </div>
                @endif

                @if ($hasPerPage)
                    <div class="aui-table-per-page">
                        <label for="{{ $perPageId }}">{{ __('avian-ui::messages.table_per_page') }}</label>

                        @if ($perPageModel)
                            <x-avian-ui::searchable-select
                                :id="$perPageId"
                                :options="$perPageChoices"
                                :value="(string) $currentPerPage"
                                :searchable="false"
                                :field="false"
                                size="sm"
                                wire:model.live="{{ $perPageModel }}"
                            />
                        @else
                            {{-- The choice submits the GET form straight away. --}}
                            <x-avian-ui::searchable-select
                                :id="$perPageId"
                                :name="$perPageParam"
                                :options="$perPageChoices"
                                :value="(string) $currentPerPage"
                                :searchable="false"
                                :field="false"
                                size="sm"
                                x-on:change="const form = $el.closest('form'); form.requestSubmit ? form.requestSubmit() : form.submit()"
                            />
                        @endif
                    </div>
                @endif

                @if ($searchModel || $perPageModel)
                    </div>
                @else
                        {{-- Enter in the search box submits; the button is for screen readers. --}}
                        <button type="submit" class="aui-sr-only">{{ __('avian-ui::messages.search') }}</button>
                    </form>
                @endif
            @endif

            <div class="aui-table-toolbar-end">
                {{ $toolbar ?? '' }}

                @if ($columnToggle && count($toggleColumns) > 0)
                    <div class="aui-table-columns" x-on:click.outside="columnsOpen = false" x-on:keydown.escape="columnsOpen = false">
                        <x-avian-ui::button
                            variant="light"
                            size="sm"
                            icon="fas fa-table-columns"
                            x-on:click="columnsOpen = ! columnsOpen"
                            x-bind:aria-expanded="columnsOpen"
                            aria-haspopup="true"
                        >{{ __('avian-ui::messages.table_columns') }}</x-avian-ui::button>

                        <div class="aui-table-columns-menu" x-show="columnsOpen" x-cloak>
                            @foreach ($toggleColumns as $columnIndex => $columnLabel)
                                <label class="aui-check">
                                    <input
                                        type="checkbox"
                                        class="aui-check-input"
                                        @checked(! in_array($columnIndex, $hiddenColumns, true))
                                        x-bind:checked="! isHidden({{ $columnIndex }})"
                                        x-on:change="toggleColumn({{ $columnIndex }})"
                                    >
                                    <span class="aui-check-label">{{ $columnLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if ($selectable || isset($bulk))
        <div class="aui-table-bulk" x-show="selected.length > 0" x-cloak role="region" aria-live="polite">
            <span class="aui-table-bulk-count" x-text="selectedText()"></span>

            @isset($bulk)
                <div {{ $bulk->attributes->class(['aui-table-bulk-actions']) }}>{{ $bulk }}</div>
            @endisset

            <button type="button" class="aui-table-bulk-clear" x-on:click="selected = []">
                {{ __('avian-ui::messages.table_clear_selection') }}
            </button>
        </div>
    @endif
@endif

<div
    class="aui-table-wrap"
    @if (filled($maxHeight)) style="max-height: {{ $maxHeight }}" @endif
    @if (! $dataTable && ($stickyColumns > 0 || $stickyColumnsEnd > 0)) x-data="auiTable({{ Illuminate\Support\Js::from(['start' => $stickyColumns, 'end' => $stickyColumnsEnd]) }})" @endif
>
    <table {{ $attributes->class([
        'aui-table',
        'aui-table-hover' => $hover,
        'aui-table-striped' => $striped,
        'aui-table-'.$size => filled($size),
        'aui-table-sticky' => $sticky,
        'aui-table-sticky-header' => $stickyHeader,
        'aui-table-sticky-footer' => $stickyFooter,
        'aui-table-selectable' => $selectable,
    ]) }}>
        @if (filled($headers) || isset($head))
            <thead>
                @isset($head)
                    {{ $head }}
                @else
                    <tr>
                        @if ($selectable)
                            <x-avian-ui::table.select all />
                        @endif

                        @foreach ($headers as $header)
                            @if (is_array($header))
                                <x-avian-ui::table.heading
                                    :sort="$header['sort'] ?? null"
                                    :align="$header['align'] ?? null"
                                >{{ $header['label'] ?? '' }}</x-avian-ui::table.heading>
                            @else
                                <th>{{ $header }}</th>
                            @endif
                        @endforeach
                    </tr>
                @endisset
            </thead>
        @endif

        <tbody>
            @if ($showEmpty)
                <tr class="aui-table-empty">
                    <td colspan="{{ $emptyColumns }}">
                        @if ($empty instanceof \Illuminate\View\ComponentSlot)
                            {{ $empty }}
                        @else
                            <x-avian-ui::empty
                                :icon="$emptyIcon"
                                :title="$empty ?? __('avian-ui::messages.no_results')"
                                :text="$emptyText"
                            />
                        @endif
                    </td>
                </tr>
            @else
                {{ $slot }}
            @endif
        </tbody>

        @isset($foot)
            <tfoot>{{ $foot }}</tfoot>
        @endisset
    </table>
</div>

@if ($dataTable)
</div>
@endif

@if ($paginator !== null)
    <x-avian-ui::pagination :paginator="$paginator" :livewire="$livewire" />
@endif
