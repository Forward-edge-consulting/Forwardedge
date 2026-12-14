<?php

namespace App\Mail;

use App\Models\EventOrder;
use Illuminate\Mail\Mailable;

/** Short note to the Forward Edge team when a payment lands. */
class EventOrderMail extends Mailable
{
    public function __construct(public EventOrder $order)
    {
    }

    public function build(): self
    {
        return $this->subject('Payment received: ' . $this->order->event->title)->text('emails.event_order');
    }
}
