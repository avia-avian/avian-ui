{{-- One slide of `<x-avian::carousel>`. The carousel names it "2 of 5" for screen readers. --}}
<div {{ $attributes->class(['aui-carousel-slide']) }} role="group" aria-roledescription="{{ __('avian-ui::messages.carousel_slide_role') }}">
    {{ $slot }}
</div>
