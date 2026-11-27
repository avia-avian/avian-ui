@php
    $props = [
        ['name', 'string|null', 'null', 'Name of the hidden input that submits the plain number.'],
        ['id', 'string|null', 'null', 'Id of the visible text input. Defaults to one derived from the name.'],
        ['value', 'int|float|string|null', 'null', 'Starting amount as a number. Old input wins over it.'],
        ['symbol', 'string|null', "config: 'Rp'", 'Currency symbol shown inside the field. Pass an empty string to hide it.'],
        ['symbol-position', 'string', "'start'", 'start or end — which side of the amount the symbol sits on.'],
        ['thousands', 'string', "config: '.'", 'Thousands separator shown while typing.'],
        ['decimal', 'string', "config: ','", 'Decimal separator shown while typing.'],
        ['precision', 'int', 'config: 0', 'Number of decimal places. 0 means whole amounts only.'],
        ['negative', 'bool', 'false', 'Allows amounts below zero.'],
        ['label', 'string|null', 'null', 'Field label.'],
        ['hint', 'string|null', 'null', 'Helper text under the field.'],
        ['placeholder', 'string|null', 'null', 'Placeholder shown while empty.'],
        ['size', 'string|null', 'null', 'sm or lg.'],
        ['error', 'string|null', 'null', 'Force an error message; otherwise read from $errors.'],
        ['error-bag', 'string|null', 'null', 'Named error bag to read from.'],
        ['required', 'bool', 'false', 'Asterisk on the label + native required attribute.'],
        ['disabled', 'bool', 'false', 'Disables the field; nothing is submitted.'],
        ['readonly', 'bool', 'false', 'Shows and submits the amount but blocks typing.'],
        ['field', 'bool', 'true', 'Set :field="false" to render just the control, without label, hint or error.'],
    ];

    $examples = [
        [
            'title' => 'Basic',
            'text' => 'The person sees "1.250.000"; the form posts price=1250000, so validate it as a plain number.',
            'code' => <<<'BLADE'
                <x-avian::currency name="price" label="Price" :value="old('price', $product->price)" />

                $request->validate(['price' => ['required', 'numeric', 'min:0']]);
                BLADE,
        ],
        [
            'title' => 'Another currency',
            'text' => 'Override the separators and precision per field.',
            'code' => <<<'BLADE'
                <x-avian::currency name="total_usd" label="Total" symbol="$" thousands="," decimal="." :precision="2" />
                BLADE,
        ],
        [
            'title' => 'Changing the defaults',
            'text' => 'The defaults come from the currency section of config/avian-ui.php.',
            'code' => <<<'BLADE'
                // config/avian-ui.php
                'currency' => [
                    'symbol' => 'Rp',
                    'thousands' => '.',
                    'decimal' => ',',
                    'precision' => 0,
                ],
                BLADE,
        ],
        [
            'title' => 'Livewire',
            'text' => 'wire:model binds the plain number, or null when the field is empty.',
            'code' => <<<'BLADE'
                public ?int $price = null;

                <x-avian::currency wire:model.blur="price" label="Price" />
                BLADE,
        ],
    ];
@endphp

@include('avian-ui::docs.partials.header', ['title' => 'Currency', 'subtitle' => 'Money input with thousand separators'])
<p class="aui-showcase-lead">
    A money field that groups thousands as it is typed, so "1250000" reads as <code>1.250.000</code>, but submits
    a plain number. The symbol and separators default to Rupiah from the <code>avian-ui.currency</code> config,
    and can be changed per field.
</p>

<div class="aui-showcase-demo">
    <div class="aui-form-grid">
        <div class="aui-stack">
            <x-avian::currency name="currency_price" label="Unit price" :value="1250000" />
            <x-avian::currency name="currency_budget" label="Monthly budget" placeholder="0" hint="Submitted as a plain number, e.g. 15000000." required />
            <x-avian::currency name="currency_small" label="Small" size="sm" :value="75000" />
            <x-avian::currency name="currency_large" label="Large" size="lg" :value="75000" />
        </div>

        <div class="aui-stack">
            <x-avian::currency name="currency_usd" label="Total (USD)" symbol="$" thousands="," decimal="." :precision="2" :value="1499.5" />
            <x-avian::currency name="currency_adjustment" label="Adjustment (negative allowed)" :value="-50000" negative />
            <x-avian::currency name="currency_idr_suffix" label="Symbol at the end" symbol="IDR" symbol-position="end" :value="350000" />
            <x-avian::currency name="currency_disabled" label="Disabled" :value="500000" disabled />
            <x-avian::currency name="currency_error" label="Down payment" :value="0" error="The down payment must be at least Rp 1.000.000." />
        </div>
    </div>
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">How it works</h2>
    <ul class="aui-showcase-list">
        <li>The visible input only formats; a hidden input named <code>name</code> carries the number (a dot for decimals, no grouping), so the controller validates it with <code>numeric</code> and never strips separators.</li>
        <li>Separators are re-applied as the person types, and the amount is tidied to <code>precision</code> when the field loses focus.</li>
        <li>Without <code>negative</code>, a minus sign is ignored and a negative starting value is shown as positive.</li>
        <li>Old input is restored from the hidden value after a failed validation.</li>
        <li>With Livewire, <code>wire:model</code> binds the plain number (or <code>null</code>) through Alpine's <code>x-modelable</code>.</li>
    </ul>
</div>

@include('avian-ui::docs.partials.props')

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Examples</h2>
    @foreach ($examples as $example)
        @include('avian-ui::docs.partials.example', ['example' => $example])
    @endforeach
</div>
