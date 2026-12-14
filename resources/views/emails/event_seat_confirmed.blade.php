<!doctype html>
<html lang="en">
<body style="margin:0;padding:0;background:#f2f5f5;font-family:Arial,Helvetica,sans-serif;color:#0c1e21;">
<div style="max-width:600px;margin:0 auto;padding:24px 16px;">
  <div style="background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #dfe6e7;">
    @if ($picture)
      <img src="{{ $message->embed($picture) }}" alt="{{ $event->title }}" width="600" style="display:block;width:100%;height:auto;border:0;">
    @endif
    <div style="padding:30px 28px;">
      <p style="margin:0 0 6px;font-size:13px;letter-spacing:.06em;text-transform:uppercase;color:#1a76a8;font-weight:bold;">Your seat is secured</p>
      <h1 style="margin:0 0 14px;font-size:26px;line-height:1.2;">Congratulations{{ $order->name ? ', ' . strtok($order->name, ' ') : '' }}. You are in!</h1>
      <p style="margin:0 0 22px;font-size:15px;line-height:1.6;">You have secured your place at <strong>{{ $event->title }}</strong>.@if ($event->short_description) {{ $event->short_description }}@endif We look forward to seeing you.</p>

      <div style="background:#f2f5f5;border-radius:10px;padding:18px 20px;font-size:15px;line-height:1.7;">
        <p style="margin:0 0 4px;font-weight:bold;font-size:13px;letter-spacing:.05em;text-transform:uppercase;color:#4a5f62;">The details</p>
        <p style="margin:0;"><strong>When:</strong> {{ $when }}</p>
        <p style="margin:0;"><strong>Time:</strong> {{ $hours }}</p>
        @if ($venue)<p style="margin:0;"><strong>Where:</strong> {{ $venue }}</p>@endif
        @if ($phone)<p style="margin:0;"><strong>Phone:</strong> <a href="tel:{{ $phoneLink ?: $phone }}" style="color:#1a76a8;text-decoration:none;">{{ $phone }}</a></p>@endif
        @if ($email)<p style="margin:0;"><strong>Email:</strong> <a href="mailto:{{ $email }}" style="color:#1a76a8;text-decoration:none;">{{ $email }}</a></p>@endif
        <p style="margin:0;"><strong>Your reference:</strong> {{ $order->reference }}</p>
      </div>

      <p style="margin:24px 0 0;"><a href="{{ $eventUrl }}" style="display:inline-block;background:#0c1e21;color:#ffffff;text-decoration:none;padding:13px 22px;border-radius:999px;font-size:15px;font-weight:bold;">View the event page</a></p>
      <p style="margin:22px 0 0;font-size:14px;line-height:1.6;color:#4a5f62;">Questions before the day? Just reply to this email or call us on the number above.</p>
    </div>
  </div>
  <p style="margin:16px 0 0;font-size:12px;color:#6b7f82;text-align:center;">Forward Edge Consulting Limited</p>
</div>
</body>
</html>
