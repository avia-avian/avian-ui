{{--
    A row of slides that scrolls one page at a time, with arrows, dots and
    optional autoplay.

        <x-avian::carousel label="Promotions" autoplay="6000" loop>
            @foreach ($banners as $banner)
                <x-avian::carousel.slide>
                    <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}">
                </x-avian::carousel.slide>
            @endforeach
        </x-avian::carousel>

        <x-avian::carousel :per-view="3" :gap="16">...cards...</x-avian::carousel>

    The track is a native scroll-snap row, so it swipes on touch screens and
    scrolls with a trackpad. `per-view` shows several slides side by side
    (it drops to one on phones). `autoplay` (ms) moves on by itself, pauses
    while hovered or focused, adds a pause button, and stays off for people
    who ask their system for reduced motion. `loop` wraps from the last
    page to the first.
--}}
@props([
    'label' => null,
    'perView' => 1,
    'gap' => 16,
    'autoplay' => null,
    'loop' => false,
    'arrows' => true,
    'dots' => true,
])

@php
    $perView = max(1, (int) $perView);
    $autoplay = is_numeric($autoplay) && (int) $autoplay >= 1000 ? (int) $autoplay : null;
@endphp

<div
    {{ $attributes->class(['aui-carousel', 'aui-carousel-multi' => $perView > 1]) }}
    x-data="auiCarousel({ autoplay: @js($autoplay), loop: @js((bool) $loop), slideLabel: @js(__('avian-ui::messages.carousel_slide')) })"
    role="region"
    aria-roledescription="{{ __('avian-ui::messages.carousel') }}"
    @if (filled($label)) aria-label="{{ $label }}" @endif
    style="--aui-carousel-per-view: {{ $perView }}; --aui-carousel-gap: {{ (int) $gap }}px"
    x-on:mouseenter="hovered = true"
    x-on:mouseleave="hovered = false"
    x-on:focusin="focused = true"
    x-on:focusout="focused = $el.contains($event.relatedTarget)"
    x-on:keydown.left="if ($event.target === $refs.track) { $event.preventDefault(); previous() }"
    x-on:keydown.right="if ($event.target === $refs.track) { $event.preventDefault(); next() }"
>
    <div class="aui-carousel-viewport">
        <div
            class="aui-carousel-track"
            x-ref="track"
            tabindex="0"
            aria-live="{{ $autoplay ? 'off' : 'polite' }}"
            x-bind:aria-live="playing ? 'off' : 'polite'"
            x-on:scroll.debounce.60ms="settle()"
        >
            {{ $slot }}
        </div>

        @if ($arrows)
            <button
                type="button"
                class="aui-carousel-arrow aui-carousel-previous"
                aria-label="{{ __('avian-ui::messages.carousel_previous') }}"
                x-on:click="previous()"
                x-bind:disabled="! canPrevious"
                x-show="pages > 1"
            >
                <i class="fas fa-chevron-left" aria-hidden="true"></i>
            </button>

            <button
                type="button"
                class="aui-carousel-arrow aui-carousel-next"
                aria-label="{{ __('avian-ui::messages.carousel_next') }}"
                x-on:click="next()"
                x-bind:disabled="! canNext"
                x-show="pages > 1"
            >
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
            </button>
        @endif
    </div>

    @if ($dots || $autoplay)
        <div class="aui-carousel-controls" x-show="pages > 1" x-cloak>
            @if ($autoplay)
                <button
                    type="button"
                    class="aui-carousel-play"
                    x-on:click="toggle()"
                    x-bind:aria-label="paused ? @js(__('avian-ui::messages.carousel_play')) : @js(__('avian-ui::messages.carousel_pause'))"
                >
                    <i class="fas" x-bind:class="paused ? 'fa-play' : 'fa-pause'" aria-hidden="true"></i>
                </button>
            @endif

            @if ($dots)
                <div class="aui-carousel-dots">
                    <template x-for="page in pages" x-bind:key="page">
                        <button
                            type="button"
                            class="aui-carousel-dot"
                            x-bind:class="{ 'is-active': page - 1 === current }"
                            x-bind:aria-current="page - 1 === current ? 'true' : 'false'"
                            x-bind:aria-label="@js(__('avian-ui::messages.carousel_go_to')).replace(':number', page)"
                            x-on:click="go(page - 1)"
                        ></button>
                    </template>
                </div>
            @endif
        </div>
    @endif
</div>
