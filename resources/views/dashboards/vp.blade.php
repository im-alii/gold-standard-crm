@extends('layouts.app')
@section('page-title', 'VP Team Desk')
@section('content')
<div class="alert alert-info">Phase 0 shell: team production, team retention and your authorised compensation arrive in M2–M3. You only ever see your own team.</div>
<div class="card card-gold"><div class="card-header"><h3 class="card-title">Team policies</h3></div>
<div class="card-body p-0"><table class="table table-striped mb-0">
<thead><tr><th>ID</th><th>Carrier</th><th>AP</th><th>Status</th></tr></thead>
<tbody>@forelse($teamPolicies as $p)<tr><td>{{ $p->id }}</td><td>{{ $p->carrier_name }}</td><td>{{ $p->calculated_ap }}</td><td>{{ $p->policy_status }}</td></tr>@empty<tr><td colspan="4" class="text-center">No team policies yet.</td></tr>@endforelse</tbody>
</table></div></div>
@endsection
