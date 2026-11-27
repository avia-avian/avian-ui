<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

it('renders a number field with stepper buttons around a native number input', function () {
    $html = Blade::render('<x-avian::number name="quantity" label="Quantity" :min="1" :max="99" :value="5" suffix="pcs" />');

    expect($html)->toContain('x-data="auiNumber({ min: 1, max: 99, step: 1, locked: false })"')
        ->toContain('type="number"')
        ->toContain('name="quantity"')
        ->toContain('id="aui-quantity"')
        ->toContain('min="1"')
        ->toContain('max="99"')
        ->toContain('value="5"')
        ->toContain('inputmode="numeric"')
        ->toContain('aria-label="Decrease"')
        ->toContain('aria-label="Increase"')
        ->toContain('aui-number-suffix">pcs</span>')
        ->toContain('<label class="aui-label" for="aui-quantity">Quantity</label>');
});

it('disables the stepper button at a bound', function () {
    $html = Blade::render('<x-avian::number name="quantity" :min="1" :value="1" />');

    expect($html)->toMatch('/aui-number-decrement"[^>]*\sdisabled[\s>]/')
        ->not->toMatch('/aui-number-increment"[^>]*\sdisabled[\s>]/');
});

it('uses a decimal keyboard for a decimal step and restores old input', function () {
    session()->flashInput(['weight' => '2.5']);

    expect(Blade::render('<x-avian::number name="weight" :step="0.5" :value="1" />'))
        ->toContain('inputmode="decimal"')
        ->toContain('step="0.5"')
        ->toContain('value="2.5"');
});

it('binds a wired number field on its wrapper', function () {
    $html = Blade::render('<x-avian::number wire:model.live.debounce.300ms="quantity" class="w-40" />');

    expect($html)->toContain('x-modelable="value"')
        ->toContain('class="aui-number w-40"')
        ->not->toMatch('/<input[^>]*wire:model/');
});

it('marks an invalid number field', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['quantity' => 'Too many.'])));

    expect(Blade::render('<x-avian::number name="quantity" />'))
        ->toContain('aui-number-invalid')
        ->toContain('aria-invalid="true"')
        ->toContain('aria-describedby="aui-quantity-error"');
});

it('formats a currency field with the configured rupiah defaults and submits a plain number', function () {
    $html = Blade::render('<x-avian::currency name="price" label="Price" :value="1250000" />');

    expect($html)->toContain("auiCurrency({ thousands: '.', decimal: ',', precision: 0, negative: false })")
        ->toContain('<span class="aui-input-affix aui-input-affix-prefix">Rp</span>')
        ->toContain('value="1.250.000"')
        ->toContain('inputmode="numeric"')
        ->toContain('<input type="hidden" name="price" value="1250000"')
        ->toMatch('/<input[^>]*id="aui-price"/')
        ->not->toMatch('/<input[^>]*name="price"[^>]*id="aui-price"/');
});

it('formats a currency field with custom separators and decimals', function () {
    $html = Blade::render('<x-avian::currency name="total" symbol="$" thousands="," decimal="." :precision="2" :value="1234.5" symbol-position="end" />');

    expect($html)->toContain('value="1,234.50"')
        ->toContain('<input type="hidden" name="total" value="1234.5"')
        ->toContain('inputmode="decimal"')
        ->toContain('aui-input-affix-suffix">$</span>');
});

it('reads the currency defaults from config and old input from the plain value', function () {
    config(['avian-ui.currency' => ['symbol' => 'USD', 'thousands' => ' ', 'decimal' => '.', 'precision' => 0]]);
    session()->flashInput(['price' => '99000']);

    expect(Blade::render('<x-avian::currency name="price" :value="1" />'))
        ->toContain('>USD</span>')
        ->toContain('value="99 000"')
        ->toContain('value="99000"');
});

it('drops the sign of a currency amount unless negative is allowed', function () {
    expect(Blade::render('<x-avian::currency name="a" :value="-500" />'))->toContain('value="500"')
        ->and(Blade::render('<x-avian::currency name="a" :value="-500" negative />'))->toContain('value="-500"');
});

it('binds a wired currency field on its wrapper', function () {
    $html = Blade::render('<x-avian::currency wire:model.blur="price" />');

    expect($html)->toContain('x-modelable="value"')
        ->toContain('wire:model.blur="price"')
        ->not->toContain('type="hidden"');
});

it('registers the number and currency behaviours and ships their styles', function () {
    expect(file_get_contents(__DIR__.'/../../public/js/avian-ui.js'))
        ->toContain('auiNumber: function')
        ->toContain('auiCurrency: function')
        ->and(file_get_contents(__DIR__.'/../../public/css/avian-ui.css'))->toContain('.aui-number-button {');
});
