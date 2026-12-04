@extends('layouts.app')
@section('page-title', 'Retention Queue')
@section('content')
<div class="alert alert-gold alert-dismissible fade show">
    <i class="bi bi-info-circle"></i> Phase 0 shell: masked client cards, click-to-call and the chargeback rescue board arrive in M2. Full SSN / bank details are never shown.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<div class="card card-gold">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-telephone-inbound"></i> My assigned cases</h3>
        <div class="card-tools">
            <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse"><i data-lte-icon="expand" class="bi bi-plus-lg"></i><i data-lte-icon="collapse" class="bi bi-dash-lg"></i></button>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover table-striped mb-0">
            <thead><tr><th>Case</th><th>Risk</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($myCases as $c)
                    <tr>
                        <td>{{ $c->id }}</td>
                        <td><span class="badge {{ $c->risk_level === 'high' ? 'badge-status badge-status-danger' : ($c->risk_level === 'medium' ? 'badge-status badge-status-warning' : 'badge-status badge-status-active') }}">{{ $c->risk_level }}</span></td>
                        <td><span class="badge badge-status {{ $c->status === 'in_progress' ? 'badge-status-warning' : ($c->status === 'closed' ? 'badge-status-muted' : 'badge-status-info') }}">{{ $c->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">No assigned cases.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
