{{--
    A colour field: a swatch that opens the browser's colour picker next to
    a hex text box, plus optional preset swatches.

        <x-avian::color name="brand_color" label="Brand colour" value="#008d4c" />
        <x-avian::color name="label_color" :swatches="['#ef4444', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6']" />

    It submits a `#rrggbb` hex string (lower-case). A typed "#0a4" or "0a4"
    is expanded to "#00aa44" when the box is left; anything else that is not
    a hex colour is flagged by the browser on submit.

    With Livewire, `wire:model` binds the hex string through Alpine's
    `x-modelable`.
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
    'swatches' => [],
    'placeholder' => '#000000',
    'disabled' => false,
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

    $normalize = function (mixed $color): ?string {
        $color = strtolower(ltrim(trim((string) $color), '#'));

        if (preg_match('/^[0-9a-f]{3}$/', $color)) {
            $color = $color[0].$color[0].$color[1].$color[1].$color[2].$color[2];
        }

        return preg_match('/^[0-9a-f]{6}$/', $color) ? '#'.$color : null;
    };

    $raw = (string) $avianUi->scalar($wired ? $value : $avianUi->old($name, $value));
    $current = $normalize($raw) ?? ($raw === '' ? null : $raw);

    $swatches = array_values(array_filter(array_map($normalize, $swatches instanceof \Illuminate\Support\Collection ? $swatches->all() : (array) $swatches)));
    $pickerValue = $normalize($current) ?? '#000000';
@endphp

<x-avian-ui::field :bare="! $field" :label="$label" :for="$inputId" :hint="$hint" :error="$inputError" :required="$required">
    <div
        x-data="auiColor()"
        x-modelable="value"
        {{ $modelAttributes }}
        data-aui-value="{{ $current }}"
        {{ $rootAttributes->class([
            'aui-color',
            'aui-color-'.$size => filled($size),
            'is-disabled' => $disabled,
        ]) }}
    >
        <div class="aui-color-control">
            <label class="aui-color-swatch" style="--aui-color-value: {{ $pickerValue }}" x-bind:style="{ '--aui-color-value': picker }">
                <input
                    type="color"
                    class="aui-color-picker"
                    value="{{ $pickerValue }}"
                    x-bind:value="picker"
                    x-on:input="value = $event.target.value"
                    tabindex="-1"
                    aria-hidden="true"
                    @disabled($disabled)
                >
            </label>

            <input
                {{ $inputAttributes->class([
                    'aui-input',
                    'aui-color-input',
                    'aui-input-'.$size => filled($size),
                    'aui-input-invalid' => filled($inputError),
                ])->merge([
                    'type' => 'text',
                    'name' => $name,
                    'id' => $inputId,
                    'value' => $current,
                    'placeholder' => $placeholder,
                    'required' => $required,
                    'disabled' => $disabled,
                    'maxlength' => 7,
                    'pattern' => '#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})',
                    'autocomplete' => 'off',
                    'spellcheck' => 'false',
                    'aria-invalid' => filled($inputError) ? 'true' : null,
                ]) }}
                x-bind:value="value"
                x-on:input="value = $event.target.value"
                x-on:change="settle()"
            >
        </div>

        @if (count($swatches) > 0)
            <div class="aui-color-swatches" role="group" aria-label="{{ __('avian-ui::messages.color_presets') }}">
                @foreach ($swatches as $swatch)
                    <button
                        type="button"
                        class="aui-color-preset"
                        style="--aui-color-value: {{ $swatch }}"
                        aria-label="{{ $swatch }}"
                        title="{{ $swatch }}"
                        x-bind:aria-pressed="(value || '').toLowerCase() === @js($swatch) ? 'true' : 'false'"
                        x-on:click="value = @js($swatch)"
                        @disabled($disabled)
                    ></button>
                @endforeach
            </div>
        @endif
    </div>
</x-avian-ui::field>
