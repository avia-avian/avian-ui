<?php

declare(strict_types=1);

use AvianUi\AvianUi\AvianUi as AvianUiManager;
use AvianUi\AvianUi\Facades\AvianUi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

it('flashes a toast for the next request through the facade', function () {
    AvianUi::toast('Order saved.');

    expect(session('toast'))->toBe([['message' => 'Order saved.', 'variant' => 'success']])
        ->and(session('_flash.new'))->toContain('toast')
        ->and(app(AvianUiManager::class)->flashedToasts())
        ->toBe([['variant' => 'success', 'message' => 'Order saved.', 'title' => null]]);
});

it('adds to the toasts already flashed in the same request', function () {
    AvianUi::toast('Saved.')->toast('Stock is low.', 'warning', title: 'Heads up', duration: 0);

    expect(app(AvianUiManager::class)->flashedToasts())->toBe([
        ['variant' => 'success', 'message' => 'Saved.', 'title' => null],
        ['variant' => 'warning', 'message' => 'Stock is low.', 'title' => 'Heads up', 'duration' => 0],
    ]);
});

it('keeps a toast added with with() and adds to it', function () {
    session()->flash('toast', ['message' => 'First', 'variant' => 'info']);

    AvianUi::toast('Second');

    expect(collect(app(AvianUiManager::class)->flashedToasts())->pluck('message')->all())->toBe(['First', 'Second']);
});

it('does not carry the previous request toasts into the next one', function () {
    session()->flash('toast', ['First']);
    session()->ageFlashData();

    AvianUi::toast('Second');

    expect(session('toast'))->toBe([['message' => 'Second', 'variant' => 'success']]);
});

it('shows a toast on the current request with now', function () {
    AvianUi::toast('Shown now.', 'info', now: true);

    expect(session('_flash.old'))->toContain('toast')
        ->and(session('_flash.new', []))->not->toContain('toast')
        ->and(Blade::render('<x-avian::toasts />'))->toContain('Shown now.');
});

it('registers a toast macro on redirects', function () {
    Route::get('/save', fn (): RedirectResponse => redirect('/done')->toast('Order saved.', 'success', 'Done'))
        ->middleware('web');

    $this->get('/save')
        ->assertRedirect('/done')
        ->assertSessionHas('toast', [['message' => 'Order saved.', 'variant' => 'success', 'title' => 'Done']]);
});

it('ignores an empty toast message', function () {
    AvianUi::toast('');

    expect(session()->has('toast'))->toBeFalse();
});
