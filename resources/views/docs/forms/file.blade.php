@php
    $props = [
        ['name', 'string|null', 'null', 'Input name. Use name="photos[]" together with `multiple` for several files.'],
        ['multiple', 'bool', 'false', 'Native attribute: allows several files. In a dropzone, new picks and drops are added to the files already chosen.'],
        ['accept', 'string|null', 'null', 'Native attribute, e.g. image/* or .pdf,.docx. A dropzone also checks dropped files against it and lists it in the description.'],
        ['dropzone', 'bool', 'false', 'Renders a drop area that lists the chosen files with their sizes, image previews and a remove button.'],
        ['title', 'string|null', '"Drop a file here or click to browse"', 'Dropzone heading. Reads "Drop files here…" with `multiple`.'],
        ['description', 'string|null', 'null', 'Dropzone sub-text. Defaults to the accepted types and max size, e.g. "image/* · Up to 2 MB each".'],
        ['max-size', 'int|float|null', 'null', "Dropzone only: largest file in KB (like Laravel's max rule). Bigger files are left out with a message."],
        ['preview', 'bool', 'true', 'Dropzone only: shows thumbnails for images. Set :preview="false" to show file-type icons instead.'],
        ['trigger', 'string', "'Choose file'", 'Text on the button (button mode).'],
        ['placeholder', 'string', "'No file chosen'", 'Text shown before a file is picked.'],
        ['icon', 'string|null', "'fas fa-paperclip'", 'Icon on the button. Pass an empty string to remove it.'],
        ['label', 'string|null', 'null', 'Label shown above the control.'],
        ['hint', 'string|null', 'null', 'Helper text under the control — a good place for allowed types and size.'],
        ['error', 'string|null', 'null', 'Force an error message; otherwise read from $errors.'],
        ['error-bag', 'string|null', 'null', 'Named error bag to read from.'],
        ['required', 'bool', 'false', 'Asterisk on the label + native required attribute.'],
        ['field', 'bool', 'true', 'Set :field="false" to render just the control.'],
    ];

    $examples = [
        [
            'title' => 'Basic',
            'text' => 'The surrounding form must send multipart data — add `files` to <x-avian::form> (or enctype="multipart/form-data" to a plain form), otherwise the file never reaches the server.',
            'code' => <<<'BLADE'
                <x-avian::form action="{{ route('documents.store') }}" files>
                    <x-avian::file name="attachment" label="Attachment" hint="PDF, max 2 MB." accept=".pdf" />
                </x-avian::form>

                $request->validate(['attachment' => ['required', 'file', 'mimes:pdf', 'max:2048']]);
                $path = $request->file('attachment')->store('documents');
                BLADE,
        ],
        [
            'title' => 'Images only, custom texts',
            'code' => <<<'BLADE'
                <x-avian::file
                    name="avatar"
                    label="Profile photo"
                    accept="image/*"
                    trigger="Upload photo"
                    placeholder="No photo yet"
                    icon="fas fa-image"
                />
                BLADE,
        ],
        [
            'title' => 'Multiple files',
            'text' => 'After picking, the label reads "3 files selected". Validate each file with photos.*.',
            'code' => <<<'BLADE'
                <x-avian::file name="photos[]" label="Photos" multiple accept="image/*" />

                $request->validate([
                    'photos' => ['array', 'max:5'],
                    'photos.*' => ['image', 'max:4096'],
                ]);
                BLADE,
        ],
        [
            'title' => 'Livewire uploads',
            'code' => <<<'BLADE'
                <x-avian::file wire:model="photo" name="photo" label="Photo" />

                // Livewire component
                use WithFileUploads;
                public $photo;
                BLADE,
        ],
        [
            'title' => 'Dropzone with multiple photos',
            'text' => 'Files dropped or picked are added to the list and can be removed before sending. max-size and accept are checked in the browser as files arrive, but the server still has to validate.',
            'code' => <<<'BLADE'
                <x-avian::form action="{{ route('products.photos.store', $product) }}" files>
                    <x-avian::file
                        name="photos[]"
                        label="Product photos"
                        dropzone
                        multiple
                        accept="image/*"
                        :max-size="2048"
                    />
                </x-avian::form>

                $request->validate([
                    'photos' => ['required', 'array', 'max:5'],
                    'photos.*' => ['image', 'max:2048'],
                ]);

                foreach ($request->file('photos') as $photo) {
                    $product->photos()->create(['path' => $photo->store('products')]);
                }
                BLADE,
        ],
        [
            'title' => 'Livewire dropzone',
            'text' => "The dropzone shows Livewire's upload progress bar. A wired multiple dropzone replaces its files on each pick or drop, because Livewire uploads the whole set again.",
            'code' => <<<'BLADE'
                use Livewire\WithFileUploads;

                class ProductPhotos extends Component
                {
                    use WithFileUploads;

                    #[Validate(['photos.*' => 'image|max:2048'])]
                    public array $photos = [];

                    public function save(): void
                    {
                        $this->validate();

                        foreach ($this->photos as $photo) {
                            $photo->store('products');
                        }
                    }
                }

                <x-avian::file wire:model="photos" label="Product photos" dropzone multiple accept="image/*" :max-size="2048" />
                BLADE,
        ],
    ];
