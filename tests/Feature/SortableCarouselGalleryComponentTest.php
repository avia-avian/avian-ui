<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

it('renders a sortable list whose items submit their values in order', function () {
    $html = Blade::render(<<<'BLADE'
        <x-avian::sortable name="order" empty="Nothing here">
            <x-avian::sortable.item value="3">Pack</x-avian::sortable.item>
            <x-avian::sortable.item value="1" label="Ship">Ship</x-avian::sortable.item>
        </x-avian::sortable>
        BLADE);

    expect($html)->toContain('x-data="auiSortable(')
        ->toContain('x-modelable="value"')
        ->toContain('data-aui-sort-name="order"')
        ->toContain('role="list"')
        ->toContain('data-aui-sort-value="3"')
        ->toContain('tabindex="0"')
        ->toContain('aria-roledescription="sortable item"')
        ->toContain('aria-label="Ship"')
        ->toContain('<input type="hidden" name="order[]" value="3" data-aui-sort-input>')
        ->toContain('<div class="aui-sortable-empty" aria-hidden="true">Nothing here</div>')
        ->toContain('aria-live="assertive"')
        ->and(strpos($html, 'value="3"'))->toBeLessThan(strpos($html, 'value="1"'));
});

it('renders drag handles and a group for a kanban column', function () {
    $html = Blade::render(<<<'BLADE'
        <x-avian::sortable group="tasks" handle wire:model="todo" class="aui-kanban-column">
            <x-avian::sortable.item value="7" label="Call supplier">Call supplier</x-avian::sortable.item>
        </x-avian::sortable>
        BLADE);

    expect($html)->toContain('data-aui-sort-group="tasks"')
        ->toContain('wire:model="todo"')
        ->toContain('aui-sortable aui-sortable-handles aui-kanban-column')
        ->toContain('class="aui-sortable-handle"')
        ->toContain('aria-label="Move Call supplier"')
        ->not->toContain('name="todo[]"')
        ->not->toMatch('/class="aui-sortable-item"[^>]*tabindex/');
});

it('renders a carousel with slides, arrows, dots and autoplay controls', function () {
    $html = Blade::render(<<<'BLADE'
        <x-avian::carousel label="Promotions" autoplay="5000" loop :per-view="2" :gap="12">
            <x-avian::carousel.slide>One</x-avian::carousel.slide>
            <x-avian::carousel.slide>Two</x-avian::carousel.slide>
        </x-avian::carousel>
        BLADE);

    expect($html)->toContain("x-data=\"auiCarousel({ autoplay: 5000, loop: true, slideLabel: ':number of :total' })\"")
        ->toContain('aria-roledescription="carousel"')
        ->toContain('aria-label="Promotions"')
        ->toContain('aui-carousel aui-carousel-multi')
        ->toContain('--aui-carousel-per-view: 2; --aui-carousel-gap: 12px')
        ->toContain('aria-label="Previous"')
        ->toContain('aria-label="Next"')
        ->toContain('class="aui-carousel-play"')
        ->toContain('class="aui-carousel-dot"')
        ->toContain('aria-roledescription="slide"')
        ->and(substr_count($html, 'class="aui-carousel-slide"'))->toBe(2);
});

it('leaves autoplay off below a second and can drop the arrows and dots', function () {
    $html = Blade::render('<x-avian::carousel autoplay="200" :arrows="false" :dots="false"><x-avian::carousel.slide>One</x-avian::carousel.slide></x-avian::carousel>');

    expect($html)->toContain('autoplay: null')
        ->not->toContain('aui-carousel-arrow')
        ->not->toContain('aui-carousel-controls');
});

it('renders a gallery of thumbnails with a teleported lightbox', function () {
    $html = Blade::render('<x-avian::gallery :images="$images" :columns="3" label="Site photos" />', ['images' => [
        ['src' => '/img/1.jpg', 'thumb' => '/img/1-thumb.jpg', 'alt' => 'Front', 'caption' => 'Jakarta'],
        (object) ['src' => '/img/2.jpg'],
        '/img/3.jpg',
        ['alt' => 'missing src'],
    ]]);

    expect($html)->toContain('x-data="auiGallery()"')
        ->toContain('--aui-gallery-columns: 3')
        ->toContain('<img src="/img/1-thumb.jpg" alt="Front" loading="lazy">')
        ->toContain('<img src="/img/2.jpg" alt="" loading="lazy">')
        ->toContain('aria-label="Open image Front"')
        ->toContain('aria-label="Open image 2"')
        ->toContain('<span class="aui-gallery-caption">Jakarta</span>')
        ->toContain('x-teleport="body"')
        ->toContain('role="dialog"')
        ->toContain('aria-modal="true"')
        ->toContain('aria-label="Site photos"')
        ->not->toContain('missing src')
        ->not->toContain('1-thumb.jpg&quot;')
        ->and(substr_count($html, 'class="aui-gallery-thumb"'))->toBe(3);
});

it('registers the sortable, carousel and gallery behaviours and ships their styles', function () {
    $js = file_get_contents(__DIR__.'/../../public/js/avian-ui.js');
    $css = file_get_contents(__DIR__.'/../../public/css/avian-ui.css');

    expect($js)->toContain('auiSortable: function')
        ->toContain('auiCarousel: function')
        ->toContain('auiGallery: function')
        ->and($css)->toContain('.aui-sortable-item {')
        ->toContain('.aui-kanban {')
        ->toContain('.aui-carousel-track {')
        ->toContain('.aui-lightbox {');
});
