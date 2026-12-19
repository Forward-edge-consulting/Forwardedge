<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventOrder;
use App\Services\EventPayments;
use App\Services\FormResponses;
use App\Services\Paystack;
use App\Support\FormFields;
use App\Support\PageTemplates;
use App\Support\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class EventRegistrationController extends Controller
{
    /** Save the registrant's details, then send them to Paystack to pay by bank transfer. */
    public function store(Request $request, string $slug, Paystack $paystack, FormResponses $responses, EventPayments $payments)
    {
        $event = Event::where('slug', $slug)
            ->when(auth()->user()?->role !== 'admin', fn ($q) => $q->where('status', 'published'))
            ->with('ctaForm')->firstOrFail();
        abort_unless($event->cta_type === 'register', 404);

        $back = fn (string $message) => redirect(url()->previous() . '#register')->withInput()->with('error', $message);

        if ($event->is_past) {
            return $back('Registration for this event has closed.');
        }
        if (!$event->takesRegistrations()) {
            return $back('Registration for this event is not open yet.');
        }
        if (!$paystack->configured()) {
            return $back('Online payment is not available at the moment. Please contact us to register.');
        }

        // Bots fill hidden fields and submit instantly.
        if ($request->filled('hp_field')) {
            return redirect()->route('events.show', $event->slug);
        }
        if ($request->filled('_ts')) {
            try {
                $age = time() - (int) Crypt::decryptString($request->input('_ts'));
            } catch (\Throwable) {
                $age = 0;
            }
            if ($age < 2) {
                return redirect()->route('events.show', $event->slug);
            }
        }
        if (!Turnstile::passes($request)) {
            return $back(Turnstile::FAILED_MESSAGE);
        }

        $form = $event->ctaForm ?: PageTemplates::registrationForm();
        $fields = $form->fields ?? [];
        $consentRequired = (bool) $form->setting('consent_required');
        $rules = FormFields::rules($fields);
        if ($consentRequired) {
            $rules['consent'] = ['accepted'];
        }
        $validator = validator($request->all(), $rules, ['consent.accepted' => 'Please tick the box to continue.'], FormFields::attributeNames($fields));
        if ($validator->fails()) {
            throw new ValidationException($validator, redirect(url()->previous() . '#register')->withInput()->withErrors($validator));
        }

        [$rows, $email, $name] = FormFields::snapshot($fields, (array) $request->input('answers', []));
        if (!$email) {
            return $back('This registration form has no email question, so a receipt cannot be sent. Please contact us.');
        }

        try {
            $optIn = $request->boolean('marketing_optin');
            $order = DB::transaction(function () use ($event, $form, $rows, $email, $name, $request, $consentRequired, $responses, $optIn) {
                Event::whereKey($event->id)->lockForUpdate()->first();

                $existing = $event->orders()->where('email', $email)->holdingSeat()
                    ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [EventOrder::PAID])
                    ->latest('id')->first();
                if ($existing) {
                    return $existing;
                }

                if ($event->seatsLeft() === 0) {
                    return null;
                }

                $submission = $responses->store($form, $rows, $email, $name, $request, ['given' => $consentRequired, 'text' => $form->setting('consent_text')]);
                if ($optIn) {
                    // The export reads this as the consent wording: record what they actually ticked.
                    $submission->forceFill(['consent_text' => EventOrder::MARKETING_TEXT, 'consented_at' => now()])->save();
                }

                $attributes = [
                    'form_submission_id' => $submission->id,
                    'reference' => EventOrder::newReference(),
                    'name' => $name,
                    'amount_kobo' => $event->feeKobo(),
                    'marketing_opt_in' => $optIn,
                    'source' => $submission->source_label,
                ];

                return EventOrder::create($attributes + ['event_id' => $event->id, 'email' => $email, 'currency' => 'NGN', 'status' => EventOrder::PENDING]);
            });
        } catch (\Throwable $e) {
            report($e);

            return $back('Sorry, something went wrong on our side and your registration was not saved. Please try again in a few minutes.');
        }

        if (!$order) {
            return $back('Sorry, this event is fully booked.');
        }

        if ($order->isPaid()) {
            return $back('This email address is already registered and paid for this event. Check your inbox for the receipt.');
        }

        $url = $payments->checkout($order, $paystack, route('events.payment.return'));
        if (!$url) {
            return $back('We could not start the payment just now. Your details are saved. Please try again in a few minutes.');
        }

        return redirect()->away($url);
    }

    /** Where Paystack sends the visitor back. The payment is checked with Paystack here, not trusted from the address. */
    public function paymentReturn(Request $request, Paystack $paystack, EventPayments $payments)
    {
        $reference = (string) ($request->query('reference') ?: $request->query('trxref'));
        $order = $reference !== '' ? EventOrder::where('reference', $reference)->with('event')->first() : null;
        abort_unless($order, 404);

        if ($order->status === EventOrder::PENDING && ($tx = $paystack->verify($order->reference))) {
            $payments->settle($order, $tx, true);
            $order->refresh();
        }

        return view('user.pages.event_payment', ['order' => $order, 'event' => $order->event]);
    }

    /** Paystack's signed notifications. Unsigned or unknown requests change nothing. */
    public function webhook(Request $request, Paystack $paystack, EventPayments $payments)
    {
        if (!$paystack->validSignature($request->getContent(), $request->header('x-paystack-signature'))) {
            return response('Invalid signature', 401);
        }

        $event = (string) $request->input('event');
        $data = (array) $request->input('data', []);

        $reference = (string) ($event === 'refund.processed'
            ? ($data['transaction_reference'] ?? data_get($data, 'transaction.reference', ''))
            : ($data['reference'] ?? ''));
        $order = $reference !== '' ? EventOrder::where('reference', $reference)->first() : null;

        if (!$order) {
            Log::info('Paystack webhook for an unknown reference', ['event' => $event]);

            return response('');
        }

        if ($event === 'charge.success') {
            $payments->settle($order, $data);
            // A paid order is acknowledged even when email is down; the payment is what Paystack needs to know we have.
            if (!$order->isPaid() && $order->status === EventOrder::PENDING) {
                return response('', 503);
            }
        } elseif ($event === 'refund.processed') {
            $payments->markRefunded($order, $data);
        }

        return response('');
    }
}
