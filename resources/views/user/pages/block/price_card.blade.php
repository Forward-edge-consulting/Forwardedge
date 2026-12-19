@php
    $d = $block->data ?? [];
    $tone = in_array(($d['tone'] ?? 'navy'), ['white', 'tint', 'navy'], true) ? ($d['tone'] ?? 'navy') : 'navy';
@endphp
@include('user.pages.block.partials.assets')
<section class="fe-pb fe-pb-price is-{{ $tone }}">
    <div class="container fe-pb-price-grid">
        <div class="fe-pb-price-info">
            @if (!empty($d['eyebrow']))<p class="fe-pb-kicker">{{ $d['eyebrow'] }}</p>@endif
            <h2>{!! pb_text($d['title'] ?? '') !!}</h2>
            @if (!empty($d['subtitle']))<p class="fe-pb-lead">{!! pb_text($d['subtitle']) !!}</p>@endif
            @if (!empty($d['tiles']))
                <div class="fe-pb-tiles">
                    @foreach ($d['tiles'] as $tile)
                        <div class="fe-pb-tile"><b>{{ $tile['title'] ?? '' }}</b>@if (!empty($tile['text']))<span>{{ $tile['text'] }}</span>@endif</div>
                    @endforeach
                </div>
            @endif
            @if (!empty($d['venue_text']))
                <div class="fe-pb-venue"><strong>{{ $d['venue_title'] ?? 'Venue' }}</strong>{{ $d['venue_text'] }}</div>
            @endif
        </div>
        <div class="fe-pb-price-card">
            @if (!empty($d['card_label']))<p class="fe-pb-kicker">{{ $d['card_label'] }}</p>@endif
            <strong class="fe-pb-price-big">{{ $d['price'] ?? '' }}</strong>
            @if (!empty($d['price_note']))<p class="fe-pb-price-note">{{ $d['price_note'] }}</p>@endif
            @if (!empty($d['points']))
                <ul class="fe-pb-ticks">
                    @foreach ($d['points'] as $point)<li>{{ $point['text'] ?? '' }}</li>@endforeach
                </ul>
            @endif
            <div class="fe-pb-price-actions">
                @if (!empty($d['primary_text']) && !empty($d['primary_link']))<a class="fe-pb-btn" href="{{ $d['primary_link'] }}">{{ $d['primary_text'] }}</a>@endif
                @if (!empty($d['secondary_text']) && !empty($d['secondary_link']))<a class="fe-pb-btn is-outline" href="{{ $d['secondary_link'] }}">{{ $d['secondary_text'] }}</a>@endif
            </div>
        </div>
    </div>
</section>
