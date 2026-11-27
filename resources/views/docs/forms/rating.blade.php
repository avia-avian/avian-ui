@php
    $props = [
        ['name', 'string|null', 'null', 'Input name. Submits the chosen star as a number.'],
        ['id', 'string|null', 'null', 'Id of the first star\'s radio input.'],
        ['value', 'int|float|null', 'null', 'Starting rating. Inputs round to whole stars; readonly keeps fractions. Old input wins over it.'],
        ['max', 'int', '5', 'Number of stars, from 1 to 20.'],
        ['icon', 'string', "'fas fa-star'", 'Icon class for each star, e.g. fas fa-heart.'],
        ['color', 'string', "'warning'", 'Tone of the filled stars: primary, success, info, warning, danger…'],
        ['readonly', 'bool', 'false', 'Draws a score without inputs, with fractions shown as part of a star.'],
        ['clearable', 'bool', 'false', 'A click on the chosen star takes the rating back off. Ignored when required.'],
        ['show-value', 'bool', 'false', 'Shows the number next to the stars ("4 / 5", or "4.5" when read-only).'],
        ['label', 'string|null', 'null', 'Field label.'],
        ['hint', 'string|null', 'null', 'Helper text under the stars.'],
        ['size', 'string|null', 'null', 'sm or lg.'],
        ['error', 'string|null', 'null', 'Force an error message; otherwise read from $errors.'],
        ['error-bag', 'string|null', 'null', 'Named error bag to read from.'],
        ['required', 'bool', 'false', 'Asterisk on the label; the browser blocks an empty rating.'],
        ['disabled', 'bool', 'false', 'Disables the stars; nothing is submitted.'],
        ['field', 'bool', 'true', 'Set :field="false" to render just the stars, without label, hint or error.'],
    ];

    $examples = [
        [
            'title' => 'Basic',
            'code' => <<<'BLADE'
                <x-avian::rating name="score" label="How was your delivery?" required />

                $request->validate(['score' => ['required', 'integer', 'between:1,5']]);
                BLADE,
        ],
        [
            'title' => 'Read-only score',
            'text' => 'Show an average without inputs; 4.5 fills four and a half stars.',
            'code' => <<<'BLADE'
                <x-avian::rating :value="$product->reviews_avg_score" readonly show-value />
                BLADE,
        ],
        [
            'title' => 'Ten hearts, clearable',
            'code' => <<<'BLADE'
                <x-avian::rating name="score" label="Score" :max="10" icon="fas fa-heart" color="danger" clearable />

                $request->validate(['score' => ['nullable', 'integer', 'between:1,10']]);
                BLADE,
        ],
        [
            'title' => 'Livewire',
            'text' => 'wire:model binds the number, or null when cleared.',
            'code' => <<<'BLADE'
                public ?int $score = null;

                <x-avian::rating wire:model.live="score" label="Rate this order" clearable show-value />
                BLADE,
        ],
    ];
@endphp

@include('avian-ui::docs.partials.header', ['title' => 'Rating', 'subtitle' => 'Star rating input and display'])
<p class="aui-showcase-lead">
    Pick a score from 1 to <code>max</code> by clicking a star, or show an existing score read-only with
    fractional stars. Use it for delivery feedback, product reviews or supplier scores.
</p>

<div class="aui-showcase-demo">
    <div class="aui-form-grid">
        <div class="aui-stack">
            <x-avian::rating name="rating_delivery" label="How was your delivery?" :value="4" show-value />
            <x-avian::rating name="rating_clearable" label="Clearable" :value="3" clearable hint="Click the chosen star again to clear it." />
            <x-avian::rating name="rating_hearts" label="Ten hearts" :max="10" icon="fas fa-heart" color="danger" :value="7" />
            <x-avian::rating name="rating_required" label="Supplier score" required error="Please rate the supplier." />
        </div>

        <div class="aui-stack">
            <x-avian::rating label="Average review (read-only)" :value="4.5" readonly show-value />
            <x-avian::rating label="Read-only, 3.2" :value="3.2" readonly show-value hint="Based on 128 reviews." />
            <x-avian::rating name="rating_small" label="Small" size="sm" :value="4" />
            <x-avian::rating name="rating_large" label="Large" size="lg" :value="4" />
            <x-avian::rating name="rating_disabled" label="Disabled" :value="2" disabled />
        </div>
    </div>
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">How it works</h2>
    <ul class="aui-showcase-list">
        <li>The stars are radio buttons, so the arrow keys move along them, the form submits <code>name</code> as a number, and <code>required</code> blocks an empty rating.</li>
        <li>Hovering previews the score; <code>clearable</code> lets a click on the chosen star take the rating back off.</li>
        <li><code>readonly</code> renders no inputs: fractions are drawn as part of a star and the score is announced to screen readers.</li>
        <li>With Livewire, <code>wire:model</code> binds the number (or <code>null</code>) through Alpine's <code>x-modelable</code>.</li>
    </ul>
</div>

@include('avian-ui::docs.partials.props')

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Examples</h2>
    @foreach ($examples as $example)
        @include('avian-ui::docs.partials.example', ['example' => $example])
    @endforeach
</div>
