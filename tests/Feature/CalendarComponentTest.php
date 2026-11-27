<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Carbon::setTestNow('2026-11-18 10:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

it('renders the current month as a monday-first grid of whole weeks', function () {
    $html = Blade::render('<x-avian::calendar />');

    expect($html)->toContain('<h2 class="aui-calendar-title">November 2026</h2>')
        ->toContain('aria-label="Monday, 26 October 2026"')
        ->toContain('aria-label="Sunday, 6 December 2026"')
        ->toContain('aria-current="date"')
        ->and(substr_count($html, 'class="aui-calendar-day'))->toBe(42)
        ->and(strpos($html, '>Mon<'))->toBeLessThan(strpos($html, '>Sun<'));
});

it('starts the week on sunday', function () {
    $html = Blade::render('<x-avian::calendar month="2026-11" :week-start="0" />');

    expect($html)->toContain('aria-label="Sunday, 1 November 2026"')
        ->and(strpos($html, '>Sun<'))->toBeLessThan(strpos($html, '>Mon<'))
        ->and(substr_count($html, 'class="aui-calendar-day'))->toBe(35);
});

it('places events on their days, with times and colours, and spreads multi-day ones', function () {
    $html = Blade::render('<x-avian::calendar month="2026-11" :events="$events" />', ['events' => [
        ['title' => 'Stock take', 'start' => '2026-11-03'],
        ['title' => 'Sales visit', 'start' => '2026-11-10 09:30', 'color' => 'info', 'url' => '/visits/4'],
        (object) ['id' => 9, 'title' => 'Annual leave', 'start' => Carbon::parse('2026-11-16'), 'end' => '2026-11-18', 'color' => 'warning'],
        ['title' => 'Broken', 'start' => 'not a date'],
    ]]);

    expect($html)->toMatch('/aui-tone-primary"\s+title="Stock take"/')
        ->toContain('<a href="/visits/4" class="aui-calendar-event aui-tone-info" title="Sales visit">')
        ->toContain('<span class="aui-calendar-event-time">09:30</span>')
        ->toContain('x-on:click="$dispatch(\'aui-calendar-event\', { id: 9, title: \'Annual leave\', date: \'2026-11-16\' })"')
        ->toContain("date: '2026-11-18'")
        ->not->toContain("date: '2026-11-19'")
        ->toContain('is-continued')
        ->toContain('1 event')
        ->not->toContain('Broken')
        ->and(substr_count($html, 'title="Annual leave"'))->toBe(3);
});

it('collapses a busy day behind a more button', function () {
    $events = collect(range(1, 5))->map(fn ($i) => ['title' => "Task $i", 'start' => '2026-11-05'])->all();

    $html = Blade::render('<x-avian::calendar month="2026-11" :events="$events" :max-events="2" />', ['events' => $events]);

    expect($html)->toContain('+3 more')
        ->toContain('x-show="expanded === \'2026-11-05\'"')
        ->toContain('5 events');
});

it('links to the previous and next month, keeping the query', function () {
    Route::get('/schedule', fn () => Blade::render('<x-avian::calendar />'))->middleware('web');

    $html = $this->get('/schedule?month=2026-01&team=3')->getContent();

    expect($html)->toContain('January 2026')
        ->toContain('href="http://localhost/schedule?month=2025-12&amp;team=3"')
        ->toContain('href="http://localhost/schedule?month=2026-02&amp;team=3"')
        ->toContain('href="http://localhost/schedule?month=2026-11&amp;team=3"');
});

it('sets a livewire property to change month and dispatches day clicks when selectable', function () {
    $html = Blade::render('<x-avian::calendar month="2026-11" month-model="month" selectable />');

    expect($html)->toContain("wire:click=\"\$set('month', '2026-10')\"")
        ->toContain("wire:click=\"\$set('month', '2026-12')\"")
        ->toContain("x-on:click=\"\$dispatch('aui-calendar-day', { date: '2026-11-01' })\"")
        ->not->toContain('<a href=');
});

it('ships the calendar styles', function () {
    expect(file_get_contents(__DIR__.'/../../public/css/avian-ui.css'))->toContain('.aui-calendar-grid {');
});
