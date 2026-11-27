{{--
    A one-time code field: one box per character.

        <x-avian::otp name="code" label="Verification code" />
        <x-avian::otp name="pin" :length="4" mask />
        <x-avian::otp name="voucher" :length="8" type="alphanumeric" :group="4" />

    Typing moves to the next box, Backspace on an empty box goes back, the
    arrow keys move between boxes, and pasting (or the phone's SMS code
    autofill on the first box) fills them all. The boxes have no names: one
    hidden input submits the whole code as `name`.

    When the last box is filled the field dispatches `aui-otp-complete` with
    `{ value }`, so a form can submit itself:

        <x-avian::otp name="code" x-on:aui-otp-complete="$el.closest('form').requestSubmit()" />
        <x-avian::otp wire:model="code" x-on:aui-otp-complete="$wire.verify()" />

    `type` is `numeric` (the default, digits only) or `alphanumeric`
    (letters, upper-cased, and digits). `mask` hides the characters like a
    password. `group` puts a gap after every so many boxes.
--}}
@props([
    'name' => null,
    'id' => null,
    'value' => null,
    'length' => 6,
    'type' => 'numeric',
    'mask' => false,
    'group' => null,
    'label' => null,
    'hint' => null,
    'error' => null,
    'errorBag' => null,
    'required' => false,
    'size' => null,
    'disabled' => false,
    'field' => true,
])

@php
    $avianUi = app(\AvianUi\AvianUi\AvianUi::class);

    $fieldName = $avianUi->fieldName($name, $attributes);
    $inputError = $error ?? $avianUi->errorFor($fieldName, $errorBag);
    $inputId = $id ?? (filled($fieldName) ? 'aui-'.str_replace(['[', ']', '.', '_'], '-', trim((string) $fieldName, '[]')) : 'aui-otp-'.\Illuminate\Support\Str::random(6));

    $modelAttributes = $attributes->whereStartsWith('wire:model');
    $rootAttributes = $attributes->except(array_keys($modelAttributes->getAttributes()));
    $wired = $modelAttributes->isNotEmpty();

    $length = max(1, min(12, (int) $length));
    $numeric = $type !== 'alphanumeric';
    $group = is_numeric($group) && (int) $group > 0 && (int) $group < $length ? (int) $group : null;

    $current = (string) $avianUi->scalar($wired ? $value : $avianUi->old($name, $value));
    $current = $numeric ? preg_replace('/\D/', '', $current) : strtoupper((string) preg_replace('/[^a-zA-Z0-9]/', '', $current));
    $current = substr((string) $current, 0, $length);
@endphp

<x-avian-ui::field :bare="! $field" :label="$label" :for="$inputId" :hint="$hint" :error="$inputError" :required="$required">
    <div
        x-data="auiOtp({ length: @js($length), numeric: @js($numeric) })"
        x-modelable="value"
        {{ $modelAttributes }}
        data-aui-value="{{ $current }}"
        role="group"
        @if (filled($label)) aria-label="{{ $label }}" @endif
        {{ $rootAttributes->class([
            'aui-otp',
            'aui-otp-'.$size => filled($size),
            'aui-otp-invalid' => filled($inputError),
            'is-disabled' => $disabled,
        ]) }}
    >
        @for ($i = 0; $i < $length; $i++)
            @if ($group && $i > 0 && $i % $group === 0)
                <span class="aui-otp-separator" aria-hidden="true"></span>
            @endif

            <input
                type="{{ $mask ? 'password' : 'text' }}"
                class="aui-otp-box"
                @if ($i === 0) id="{{ $inputId }}" autocomplete="one-time-code" @else autocomplete="off" @endif
                inputmode="{{ $numeric ? 'numeric' : 'text' }}"
                @if ($numeric) pattern="[0-9]*" @endif
                autocapitalize="characters"
                spellcheck="false"
                value="{{ $current[$i] ?? '' }}"
                aria-label="{{ __('avian-ui::messages.otp_digit', ['current' => $i + 1, 'total' => $length]) }}"
                @if (filled($inputError)) aria-invalid="true" @endif
                @disabled($disabled)
                data-index="{{ $i }}"
                x-on:input="type({{ $i }}, $event)"
                x-on:keydown="keydown({{ $i }}, $event)"
                x-on:paste.prevent="paste({{ $i }}, $event)"
                x-on:focus="$event.target.select()"
            >
        @endfor

        @if (filled($name))
            <input
                type="hidden"
                name="{{ $name }}"
                value="{{ $current }}"
                x-bind:value="value"
                @disabled($disabled)
            >
        @endif

        {{-- Lets the browser block an incomplete required code on submit. --}}
        @if ($required)
            <input
                class="aui-otp-validity"
                tabindex="-1"
                aria-hidden="true"
                value="{{ strlen($current) === $length ? $current : '' }}"
                x-bind:value="value.length === {{ $length }} ? value : ''"
                required
                @disabled($disabled)
            >
        @endif
    </div>
</x-avian-ui::field>
