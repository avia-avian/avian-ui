{{--
    A file input: a button with the chosen file's name, or with `dropzone` a
    drop area that lists the files with their sizes and image previews.

        <x-avian::file name="attachment" label="Attachment" accept=".pdf" />
        <x-avian::file name="photos[]" label="Photos" dropzone multiple accept="image/*" :max-size="2048" />

    The dropzone takes files dropped on it or picked through the dialog, and
    each one can be removed again before the form is sent. With `multiple`,
    new files are added to the ones already chosen. `max-size` (in KB, like
    Laravel's `max` rule) and `accept` are checked as files arrive; a file
    that fails is left out with a message under the list. The server still
    has to validate: these checks only save a wasted upload.

    With Livewire, put `wire:model` on it as on any file input (the
    component needs `WithFileUploads`). The dropzone shows Livewire's upload
    progress. A wired multiple dropzone replaces its files on each pick or
    drop, as Livewire uploads the whole set again.
--}}
@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'hint' => null,
    'error' => null,
    'errorBag' => null,
    'required' => false,
    'trigger' => 'Choose file',
    'placeholder' => 'No file chosen',
    'icon' => 'fas fa-paperclip',
    'dropzone' => false,
    'title' => null,
    'description' => null,
    'maxSize' => null,
    'preview' => true,
    'field' => true,
])

@php
    $avianUi = app(\AvianUi\AvianUi\AvianUi::class);

    $fieldName = $avianUi->fieldName($name, $attributes);
    $inputError = $error
        ?? $avianUi->errorFor($fieldName, $errorBag)
        ?? ($fieldName !== null ? $avianUi->errorFor($fieldName.'.*', $errorBag) : null);
    $inputId = $id ?? (filled($fieldName) ? 'aui-'.str_replace(['[', ']', '.', '_'], '-', trim((string) $fieldName, '[]')) : null);

    $wired = $attributes->whereStartsWith('wire:model')->isNotEmpty();
    $multiple = (bool) $attributes->get('multiple', false);
    $accept = (string) $attributes->get('accept', '');
    $maxSize = is_numeric($maxSize) && (float) $maxSize > 0 ? (float) $maxSize : null;

    $sizeLabel = fn (float $kilobytes): string => $kilobytes >= 1024
        ? rtrim(rtrim(number_format($kilobytes / 1024, 1, '.', ''), '0'), '.').' MB'
        : rtrim(rtrim(number_format($kilobytes, 1, '.', ''), '0'), '.').' KB';

    if ($dropzone) {
        $title ??= __($multiple ? 'avian-ui::messages.file_drop_many' : 'avian-ui::messages.file_drop');
        $description ??= collect([
            filled($accept) ? str_replace(',', ', ', preg_replace('/\s+/', '', $accept)) : null,
            $maxSize !== null ? __('avian-ui::messages.file_max_size', ['size' => $sizeLabel($maxSize)]) : null,
        ])->filter()->implode(' · ') ?: null;

        $config = [
            'placeholder' => $placeholder,
            'multiple' => $multiple,
            'append' => $multiple && ! $wired,
            'accept' => $accept,
            'maxSize' => $maxSize,
            'preview' => (bool) $preview,
            'messages' => [
                'tooLarge' => __('avian-ui::messages.file_too_large', ['size' => $sizeLabel($maxSize ?? 0)]),
                'wrongType' => __('avian-ui::messages.file_wrong_type'),
                'remove' => __('avian-ui::messages.remove'),
            ],
        ];
    }
@endphp

<x-avian-ui::field
    :bare="! $field"
    :label="$label"
    :for="$inputId"
    :hint="$hint"
    :error="$inputError"
    :required="$required"
>
    @if ($dropzone)
        <div
            @class(['aui-dropzone', 'aui-dropzone-invalid' => filled($inputError)])
            x-data="auiFile({{ Illuminate\Support\Js::from($config) }})"
            x-bind:class="{ 'is-dragging': dragging, 'has-files': files.length > 0 }"
            x-on:dragenter.prevent="enter()"
            x-on:dragover.prevent="dragging = true"
            x-on:dragleave="leave($event)"
            x-on:drop.prevent="drop($event)"
            x-on:livewire-upload-start="uploading = true; progress = 0"
            x-on:livewire-upload-progress="progress = $event.detail.progress"
            x-on:livewire-upload-finish="uploading = false"
            x-on:livewire-upload-error="uploading = false"
            x-on:livewire-upload-cancel="uploading = false"
        >
            <input
                x-ref="input"
                x-on:change="update($event)"
                {{ $attributes->class(['aui-file-input'])->merge([
                    'type' => 'file',
                    'name' => $name,
                    'id' => $inputId,
                    'required' => $required,
                    'aria-invalid' => filled($inputError) ? 'true' : null,
                ]) }}
            >

            <button type="button" class="aui-dropzone-area" x-on:click="browse()" @disabled($attributes->get('disabled'))>
                <span class="aui-dropzone-icon" aria-hidden="true"><i class="fas fa-cloud-arrow-up"></i></span>
                <span class="aui-dropzone-title">{{ $title }}</span>

                @if (filled($description))
                    <span class="aui-dropzone-text">{{ $description }}</span>
                @endif
            </button>

            <ul class="aui-dropzone-files" x-show="files.length > 0" x-cloak>
                <template x-for="(file, index) in files" x-bind:key="file.key">
                    <li class="aui-dropzone-file">
                        <template x-if="file.preview">
                            <img class="aui-dropzone-thumb" x-bind:src="file.preview" alt="">
                        </template>
                        <template x-if="! file.preview">
                            <span class="aui-dropzone-thumb aui-dropzone-thumb-icon" aria-hidden="true">
                                <i class="fas" x-bind:class="file.icon"></i>
                            </span>
                        </template>

                        <span class="aui-dropzone-file-body">
                            <span class="aui-dropzone-file-name" x-text="file.name"></span>
                            <span class="aui-dropzone-file-size" x-text="file.size"></span>
                        </span>

                        <button
                            type="button"
                            class="aui-dropzone-remove"
                            x-on:click="remove(index)"
                            x-bind:aria-label="messages.remove + ' ' + file.name"
                        >
                            <i class="fas fa-xmark" aria-hidden="true"></i>
                        </button>
                    </li>
                </template>
            </ul>

            <div class="aui-dropzone-progress" x-show="uploading" x-cloak role="progressbar" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="progress">
                <span x-bind:style="'width: ' + progress + '%'"></span>
            </div>

            <ul class="aui-dropzone-rejected" x-show="rejected.length > 0" x-cloak role="alert">
                <template x-for="(message, index) in rejected" x-bind:key="index">
                    <li x-text="message"></li>
                </template>
            </ul>
        </div>
    @else
        <div class="aui-file" x-data="auiFile({ placeholder: @js($placeholder) })">
            <input
                x-ref="input"
                x-on:change="update($event)"
                {{ $attributes->class(['aui-file-input'])->merge([
                    'type' => 'file',
                    'name' => $name,
                    'id' => $inputId,
                    'required' => $required,
                    'aria-invalid' => filled($inputError) ? 'true' : null,
                ]) }}
            >

            <button type="button" class="aui-file-trigger" x-on:click="browse()">
                @if (filled($icon))
                    <i class="{{ $icon }}" aria-hidden="true"></i>
                @endif
                {{ $trigger }}
            </button>

            <span class="aui-file-name" x-text="label">{{ $placeholder }}</span>
        </div>
    @endif
</x-avian-ui::field>
