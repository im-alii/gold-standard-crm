{{-- Checkbox matrix grouped by permission prefix. Expects $groupedPermissions and $selected (array of names). --}}
@foreach ($groupedPermissions as $group => $permissions)
    <div class="card mb-3">
        <div class="card-header text-capitalize"><strong>{{ $group }}</strong></div>
        <div class="card-body">
            <div class="row">
                @foreach ($permissions as $permission)
                    <div class="col-md-4 mb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                                   id="perm-{{ $permission->id }}"
                                   {{ in_array($permission->name, $selected ?? [], true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="perm-{{ $permission->id }}">{{ $permission->name }}</label>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endforeach
