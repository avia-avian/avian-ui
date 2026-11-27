{{--
    Free-text tags: type a word and press Enter or comma to turn it into a
    chip. Backspace in the empty box takes the last chip back for editing.

        <x-avian::tags name="keywords" label="Keywords" :value="$post->keywords" />
        <x-avian::tags name="emails" :max="5" placeholder="Add an email" />
        <x-avian::tags name="skills" :suggestions="['Laravel', 'Livewire', 'Alpine']" />

    It submits `name[]`, one value per tag, so the request receives an array
    (validate `keywords.*`). Pasting "a, b, c" adds three tags at once.
    Tags are trimmed, empty ones dropped, and duplicates ignored unless
    `:unique="false"`. `max` caps how many there can be. `suggestions`
    offers values through the browser's own autocomplete list; picking one
    adds it straight away.

    With no tags nothing is submitted for `name`, like an empty multi-select.

    With Livewire, `wire:model` binds an array of strings through Alpine's
    `x-modelable`.
--}}
@props([
    'name' => null,
    'id' => null,
    'value' => [],
    'label' => null,
    'hint' => null,
    'error' => null,
    'errorBag' => null,
    'required' => false,
    'size' => null,
    'placeholder' => null,
    'max' => null,
    'unique' => true,
    'suggestions' => [],
    'disabled' => false,
    'field' => true,
])

@php
    $avianUi = app(\AvianUi\AvianUi\AvianUi::class);

    $fieldName = $avianUi->fieldName($name, $attributes);
    $inputError = $error
        ?? $avianUi->errorFor($fieldName, $errorBag)
        ?? ($fieldName !== null ? $avianUi->errorFor($fieldName.'.*', $errorBag) : null);
    $inputId = $id ?? (filled($fieldName) ? 'aui-'.str_replace(['[', ']', '.', '_'], '-', trim((string) $fieldName, '[]')) : null);

    $modelAttributes = $attributes->whereStartsWith('wire:model');
    $rootAttributes = $attributes->only(['class', 'style']);
    $inputAttributes = $attributes->except([...array_keys($modelAttributes->getAttributes()), 'class', 'style']);
    $wired = $modelAttributes->isNotEmpty();

    $current = $wired ? $value : $avianUi->old($name, $value);
    $current = $current instanceof \Illuminate\Support\Collection ? $current->all() : $current;
    $current = is_string($current) ? explode(',', $current) : (is_array($current) ? $current : []);
    $current = array_values(array_filter(array_map(fn ($tag) => trim((string) $avianUi->scalar($tag)), $current), fn ($tag) => $tag !== ''));

    if ($unique) {
        $current = array_values(array_unique($current));
    }

    $max = is_numeric($max) && (int) $max > 0 ? (int) $max : null;

    if ($max !== null) {
        $current = array_slice($current, 0, $max);
    }

    $suggestions = $suggestions instanceof \Illuminate\Support\Collection ? $suggestions->all() : (array) $suggestions;
    $listId = filled($suggestions) ? ($inputId ?? 'aui-tags-'.\Illuminate\Support\Str::random(6)).'-suggestions' : null;
@endphp

<x-avian-ui::field :bare="! $field" :label="$label" :for="$inputId" :hint="$hint" :error="$inputError" :required="$required">
    <div
        x-data="auiTags({ max: @js($max), unique: @js((bool) $unique) })"
        x-modelable="tags"
        {{ $modelAttributes }}
        data-aui-value="{{ json_encode($current) }}"
        x-on:click="focusInput($event)"
        {{ $rootAttributes->class([
            'aui-tags',
            'aui-tags-'.$size => filled($size),
            'aui-tags-invalid' => filled($inputError),
            'is-disabled' => $disabled,
        ]) }}
    >
        {{-- Rendered by the server too, so the chips show (and submit) before
             Alpine starts; Alpine drops them for its own list. A wired field
             skips them, so a Livewire morph has nothing to put back. --}}
        @unless ($wired)
            <span class="aui-tags-chips" x-init="$el.remove()">
                @foreach ($current as $tag)
                    <span class="aui-multiselect-chip"><span>{{ $tag }}</span></span>
                    @if (filled($name))
                        <input type="hidden" name="{{ $name }}[]" value="{{ $tag }}">
                    @endif
                @endforeach
            </span>
        @endunless

        <template x-for="(tag, index) in tags" x-bind:key="tag + '-' + index">
            <span class="aui-multiselect-chip">
                <span x-text="tag"></span>
                @unless ($disabled)
                    <button
                        type="button"
                        class="aui-multiselect-chip-remove"
                        x-on:click.stop="remove(index)"
                        x-bind:aria-label="@js(__('avian-ui::messages.remove')) + ' ' + tag"
                    >
                        <i class="fas fa-xmark" aria-hidden="true"></i>
                    </button>
                @endunless
            </span>
        </template>

        @if (filled($name))
            <template x-for="(tag, index) in tags" x-bind:key="'input-' + tag + '-' + index">
                <input type="hidden" name="{{ $name }}[]" x-bind:value="tag" @disabled($disabled)>
            </template>
        @endif

        <input
            {{ $inputAttributes->class(['aui-tags-input'])->merge([
                'type' => 'text',
                'id' => $inputId,
                'placeholder' => $placeholder,
                'list' => $listId,
                'disabled' => $disabled,
                'autocomplete' => 'off',
                'enterkeyhint' => 'enter',
                'aria-invalid' => filled($inputError) ? 'true' : null,
            ]) }}
            @if ($required) x-bind:required="tags.length === 0" @if (count($current) === 0) required @endif @endif
            x-ref="input"
            x-show="! full"
            x-on:keydown="keydown($event)"
            x-on:input="picked($event)"
            x-on:paste="paste($event)"
            x-on:blur="commit()"
        >
    </div>

    @if ($listId)
        <datalist id="{{ $listId }}">
            @foreach ($suggestions as $suggestion)
                <option value="{{ $avianUi->scalar($suggestion) }}"></option>
            @endforeach
        </datalist>
    @endif
</x-avian-ui::field>
