@php
    // Event dates are stored as the wall time shown in the editor.
    $start = $event instanceof \App\Models\Event && $event->status === 'published'
        ? $event->start_date?->copy()->shiftTimezone($event->timezone ?: config('app.timezone'))
        : null;
    $seconds = $start ? $start->getTimestamp() - now()->getTimestamp() : 0;
@endphp

@if ($seconds > 0)
    <div class="fe-pb-countdown" data-event-countdown="{{ $start->toIso8601String() }}" role="timer" aria-label="Event starts in">
        <p aria-hidden="true">Starts in</p>
        <dl>
            @foreach (['Days' => 86400, 'Hours' => 3600, 'Minutes' => 60, 'Seconds' => 1] as $unit => $size)
                <div>
                    <dt>{{ $unit }}</dt>
                    <dd data-countdown-seconds="{{ $size }}">{{ str_pad((string) intdiv($seconds, $size), 2, '0', STR_PAD_LEFT) }}</dd>
                </div>
                @php $seconds %= $size; @endphp
            @endforeach
        </dl>
    </div>
    @once
        @push('scripts')
            <script src="{{ asset('frontend/assets/js/event-countdown.js') }}?v=1" defer></script>
        @endpush
    @endonce
@endif
