<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventOrder extends Model
{
    public const PENDING = 'pending';
    public const PAID = 'paid';
    public const FAILED = 'failed';
    public const CANCELLED = 'cancelled';
    public const REFUNDED = 'refunded';

    /** An unpaid order keeps its seat this long, so a bank transfer in progress is not oversold. */
    public const HOLD_MINUTES = 30;

    protected $fillable = [
        'event_id', 'form_submission_id', 'reference', 'name', 'email', 'amount_kobo', 'currency',
        'status', 'channel', 'gateway_response', 'source', 'paid_at', 'receipt_sent_at', 'welcome_sent_at', 'marketing_opt_in',
    ];

    protected $casts = [
        'paid_at' => 'datetime', 'receipt_sent_at' => 'datetime', 'welcome_sent_at' => 'datetime',
        'team_notified_at' => 'datetime', 'amount_kobo' => 'integer', 'marketing_opt_in' => 'boolean',
    ];

    public const MARKETING_TEXT = 'Keep me posted about future Forward Edge training and events. I can unsubscribe at any time.';

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class, 'form_submission_id');
    }

    /** Orders that take up a seat: paid, or still within the hold window. */
    public function scopeHoldingSeat($query)
    {
        return $query->where(fn ($q) => $q->where('status', self::PAID)
            ->orWhere(fn ($w) => $w->where('status', self::PENDING)->where('created_at', '>=', now()->subMinutes(self::HOLD_MINUTES))));
    }

    public function getAmountAttribute(): float
    {
        return $this->amount_kobo / 100;
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    public static function newReference(): string
    {
        return 'FE-' . strtoupper(bin2hex(random_bytes(7)));
    }
}
