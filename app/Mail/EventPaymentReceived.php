<?php

namespace App\Mail;

use App\Models\EventOrder;
use Illuminate\Mail\Mailable;

/** Email 1: the receipt. Sent once the payment is confirmed. */
class EventPaymentReceived extends Mailable
{
    public function __construct(public EventOrder $order)
    {
    }

    public function build(): self
    {
        return $this->subject('Payment received: ' . $this->order->event->title)
            ->view('emails.event_payment_received')
            ->text('emails.event_payment_received_text');
    }
}
