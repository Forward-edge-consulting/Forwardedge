@php
    $d = $block->data ?? [];
    $image = pb_image_url($d['image'] ?? null);
    $slideImage = $image ? pb_image_url($d['slide_image'] ?? null) : null;
@endphp
@include('user.pages.block.partials.assets')
<section @class(['fe-pb fe-pb-header', 'has-mobile-slideshow' => $slideImage])>
    @if ($slideImage)
        <div class="fe-pb-hero-background" data-hero-slideshow role="region" aria-roledescription="carousel" aria-label="Hero photos">
            <img class="fe-hero-slide is-active" src="{{ $image }}" alt="{{ $d['image_alt'] ?? '' }}" fetchpriority="high">
            <img class="fe-hero-slide" src="{{ $slideImage }}" alt="{{ $d['slide_image_alt'] ?? '' }}" loading="lazy" decoding="async" aria-hidden="true">
            <div class="fe-hero-controls" role="group" aria-label="Slideshow controls" hidden>
                <button type="button" data-slide-prev aria-label="Previous image">&larr;</button>
                <button type="button" data-slide-toggle aria-label="Pause slideshow">Pause</button>
                <button type="button" data-slide-next aria-label="Next image">&rarr;</button>
            </div>
            <span class="visually-hidden" data-slide-status aria-live="polite"></span>
        </div>
        @include('user.partials.hero-slideshow-script')
    @endif
    <div class="container {{ $image ? 'fe-pb-split' : '' }}">
        <div class="fe-pb-header-copy">
            @if (!empty($d['kicker']))<p class="fe-pb-kicker">{{ $d['kicker'] }}</p>@endif
            <h1>{!! pb_text($d['title'] ?? '') !!}</h1>
            @if (!empty($d['subtitle']))<p class="fe-pb-lead">{!! pb_text($d['subtitle']) !!}</p>@endif
            @if (!empty($d['primary_text']) || !empty($d['secondary_text']))
                <div class="fe-pb-actions">
                    @if (!empty($d['primary_text']) && !empty($d['primary_link']))
                        <a class="fe-pb-btn" href="{{ $d['primary_link'] }}">{{ $d['primary_text'] }}</a>
                    @endif
                    @if (!empty($d['secondary_text']) && !empty($d['secondary_link']))
                        <a class="fe-pb-link" href="{{ $d['secondary_link'] }}">{{ $d['secondary_text'] }}</a>
                    @endif
                </div>
            @endif
            @if (!empty($d['show_event_countdown']))
                @include('user.pages.block.partials.event-countdown', ['event' => ($block->page ?? null)?->pageable])
            @endif
        </div>
        @if ($image)
            <figure class="fe-pb-media"><img src="{{ $image }}" alt="{{ $d['image_alt'] ?? '' }}" loading="eager"></figure>
        @endif
    </div>
</section>
