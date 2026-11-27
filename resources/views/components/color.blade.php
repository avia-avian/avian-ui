{{--
    A colour field: a swatch that opens a colour picker (a saturation and
    brightness area, a hue slider and, where the browser has one, an
    eyedropper) next to a hex text box, plus optional preset swatches.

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
        x-data="auiColor({{ Illuminate\Support\Js::from([
            'messages' => [
                'area' => __('avian-ui::messages.color_area_value'),
            ],
        ]) }})"
        x-modelable="value"
        {{ $modelAttributes }}
        data-aui-value="{{ $current }}"
        x-on:click.outside="hide()"
        x-on:focusout="leave($event)"
        x-on:keydown.escape="if (open) { $event.stopPropagation(); hide(true) }"
        {{ $rootAttributes->class([
            'aui-color',
            'aui-color-'.$size => filled($size),
            'is-disabled' => $disabled,
        ]) }}
    >
        <div class="aui-color-control" x-ref="control">
            <button
                type="button"
                class="aui-color-swatch"
                x-ref="trigger"
                style="--aui-color-value: {{ $pickerValue }}"
                x-bind:style="{ '--aui-color-value': picker }"
                x-on:click="toggle()"
                aria-haspopup="dialog"
                aria-expanded="false"
                x-bind:aria-expanded="open ? 'true' : 'false'"
                @if (filled($inputId)) aria-controls="{{ $inputId }}-picker" @endif
                aria-label="{{ __('avian-ui::messages.color_choose') }}"
                @disabled($disabled)
            ></button>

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
                x-bind:value="preview || value"
                x-on:input="value = $event.target.value"
                x-on:change="settle()"
            >
        </div>

        <div
            x-ref="panel"
            @if (filled($inputId)) id="{{ $inputId }}-picker" @endif
            class="aui-color-panel"
            role="dialog"
            aria-label="{{ __('avian-ui::messages.color_picker') }}"
            x-cloak
            x-show="open"
            x-bind:style="{ top: top + 'px', left: left + 'px', '--aui-color-value': picker, '--aui-color-hue': 'hsl(' + hue + ', 100%, 50%)' }"
        >
            <div class="aui-color-area" x-ref="area" x-on:pointerdown="areaDown($event)">
                <div
                    class="aui-color-area-thumb"
                    x-ref="thumb"
                    role="slider"
                    tabindex="0"
                    aria-label="{{ __('avian-ui::messages.color_area') }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    x-bind:aria-valuenow="Math.round(sat * 100)"
                    x-bind:aria-valuetext="areaText"
                    x-bind:style="{ left: (sat * 100) + '%', top: ((1 - bright) * 100) + '%' }"
                    x-on:keydown="areaKey($event)"
                ></div>
            </div>

            <input
                type="range"
                class="aui-color-hue"
                min="0"
                max="359"
                step="1"
                aria-label="{{ __('avian-ui::messages.color_hue') }}"
                x-bind:value="hue"
                x-on:input="pickHue($event.target.value)"
                x-on:change="commit()"
            >

            <div class="aui-color-panel-footer">
                <span class="aui-color-preview" aria-hidden="true"></span>
                <span class="aui-color-panel-hex" x-text="picker"></span>
                <button
                    type="button"
                    class="aui-color-eyedropper"
                    x-show="canEyedrop"
                    x-on:click="eyedrop()"
                    aria-label="{{ __('avian-ui::messages.color_eyedropper') }}"
                    title="{{ __('avian-ui::messages.color_eyedropper') }}"
                >
                    <i class="fas fa-eye-dropper" aria-hidden="true"></i>
                </button>
            </div>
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
