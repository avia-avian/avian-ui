@php
    $props = [
        ['label', 'string|null', 'null', 'Carousel: accessible name of the region, e.g. "Promotions".'],
        ['per-view', 'int', '1', 'Carousel: slides shown side by side. Drops to one on phones.'],
        ['gap', 'int', '16', 'Carousel: space between slides, in pixels.'],
        ['autoplay', 'int|null', 'null', 'Carousel: milliseconds between automatic moves (1000 or more). Pauses while hovered or focused, adds a pause button, and stays off under reduced motion.'],
        ['loop', 'bool', 'false', 'Carousel: wraps from the last page back to the first, and from the first to the last.'],
        ['arrows', 'bool', 'true', 'Carousel: previous and next buttons over the slides.'],
        ['dots', 'bool', 'true', 'Carousel: one dot per page under the slides, to jump straight to it.'],
        ['(slot)', 'slot', '—', 'Slide: anything — an image fills the slide on its own, or put a card inside.'],
    ];

    $examples = [
        [
            'title' => 'Banner with autoplay',
            'code' => <<<'BLADE'
                <x-avian::carousel label="Promotions" autoplay="6000" loop>
                    @foreach ($banners as $banner)
                        <x-avian::carousel.slide>
                            <a href="{{ $banner->url }}">
                                <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}">
                            </a>
                        </x-avian::carousel.slide>
                    @endforeach
                </x-avian::carousel>
                BLADE,
        ],
        [
            'title' => 'Product cards, three at a time',
            'text' => 'Each arrow click moves a whole page of three. On a phone it shows one card at a time.',
            'code' => <<<'BLADE'
                <x-avian::carousel label="New arrivals" :per-view="3" :gap="16">
                    @foreach ($products as $product)
                        <x-avian::carousel.slide>
                            <x-avian::card :padded="false">
                                <img src="/storage/products/{{ $product->id }}.jpg" alt="{{ $product->name }}">
                                <div style="padding: 12px">
                                    <strong>{{ $product->name }}</strong>
                                    <div>Rp {{ number_format($product->price, 0, ',', '.') }}</div>
                                </div>
                            </x-avian::card>
                        </x-avian::carousel.slide>
                    @endforeach
                </x-avian::carousel>
                BLADE,
        ],
        [
            'title' => 'Dots only, or arrows only',
            'code' => <<<'BLADE'
                <x-avian::carousel :arrows="false">...</x-avian::carousel>

                <x-avian::carousel :dots="false" :per-view="4" :gap="12">...</x-avian::carousel>
                BLADE,
        ],
        [
            'title' => 'Static images',
            'code' => <<<'BLADE'
                <x-avian::carousel label="Showroom">
                    <x-avian::carousel.slide><img src="/storage/showroom/1.jpg" alt="Colour wall"></x-avian::carousel.slide>
                    <x-avian::carousel.slide><img src="/storage/showroom/2.jpg" alt="Tinting station"></x-avian::carousel.slide>
                    <x-avian::carousel.slide><img src="/storage/showroom/3.jpg" alt="Sample corner"></x-avian::carousel.slide>
                </x-avian::carousel>
                BLADE,
        ],
    ];

    $carouselImage = fn (string $label, string $color, int $w = 800, int $h = 450): string => 'data:image/svg+xml;charset=utf-8,'.rawurlencode("<svg xmlns='http://www.w3.org/2000/svg' width='$w' height='$h' viewBox='0 0 $w $h'><rect width='100%' height='100%' fill='$color'/><text x='50%' y='50%' fill='white' font-family='sans-serif' font-size='36' text-anchor='middle' dominant-baseline='middle'>$label</text></svg>");

    $carouselBanners = [
        ['Rainy season sale: 20% off roof coatings', '#1d4ed8'],
        ['New: 120 exterior colours', '#0f766e'],
        ['Free delivery in Jabodetabek', '#b45309'],
        ['Dealer programme 2026', '#7c3aed'],
    ];

    $carouselProducts = [
        ['Wall paint 5L', 450000, '#2563eb'],
        ['Wood varnish 1L', 120000, '#92400e'],
        ['Primer 2.5L', 270000, '#475569'],
        ['Roof coating 4L', 385000, '#b91c1c'],
        ['Anti-rust enamel 1L', 95000, '#15803d'],
        ['Waterproofing 4kg', 310000, '#0e7490'],
        ['Exterior emulsion 20L', 1650000, '#a16207'],
    ];
@endphp

@include('avian-ui::docs.partials.header', ['title' => 'Carousel', 'subtitle' => 'Slides that scroll a page at a time'])
<p class="aui-showcase-lead">
    A row of slides with arrows, dots and optional autoplay: a promotion banner at the top of a page, or a strip
    of product cards. The track is a native scroll-snap row, so it swipes on touch screens and scrolls with a
    trackpad. Keep anything people must read out of autoplaying slides.
</p>

<div class="aui-showcase-demo">
    <div class="aui-stack" style="gap: 24px">
        <x-avian::carousel label="Promotions" autoplay="5000" loop>
            @foreach ($carouselBanners as [$carouselTitle, $carouselColor])
                <x-avian::carousel.slide>
                    <img src="{{ $carouselImage($carouselTitle, $carouselColor, 1200, 400) }}" alt="{{ $carouselTitle }}">
                </x-avian::carousel.slide>
            @endforeach
        </x-avian::carousel>

        <x-avian::carousel label="New arrivals" :per-view="3" :gap="16">
            @foreach ($carouselProducts as [$carouselName, $carouselPrice, $carouselColor])
                <x-avian::carousel.slide>
                    <x-avian::card :padded="false">
                        <img src="{{ $carouselImage($carouselName, $carouselColor, 600, 400) }}" alt="{{ $carouselName }}" style="display: block; width: 100%">
                        <div style="padding: 12px">
                            <strong>{{ $carouselName }}</strong>
                            <div class="aui-hint">Rp {{ number_format($carouselPrice, 0, ',', '.') }}</div>
                        </div>
                    </x-avian::card>
                </x-avian::carousel.slide>
            @endforeach
        </x-avian::carousel>
    </div>
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">How it works</h2>
    <ul class="aui-showcase-list">
        <li>The arrows and dots move one page: one slide, or <code>per-view</code> slides side by side. Swiping and trackpad scrolling snap to slides, and the dots follow.</li>
        <li>With the track focused, the left and right arrow keys move between pages.</li>
        <li><code>autoplay</code> moves on by itself, pauses while the carousel is hovered or has focus, adds a pause button next to the dots, and stays off for people who ask their system for reduced motion.</li>
        <li>Without <code>loop</code>, the arrows disable at the ends; with it they wrap around. Arrows and dots hide when everything fits on one page.</li>
        <li>The carousel is a labelled region and each slide a group, so screen readers announce it as a carousel and each slide as "2 of 5". Changes are announced politely unless autoplay is running.</li>
    </ul>
</div>

@include('avian-ui::docs.partials.props')

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Examples</h2>
    @foreach ($examples as $example)
        @include('avian-ui::docs.partials.example', ['example' => $example])
    @endforeach
</div>
