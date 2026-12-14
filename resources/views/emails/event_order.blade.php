Payment received for {{ $order->event->title }}.

Name: {{ $order->name ?: 'not given' }}
Email: {{ $order->email }}
Amount: {{ $order->currency }} {{ number_format($order->amount, 2) }} (bank transfer)
Reference: {{ $order->reference }}
Agreed to hear about future events: {{ $order->marketing_opt_in ? 'yes' : 'no' }}

See everyone for this event: {{ route('admin.events.orders', $order->event) }}
