@extends('layouts.app')
@section('page-title', 'Owner Command Center')
@section('content')
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box text-bg-primary">
            <div class="inner"><h3>{{ $transfersToday }}</h3><p>Transfers today</p></div>
            <div class="small-box-icon"><i class="bi bi-telephone-outbound"></i></div>
            <a href="#" class="small-box-footer">Live calls <i class="bi bi-arrow-right-circle"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box text-bg-success">
            <div class="inner"><h3>{{ $policiesToday }}</h3><p>Policies recorded today</p></div>
            <div class="small-box-icon"><i class="bi bi-file-earmark-text"></i></div>
            <a href="#" class="small-box-footer">Policies <i class="bi bi-arrow-right-circle"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box text-bg-warning">
            <div class="inner"><h3>{{ $leadsToday }}</h3><p>Leads today</p></div>
            <div class="small-box-icon"><i class="bi bi-people"></i></div>
            <a href="#" class="small-box-footer">Leads <i class="bi bi-arrow-right-circle"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box text-bg-danger">
            <div class="inner"><h3>{{ $openRetentionCases }}</h3><p>Open retention cases</p></div>
            <div class="small-box-icon"><i class="bi bi-telephone-inbound"></i></div>
            <a href="#" class="small-box-footer">Retention <i class="bi bi-arrow-right-circle"></i></a>
        </div>
    </div>
</div>
<div class="card card-gold">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-info-circle"></i> Command Center</h3>
        <div class="card-tools">
            <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse"><i data-lte-icon="expand" class="bi bi-plus-lg"></i><i data-lte-icon="collapse" class="bi bi-dash-lg"></i></button>
        </div>
    </div>
    <div class="card-body">
        <p class="mb-0">Phase 0 shell: live calls, AP / commission KPIs and the full Command Center arrive in M1–M3. Money figures are never estimated here — projected vs actual stays separate.</p>
    </div>
</div>
@endsection
