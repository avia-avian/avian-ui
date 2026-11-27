<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

it('keeps the classic file input when dropzone is off', function () {
    $html = Blade::render('<x-avian::file name="logo" />');

    expect($html)->toContain('class="aui-file"')
        ->toContain('auiFile({ placeholder: ')
        ->not->toContain('aui-dropzone');
});

it('renders a dropzone with its limits described and passed to alpine', function () {
    $html = Blade::render('<x-avian::file name="photos[]" label="Photos" dropzone multiple accept="image/*,.pdf" :max-size="2048" />');

    expect($html)->toContain('class="aui-dropzone"')
        ->toContain('x-on:drop.prevent="drop($event)"')
        ->toContain('type="file"')
        ->toContain('name="photos[]"')
        ->toContain('multiple')
        ->toContain('Drop files here or click to browse')
        ->toContain('image/*, .pdf · Up to 2 MB each')
        ->toContain('x-on:livewire-upload-progress=')
        ->toMatch('/append.{1,6}:true/')
        ->toMatch('/maxSize.{1,6}:2048/')
        ->toContain('is larger than 2 MB.');
});

it('replaces the files of a wired multiple dropzone instead of adding to them', function () {
    $html = Blade::render('<x-avian::file wire:model="photos" dropzone multiple />');

    expect($html)->toContain('wire:model="photos"')
        ->toMatch('/append.{1,6}:false/')
        ->toContain('Drop files here');
});

it('uses a single file title and reads errors from each file', function () {
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['photos.1' => 'x', 'photos.*' => 'A photo is too big.'])));

    $html = Blade::render('<x-avian::file name="photos[]" dropzone title="Upload your photos" />');

    expect($html)->toContain('Upload your photos')
        ->toContain('aui-dropzone-invalid')
        ->toContain('A photo is too big.');
});

it('ships the dropzone styles', function () {
    expect(file_get_contents(__DIR__.'/../../public/css/avian-ui.css'))->toContain('.aui-dropzone-area {')
        ->and(file_get_contents(__DIR__.'/../../public/js/avian-ui.js'))->toContain('new DataTransfer()');
});
