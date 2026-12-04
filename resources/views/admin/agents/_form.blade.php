<div class="row">
    <div class="col-md-6 mb-3">
        <label for="user_id" class="form-label">User (LOA role)</label>
        @if ($agent)
            <input type="text" class="form-control" value="{{ $agent->user?->name }} ({{ $agent->user?->email }})" disabled>
            <div class="form-text">The linked user cannot be changed. Delete and re-add the agent to link a different user.</div>
        @else
            <select name="user_id" id="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                <option value="">— Select an LOA user —</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" {{ (string) old('user_id') === (string) $user->id ? 'selected' : '' }}>{{ $user->name }}{{ $user->phone ? ' ('.$user->phone.')' : '' }}</option>
                @endforeach
            </select>
            @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="team_id" class="form-label">Team (optional)</label>
        <select name="team_id" id="team_id" class="form-select @error('team_id') is-invalid @enderror">
            <option value="">— No team —</option>
            @foreach ($teams as $team)
                <option value="{{ $team->id }}" {{ (string) old('team_id', $agent?->team_id) === (string) $team->id ? 'selected' : '' }}>{{ $team->name }}</option>
            @endforeach
        </select>
        @error('team_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label for="phone" class="form-label">Phone</label>
        <input type="tel" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $agent?->user?->phone) }}" maxlength="30" placeholder="+1 555 010 1234">
        <div class="form-text">Twilio dials this number for warm transfers. Leave blank to keep the saved number.</div>
        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label for="status" class="form-label">Status</label>
        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" {{ old('status', $agent?->status ?? 'Available') === $status ? 'selected' : '' }}>{{ $status }}</option>
            @endforeach
        </select>
        <div class="form-text">Anything but Available reads as Busy on the Transfer Desk.</div>
        @error('status')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <div class="form-check mt-4">
            <input class="form-check-input" type="checkbox" name="queue_open" id="queue_open" value="1" {{ old('queue_open', $agent?->queue_open ?? true) ? 'checked' : '' }}>
            <label class="form-check-label" for="queue_open">Queue open (vendors can queue calls behind this agent)</label>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <label for="queue_capacity" class="form-label">Queue capacity</label>
        <input type="number" name="queue_capacity" id="queue_capacity" class="form-control @error('queue_capacity') is-invalid @enderror" value="{{ old('queue_capacity', $agent?->queue_capacity ?? 2) }}" min="1" max="10" required>
        @error('queue_capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
