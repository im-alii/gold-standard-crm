@extends('layouts.app')
@section('page-title', 'Vendor Transfer Desk')
@section('content')
<div class="alert alert-gold alert-dismissible fade show">
    <i class="bi bi-info-circle"></i> Pick a lead and an agent, then <strong>Transfer Now</strong> (agent is free) or <strong>Add to Queue</strong> (agent is busy). A fresh one-time secret is created for every transfer. @if ($twilioLive) Transfer Now dials the agent via Twilio — then call the shared DID from your phone to join the conference. @else Transfer Now reserves the agent; with no live provider connected, nothing is dialled yet (demo mode). @endif
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@if (session('secret_url'))
    <div class="alert alert-warning alert-dismissible fade show">
        <i class="bi bi-key"></i> <strong>One-time handoff link for the agent (shown once — it will not be stored):</strong><br>
        <a href="{{ session('secret_url') }}" target="_blank" rel="noopener">{{ session('secret_url') }}</a>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
<div class="card card-gold">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-telephone-outbound"></i> New transfer</h3>
    </div>
    <div class="card-body">
        @if ($canCreate)
            <form method="POST" action="{{ route('transfers.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-5 mb-3">
                        <label for="lead_id" class="form-label">Lead</label>
                        <select name="lead_id" id="lead_id" class="form-select @error('lead_id') is-invalid @enderror" required>
                            <option value="">— Select a lead —</option>
                            @foreach ($leads as $lead)
                                <option value="{{ $lead->id }}" {{ old('lead_id') == $lead->id ? 'selected' : '' }}>{{ $lead->client_name }} ({{ $lead->state }}, {{ $lead->coverage_amount }})</option>
                            @endforeach
                        </select>
                        @error('lead_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-5 mb-3">
                        <label for="agent_id" class="form-label">Agent</label>
                        <select name="agent_id" id="agent_id" class="form-select @error('agent_id') is-invalid @enderror" required>
                            <option value="">— Select an agent —</option>
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}" {{ old('agent_id') == $agent->id ? 'selected' : '' }}>{{ $agent->user?->name }} — {{ $agent->is_busy ? 'Busy' : 'Available' }} ({{ $agent->team?->name }})</option>
                            @endforeach
                        </select>
                        @error('agent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <button type="submit" name="action" value="transfer_now" class="btn btn-gold">Transfer Now</button>
                <button type="submit" name="action" value="queue" class="btn btn-outline-gold">Add to Queue</button>
            </form>
        @else
            <p class="text-muted mb-0">You can view transfers but cannot create them (needs the <code>transfers.create</code> permission).</p>
        @endif
    </div>
</div>
<div class="card card-gold">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-people"></i> Agents — live availability</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover table-striped mb-0">
            <thead><tr><th>Agent</th><th>Team</th><th>Status</th><th>Queue</th></tr></thead>
            <tbody>
                @forelse($agents as $agent)
                    <tr>
                        <td><strong>{{ $agent->user?->name }}</strong></td>
                        <td>{{ $agent->team?->name ?? '—' }}</td>
                        <td>
                            @if ($agent->is_busy)
                                <span class="badge badge-status badge-status-warning">Busy</span>
                            @else
                                <span class="badge badge-status badge-status-active">Available</span>
                            @endif
                        </td>
                        <td>{{ $agent->queue_open ? 'Open (max '.$agent->queue_capacity.')' : 'Closed' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">No agents yet.</td></tr>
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
            <thead><tr><th>ID</th><th>Lead</th><th>Agent</th><th>Status</th><th>Created</th><th></th></tr></thead>
            <tbody>
                @forelse($myTransfers as $t)
                    <tr>
                        <td>{{ $t->id }}</td>
                        <td>{{ $t->lead?->client_name }}</td>
                        <td>{{ $t->agent?->user?->name }}</td>
                        <td><span class="badge badge-status {{ $t->statusBadgeClass() }}">{{ $t->status }}</span></td>
                        <td>{{ $t->created_at }}</td>
                        <td>
                            @if (in_array($t->status, ['reserved', 'ringing', 'answered', 'joined'], true) && $canCreate)
                                <form method="POST" action="{{ route('transfers.cancel', $t) }}" class="d-inline" onsubmit="return confirm('Cancel transfer #{{ $t->id }}?')">
                                    @csrf
                                    <button type="submit" class="badge text-bg-danger rounded-pill border-0">Cancel</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">No transfers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
