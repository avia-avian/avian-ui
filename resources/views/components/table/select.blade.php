{{--
    The checkbox cell of a `selectable` table: one per row with the row's
    `value`, and the select-all one in the heading (`all`).

        <x-avian::table :headers="['Order', 'Customer']" selectable>
            @foreach ($orders as $order)
                <tr>
                    <x-avian::table.select :value="$order->id" />
                    <td>{{ $order->number }}</td>
                    <td>{{ $order->customer->name }}</td>
                </tr>
            @endforeach
        </x-avian::table>

    A table built from `headers` adds the select-all heading itself; with a
    custom `head` slot, put `<x-avian::table.select all />` in it.

    Row checkboxes submit as `selected[]` (the table's `selection-name`), so
    a form around the table posts the chosen ids. A table bound with
    `selection-model` leaves the names off and hands the ids to Livewire.
--}}
@aware([
    'selectionName' => 'selected',
    'selectionModel' => null,
])

@props([
    'value' => null,
    'all' => false,
    'label' => null,
    'disabled' => false,
])

@if ($all)
    <th {{ $attributes->class(['aui-table-select']) }}>
        <input
            type="checkbox"
            class="aui-check-input"
            aria-label="{{ $label ?? __('avian-ui::messages.table_select_all') }}"
            x-bind:checked="allChecked()"
            x-effect="$el.indeterminate = someChecked()"
            x-on:change="toggleAll($event.target.checked)"
        >
    </th>
@else
    <td {{ $attributes->class(['aui-table-select']) }}>
        <input
            type="checkbox"
            class="aui-check-input aui-table-select-input"
            @if (blank($selectionModel) && filled($selectionName)) name="{{ $selectionName }}[]" @endif
            value="{{ $value }}"
            aria-label="{{ $label ?? __('avian-ui::messages.table_select_row') }}"
            x-model="selected"
            @disabled($disabled)
        >
    </td>
@endif
