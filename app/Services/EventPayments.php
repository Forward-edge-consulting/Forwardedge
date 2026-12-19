<?php

namespace App\Services;

use App\Mail\EventOrderMail;
use App\Mail\EventPaymentReceived;
use App\Mail\EventSeatConfirmed;
use App\Models\EventOrder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The only place an order becomes paid. Called from the signed webhook and from the verified return
 * page, so a seat is never marked paid from a browser redirect alone, and doing it twice is harmless.
 */
class EventPayments
{
    public function checkout(EventOrder $order, Paystack $paystack, string $callbackUrl): ?string
    {
        return Cache::lock('event-checkout:' . $order->id, 30)->get(function () use ($order, $paystack, $callbackUrl) {
            $order->refresh();
            if ($order->status !== EventOrder::PENDING || $order->checkout_url) {
                return $order->status === EventOrder::PENDING ? $order->checkout_url : null;
            }

            $url = $paystack->initialize($order, $callbackUrl, ['event' => $order->event->title]);
            EventOrder::whereKey($order->id)->where('status', EventOrder::PENDING)->update($url
                ? ['checkout_url' => $url]
                : ['status' => EventOrder::FAILED, 'gateway_response' => 'Paystack checkout could not be started.']);

            return $url;
        }) ?: null;
    }

    /**
     * @param array $tx Paystack's transaction object (data) for this reference
     * @return bool true only when this call is the one that marked the order paid
     */
    public function settle(EventOrder $order, array $tx, bool $deferMail = false): bool
    {
        $newlyPaid = false;

        DB::transaction(function () use ($order, $tx, &$newlyPaid) {
            $locked = EventOrder::whereKey($order->id)->lockForUpdate()->first();
            if (!$locked || $locked->isPaid() || $locked->status === EventOrder::REFUNDED) {
                return;
            }

            $status = (string) ($tx['status'] ?? '');
            if ($status === 'success') {
                $amountOk = (int) ($tx['amount'] ?? 0) === $locked->amount_kobo;
                $currencyOk = strtoupper((string) ($tx['currency'] ?? '')) === $locked->currency;
                $referenceOk = (string) ($tx['reference'] ?? '') === $locked->reference;

                if ($amountOk && $currencyOk && $referenceOk) {
                    $locked->forceFill([
                        'status' => EventOrder::PAID,
                        'paid_at' => $tx['paid_at'] ?? now(),
                        'channel' => $tx['channel'] ?? null,
                        'gateway_response' => $tx['gateway_response'] ?? 'Successful',
                    ])->save();
                    $newlyPaid = true;
                } else {
                    // Money arrived but does not match the order: never confirm a seat on it, and make it visible.
                    Log::warning('Event payment does not match its order', ['reference' => $locked->reference, 'paid' => $tx['amount'] ?? null, 'expected' => $locked->amount_kobo]);
                    $locked->forceFill([
                        'status' => EventOrder::FAILED,
                        'gateway_response' => 'Check this payment: amount ' . (($tx['amount'] ?? 0) / 100) . ' ' . ($tx['currency'] ?? '') . ', expected ' . ($locked->amount_kobo / 100) . ' ' . $locked->currency,
                    ])->save();
                }
            } elseif ($status === 'failed') {
                $locked->forceFill(['status' => EventOrder::FAILED, 'gateway_response' => $tx['gateway_response'] ?? 'Payment failed'])->save();
            }
        });

        $order->refresh();

        if ($order->isPaid() && !$this->confirmationsSent($order)) {
            $send = function () use ($order) {
                Cache::lock('event-confirmations:' . $order->id, 120)->get(function () use ($order) {
                    $order->refresh();
                    if ($order->isPaid()) {
                        $this->sendConfirmations($order);
                    }
                });
            };

            if ($deferMail) {
                // The visitor sees their confirmation first; a slow or unreachable mail server never makes them wait.
                defer($send);
            } else {
                $send();
                $order->refresh();
            }
        }

        return $newlyPaid;
    }

    public function markRefunded(EventOrder $order, array $refund): void
    {
        if ((int) ($refund['amount'] ?? 0) === $order->amount_kobo && ($refund['currency'] ?? null) === $order->currency) {
            EventOrder::whereKey($order->id)->update(['status' => EventOrder::REFUNDED]);
        }
    }

    public function confirmationsSent(EventOrder $order): bool
    {
        return $order->receipt_sent_at && $order->welcome_sent_at && ($order->team_notified_at || !$this->teamEmail());
    }

    /**
     * Two emails to the registrant, each sent once and tracked separately so a failure of one never blocks or repeats
     * the other: the receipt, then the "you are in" confirmation. The team gets its own payment notice.
     * The payment stays recorded if delivery fails, and a repeated webhook retries the missing emails.
     */
    protected function sendConfirmations(EventOrder $order): void
    {
        $order->loadMissing('event');

        if (!$order->receipt_sent_at) {
            try {
                Mail::to($order->email)->send(new EventPaymentReceived($order));
                $order->forceFill(['receipt_sent_at' => now()])->save();
            } catch (\Throwable $e) {
                Log::warning('Event receipt failed', ['reference' => $order->reference, 'error' => $e->getMessage()]);
            }
        }

        if (!$order->welcome_sent_at) {
            try {
                Mail::to($order->email)->send(new EventSeatConfirmed($order));
                $order->forceFill(['welcome_sent_at' => now()])->save();
            } catch (\Throwable $e) {
                Log::warning('Event confirmation failed', ['reference' => $order->reference, 'error' => $e->getMessage()]);
            }
        }

        if (!$order->team_notified_at && ($to = $this->teamEmail())) {
            try {
                Mail::to($to)->send(new EventOrderMail($order));
                $order->forceFill(['team_notified_at' => now()])->save();
            } catch (\Throwable $e) {
                Log::warning('Event payment notice failed', ['reference' => $order->reference, 'error' => $e->getMessage()]);
            }
        }
    }

    private function teamEmail(): ?string
    {
        return filter_var(trim((string) config('contact.email')), FILTER_VALIDATE_EMAIL) ?: null;
    }
}
