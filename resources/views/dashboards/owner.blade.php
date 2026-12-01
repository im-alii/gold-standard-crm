@extends('layouts.app')
@section('page-title', 'Owner Command Center')
@section('content')
<div class="row">
    <div class="col-lg-3 col-6"><div class="small-box text-bg-primary card-gold"><div class="inner"><h3>{{ $transfersToday }}</h3><p>Transfers today</p></div></div></div>
    <div class="col-lg-3 col-6"><div class="small-box text-bg-success card-gold"><div class="inner"><h3>{{ $policiesToday }}</h3><p>Policies recorded today</p></div></div></div>
    <div class="col-lg-3 col-6"><div class="small-box text-bg-warning card-gold"><div class="inner"><h3>{{ $leadsToday }}</h3><p>Leads today</p></div></div></div>
    <div class="col-lg-3 col-6"><div class="small-box text-bg-danger card-gold"><div class="inner"><h3>{{ $openRetentionCases }}</h3><p>Open retention cases</p></div></div></div>
</div>
<div class="alert alert-info">Phase 0 shell: live calls, AP / commission KPIs and the full Command Center arrive in M1–M3. Money figures are never estimated here — projected vs actual stays separate.</div>
@endsection
