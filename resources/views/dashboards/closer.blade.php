@extends('layouts.app')
@section('page-title', 'Closer Workstation')
@section('content')
<div class="alert alert-info">Phase 0 shell: incoming call pop-up, live softphone and Record Submitted Policy arrive in M1–M2.</div>
<div class="card card-gold"><div class="card-header"><h3 class="card-title">My recent transfers</h3></div>
<div class="card-body p-0"><table class="table table-striped mb-0">
<thead><tr><th>ID</th><th>Status</th><th>Created</th></tr></thead>
<tbody>@forelse($myTransfers as $t)<tr><td>{{ $t->id }}</td><td>{{ $t->status }}</td><td>{{ $t->created_at }}</td></tr>@empty<tr><td colspan="3" class="text-center">No calls yet.</td></tr>@endforelse</tbody>
</table></div></div>
<div class="card card-gold"><div class="card-header"><h3 class="card-title">My policies</h3></div>
<div class="card-body p-0"><table class="table table-striped mb-0">
<thead><tr><th>ID</th><th>Carrier</th><th>AP</th><th>Status</th></tr></thead>
<tbody>@forelse($myPolicies as $p)<tr><td>{{ $p->id }}</td><td>{{ $p->carrier_name }}</td><td>{{ $p->calculated_ap }}</td><td>{{ $p->policy_status }}</td></tr>@empty<tr><td colspan="4" class="text-center">No policies yet.</td></tr>@endforelse</tbody>
</table></div></div>
@endsection
