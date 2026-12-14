<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventOrder;
use Illuminate\Http\Request;

/** Paid registrations for one event. */
class AdminEventOrderController extends Controller
{
    public function index(Request $request, Event $event)
    {
        $orders = $this->filtered($request, $event)->latest()->paginate(25)->withQueryString();

        $all = $event->orders();
        $stats = [
            'paid' => (clone $all)->where('status', EventOrder::PAID)->count(),
            'pending' => (clone $all)->where('status', EventOrder::PENDING)->count(),
            'revenue' => (clone $all)->where('status', EventOrder::PAID)->sum('amount_kobo') / 100,
            'seats' => $event->max_attendees ? (int) $event->max_attendees : null,
            'opt_in' => (clone $all)->where('status', EventOrder::PAID)->where('marketing_opt_in', true)->count(),
        ];

        return view('admin.pages.event_orders.index', ['event' => $event, 'orders' => $orders, 'stats' => $stats]);
    }

    /** Registrations with organisation, participant count, payment status and source. Spreadsheet formulas are neutralised. */
    public function export(Request $request, Event $event)
    {
        $orders = $this->filtered($request, $event)->with('submission')->orderBy('created_at')->get();

        return response()->streamDownload(function () use ($orders, $event) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Event', 'Name', 'Email', 'Phone', 'Organisation', 'Participants', 'Amount (NGN)', 'Status', 'Paid at', 'Source', 'Marketing opt-in', 'Registered at']);
            foreach ($orders as $o) {
                $answers = collect($o->submission?->data ?? []);
                $pick = fn (callable $test) => $answers->first($test)['value'] ?? '';
                fputcsv($out, array_map(fn ($v) => $this->safe($v), [
                    $o->reference,
                    $event->title,
                    $o->name,
                    $o->email,
                    $pick(fn ($r) => ($r['type'] ?? '') === 'tel'),
                    $pick(fn ($r) => str_contains(strtolower($r['key'] ?? ''), 'organisation') || str_contains(strtolower($r['key'] ?? ''), 'company')),
                    1,
                    number_format($o->amount, 2, '.', ''),
                    $o->status,
                    $o->paid_at?->toDateTimeString(),
                    $o->source,
                    $o->marketing_opt_in ? 'yes' : 'no',
                    $o->created_at->toDateTimeString(),
                ]));
            }
            fclose($out);
        }, 'registrations-' . $event->slug . '-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function filtered(Request $request, Event $event)
    {
        return $event->orders()
            ->when(in_array($request->input('status'), ['pending', 'paid', 'failed', 'cancelled', 'refunded'], true), fn ($q) => $q->where('status', $request->input('status')))
            ->when(trim((string) $request->input('q')) !== '', function ($q) use ($request) {
                $term = '%' . str_replace(['%', '_'], ['\%', '\_'], trim((string) $request->input('q'))) . '%';
                $q->where(fn ($w) => $w->where('email', 'like', $term)->orWhere('name', 'like', $term)->orWhere('reference', 'like', $term));
            });
    }

    protected function safe(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $value : $value;
    }
}
