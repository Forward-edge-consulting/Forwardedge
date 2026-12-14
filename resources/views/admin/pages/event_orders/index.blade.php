@extends('admin.master_page')
@section('title', 'Payments · ' . $event->title . ' | Forward Edge')

@section('main')
<div class="fe-page">
    <div class="pagetitle">
        <div>
            <p class="fe-title-sub mb-1"><a href="{{ route('admin.events.dashboard', $event) }}">← {{ $event->title }}</a></p>
            <h1>Payments</h1>
            <p class="fe-title-sub">
                <span class="fe-num">{{ number_format($stats['paid']) }}</span>{{ $stats['seats'] ? ' of ' . number_format($stats['seats']) . ' seats' : '' }} paid,
                <span class="fe-num">{{ number_format($stats['pending']) }}</span> waiting for a transfer.
                ₦<span class="fe-num">{{ number_format($stats['revenue'], 2) }}</span> received.
                <span class="fe-num">{{ number_format($stats['opt_in']) }}</span> agreed to hear about future events.
            </p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.events.orders.export', ['event' => $event] + request()->query()) }}">Download CSV</a>
    </div>

    <form method="GET" class="fe-filters" role="search">
        <div>
            <label for="f-status" class="form-label">Status</label>
            <select id="f-status" name="status" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach (['paid', 'pending', 'failed', 'cancelled', 'refunded'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach
            </select>
        </div>
        <div class="fe-filters-grow">
            <label for="f-q" class="form-label">Search</label>
            <input id="f-q" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Name, email or reference">
        </div>
        <div><button class="btn btn-sm btn-primary">Filter</button></div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Registrant</th><th>Amount</th><th>Status</th><th>Reference</th><th>When</th></tr></thead>
                <tbody>
                @forelse ($orders as $o)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $o->name ?: $o->email }}</div>
                            <small class="text-muted">{{ $o->email }}</small>
                            @if ($o->form_submission_id)<br><a class="small" href="{{ route('admin.responses.show', $o->form_submission_id) }}">Their answers</a>@endif
                        </td>
                        <td>₦{{ number_format($o->amount, 2) }}</td>
                        <td>
                            <span class="badge bg-{{ ['paid' => 'success', 'pending' => 'warning', 'failed' => 'danger', 'refunded' => 'secondary', 'cancelled' => 'secondary'][$o->status] ?? 'secondary' }}">{{ ucfirst($o->status) }}</span>
                            @if ($o->gateway_response && $o->status === 'failed')<br><small class="text-muted">{{ $o->gateway_response }}</small>@endif
                        </td>
                        <td><code>{{ $o->reference }}</code></td>
                        <td><small>{{ ($o->paid_at ?? $o->created_at)->format('j M Y, g:ia') }}</small></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-5">No registrations yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())<div class="card-footer">{{ $orders->links() }}</div>@endif
    </div>
</div>
@endsection
