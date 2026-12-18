@php
    $d = $block->data ?? [];
    $tone = in_array(($d['tone'] ?? 'white'), ['white', 'tint', 'navy'], true) ? ($d['tone'] ?? 'white') : 'white';
    $cols = match ($d['columns'] ?? null) {
        2, '2' => '2',
        4, '4' => '4',
        default => '3',
    };
@endphp
@include('user.pages.block.partials.assets')
<section class="fe-pb is-{{ $tone }}">
    <div class="container">
        @if (!empty($d['title']) || !empty($d['subtitle']))
            <div class="fe-pb-heading">
                @if (!empty($d['title']))<h2>{{ $d['title'] }}</h2>@endif
                @if (!empty($d['subtitle']))<p>{{ $d['subtitle'] }}</p>@endif
            </div>
        @endif
        <ul class="fe-pb-cards is-{{ $cols }}">
            @foreach (($d['items'] ?? []) as $item)
                @php $icon = !empty($item['icon']) && preg_match('/^bi-[a-z0-9-]+$/', $item['icon']) ? $item['icon'] : null; @endphp
                <li>
                    @if ($icon)<span class="fe-pb-icon" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>@endif
                    <h3>{{ $item['title'] ?? '' }}</h3>
                    @if (!empty($item['text']))<p>{!! pb_text($item['text']) !!}</p>@endif
                    @if (!empty($item['link_text']) && !empty($item['link']))<a class="fe-pb-link" href="{{ $item['link'] }}">{{ $item['link_text'] }}</a>@endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
