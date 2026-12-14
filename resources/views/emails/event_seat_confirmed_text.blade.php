Congratulations{{ $order->name ? ', ' . strtok($order->name, ' ') : '' }}. You are in!

You have secured your place at {{ $event->title }}.@if ($event->short_description) {{ $event->short_description }}@endif We look forward to seeing you.

THE DETAILS
When: {{ $when }}
Time: {{ $hours }}
@if ($venue)
Where: {{ $venue }}
@endif
@if ($phone)
Phone: {{ $phone }}
@endif
@if ($email)
Email: {{ $email }}
@endif
Your reference: {{ $order->reference }}

The event page: {{ $eventUrl }}

Questions before the day? Reply to this email or call us.

Forward Edge Consulting Limited
