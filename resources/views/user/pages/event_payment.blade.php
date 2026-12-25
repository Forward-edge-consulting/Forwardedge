@extends('user.master_page')
@section('body_attributes', 'data-native-scroll')
@section('title', 'Your registration | Forward Edge Consulting')
@php $state = $order->status; @endphp
@push('styles')
<link rel="stylesheet" href="{{ asset('frontend/assets/css/forms.css') }}?v=5">
@if ($state === 'pending')<meta http-equiv="refresh" content="20">@endif
@endpush
@section('main')
<section class="fe-form-page">
    <div class="container">
        <div class="fe-form-card" role="status" aria-live="polite">
            <header class="fe-form-card-head">
                @if ($state === 'paid')
                    <h1>You are registered</h1>
                    <p class="fe-form-intro">Payment received. Your seat is confirmed.
                        @if ($order->receipt_sent_at) A receipt has been sent to {{ $order->email }}. @endif</p>
                    <p class="fe-form-intro"><strong>What happens next:</strong> our team will follow up with you directly (by email or phone) with the joining details for the training. You do not need to do anything else. Please keep your reference below (take a screenshot) in case you need to reach us.</p>
                @elseif ($state === 'pending')
                    <h1>Waiting for your transfer</h1>
                    <p class="fe-form-intro">We have not received the transfer yet. Bank transfers can take a few minutes. This page checks again every 20 seconds. Once it arrives, your seat is confirmed and our team will follow up with you.</p>
                @elseif ($state === 'refunded')
                    <h1>This payment was refunded</h1>
                    <p class="fe-form-intro">Contact us if you have questions about your registration.</p>
                @else
                    <h1>Payment not completed</h1>
                    <p class="fe-form-intro">Your seat is not confirmed. You can start again from the event page. If money left your account, contact us with the reference below.</p>
                @endif
            </header>
            <dl class="fe-pb-facts" style="grid-template-columns:1fr">
                <div><dt>Event</dt><dd>{{ $event->title }}</dd></div>
                <div><dt>Amount</dt><dd>₦{{ number_format($order->amount, 2) }}</dd></div>
                <div><dt>Reference</dt><dd>{{ $order->reference }}</dd></div>
            </dl>
            @if (in_array($state, ['paid', 'pending'], true))
                <p class="fe-form-intro" style="margin-top:18px">Questions? Call {{ config('contact.phone') }} or email {{ config('contact.email') }}.</p>
            @endif
            <p style="margin-top:24px">
                @if (in_array($state, ['failed', 'cancelled'], true))
                    <a class="fe-pb-btn" href="{{ route('events.show', $event->slug) }}#register">Try again</a>
                @else
                    <a class="fe-pb-link" href="{{ route('events.show', $event->slug) }}">Back to the event</a>
                @endif
            </p>
        </div>
    </div>
</section>
@endsection
