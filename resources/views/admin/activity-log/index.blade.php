@extends('layouts.app')
@section('page-title', 'Activity Log')
@section('content')
<div class="card card-gold card-outline shadow">
    <div class="card-header">
        <h3 class="card-title">Activity Log</h3>
    </div>
    <div class="card-body">
        <p class="text-muted">Every login, recorded the moment it happens — IP address, browser, city, country, location and login time. By default the last 30 days are shown; change the dates (or clear them for all time) and filter.</p>
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label for="filter-user" class="form-label">User</label>
                <select id="filter-user" class="form-select">
                    <option value="">All users</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="filter-from" class="form-label">From</label>
                <input type="date" id="filter-from" class="form-control" value="{{ $defaultFrom }}">
            </div>
            <div class="col-md-3">
                <label for="filter-to" class="form-label">To</label>
                <input type="date" id="filter-to" class="form-control" value="{{ $defaultTo }}">
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="button" id="filter-apply" class="btn btn-gold">Filter</button>
                <button type="button" id="filter-clear" class="btn btn-outline-gold">All Time</button>
            </div>
        </div>
        <div class="table-responsive">
            <table id="activity-log-table" class="table table-bordered table-hover table-striped" style="width:100%">
                <thead>
                    <tr><th>User</th><th>IP Address</th><th>Browser</th><th>City</th><th>Country</th><th>Location</th><th>Login Time</th></tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2/css/dataTables.bootstrap5.min.css">
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net@2/js/dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2/js/dataTables.bootstrap5.min.js"></script>
<script>
    $(function () {
        var table = $('#activity-log-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route('admin.activity-log.index') }}',
                data: function (d) {
                    d.user_id = $('#filter-user').val();
                    d.from = $('#filter-from').val();
                    d.to = $('#filter-to').val();
                }
            },
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            order: [[6, 'desc']],
            columns: [
                { data: 'user', name: 'user', orderable: false, searchable: false },
                { data: 'ip_address', name: 'ip_address' },
                { data: 'browser', name: 'browser', orderable: false, searchable: false },
                { data: 'city', name: 'city' },
                { data: 'country', name: 'country' },
                { data: 'location', name: 'location', orderable: false, searchable: false },
                { data: 'created_at', name: 'created_at' },
            ],
        });

        $('#filter-apply').on('click', function () { table.ajax.reload(); });
        $('#filter-clear').on('click', function () {
            $('#filter-user').val('');
            $('#filter-from').val('');
            $('#filter-to').val('');
            table.ajax.reload();
        });
    });
</script>
@endpush
