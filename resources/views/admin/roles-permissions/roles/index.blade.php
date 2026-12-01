@extends('layouts.app')
@section('page-title', 'Roles & Permissions')
@section('content')
@include('admin.roles-permissions._tabs', ['activeTab' => 'roles'])
<div class="card card-gold">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Roles</h3>
        <a href="{{ route('admin.roles.create') }}" class="btn btn-primary btn-sm">New Role</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="roles-table" class="table table-bordered table-hover table-striped" style="width:100%">
                <thead>
                    <tr><th>Name</th><th>Guard</th><th>Users</th><th>Permissions</th><th>Created</th><th>Actions</th></tr>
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
        $('#roles-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ route('admin.roles.index') }}',
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            order: [[0, 'asc']],
            columns: [
                { data: 'name', name: 'name' },
                { data: 'guard_name', name: 'guard_name' },
                { data: 'users_count', name: 'users_count', searchable: false },
                { data: 'permissions_count', name: 'permissions_count', searchable: false },
                { data: 'created_at', name: 'created_at' },
                { data: 'action', name: 'action', orderable: false, searchable: false },
            ],
        });
    });
</script>
@endpush
