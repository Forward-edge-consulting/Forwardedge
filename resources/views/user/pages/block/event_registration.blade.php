@php
    $d = $block->data ?? [];
    $event = ($block->page ?? null)?->pageable;
    $event = $event instanceof \App\Models\Event ? $event : null;
    $tone = in_array(($d['tone'] ?? 'white'), ['white', 'tint', 'navy'], true) ? ($d['tone'] ?? 'white') : 'white';
    $anchor = $d['anchor'] ?? 'register';
    $paystack = app(\App\Services\Paystack::class);
    $image = !empty($d['image']) ? asset('storage/' . ltrim($d['image'], '/')) : null;
    $flip = ($d['image_side'] ?? 'right') === 'left';
@endphp
@include('user.pages.block.partials.assets')
@if ($event && $event->cta_type === 'register')
    <section class="fe-pb is-{{ $tone }}" id="{{ $anchor }}">
        <div class="container {{ $image ? 'fe-pb-split is-top' . ($flip ? ' is-flip' : '') : '' }}">
            <div class="fe-pb-formwrap">
                <h2>{{ $d['title'] ?? 'Register' }}</h2>
                @if (!empty($d['intro']))<p>{{ $d['intro'] }}</p>@endif
                @if (!empty($d['secondary_text']) && !empty($d['secondary_link']))
                    <p><a class="fe-pb-link" href="{{ $d['secondary_link'] }}">{{ $d['secondary_text'] }}</a></p>
                @endif
                @if ($event->is_past)
                    <p class="fe-form-closed">Registration for this event has closed.</p>
                @elseif (!$event->takesRegistrations() || ($event->status !== 'published' && auth()->user()?->role !== 'admin'))
                    <p class="fe-form-closed">Registration for this event is not open yet.</p>
                @elseif ($event->seatsLeft() === 0)
                    <p class="fe-form-closed">This event is fully booked.</p>
                @elseif (!$paystack->configured())
                    <p class="fe-form-closed">Online payment is not available at the moment. Please <a href="{{ route('contact') }}">contact us</a> to register.</p>
                @else
                    @include('user.partials.event-register', ['event' => $event, 'd' => $d])
                @endif
            </div>
            @if ($image)
                <figure class="fe-pb-media is-tall"><img src="{{ $image }}" alt="{{ $d['image_alt'] ?? '' }}" loading="lazy"></figure>
            @endif
        </div>
    </section>
@elseif (!empty($pbEdit))
    <section class="fe-pb"><div class="container"><p class="fe-pb-note">The registration form appears here once this page is linked to an event whose button is set to "Register and pay".</p></div></section>
@endif
