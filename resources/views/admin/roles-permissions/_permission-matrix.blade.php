{{-- Checkbox matrix grouped by permission prefix. Expects $groupedPermissions and $selected (array of names).
     Responsive grid: 3 group cards per row on large screens, 2 on medium, full width on small. --}}
<div class="row">
@foreach ($groupedPermissions as $group => $permissions)
    <div class="col-lg-4 col-md-6 col-12 mb-3">
        <div class="card card-primary card-outline shadow">
            <div class="card-header flex-wrap py-2">
                <h3 class="card-title text-capitalize fw-bold">{{ $group }}</h3>
                <div class="card-tools">
                    <span class="badge text-bg-secondary me-2">{{ $permissions->count() }}</span>
                    <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse"><i data-lte-icon="expand" class="bi bi-plus-lg"></i><i data-lte-icon="collapse" class="bi bi-dash-lg"></i></button>
                </div>
            </div>
            <div class="card-body">
                @foreach ($permissions as $permission)
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                               id="perm-{{ $permission->id }}"
                               {{ in_array($permission->name, $selected ?? [], true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="perm-{{ $permission->id }}">{{ $permission->name }}</label>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endforeach
</div>
