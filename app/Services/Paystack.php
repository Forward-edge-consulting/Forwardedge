<?php

namespace App\Services;

use App\Models\EventOrder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Paystack, bank transfer only. Keys come from the environment; nothing about a card is ever handled here. */
class Paystack
{
    public function configured(): bool
    {
        return filled(config('services.paystack.secret'));
    }

    /** @return string|null the hosted checkout address, or null when Paystack could not start the payment */
    public function initialize(EventOrder $order, string $callbackUrl, array $metadata = []): ?string
    {
        try {
            $res = $this->client()->post('/transaction/initialize', [
                'email' => $order->email,
                'amount' => $order->amount_kobo,
                'currency' => $order->currency,
                'reference' => $order->reference,
                'callback_url' => $callbackUrl,
                'channels' => ['bank_transfer'],
                'metadata' => array_merge($metadata, ['order_id' => $order->id, 'event_id' => $order->event_id]),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Paystack initialize failed', ['reference' => $order->reference, 'error' => $e->getMessage()]);

            return null;
        }

        if (!$res->successful() || $res->json('status') !== true || !$res->json('data.authorization_url')) {
            Log::warning('Paystack refused to initialize', ['reference' => $order->reference, 'status' => $res->status(), 'message' => $res->json('message')]);

            return null;
        }

        return $res->json('data.authorization_url');
    }

    /** The transaction as Paystack records it, or null when it cannot be checked right now. */
    public function verify(string $reference): ?array
    {
        try {
            $res = $this->client()->get('/transaction/verify/' . rawurlencode($reference));
        } catch (\Throwable $e) {
            Log::warning('Paystack verify failed', ['reference' => $reference, 'error' => $e->getMessage()]);

            return null;
        }

        return $res->successful() && $res->json('status') === true ? (array) $res->json('data') : null;
    }

    /** Webhooks are signed with HMAC SHA512 of the raw body using the secret key. */
    public function validSignature(string $payload, ?string $signature): bool
    {
        $secret = (string) config('services.paystack.secret');
        if ($secret === '' || !$signature) {
            return false;
        }

        return hash_equals(hash_hmac('sha512', $payload, $secret), $signature);
    }

    protected function client()
    {
        return Http::baseUrl(rtrim((string) config('services.paystack.base_url'), '/'))
            ->withToken((string) config('services.paystack.secret'))
            ->acceptJson()
            ->timeout(15)
            ->connectTimeout(8);
    }
}
