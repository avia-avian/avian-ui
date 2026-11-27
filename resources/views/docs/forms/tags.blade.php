@php
    $props = [
        ['name', 'string|null', 'null', 'Input name. Each tag is submitted as name[], so the request receives an array.'],
        ['id', 'string|null', 'null', 'Id of the text box. Defaults to one derived from the name.'],
        ['value', 'array|Collection|string', '[]', 'Starting tags. A comma-separated string is split. Old input wins over it.'],
        ['max', 'int|null', 'null', 'Maximum number of tags. The text box hides once it is reached.'],
        ['unique', 'bool', 'true', 'Ignores duplicate tags. Set :unique="false" to allow them.'],
        ['suggestions', 'array|Collection', '[]', 'Values offered through the browser\'s autocomplete list; picking one adds it straight away.'],
        ['label', 'string|null', 'null', 'Field label.'],
        ['hint', 'string|null', 'null', 'Helper text under the field.'],
        ['placeholder', 'string|null', 'null', 'Placeholder in the text box.'],
        ['size', 'string|null', 'null', 'sm or lg.'],
        ['error', 'string|null', 'null', 'Force an error message; otherwise read from $errors (name, then name.*).'],
        ['error-bag', 'string|null', 'null', 'Named error bag to read from.'],
        ['required', 'bool', 'false', 'Asterisk on the label; the browser blocks submit while there are no tags.'],
        ['disabled', 'bool', 'false', 'Locks the field and hides the remove buttons; nothing is submitted.'],
        ['field', 'bool', 'true', 'Set :field="false" to render just the control, without label, hint or error.'],
    ];

    $examples = [
        [
            'title' => 'Basic',
            'text' => 'Tags arrive as an array, so validate the array and each item.',
            'code' => <<<'BLADE'
                <x-avian::tags name="keywords" label="Keywords" :value="old('keywords', $product->keywords)" />

                $request->validate([
                    'keywords' => ['array', 'max:10'],
                    'keywords.*' => ['string', 'max:30'],
                ]);
                BLADE,
        ],
        [
            'title' => 'Limit the count',
            'code' => <<<'BLADE'
                <x-avian::tags name="emails" label="CC" :max="5" placeholder="Add an email" />

                $request->validate(['emails' => ['array', 'max:5'], 'emails.*' => ['email']]);
                BLADE,
        ],
        [
            'title' => 'Suggestions',
            'text' => 'Suggestions use a native datalist, so people can still type a value that is not in it.',
            'code' => <<<'BLADE'
                <x-avian::tags name="categories" label="Categories" :suggestions="$categories->pluck('name')" />
                BLADE,
        ],
        [
            'title' => 'Livewire',
            'text' => 'wire:model binds an array of strings.',
            'code' => <<<'BLADE'
                public array $keywords = ['paint', 'interior'];

                <x-avian::tags wire:model="keywords" label="Keywords" />
                BLADE,
        ],
    ];
@endphp

@include('avian-ui::docs.partials.header', ['title' => 'Tags', 'subtitle' => 'Free-text chips'])
<p class="aui-showcase-lead">
    A text box that turns each entry into a chip: type a word and press Enter or comma. Use it for free-form
    lists such as keywords, product tags or email recipients. When the values come from a fixed list, use a
    multi-select instead.
</p>

<div class="aui-showcase-demo">
    <div class="aui-form-grid">
        <div class="aui-stack">
            <x-avian::tags name="tags_keywords" label="Product tags" :value="['paint', 'interior', 'water-based']" placeholder="Add a tag" />
            <x-avian::tags name="tags_cc" label="CC (max 3)" :max="3" :value="['finance@example.co.id']" placeholder="Add an email" hint="Up to three recipients." />
            <x-avian::tags name="tags_small" label="Small" size="sm" :value="['Jakarta', 'Surabaya']" />
            <x-avian::tags name="tags_large" label="Large" size="lg" :value="['Jakarta', 'Surabaya']" />
        </div>

        <div class="aui-stack">
            <x-avian::tags name="tags_regions" label="Sales regions" :suggestions="['Jawa Timur', 'Jawa Tengah', 'Jawa Barat', 'Bali', 'Sumatera Utara']" placeholder="Start typing a region" hint="Pick a suggestion or type your own." />
            <x-avian::tags name="tags_disabled" label="Disabled" :value="['locked', 'archived']" disabled />
            <x-avian::tags name="tags_error" label="Keywords" :value="['a-keyword-that-is-far-too-long-to-accept']" error="Each keyword may be at most 30 characters." required />
        </div>
    </div>
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">How it works</h2>
    <ul class="aui-showcase-list">
        <li>Enter or comma adds a tag; Backspace in the empty box takes the last chip back for editing.</li>
        <li>Pasting "a, b, c" adds three tags at once. Tags are trimmed, empty ones dropped, and duplicates ignored unless <code>:unique="false"</code>.</li>
        <li>It submits <code>name[]</code>, one value per tag; with no tags nothing is submitted for <code>name</code>, like an empty multi-select.</li>
        <li>Errors are read from <code>name</code> and from <code>name.*</code>, and old input is restored after a failed validation.</li>
        <li>With Livewire, <code>wire:model</code> binds an array of strings through Alpine's <code>x-modelable</code>.</li>
    </ul>
</div>

@include('avian-ui::docs.partials.props')

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Examples</h2>
    @foreach ($examples as $example)
        @include('avian-ui::docs.partials.example', ['example' => $example])
    @endforeach
</div>
