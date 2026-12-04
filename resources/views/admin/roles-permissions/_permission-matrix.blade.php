{{-- Checkbox matrix grouped by permission prefix. Expects $groupedPermissions and $selected (array of names).
     Responsive grid: 3 group cards per row on large screens, 2 on medium, full width on small. --}}
<div class="row">
@foreach ($groupedPermissions as $group => $permissions)
    <div class="col-lg-4 col-md-6 col-12 mb-3">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong class="text-capitalize">{{ $group }}</strong>
                <span class="badge text-bg-secondary">{{ $permissions->count() }}</span>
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
