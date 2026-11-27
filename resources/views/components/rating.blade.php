{{--
    A star rating: pick 1 to `max`, or show a score read-only.

        <x-avian::rating name="score" label="How was your delivery?" />
        <x-avian::rating name="score" :max="10" icon="fas fa-heart" clearable />
        <x-avian::rating :value="4.5" readonly show-value />

    The stars are radio buttons, so the arrow keys move along them, the form
    submits `name` as a number, and `required` blocks an empty rating.
    `clearable` lets a click on the chosen star take the rating back off.

    `readonly` draws a score without inputs, with fractions shown as part of
    a star (4.5 fills four and a half), and names it for screen readers.

    With Livewire, `wire:model` binds the number (or null) through Alpine's
    `x-modelable`.
--}}
@props([
    'name' => null,
    'id' => null,
    'value' => null,
    'max' => 5,
    'icon' => 'fas fa-star',
    'label' => null,
    'hint' => null,
    'error' => null,
    'errorBag' => null,
    'required' => false,
    'size' => null,
    'color' => 'warning',
    'readonly' => false,
    'clearable' => false,
    'showValue' => false,
    'disabled' => false,
    'field' => true,
])

@php
    $avianUi = app(\AvianUi\AvianUi\AvianUi::class);

    $fieldName = $avianUi->fieldName($name, $attributes);
    $inputError = $error ?? $avianUi->errorFor($fieldName, $errorBag);
    $inputId = $id ?? (filled($fieldName) ? 'aui-'.str_replace(['[', ']', '.', '_'], '-', trim((string) $fieldName, '[]')) : 'aui-rating-'.\Illuminate\Support\Str::random(6));

    $modelAttributes = $attributes->whereStartsWith('wire:model');
    $rootAttributes = $attributes->except(array_keys($modelAttributes->getAttributes()));
    $wired = $modelAttributes->isNotEmpty();

    $max = max(1, min(20, (int) $max));

    $current = $avianUi->scalar($wired || $readonly ? $value : $avianUi->old($name, $value));
    $current = is_numeric($current) ? max(0, min($max, (float) $current)) : null;

    // An input rating is whole stars; a read-only one can show fractions.
    if (! $readonly && $current !== null) {
        $current = (int) round($current);
        $current = $current > 0 ? $current : null;
    }

    $number = fn (float $number): string => rtrim(rtrim(number_format($number, 1, '.', ''), '0'), '.');
    $summary = __('avian-ui::messages.rating_of', ['value' => $number((float) ($current ?? 0)), 'max' => $max]);
@endphp

<x-avian-ui::field :bare="! $field" :label="$label" :for="$readonly ? null : $inputId" :hint="$hint" :error="$inputError" :required="$required">
    @if ($readonly)
        <div
            {{ $rootAttributes->class(['aui-rating', 'aui-rating-readonly', 'aui-rating-'.$size => filled($size), 'aui-tone-'.$color]) }}
            role="img"
            aria-label="{{ $summary }}"
        >
            @for ($star = 1; $star <= $max; $star++)
                @php($fill = max(0, min(1, ($current ?? 0) - $star + 1)))
                <span class="aui-rating-star" style="--aui-rating-fill: {{ round($fill * 100) }}%" aria-hidden="true">
                    <i class="{{ $icon }} aui-rating-empty"></i>
                    <i class="{{ $icon }} aui-rating-full"></i>
                </span>
            @endfor

            @if ($showValue)
                <span class="aui-rating-value" aria-hidden="true">{{ $number((float) ($current ?? 0)) }}</span>
            @endif
        </div>
    @else
        <div
            x-data="auiRating({ clearable: @js((bool) $clearable && ! $required) })"
            x-modelable="value"
            {{ $modelAttributes }}
            data-aui-value="{{ json_encode($current) }}"
            role="radiogroup"
            @if (filled($label)) aria-label="{{ $label }}" @endif
            @if (filled($inputError)) aria-invalid="true" @endif
            x-on:mouseleave="hover = null"
            {{ $rootAttributes->class([
                'aui-rating',
                'aui-rating-'.$size => filled($size),
                'aui-tone-'.$color,
                'aui-rating-invalid' => filled($inputError),
                'is-disabled' => $disabled,
            ]) }}
        >
            @for ($star = 1; $star <= $max; $star++)
                <label
                    @class(['aui-rating-star', 'is-on' => $current !== null && $star <= $current])
                    x-bind:class="{ 'is-on': {{ $star }} <= (hover || value || 0), 'is-hover': hover !== null }"
                    x-on:mouseenter="hover = {{ $star }}"
                    x-on:click="pick({{ $star }}, $event)"
                >
                    <input
                        type="radio"
                        class="aui-rating-input"
                        @if (filled($name)) name="{{ $name }}" @else name="{{ $inputId }}" @endif
                        @if ($star === 1) id="{{ $inputId }}" @endif
                        value="{{ $star }}"
                        @checked($current === $star)
                        x-bind:checked="value === {{ $star }}"
                        x-on:change="value = {{ $star }}"
                        @if ($required && $star === 1) required @endif
                        @disabled($disabled)
                    >
                    <i class="{{ $icon }}" aria-hidden="true"></i>
                    <span class="aui-sr-only">{{ trans_choice('avian-ui::messages.rating_stars', $star, ['count' => $star]) }}</span>
                </label>
            @endfor

            @if ($showValue)
                <span class="aui-rating-value" x-text="value === null ? '' : value + ' / {{ $max }}'">{{ $current === null ? '' : $current.' / '.$max }}</span>
            @endif
        </div>
    @endif
</x-avian-ui::field>
