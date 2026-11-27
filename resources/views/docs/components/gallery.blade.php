@php
    $props = [
        ['images', 'iterable', '[]', 'Images: arrays or objects with a src and optionally a smaller thumb for the grid, alt text and a caption. A plain string is used as the src.'],
        ['columns', 'int', '4', 'Thumbnails per row. On phones the grid shows three per row.'],
        ['label', 'string|null', 'null', 'Accessible name of the thumbnail list, also used for the lightbox dialog (which otherwise reads "Image viewer").'],
    ];

    $examples = [
        [
            'title' => 'Images with thumbnails and captions',
            'code' => <<<'BLADE'
                <x-avian::gallery :images="[
                    ['src' => '/storage/site/1.jpg', 'thumb' => '/storage/site/1-thumb.jpg', 'alt' => 'Warehouse front', 'caption' => 'Jakarta warehouse'],
                    ['src' => '/storage/site/2.jpg', 'thumb' => '/storage/site/2-thumb.jpg', 'alt' => 'Loading bay'],
                    ['src' => '/storage/site/3.jpg', 'alt' => 'Tinting station'],
                ]" :columns="4" label="Site photos" />
                BLADE,
        ],
        [
            'title' => 'From a model\'s photos',
            'code' => <<<'BLADE'
                <x-avian::gallery
                    :images="$project->photos->map(fn ($photo) => [
                        'src' => Storage::url($photo->path),
                        'thumb' => Storage::url($photo->thumbnail_path),
                        'alt' => $photo->description,
                        'caption' => $photo->taken_at->format('j M Y'),
                    ])"
                    :columns="3"
                    label="Project photos"
                />
                BLADE,
        ],
        [
            'title' => 'Plain URLs',
            'code' => <<<'BLADE'
                <x-avian::gallery :images="['/storage/products/1.jpg', '/storage/products/2.jpg', '/storage/products/3.jpg']" :columns="3" />
                BLADE,
        ],
        [
            'title' => 'Inside a card',
            'code' => <<<'BLADE'
                <x-avian::card title="Delivery proof">
                    <x-avian::gallery :images="$delivery->photos" :columns="2" label="Delivery proof" />
                </x-avian::card>
                BLADE,
        ],
    ];

    $galleryImage = fn (string $label, string $color, int $w = 800, int $h = 450): string => 'data:image/svg+xml;charset=utf-8,'.rawurlencode("<svg xmlns='http://www.w3.org/2000/svg' width='$w' height='$h' viewBox='0 0 $w $h'><rect width='100%' height='100%' fill='$color'/><text x='50%' y='50%' fill='white' font-family='sans-serif' font-size='36' text-anchor='middle' dominant-baseline='middle'>$label</text></svg>");

    $galleryImages = collect([
        ['Warehouse front', '#1e40af', 'Jakarta warehouse'],
        ['Loading bay', '#0f766e', 'Morning dispatch'],
        ['Tinting station', '#7c3aed', 'Colour matching'],
        ['Showroom', '#b45309', 'Surabaya showroom'],
        ['Paint racks', '#be123c', ''],
        ['Delivery truck', '#15803d', 'Route to Bandung'],
        ['Sample wall', '#0369a1', '120 exterior colours'],
        ['Quality lab', '#4b5563', ''],
    ])->map(fn (array $image): array => [
        'src' => $galleryImage($image[0], $image[1], 1200, 800),
        'thumb' => $galleryImage($image[0], $image[1], 600, 400),
        'alt' => $image[0],
        'caption' => $image[2],
    ])->all();
@endphp

@include('avian-ui::docs.partials.header', ['title' => 'Gallery & lightbox', 'subtitle' => 'Thumbnails that open full screen'])
<p class="aui-showcase-lead">
    A grid of thumbnails for photos that people want to look at closely: a project's site photos, proof of
    delivery, a product's angles. Clicking one opens a full-screen lightbox to flip through the set. Use a
    carousel instead when the images should scroll by inside the page.
</p>

<div class="aui-showcase-demo">
    <x-avian::gallery :images="$galleryImages" :columns="4" label="Site photos" />
</div>

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">How it works</h2>
    <ul class="aui-showcase-list">
        <li>The grid shows each image's <code>thumb</code> (or its <code>src</code> when there is none), lazy loaded; the lightbox loads the full <code>src</code> only when it opens.</li>
        <li>In the lightbox the arrow keys, the on-screen arrows and a swipe move between images, and a counter shows the position. Escape, the close button or a click on the backdrop closes it.</li>
        <li>The lightbox is a modal dialog teleported to the end of the body, so a card or an overflow container never clips it. Focus returns to the thumbnail it opened from.</li>
        <li>Each thumbnail is a button named after its <code>alt</code> text, so give every image one. Images without a <code>src</code> are skipped.</li>
    </ul>
</div>

@include('avian-ui::docs.partials.props')

<div class="aui-showcase-block">
    <h2 class="aui-showcase-heading">Examples</h2>
    @foreach ($examples as $example)
        @include('avian-ui::docs.partials.example', ['example' => $example])
    @endforeach
</div>
