Thank you{{ $order->name ? ', ' . strtok($order->name, ' ') : '' }}. Your payment was successful.

We have received your bank transfer for {{ $order->event->title }}. Keep this email as your receipt.

Amount paid: NGN {{ number_format($order->amount, 2) }}
Paid on: {{ ($order->paid_at ?? now())->format('j F Y, g:ia') }}
Method: Bank transfer
Reference: {{ $order->reference }}

A second email with everything you need for the event is on its way.

Forward Edge Consulting Limited
{{ config('contact.email') }}
