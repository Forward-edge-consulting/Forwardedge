@php
     /** @var \App\Models\Block $block */
     $d = $block->data ?? [];

    $titleSegments = $d['title_segments'] ?? null;
    $title = trim((string) ($d['title'] ?? ''));
    if (!$title && is_array($titleSegments)) {
        $title = trim(implode(' ', array_filter($titleSegments)));
    }

    $description = trim((string) ($d['description'] ?? ($d['sub_text'] ?? '')));

    $image = pb_image_url($d['banner_image'] ?? $d['image'] ?? $d['hero_image'] ?? null);
@endphp



<section class="h7-hero pb-rich-text">
     <div class="h7-hero-inner">
         <div class="h7-hero-bg-image" data-bg-image="{{asset('frontend/assets/images/hero/h7-hero-bg.webp')}}"></div>
         <div class="container">
             <div class="row ">
                 <div class="col-12">
                    <div class="h7-hero-item-wrapper">
                        <div class="h7-hero-content">
                            @if(!blank($title))
                                <h1 class="h7-hero-title text-anim pb-rich-text">
                                    <span>
                                        {{-- optional badge/icon removed when missing --}}
                                        {{ $title }}
                                    </span>
                                </h1>
                            @endif
                            @if (!blank($description))
                                <div class="text-white-50 mt-3">{!! pb_text($description) !!}</div>
                            @endif
                        </div>

                        @if($image)
                        <div class="h7-hero-banner">
                             <img src="{{ $image }}" alt="">
                         </div>
                        @endif
                     </div>
                 </div>

             </div>

         </div>
     </div>
     <div class="circle-text-wrap wow fadeInUp" data-wow-delay="2.2s">
         <span class="circle-text" data-bg-image="{{asset('frontend/assets/images/hero/circle-text.webp')}}"></span>
         <a class="circle-icon" href="{{ url('/services') }}" aria-label="Explore services"><i class="tji-arrow-down-big" aria-hidden="true"></i></a>
     </div>
     <div class="h7-hero-shape h7-hero-shape-1 wow fadeInUpBig" data-wow-delay="1s"><img class="tj-anim-move-var-big"
             src="{{asset('frontend/assets/images/shape/h7-hero-blur-1.png')}}" alt=""></div>
     <div class="h7-hero-shape h7-hero-shape-2 wow fadeInDownBig" data-wow-delay="1.2s"><img
             class="tj-anim-move-var-big-reverse" src="{{asset('frontend/assets/images/shape/h7-hero-blur-2.png')}}" alt=""></div>
 </section>
