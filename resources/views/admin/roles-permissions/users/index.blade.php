@extends('layouts.app')
@section('page-title', 'Roles & Permissions')
@section('content')
@include('admin.roles-permissions._tabs', ['activeTab' => 'users'])
<div class="card card-gold">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Users</h3>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">New User</a>
    </div>
    <div class="card-body">
        <div class="row g-2 mb-3">
            <div class="col-md-3">
                <select id="role-filter" class="form-select">
                    <option value="">All roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->name }}">{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="table-responsive">
            <table id="users-table" class="table table-bordered table-hover table-striped" style="width:100%">
                <thead>
                    <tr><th>Name</th><th>Email</th><th>Roles</th><th>Status</th><th>Team</th><th>Last login</th><th>Actions</th></tr>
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
        let usersTable = $('#users-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route('admin.users.index') }}',
                data: function (d) {
                    d.role = $('#role-filter').val();
                },
            },
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            order: [[0, 'asc']],
            columns: [
                { data: 'name', name: 'name' },
                { data: 'email', name: 'email' },
                { data: 'roles', name: 'roles', orderable: false, searchable: false },
                { data: 'status', name: 'status', orderable: false, searchable: false },
                { data: 'team', name: 'team', orderable: false, searchable: false },
                { data: 'last_login_at', name: 'last_login_at' },
                { data: 'action', name: 'action', orderable: false, searchable: false },
            ],
        });

        $('#role-filter').on('change', function () {
            usersTable.ajax.reload();
        });
    });
</script>
@endpush
