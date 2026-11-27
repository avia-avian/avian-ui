@php
    $props = [
        ['name', 'string|null', 'null', 'Input name. Submits a lower-case #rrggbb hex string.'],
        ['id', 'string|null', 'null', 'Id of the hex text box. Defaults to one derived from the name.'],
        ['value', 'string|null', 'null', 'Starting colour, e.g. #008d4c (a 3-digit hex is expanded). Old input wins over it.'],
        ['swatches', 'array|Collection', '[]', 'Preset colours shown as buttons under the field. Invalid entries are skipped.'],
        ['placeholder', 'string', "'#000000'", 'Placeholder in the hex text box.'],
        ['label', 'string|null', 'null', 'Field label.'],
        ['hint', 'string|null', 'null', 'Helper text under the field.'],
        ['size', 'string|null', 'null', 'sm or lg.'],
        ['error', 'string|null', 'null', 'Force an error message; otherwise read from $errors.'],
        ['error-bag', 'string|null', 'null', 'Named error bag to read from.'],
        ['required', 'bool', 'false', 'Asterisk on the label + native required attribute.'],
        ['disabled', 'bool', 'false', 'Disables the picker button, text box and swatches.'],
        ['field', 'bool', 'true', 'Set :field="false" to render just the control, without label, hint or error.'],
    ];

    $examples = [
        [
            'title' => 'Basic',
            'code' => <<<'BLADE'
                <x-avian::color name="brand_color" label="Brand colour" :value="old('brand_color', $store->brand_color)" />

                $request->validate(['brand_color' => ['required', 'regex:/^#[0-9a-f]{6}$/']]);
                BLADE,
        ],
        [
            'title' => 'Preset swatches',
            'code' => <<<'BLADE'
                <x-avian::color
                    name="label_color"
                    label="Label colour"
                    :swatches="['#ef4444', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6']"
                />
                BLADE,
        ],
        [
            'title' => 'Livewire',
            'text' => 'wire:model binds the hex string. Dragging in the picker panel updates the swatch and hex box live, but sends the colour to Livewire once, when you let go, so wire:model.live does not fire a request per pointer move.',
            'code' => <<<'BLADE'
                public string $color = '#008d4c';

                <x-avian::color wire:model.live="color" label="Colour" />
                <div style="background: {{ $color }}">Preview</div>
                BLADE,
        ],
    ];
@endphp

@include('avian-ui::docs.partials.header', ['title' => 'Color', 'subtitle' => 'Custom colour picker with hex input'])
<p class="aui-showcase-lead">
    A colour field: a swatch that opens a colour picker panel, next to a hex text box people can type
    or paste into. The panel looks the same in every browser: drag across the saturation and brightness
    area, slide the hue, or pick a colour from the screen with the eyedropper. Add <code>:swatches</code> for a row of preset colours, such as brand or label colours.
</p>

<div class="aui-showcase-demo">
    <div class="aui-form-grid">
        <div class="aui-stack">
            <x-avian::color name="color_brand" label="Brand colour" value="#008d4c" hint="Used for buttons and links." />
            <x-avian::color name="color_label" label="Label colour" value="#3b82f6" :swatches="['#ef4444', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6']" />
            <x-avian::color name="color_empty" label="Empty" required />
        </div>

        <div class="aui-stack">
            <x-avian::color name="color_small" label="Small" size="sm" value="#f59e0b" />
            <x-avian::color name="color_large" label="Large" size="lg" value="#8b5cf6" />
            <x-avian::color name="color_disabled" label="Disabled" value="#64748b" disabled />
            <x-avian::color name="color_error" label="Accent colour" value="#zzz" error="The accent colour must be a hex colour such as #008d4c." />
        </div>
    </div>
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">How it works</h2>
    <ul class="aui-showcase-list">
        <li>The swatch, the panel and the text box stay in sync: picking a colour fills the text box, and typing a hex updates the swatch and the open panel.</li>
        <li>From the keyboard: Enter or Space on the swatch opens the panel; the arrow keys move the area's thumb (Shift for bigger steps), Tab reaches the hue slider, and Escape closes the panel and returns to the swatch.</li>
        <li>The eyedropper button only shows in browsers with the EyeDropper API (Chrome and Edge on desktop).</li>
        <li>It submits a lower-case <code>#rrggbb</code> string. A typed "#0a4" or "0a4" is expanded to "#00aa44" when the box is left.</li>
        <li>Anything that is not a hex colour is flagged by the browser on submit, through the input's <code>pattern</code>.</li>
        <li>With Livewire, <code>wire:model</code> binds the hex string through Alpine's <code>x-modelable</code>.</li>
    </ul>
</div>

@include('avian-ui::docs.partials.props')

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Examples</h2>
    @foreach ($examples as $example)
        @include('avian-ui::docs.partials.example', ['example' => $example])
    @endforeach
</div>
