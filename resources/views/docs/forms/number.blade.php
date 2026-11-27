@php
    $props = [
        ['name', 'string|null', 'null', 'Input name. The field posts a plain number.'],
        ['id', 'string|null', 'null', 'Input id. Defaults to one derived from the name.'],
        ['value', 'int|float|null', 'null', 'Starting value. Old input wins over it.'],
        ['min', 'int|float|null', 'null', 'Lowest allowed value. The − button stops here.'],
        ['max', 'int|float|null', 'null', 'Highest allowed value. The + button stops here.'],
        ['step', 'int|float', '1', 'Amount each button press (or arrow key) adds or removes. Decimal steps such as 0.5 work.'],
        ['label', 'string|null', 'null', 'Field label.'],
        ['hint', 'string|null', 'null', 'Helper text under the field.'],
        ['prefix', 'string|null', 'null', 'Text inside the field before the number, such as Rp.'],
        ['suffix', 'string|null', 'null', 'Text inside the field after the number, such as kg or pcs.'],
        ['placeholder', 'string|null', 'null', 'Placeholder shown while empty.'],
        ['size', 'string|null', 'null', 'sm or lg.'],
        ['error', 'string|null', 'null', 'Force an error message; otherwise read from $errors.'],
        ['error-bag', 'string|null', 'null', 'Named error bag to read from.'],
        ['required', 'bool', 'false', 'Asterisk on the label + native required attribute.'],
        ['disabled', 'bool', 'false', 'Disables the input and both buttons.'],
        ['readonly', 'bool', 'false', 'Shows the value (and submits it) but locks the input and buttons.'],
        ['field', 'bool', 'true', 'Set :field="false" to render just the control, without label, hint or error.'],
    ];

    $examples = [
        [
            'title' => 'Basic',
            'code' => <<<'BLADE'
                <x-avian::number name="quantity" label="Quantity" :min="1" :max="99" :value="old('quantity', 1)" />

                $request->validate(['quantity' => ['required', 'integer', 'between:1,99']]);
                BLADE,
        ],
        [
            'title' => 'Decimal steps with a suffix',
            'code' => <<<'BLADE'
                <x-avian::number name="weight" label="Weight" :min="0" :step="0.5" suffix="kg" />

                $request->validate(['weight' => ['required', 'numeric', 'min:0']]);
                BLADE,
        ],
        [
            'title' => 'Compact, inside a table row',
            'text' => 'Drop the label and wrapper with :field="false" and use the small size for order lines.',
            'code' => <<<'BLADE'
                <x-avian::number name="items[{{ $item->id }}][qty]" :value="$item->qty" :min="1" size="sm" :field="false" />
                BLADE,
        ],
        [
            'title' => 'Livewire',
            'text' => 'Use .live.debounce rather than .live, so holding a button down sends one request instead of one per step.',
            'code' => <<<'BLADE'
                public int $quantity = 1;

                <x-avian::number wire:model.live.debounce.300ms="quantity" label="Quantity" :min="1" :max="99" />
                BLADE,
        ],
    ];
@endphp

@include('avian-ui::docs.partials.header', ['title' => 'Number', 'subtitle' => 'Number input with − / + buttons'])
<p class="aui-showcase-lead">
    A number field with step buttons on either side, for quantities, weights and other small numbers people
    nudge up or down. It is still a native <code>&lt;input type="number"&gt;</code>, so typing, the arrow keys
    and the browser's own <code>min</code>/<code>max</code>/<code>step</code> checks all keep working.
</p>

<div class="aui-showcase-demo">
    <div class="aui-form-grid">
        <div class="aui-stack">
            <x-avian::number name="number_quantity" label="Order quantity" :min="1" :max="99" :value="12" suffix="pcs" />
            <x-avian::number name="number_weight" label="Weight" :min="0" :step="0.5" :value="2.5" suffix="kg" hint="Steps of 0.5 kg." />
            <x-avian::number name="number_small" label="Small" size="sm" :min="0" :value="3" />
            <x-avian::number name="number_large" label="Large" size="lg" :min="0" :value="3" />
        </div>

        <div class="aui-stack">
            <x-avian::number name="number_cartons" label="Cartons" :min="1" :max="10" :value="10" hint="Max 10 cartons per shipment." required />
            <x-avian::number name="number_readonly" label="Stock on hand (read-only)" :value="240" suffix="pcs" readonly />
            <x-avian::number name="number_disabled" label="Disabled" :value="5" disabled />
            <x-avian::number name="number_error" label="Pallets" :min="1" :value="0" error="At least one pallet is required." />
        </div>
    </div>
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">How it works</h2>
    <ul class="aui-showcase-list">
        <li>The buttons step by <code>step</code> counting from <code>min</code> (or 0), stop at the bounds, and repeat while held down.</li>
        <li>A typed value is pulled back into range when the field loses focus.</li>
        <li>The buttons are skipped by Tab; the arrow keys on the input do the same job from the keyboard.</li>
        <li>It posts a plain number, and old input is restored after a failed validation.</li>
        <li>With Livewire, <code>wire:model</code> binds through Alpine's <code>x-modelable</code>.</li>
    </ul>
</div>

@include('avian-ui::docs.partials.props')

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Examples</h2>
    @foreach ($examples as $example)
        @include('avian-ui::docs.partials.example', ['example' => $example])
    @endforeach
</div>
