<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

it('renders tags with server-side chips and array inputs', function () {
    $html = Blade::render('<x-avian::tags name="keywords" label="Keywords" :value="[\'laravel\', \' php \', \'laravel\', \'\']" placeholder="Add a tag" />');

    expect($html)->toContain('x-data="auiTags({ max: null, unique: true })"')
        ->toContain('data-aui-value="[&quot;laravel&quot;,&quot;php&quot;]"')
        ->toContain('<input type="hidden" name="keywords[]" value="laravel">')
        ->toContain('<input type="hidden" name="keywords[]" value="php">')
        ->toContain('x-init="$el.remove()"')
        ->toContain('id="aui-keywords"')
        ->toContain('placeholder="Add a tag"')
        ->not->toMatch('/class="aui-tags-input"[^>]*name=/');
});

it('accepts a comma separated string, caps tags at max and offers suggestions', function () {
    $html = Blade::render('<x-avian::tags name="skills" value="a, b, c" :max="2" :suggestions="[\'Laravel\', \'Alpine\']" />');

    expect($html)->toContain('data-aui-value="[&quot;a&quot;,&quot;b&quot;]"')
        ->toContain('list="aui-skills-suggestions"')
        ->toContain('<datalist id="aui-skills-suggestions">')
        ->toContain('<option value="Laravel"></option>');
});

it('restores tags from old input and reads errors from each tag', function () {
    session()->flashInput(['keywords' => ['one', 'two']]);
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['keywords.*' => 'Each keyword must be short.'])));

    $html = Blade::render('<x-avian::tags name="keywords" :value="[\'zero\']" />');

    expect($html)->toContain('value="one"')
        ->toContain('value="two"')
        ->not->toContain('value="zero"')
        ->toContain('aui-tags-invalid')
        ->toContain('Each keyword must be short.');
});

it('binds wired tags on the wrapper without server-side chips', function () {
    $html = Blade::render('<x-avian::tags wire:model="keywords" :value="[\'a\']" />');

    expect($html)->toContain('x-modelable="tags"')
        ->toContain('wire:model="keywords"')
        ->not->toContain('x-init="$el.remove()"');
});

it('renders a one-time code field as boxes with one hidden value', function () {
    $html = Blade::render('<x-avian::otp name="code" label="Code" :length="4" value="12a3" required />');

    expect($html)->toContain('x-data="auiOtp({ length: 4, numeric: true })"')
        ->toContain('data-aui-value="123"')
        ->toMatch('/type="hidden"\s+name="code"\s+value="123"/')
        ->toContain('id="aui-code" autocomplete="one-time-code"')
        ->toContain('aria-label="Character 4 of 4"')
        ->toContain('inputmode="numeric"')
        ->toContain('class="aui-otp-validity"')
        ->and(substr_count($html, 'class="aui-otp-box"'))->toBe(4);
});

it('renders an alphanumeric, masked and grouped code field', function () {
    $html = Blade::render('<x-avian::otp name="voucher" :length="6" type="alphanumeric" :group="3" mask value="ab-c12" />');

    expect($html)->toContain('numeric: false')
        ->toContain('data-aui-value="ABC12"')
        ->toContain('type="password"')
        ->toContain('inputmode="text"')
        ->and(substr_count($html, 'aui-otp-separator'))->toBe(1);
});

it('binds a wired code field on its wrapper', function () {
    expect(Blade::render('<x-avian::otp wire:model="code" />'))
        ->toContain('x-modelable="value"')
        ->toContain('wire:model="code"')
        ->not->toContain('type="hidden"');
});

it('renders a colour field with a picker, a hex box and presets', function () {
    $html = Blade::render('<x-avian::color name="brand" label="Brand" value="#0A4" :swatches="[\'#ef4444\', \'nope\', \'3b82f6\']" />');

    expect($html)->toContain('x-data="auiColor(')
        ->not->toContain('type="color"')
        ->toContain('aria-haspopup="dialog"')
        ->toContain('aria-controls="aui-brand-picker"')
        ->toContain('id="aui-brand-picker"')
        ->toContain('class="aui-color-area"')
        ->toContain('role="slider"')
        ->toContain('class="aui-color-hue"')
        ->toContain('style="--aui-color-value: #00aa44"')
        ->toContain('value="#00aa44"')
        ->toContain('name="brand"')
        ->toContain('id="aui-brand"')
        ->toContain('style="--aui-color-value: #ef4444"')
        ->toContain('style="--aui-color-value: #3b82f6"')
        ->not->toContain('nope');
});

it('keeps an invalid colour in the text box for the browser to flag', function () {
    session()->flashInput(['brand' => 'red']);

    expect(Blade::render('<x-avian::color name="brand" />'))
        ->toContain('value="red"')
        ->toContain('--aui-color-value: #000000');
});

it('disables the colour picker trigger with the field', function () {
    expect(Blade::render('<x-avian::color name="brand" value="#008d4c" disabled />'))
        ->toMatch('/class="aui-color-swatch"[^>]*disabled/s')
        ->toContain('is-disabled');
});

it('renders a rating as radios with the current stars lit', function () {
    $html = Blade::render('<x-avian::rating name="score" label="Score" :value="3" />');

    expect($html)->toContain('x-data="auiRating({ clearable: false })"')
        ->toContain('role="radiogroup"')
        ->toContain('aria-label="Score"')
        ->toMatch('/value="3"\s+checked/')
        ->toContain('3 stars')
        ->toContain('1 star<')
        ->and(substr_count($html, 'type="radio"'))->toBe(5)
        ->and(substr_count($html, 'aui-rating-star is-on'))->toBe(3);
});

it('only lets an optional rating be cleared', function () {
    expect(Blade::render('<x-avian::rating name="score" clearable />'))->toContain('clearable: true')
        ->and(Blade::render('<x-avian::rating name="score" clearable required />'))->toContain('clearable: false');
});

it('draws a read-only rating with a partial star', function () {
    $html = Blade::render('<x-avian::rating :value="3.5" readonly show-value />');

    expect($html)->toContain('aui-rating-readonly')
        ->toContain('role="img"')
        ->toContain('aria-label="Rated 3.5 out of 5"')
        ->toContain('--aui-rating-fill: 100%')
        ->toContain('--aui-rating-fill: 50%')
        ->toContain('--aui-rating-fill: 0%')
        ->toContain('>3.5</span>')
        ->not->toContain('type="radio"');
});

it('registers the tags, code, colour and rating behaviours and ships their styles', function () {
    $js = file_get_contents(__DIR__.'/../../public/js/avian-ui.js');
    $css = file_get_contents(__DIR__.'/../../public/css/avian-ui.css');

    expect($js)->toContain('auiTags: function')
        ->toContain('auiOtp: function')
        ->toContain('auiColor: function')
        ->toContain('auiRating: function')
        ->and($css)->toContain('.aui-tags {')
        ->toContain('.aui-otp-box {')
        ->toContain('.aui-color-swatch {')
        ->toContain('.aui-color-panel {')
        ->toContain('.aui-rating-star {');
});
