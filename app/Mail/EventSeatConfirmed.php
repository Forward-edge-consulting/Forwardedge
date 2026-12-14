<?php

namespace App\Mail;

use App\Models\EventOrder;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Storage;

/** Email 2: congratulations, with the key details of the event in one place. */
class EventSeatConfirmed extends Mailable
{
    public function __construct(public EventOrder $order)
    {
    }

    public function build(): self
    {
        $event = $this->order->event;
        $thumb = $event->thumbnail && Storage::disk('public')->exists($event->thumbnail) ? Storage::disk('public')->path($event->thumbnail) : null;

        $start = $event->start_date;
        $end = $event->end_date;
        $multiDay = $end && !$end->isSameDay($start);
        $when = $start->format('l j F Y') . ($multiDay ? ' to ' . $end->format('l j F Y') : '');
        // An event with no real end time is stored as ending at 23:59, so only show an end time that means something.
        $hours = $start->format('g:ia') . ($end && $end->format('H:i') !== '23:59' ? ' to ' . $end->format('g:ia') : '') . ($multiDay ? ' each day' : '');

        return $this->subject('You are in! Your seat for ' . $event->title . ' is secured')
            ->view('emails.event_seat_confirmed')
            ->text('emails.event_seat_confirmed_text')
            ->with([
                'event' => $event,
                'picture' => $thumb,
                'when' => $when,
                'hours' => $hours,
                'venue' => implode(', ', array_unique(array_filter([$event->venue, $event->location]))),
                'phone' => config('contact.phone'),
                'phoneLink' => config('contact.phone_link'),
                'email' => config('contact.email'),
                'eventUrl' => route('events.show', $event->slug),
            ]);
    }
}
