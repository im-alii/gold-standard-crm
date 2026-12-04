<div class="row">
    <div class="col-md-6 mb-3">
        <label for="ip_address" class="form-label">IP Address</label>
        <input type="text" name="ip_address" id="ip_address" class="form-control @error('ip_address') is-invalid @enderror" value="{{ old('ip_address', $allowedIp?->ip_address) }}" placeholder="203.0.113.10" required>
        <div class="form-text">A single IPv4 or IPv6 address. Only logins from this exact address are allowed.</div>
        @error('ip_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label for="label" class="form-label">Label (optional)</label>
        <input type="text" name="label" id="label" class="form-control @error('label') is-invalid @enderror" value="{{ old('label', $allowedIp?->label) }}" maxlength="255" placeholder="Office, Bonn, Home…">
        @error('label')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <div class="form-check mt-4">
            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $allowedIp?->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label" for="is_active">Active (an inactive IP cannot log in)</label>
        </div>
    </div>
</div>