@endphp

@include('avian-ui::docs.partials.header', ['title' => 'File', 'subtitle' => 'Styled file upload'])
<p class="aui-showcase-lead">
    A file input with a proper button and the chosen file name next to it, instead of the browser's
    default control. The real <code>&lt;input type="file"&gt;</code> is still there (visually hidden), so
    uploads, <code>accept</code>, <code>multiple</code> and validation work as usual.
</p>

<div class="aui-showcase-demo">
    <div class="aui-form-grid">
        <x-avian::file name="file_attachment" label="Attachment" hint="PDF, max 2 MB." accept=".pdf" />
        <x-avian::file name="file_avatar" label="Profile photo" accept="image/*" trigger="Upload photo" placeholder="No photo yet" icon="fas fa-image" />
        <x-avian::file name="file_photos[]" label="Photos (multiple)" multiple accept="image/*" />
        <x-avian::file name="file_contract" label="Contract" required error="The contract must be a PDF." />
    </div>

    <div class="aui-form-grid">
        <x-avian::file name="file_dropzone_photos[]" label="Product photos (dropzone)" dropzone multiple accept="image/*" :max-size="2048" />
        <x-avian::file name="file_dropzone_invoice" label="Invoice" dropzone accept=".pdf" title="Drop the invoice PDF here" description="One PDF, up to 5 MB." :max-size="5120" :preview="false" error="The invoice must be a PDF." />
    </div>
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">How it works</h2>
    <ul class="aui-showcase-list">
        <li>Clicking the button opens the native file dialog; the label then shows the file name, or "N files selected".</li>
        <li>Browsers never re-fill a file input, so after a failed validation the user has to pick the file again. Keep file rules strict and clear in the hint.</li>
        <li>With <code>dropzone</code>, files can be dropped on the area or picked through the dialog; each one is listed with its size (and a thumbnail for images) and can be removed again before the form is sent.</li>
        <li>In a dropzone, <code>max-size</code> (KB) and <code>accept</code> are checked as files arrive; a file that fails is left out with a message under the list. These checks only save a wasted upload &mdash; always validate on the server too.</li>
        <li>With Livewire, put <code>wire:model</code> on it as on any file input (the component needs <code>WithFileUploads</code>); the dropzone shows the upload progress.</li>
        <li>Uses a small Alpine component (<code>auiFile</code>) from <code>&lt;x-avian::scripts /&gt;</code> for the file name.</li>
    </ul>
</div>

@include('avian-ui::docs.partials.props')

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Examples</h2>
    @foreach ($examples as $example)
        @include('avian-ui::docs.partials.example', ['example' => $example])
    @endforeach
</div>
