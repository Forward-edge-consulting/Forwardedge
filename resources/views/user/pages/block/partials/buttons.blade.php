@php $d = $d ?? []; @endphp
@if ((!empty($d['button_text']) && !empty($d['button_link'])) || (!empty($d['secondary_text']) && !empty($d['secondary_link'])))
    <div class="fe-pb-actions {{ !empty($center) ? 'is-center' : '' }}">
        @if (!empty($d['button_text']) && !empty($d['button_link']))<a class="fe-pb-btn" href="{{ $d['button_link'] }}">{{ $d['button_text'] }}</a>@endif
        @if (!empty($d['secondary_text']) && !empty($d['secondary_link']))<a class="fe-pb-btn is-outline" href="{{ $d['secondary_link'] }}">{{ $d['secondary_text'] }}</a>@endif
    </div>
@endif
