@extends('layouts.app')
@section('page-title', 'Vendor Transfer Desk')
@section('content')
<div class="alert alert-info">Phase 0 shell: intake form, state-filtered eligible agents and Transfer Now / Add to Queue arrive in M1, after the M0 telephony proof.</div>
<div class="card card-gold"><div class="card-header"><h3 class="card-title">My recent leads</h3></div>
<div class="card-body p-0"><table class="table table-striped mb-0">
<thead><tr><th>Client</th><th>State</th><th>Coverage</th><th>Status</th></tr></thead>
<tbody>@forelse($myLeads as $lead)<tr><td>{{ $lead->client_name }}</td><td>{{ $lead->state }}</td><td>{{ $lead->coverage_amount }}</td><td>{{ $lead->status }}</td></tr>@empty<tr><td colspan="4" class="text-center">No leads yet.</td></tr>@endforelse</tbody>
</table></div></div>
<div class="card card-gold"><div class="card-header"><h3 class="card-title">My recent transfers</h3></div>
<div class="card-body p-0"><table class="table table-striped mb-0">
<thead><tr><th>ID</th><th>Status</th><th>Created</th></tr></thead>
<tbody>@forelse($myTransfers as $t)<tr><td>{{ $t->id }}</td><td>{{ $t->status }}</td><td>{{ $t->created_at }}</td></tr>@empty<tr><td colspan="3" class="text-center">No transfers yet.</td></tr>@endforelse</tbody>
</table></div></div>
@endsection
