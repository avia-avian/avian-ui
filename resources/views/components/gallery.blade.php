{{--
    A grid of thumbnails that open in a full-screen lightbox.

        <x-avian::gallery :images="[
            ['src' => '/storage/site/1.jpg', 'thumb' => '/storage/site/1-thumb.jpg', 'alt' => 'Warehouse front', 'caption' => 'Jakarta warehouse'],
            ['src' => '/storage/site/2.jpg', 'alt' => 'Loading bay'],
        ]" :columns="4" />

    Each image is an array (or an object) with a `src`, and optionally a
    smaller `thumb` for the grid, `alt` text and a `caption`. In the
    lightbox the arrow keys, the on-screen arrows and a swipe move between
    images, Escape closes it, and focus returns to the thumbnail it came
    from.
--}}
@props([
    'images' => [],
    'columns' => 4,
    'label' => null,
])

@php
    $items = [];

    foreach ($images instanceof \Illuminate\Support\Enumerable ? $images->all() : (array) $images as $image) {
        $image = is_string($image) ? ['src' => $image] : $image;
        $src = data_get($image, 'src');

        if (! is_string($src) || $src === '') {
            continue;
        }

        $items[] = [
            'src' => $src,
            'thumb' => (string) (data_get($image, 'thumb') ?: $src),
            'alt' => (string) data_get($image, 'alt', ''),
            'caption' => (string) data_get($image, 'caption', ''),
        ];
    }

    $lightboxLabel = $label ?? __('avian-ui::messages.gallery');
@endphp

<div
    {{ $attributes->class(['aui-gallery']) }}
    x-data="auiGallery()"
    data-aui-images="{{ json_encode(array_map(fn ($item) => \Illuminate\Support\Arr::except($item, 'thumb'), $items)) }}"
    style="--aui-gallery-columns: {{ max(1, (int) $columns) }}"
>
    <ul class="aui-gallery-grid" @if (filled($label)) aria-label="{{ $label }}" @endif>
        @foreach ($items as $index => $item)
            <li class="aui-gallery-item">
                <button
                    type="button"
                    class="aui-gallery-thumb"
                    x-on:click="open({{ $index }}, $el)"
                    aria-label="{{ __('avian-ui::messages.gallery_open', ['name' => $item['alt'] ?: $index + 1]) }}"
                >
                    <img src="{{ $item['thumb'] }}" alt="{{ $item['alt'] }}" loading="lazy">
                </button>

                @if ($item['caption'] !== '')
                    <span class="aui-gallery-caption">{{ $item['caption'] }}</span>
                @endif
            </li>
        @endforeach
    </ul>

    <template x-teleport="body">
        <div
            class="aui-lightbox"
            x-show="isOpen"
            x-cloak
            x-transition.opacity
            role="dialog"
            aria-modal="true"
            aria-label="{{ $lightboxLabel }}"
            tabindex="-1"
            x-ref="dialog"
            x-on:keydown="keydown($event)"
            x-on:pointerdown="swipeStart($event)"
            x-on:pointerup="swipeEnd($event)"
            x-on:click.self="close()"
        >
            <div class="aui-lightbox-bar">
                <span class="aui-lightbox-counter" x-text="(index + 1) + ' / ' + images.length"></span>

                <button type="button" class="aui-lightbox-button" x-on:click="close()" aria-label="{{ __('avian-ui::messages.close') }}" x-ref="close">
                    <i class="fas fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <figure class="aui-lightbox-figure" x-on:click.self="close()">
                <img class="aui-lightbox-image" x-bind:src="image.src" x-bind:alt="image.alt" draggable="false">
                <figcaption class="aui-lightbox-caption" x-show="image.caption" x-text="image.caption"></figcaption>
            </figure>

            <button
                type="button"
                class="aui-lightbox-button aui-lightbox-previous"
                x-show="images.length > 1"
                x-on:click="previous()"
                aria-label="{{ __('avian-ui::messages.carousel_previous') }}"
            >
                <i class="fas fa-chevron-left" aria-hidden="true"></i>
            </button>

            <button
                type="button"
                class="aui-lightbox-button aui-lightbox-next"
                x-show="images.length > 1"
                x-on:click="next()"
                aria-label="{{ __('avian-ui::messages.carousel_next') }}"
            >
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
            </button>
        </div>
    </template>
</div>
