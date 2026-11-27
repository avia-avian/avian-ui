{{--
    A money field that groups thousands as it is typed and submits a plain
    number.

        <x-avian::currency name="price" label="Price" :value="$product->price" />
        <x-avian::currency name="total" symbol="$" thousands="," decimal="." :precision="2" />

    The person types "1.250.000" (or "1,250,000.50"), and the form posts
    `price=1250000` — a hidden input carries the number, so the controller
    validates it with `numeric` and never has to strip separators. Old input
    is restored from that hidden value.

    `symbol`, `thousands`, `decimal` and `precision` default to the
    `avian-ui.currency` config (Rupiah: "Rp", ".", ",", 0 decimals). Set
    `negative` to allow amounts below zero.

    With Livewire, `wire:model` binds the plain number (or null when empty)
    through Alpine's `x-modelable`.
--}}
@props([
    'name' => null,
    'id' => null,
    'value' => null,
    'label' => null,
    'hint' => null,
    'error' => null,
    'errorBag' => null,
    'required' => false,
    'size' => null,
    'symbol' => null,
    'symbolPosition' => 'start',
    'thousands' => null,
    'decimal' => null,
    'precision' => null,
    'negative' => false,
    'placeholder' => null,
    'disabled' => false,
    'readonly' => false,
    'field' => true,
])

@php
    $avianUi = app(\AvianUi\AvianUi\AvianUi::class);

    $fieldName = $avianUi->fieldName($name, $attributes);
    $inputError = $error ?? $avianUi->errorFor($fieldName, $errorBag);
    $inputId = $id ?? (filled($fieldName) ? 'aui-'.str_replace(['[', ']', '.', '_'], '-', trim((string) $fieldName, '[]')) : null);

    $modelAttributes = $attributes->whereStartsWith('wire:model');
    $rootAttributes = $attributes->only(['class', 'style']);
    $inputAttributes = $attributes->except([...array_keys($modelAttributes->getAttributes()), 'class', 'style']);
    $wired = $modelAttributes->isNotEmpty();

    $config = config('avian-ui.currency', []);
    $symbol ??= $config['symbol'] ?? null;
    $thousands = (string) ($thousands ?? $config['thousands'] ?? ',');
    $decimal = (string) ($decimal ?? $config['decimal'] ?? '.');
    $precision = max(0, (int) ($precision ?? $config['precision'] ?? 0));

    $current = $avianUi->scalar($wired ? $value : $avianUi->old($name, $value));
    $current = is_numeric($current) ? round((float) $current, $precision) : null;

    if ($current !== null && $current < 0 && ! $negative) {
        $current = abs($current);
    }

    $display = $current === null ? '' : number_format($current, $precision, $decimal, $thousands);
    // The submitted number: a dot for decimals, no grouping, no trailing zeros.
    $raw = $current === null ? '' : number_format($current, $precision, '.', '');
    $raw = $precision > 0 ? rtrim(rtrim($raw, '0'), '.') : $raw;
    $raw = $raw === '-0' ? '0' : $raw;

    $symbolEnd = $symbolPosition === 'end';
@endphp

<x-avian-ui::field :bare="! $field" :label="$label" :for="$inputId" :hint="$hint" :error="$inputError" :required="$required">
    <div
        x-data="auiCurrency({ thousands: @js($thousands), decimal: @js($decimal), precision: @js($precision), negative: @js((bool) $negative) })"
        x-modelable="value"
        {{ $modelAttributes }}
        data-aui-value="{{ json_encode($current) }}"
        {{ $rootAttributes->class([
            'aui-input-group',
            'aui-currency',
            'aui-input-group-prefixed' => filled($symbol) && ! $symbolEnd,
            'aui-input-group-suffixed' => filled($symbol) && $symbolEnd,
        ]) }}
    >
        @if (filled($symbol) && ! $symbolEnd)
            <span class="aui-input-affix aui-input-affix-prefix">{{ $symbol }}</span>
        @endif

        <input
            {{ $inputAttributes->class([
                'aui-input',
                'aui-currency-input',
                'aui-input-'.$size => filled($size),
                'aui-input-invalid' => filled($inputError),
            ])->merge([
                'type' => 'text',
                'id' => $inputId,
                'value' => $display,
                'placeholder' => $placeholder,
                'required' => $required,
                'disabled' => $disabled,
                'readonly' => $readonly,
                'inputmode' => $precision > 0 ? 'decimal' : 'numeric',
                'autocomplete' => 'off',
                'aria-invalid' => filled($inputError) ? 'true' : null,
            ]) }}
            x-ref="input"
            x-on:input="type($event)"
            x-on:blur="settle()"
        >

        @if (filled($symbol) && $symbolEnd)
            <span class="aui-input-affix aui-input-affix-suffix">{{ $symbol }}</span>
        @endif

        @if (filled($name))
            <input type="hidden" name="{{ $name }}" value="{{ $raw }}" x-bind:value="raw" @disabled($disabled)>
        @endif
    </div>
</x-avian-ui::field>
