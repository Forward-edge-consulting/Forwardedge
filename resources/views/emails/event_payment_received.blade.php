<!doctype html>
<html lang="en">
<body style="margin:0;padding:0;background:#f2f5f5;font-family:Arial,Helvetica,sans-serif;color:#0c1e21;">
<div style="max-width:600px;margin:0 auto;padding:24px 16px;">
  <div style="background:#ffffff;border-radius:14px;padding:32px 28px;border:1px solid #dfe6e7;">
    <p style="margin:0 0 6px;font-size:13px;letter-spacing:.06em;text-transform:uppercase;color:#1a76a8;font-weight:bold;">Payment received</p>
    <h1 style="margin:0 0 16px;font-size:24px;line-height:1.25;">Thank you{{ $order->name ? ', ' . strtok($order->name, ' ') : '' }}. Your payment was successful.</h1>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.6;">We have received your bank transfer for <strong>{{ $order->event->title }}</strong>. Keep this email as your receipt.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:15px;">
      <tr><td style="padding:10px 0;border-top:1px solid #e6ecec;color:#4a5f62;">Event</td><td style="padding:10px 0;border-top:1px solid #e6ecec;text-align:right;"><strong>{{ $order->event->title }}</strong></td></tr>
      <tr><td style="padding:10px 0;border-top:1px solid #e6ecec;color:#4a5f62;">Amount paid</td><td style="padding:10px 0;border-top:1px solid #e6ecec;text-align:right;"><strong>₦{{ number_format($order->amount, 2) }}</strong></td></tr>
      <tr><td style="padding:10px 0;border-top:1px solid #e6ecec;color:#4a5f62;">Paid on</td><td style="padding:10px 0;border-top:1px solid #e6ecec;text-align:right;">{{ ($order->paid_at ?? now())->format('j F Y, g:ia') }}</td></tr>
      <tr><td style="padding:10px 0;border-top:1px solid #e6ecec;color:#4a5f62;">Method</td><td style="padding:10px 0;border-top:1px solid #e6ecec;text-align:right;">Bank transfer</td></tr>
      <tr><td style="padding:10px 0;border-top:1px solid #e6ecec;border-bottom:1px solid #e6ecec;color:#4a5f62;">Reference</td><td style="padding:10px 0;border-top:1px solid #e6ecec;border-bottom:1px solid #e6ecec;text-align:right;"><strong>{{ $order->reference }}</strong></td></tr>
    </table>

    <p style="margin:20px 0 0;font-size:15px;line-height:1.6;">A second email with everything you need for the event is on its way.</p>
  </div>
  <p style="margin:16px 0 0;font-size:12px;color:#6b7f82;text-align:center;">Forward Edge Consulting Limited · <a href="mailto:{{ config('contact.email') }}" style="color:#6b7f82;">{{ config('contact.email') }}</a></p>
</div>
</body>
</html>
