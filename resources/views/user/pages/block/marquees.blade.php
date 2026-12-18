@php
  /** @var \App\Models\Block $block */
  $d = $block->data ?? [];

  // Slides: each = ['title' => string, 'image' => 'path/to/file']
  $slides = is_array($d['slides'] ?? null) ? $d['slides'] : [];

  // Make a unique class to scope the Swiper instance (so multiple blocks can coexist)
  $uid = 'marquee-' . ($block->id ?? uniqid());
@endphp@if(!empty($slides))
@push('styles')
    <style>
        .{{ $uid }}.tj-marquee-section {
            background: #02030d;
            padding: 60px 0;
        }

        .{{ $uid }} .marquee-item {
            color: #f8fafc;
        }

        .{{ $uid }} .marquee-text {
            color: #f0f4ff;
            letter-spacing: 0.08em;
        }
    </style>
@endpush

<section class="tj-marquee-section section-gap-x {{ $uid ?? '' }} pb-rich-text">
  <div class="marquee-wrapper">
    <div class="swiper marquee-slider">
      <div class="swiper-wrapper">
        @foreach($slides as $s)
          @php
            $title = data_get($s, 'title', '');
            $img   = pb_image_url(data_get($s, 'image'));
          @endphp
          @continue(blank($title) && blank($img))

          <div class="swiper-slide marquee-item">
            @if($title !== '')
              <h4 class="marquee-text mb-0">{!! pb_text($title) !!}</h4>
            @endif
            @if ($img)
              <div class="marquee-img">
                <img src="{{ $img }}" alt="{{ $title ?: 'Slide' }}" loading="lazy" decoding="async">
              </div>
            @endif
          </div>
        @endforeach
      </div>

      {{-- Optional pagination --}}
      <div class="swiper-pagination"></div>
    </div>
  </div>
</section>





@endif
