{{--
    A number field with − / + buttons on either side.

        <x-avian::number name="quantity" label="Quantity" :min="1" :max="99" :value="1" />
        <x-avian::number name="weight" label="Weight" :step="0.5" suffix="kg" />

    It is a native `<input type="number">`, so the arrow keys step it, the
    browser checks `min`, `max` and `step` on submit, and it posts a plain
    number. The buttons step by `step` from `min` (or 0), stop at the bounds,
    and repeat while held down. A typed value is pulled back into range when
    the field loses focus.

    With Livewire, `wire:model` binds through Alpine's `x-modelable`; use
    `.live.debounce` rather than `.live` so holding a button is one request.
--}}
@props([
    'name' => null,
    'id' => null,
    'value' => null,
    'min' => null,
    'max' => null,
    'step' => 1,
    'label' => null,
    'hint' => null,
    'error' => null,
    'errorBag' => null,
    'required' => false,
    'size' => null,
    'prefix' => null,
    'suffix' => null,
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

    $current = $avianUi->scalar($wired ? $value : $avianUi->old($name, $value));
    $current = is_numeric($current) ? $current + 0 : null;

    $min = is_numeric($min) ? $min + 0 : null;
    $max = is_numeric($max) ? $max + 0 : null;
    $step = is_numeric($step) && $step > 0 ? $step + 0 : 1;

    $locked = $disabled || $readonly;
@endphp

<x-avian-ui::field :bare="! $field" :label="$label" :for="$inputId" :hint="$hint" :error="$inputError" :required="$required">
    <div
        x-data="auiNumber({ min: @js($min), max: @js($max), step: @js($step), locked: @js($locked) })"
        x-modelable="value"
        {{ $modelAttributes }}
        data-aui-value="{{ json_encode($current) }}"
        {{ $rootAttributes->class([
            'aui-number',
            'aui-number-'.$size => filled($size),
            'aui-number-invalid' => filled($inputError),
            'is-disabled' => $disabled,
        ]) }}
    >
        <button
            type="button"
            class="aui-number-button aui-number-decrement"
            tabindex="-1"
            aria-label="{{ __('avian-ui::messages.decrease') }}"
            x-on:pointerdown.prevent="hold(-1)"
            x-on:pointerup="release()"
            x-on:pointerleave="release()"
            x-on:pointercancel="release()"
            x-bind:disabled="atMin"
            @disabled($locked || ($min !== null && $current !== null && $current <= $min))
        >
            <i class="fas fa-minus" aria-hidden="true"></i>
        </button>

        @if (filled($prefix))
            <span class="aui-number-affix aui-number-prefix">{{ $prefix }}</span>
        @endif

        <input
            {{ $inputAttributes->class(['aui-number-input'])->merge([
                'type' => 'number',
                'name' => $name,
                'id' => $inputId,
                'value' => $current,
                'min' => $min,
                'max' => $max,
                'step' => $step,
                'placeholder' => $placeholder,
                'required' => $required,
                'disabled' => $disabled,
                'readonly' => $readonly,
                'inputmode' => is_int($step) && ($min === null || is_int($min)) ? 'numeric' : 'decimal',
                'aria-invalid' => filled($inputError) ? 'true' : null,
                'aria-describedby' => filled($inputId) ? (trim((filled($hint) ? $inputId.'-hint ' : '').(filled($inputError) ? $inputId.'-error' : '')) ?: null) : null,
            ]) }}
            x-ref="input"
            x-on:input="type($event.target.value)"
            x-on:change="commit()"
        >

        @if (filled($suffix))
            <span class="aui-number-affix aui-number-suffix">{{ $suffix }}</span>
        @endif

        <button
            type="button"
            class="aui-number-button aui-number-increment"
            tabindex="-1"
            aria-label="{{ __('avian-ui::messages.increase') }}"
            x-on:pointerdown.prevent="hold(1)"
            x-on:pointerup="release()"
            x-on:pointerleave="release()"
            x-on:pointercancel="release()"
            x-bind:disabled="atMax"
            @disabled($locked || ($max !== null && $current !== null && $current >= $max))
        >
            <i class="fas fa-plus" aria-hidden="true"></i>
        </button>
    </div>
</x-avian-ui::field>
