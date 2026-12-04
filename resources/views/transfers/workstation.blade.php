@extends('layouts.app')
@section('page-title', 'Closer Workstation')
@section('content')
@if ($activeTransfer)
    <div class="card card-gold">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-telephone-inbound"></i> Incoming call — screen-pop</h3>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Client</dt>
                <dd class="col-sm-9"><strong>{{ $activeTransfer->lead?->client_name }}</strong> ({{ $activeTransfer->lead?->state }})</dd>
                <dt class="col-sm-3">Callback</dt>
                <dd class="col-sm-9">{{ $activeTransfer->lead?->callback_number ?? '—' }}</dd>
                <dt class="col-sm-3">Coverage</dt>
                <dd class="col-sm-9">{{ $activeTransfer->lead?->coverage_amount }}</dd>
                <dt class="col-sm-3">Vendor</dt>
                <dd class="col-sm-9">{{ $activeTransfer->vendor?->name }}</dd>
                <dt class="col-sm-3">Call status</dt>
                <dd class="col-sm-9"><span class="badge badge-status {{ $activeTransfer->statusBadgeClass() }}">{{ $activeTransfer->status }}</span></dd>
                <dt class="col-sm-3">Handoff secret</dt>
                <dd class="col-sm-9">
                    @if ($activeTransfer->oneTimeSecretRecord)
                        @if ($activeTransfer->oneTimeSecretRecord->isRedeemed())
                            <span class="badge text-bg-secondary">Redeemed</span>
                        @else
                            <span class="badge badge-status badge-status-active">Fresh secret created — expires {{ $activeTransfer->oneTimeSecretRecord->expires_at }}</span>
                        @endif
                    @else
                        <span class="text-muted">No secret (OneTimeSecret not configured).</span>
                    @endif
                </dd>
            </dl>
        </div>
    </div>
@else
    <div class="alert alert-gold alert-dismissible fade show">
        <i class="bi bi-info-circle"></i> No live call right now. When a vendor transfers a lead to you, the client details appear here.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
<div class="card card-gold">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-list-ol"></i> My queue (FIFO)</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover table-striped mb-0">
            <thead><tr><th>#</th><th>Lead</th><th>Vendor</th><th>Waiting since</th></tr></thead>
            <tbody>
                @forelse($queue as $entry)
                    <tr>
                        <td><span class="badge text-bg-gold">{{ $entry->position }}</span></td>
                        <td><strong>{{ $entry->transfer?->lead?->client_name }}</strong> ({{ $entry->transfer?->lead?->state }})</td>
                        <td>{{ $entry->transfer?->vendor?->name }}</td>
                        <td>{{ $entry->enqueued_at }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">Queue is empty.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="card card-gold">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-clock-history"></i> My recent transfers</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover table-striped mb-0">
            <thead><tr><th>ID</th><th>Lead</th><th>Vendor</th><th>Status</th><th>Created</th></tr></thead>
            <tbody>
                @forelse($myTransfers as $t)
                    <tr>
                        <td>{{ $t->id }}</td>
                        <td>{{ $t->lead?->client_name }}</td>
                        <td>{{ $t->vendor?->name }}</td>
                        <td><span class="badge badge-status {{ $t->statusBadgeClass() }}">{{ $t->status }}</span></td>
                        <td>{{ $t->created_at }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No transfers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
