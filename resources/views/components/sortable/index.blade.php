{{--
    A list whose items can be dragged into a new order, with the mouse, a
    finger or the keyboard.

        <x-avian::sortable name="order">
            @foreach ($steps as $step)
                <x-avian::sortable.item :value="$step->id">{{ $step->name }}</x-avian::sortable.item>
            @endforeach
        </x-avian::sortable>

    Each item submits its `value` as `name[]` in the order shown, so the
    request receives the ids in their new order. Under Livewire,
    `wire:model` binds that array through Alpine's `x-modelable`; give the
    items a `wire:key`.

    Lists sharing a `group` trade items, which makes a kanban board: each
    list keeps its own `name` (or `wire:model`), and an item moved across
    takes the new list's name. Every drop dispatches `aui-sort` from the
    list it landed in, with `{ value, item, from, to }`:

        <x-avian::sortable group="tasks" name="todo" x-on:aui-sort="$wire.move($event.detail)">

    From the keyboard: focus an item (or its handle), press Space to pick it
    up, the arrow keys to move it (left and right across lists of the same
    group), and Space again to drop it, or Escape to put it back.
--}}
@props([
    'name' => null,
    'group' => null,
    'handle' => false,
    'horizontal' => false,
    'disabled' => false,
    'empty' => null,
])

@php
    $modelAttributes = $attributes->whereStartsWith('wire:model');
    $rootAttributes = $attributes->except(array_keys($modelAttributes->getAttributes()));
@endphp

<div
    x-data="auiSortable({{ Illuminate\Support\Js::from([
        'name' => $name,
        'group' => $group,
        'handle' => (bool) $handle,
        'horizontal' => (bool) $horizontal,
        'disabled' => (bool) $disabled,
        'messages' => [
            'picked' => __('avian-ui::messages.sortable_picked'),
            'moved' => __('avian-ui::messages.sortable_moved'),
            'dropped' => __('avian-ui::messages.sortable_dropped'),
            'cancelled' => __('avian-ui::messages.sortable_cancelled'),
        ],
    ]) }})"
    x-modelable="value"
    {{ $modelAttributes }}
    @if (filled($group)) data-aui-sort-group="{{ $group }}" @endif
    @if (filled($name)) data-aui-sort-name="{{ $name }}" @endif
    role="list"
    {{ $rootAttributes->class([
        'aui-sortable',
        'aui-sortable-horizontal' => $horizontal,
        'aui-sortable-handles' => $handle,
        'is-disabled' => $disabled,
    ]) }}
>
    {{ $slot }}

    @if (filled($empty))
        <div class="aui-sortable-empty" aria-hidden="true">{{ $empty }}</div>
    @endif

    <span class="aui-sr-only" aria-live="assertive"></span>
</div>
