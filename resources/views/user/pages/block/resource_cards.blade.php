@php
    $d = $block->data ?? [];
    $tone = in_array(($d['tone'] ?? 'tint'), ['white', 'tint', 'navy'], true) ? ($d['tone'] ?? 'tint') : 'tint';
@endphp
@include('user.pages.block.partials.assets')
<section class="fe-pb fe-pb-resources is-{{ $tone }}">
    <div class="container">
        <div class="fe-pb-heading fe-pb-center">
            @if (!empty($d['eyebrow']))<p class="fe-pb-kicker">{{ $d['eyebrow'] }}</p>@endif
            <h2>{!! pb_text($d['title'] ?? '') !!}</h2>
            @if (!empty($d['subtitle']))<p>{!! pb_text($d['subtitle']) !!}</p>@endif
        </div>
        <ul class="fe-pb-resource-grid">
            @foreach (($d['items'] ?? []) as $item)
                @php $style = in_array(($item['style'] ?? 'register'), ['register', 'checklist', 'plan'], true) ? ($item['style'] ?? 'register') : 'register'; @endphp
                <li class="fe-pb-resource">
                    <div class="fe-pb-doc is-{{ $style }}" aria-hidden="true">
                        @if (!empty($item['doc_title']))<div class="fe-pb-doc-title">{{ $item['doc_title'] }}</div>@endif
                        @if ($style === 'checklist')
                            <div class="fe-pb-doc-row"><i class="is-done">✓</i><span class="fe-pb-doc-line"></span></div>
                            <div class="fe-pb-doc-row"><i class="is-done">✓</i><span class="fe-pb-doc-line"></span></div>
                            <div class="fe-pb-doc-row"><i>○</i><span class="fe-pb-doc-line"></span></div>
                            <div class="fe-pb-doc-row"><i>○</i><span class="fe-pb-doc-line"></span></div>
                        @elseif ($style === 'plan')
                            <div class="fe-pb-doc-row"><em>30 days</em><span class="fe-pb-doc-line is-gold"></span></div>
                            <div class="fe-pb-doc-row"><em>60 days</em><span class="fe-pb-doc-line is-blue"></span></div>
                            <div class="fe-pb-doc-row"><em>90 days</em><span class="fe-pb-doc-line is-green"></span></div>
                        @else
                            <div class="fe-pb-doc-row"><span class="fe-pb-doc-line"></span><span class="fe-pb-doc-tag"></span></div>
                            <div class="fe-pb-doc-row"><span class="fe-pb-doc-line"></span><span class="fe-pb-doc-tag is-blue"></span></div>
                            <div class="fe-pb-doc-row"><span class="fe-pb-doc-line"></span><span class="fe-pb-doc-tag is-green"></span></div>
                            <div class="fe-pb-doc-row"><span class="fe-pb-doc-line"></span><span class="fe-pb-doc-tag"></span></div>
                        @endif
                    </div>
                    <h3>{{ $item['title'] ?? '' }}</h3>
                    @if (!empty($item['text']))<p>{{ $item['text'] }}</p>@endif
                </li>
            @endforeach
        </ul>
        @if (!empty($d['note_title']) || !empty($d['note_text']))
            <div class="fe-pb-bonus">
                @if (!empty($d['note_title']))<strong>{{ $d['note_title'] }}</strong>@endif
                @if (!empty($d['note_text']))<p>{{ $d['note_text'] }}</p>@endif
            </div>
        @endif
        @if (!empty($d['button_text']) && !empty($d['button_link']))
            <p class="fe-pb-more fe-pb-center"><a class="fe-pb-btn" href="{{ $d['button_link'] }}">{{ $d['button_text'] }}</a></p>
        @endif
    </div>
</section>
