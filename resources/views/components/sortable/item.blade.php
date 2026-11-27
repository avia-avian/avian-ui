{{--
    One item of `<x-avian::sortable>`. With the list's `handle` set, only
    the grip icon starts a drag, so the rest of the item can hold links and
    buttons; otherwise the whole item is dragged (its own controls still
    click as usual).
--}}
@aware([
    'name' => null,
    'handle' => false,
])

@props([
    'value' => null,
    'label' => null,
])

<div
    {{ $attributes->class(['aui-sortable-item']) }}
    role="listitem"
    data-aui-sort-value="{{ $value }}"
    @unless ($handle) tabindex="0" aria-roledescription="{{ __('avian-ui::messages.sortable_item') }}" @endunless
    @if (filled($label)) aria-label="{{ $label }}" @endif
>
    @if ($handle)
        <button
            type="button"
            class="aui-sortable-handle"
            aria-label="{{ __('avian-ui::messages.sortable_move', ['item' => $label ?? __('avian-ui::messages.sortable_item')]) }}"
            aria-roledescription="{{ __('avian-ui::messages.sortable_item') }}"
        >
            <i class="fas fa-grip-vertical" aria-hidden="true"></i>
        </button>
    @endif

    <div class="aui-sortable-content">{{ $slot }}</div>

    @if (filled($name))
        <input type="hidden" name="{{ $name }}[]" value="{{ $value }}" data-aui-sort-input>
    @endif
</div>
