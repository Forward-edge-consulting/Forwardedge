@php
    $d = $block->data ?? [];
    $image = pb_image_url($d['image'] ?? null);
    $flip = ($d['image_side'] ?? 'right') === 'left';
@endphp
@include('user.pages.block.partials.assets')
<section @if (!empty($d['anchor']))id="{{ $d['anchor'] }}"@endif class="fe-pb {{ ($d['tone'] ?? 'white') === 'tint' ? 'is-tint' : '' }}">
    <div class="container {{ $image ? 'fe-pb-split is-top' . ($flip ? ' is-flip' : '') : '' }}">
        <div class="fe-pb-prose {{ ($d['width'] ?? 'narrow') === 'wide' ? 'is-wide' : '' }}">
            @if (!empty($d['title']))<h2>{{ $d['title'] }}</h2>@endif
            {!! \App\Support\RichText::cleanDocument($d['body'] ?? '') !!}
            @include('user.pages.block.partials.buttons', ['d' => $d])
        </div>
        @if ($image)
            <figure class="fe-pb-media is-tall"><img src="{{ $image }}" alt="{{ $d['image_alt'] ?? '' }}" loading="lazy"></figure>
        @endif
    </div>
</section>
