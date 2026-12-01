@extends('layouts.app')
@section('page-title', 'Retention Queue')
@section('content')
<div class="alert alert-info">Phase 0 shell: masked client cards, click-to-call and the chargeback rescue board arrive in M2. Full SSN / bank details are never shown.</div>
<div class="card card-gold"><div class="card-header"><h3 class="card-title">My assigned cases</h3></div>
<div class="card-body p-0"><table class="table table-striped mb-0">
<thead><tr><th>Case</th><th>Risk</th><th>Status</th></tr></thead>
<tbody>@forelse($myCases as $c)<tr><td>{{ $c->id }}</td><td>{{ $c->risk_level }}</td><td>{{ $c->status }}</td></tr>@empty<tr><td colspan="3" class="text-center">No assigned cases.</td></tr>@endforelse</tbody>
</table></div></div>
@endsection
