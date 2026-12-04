@extends('layouts.app')
@section('page-title', 'Settings')
@section('content')
<div class="card card-primary card-outline shadow">
    <div class="card-header"><h3 class="card-title">OneTimeSecret</h3></div>
    <div class="card-body">
        <p class="text-muted">One fresh secret is created per transfer. Values saved here override the matching <code>.env</code> values, so switching accounts (test now, company later) needs no <code>.env</code> edit. The API token is stored encrypted and is never shown in full.</p>
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="username" class="form-label">Username (account email)</label>
                    <input type="email" name="username" id="username" class="form-control @error('username') is-invalid @enderror" value="{{ old('username', $username) }}" maxlength="255" autocomplete="off">
                    @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if (! $fromDatabase['username'])<div class="form-text">Currently from <code>.env</code>.</div>@endif
                </div>
                <div class="col-md-6 mb-3">
                    <label for="api_token" class="form-label">API token</label>
                    <input type="password" name="api_token" id="api_token" class="form-control @error('api_token') is-invalid @enderror" value="" maxlength="255" autocomplete="new-password" placeholder="{{ $hasToken ? '•••••••• — leave blank to keep the saved token' : 'Paste the API token from OneTimeSecret settings' }}">
                    @error('api_token')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if (! $fromDatabase['api_token'])<div class="form-text">Currently from <code>.env</code>.</div>@endif
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="region" class="form-label">Region</label>
                    <select name="region" id="region" class="form-select @error('region') is-invalid @enderror">
                        @foreach ($regions as $code => $label)
                            <option value="{{ $code }}" {{ old('region', $region) === $code ? 'selected' : '' }}>{{ $label }} ({{ $code }})</option>
                        @endforeach
                    </select>
                    @error('region')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @if (! $fromDatabase['region'])<div class="form-text">Currently from <code>.env</code>.</div>@endif
                </div>
                <div class="col-md-6 mb-3">
                    <label for="ttl_seconds" class="form-label">Secret lifetime (seconds)</label>
                    <input type="number" name="ttl_seconds" id="ttl_seconds" class="form-control @error('ttl_seconds') is-invalid @enderror" value="{{ old('ttl_seconds', $ttlSeconds) }}" min="60" max="86400" required>
                    @error('ttl_seconds')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if (! $fromDatabase['ttl_seconds'])<div class="form-text">Currently from <code>.env</code>.</div>@endif
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Save Settings</button>
        </form>
        <hr>
        <form method="POST" action="{{ route('admin.settings.test-onetime-secret') }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary">Test OneTimeSecret Connection</button>
            <span class="text-muted ms-2">Creates and immediately burns a throwaway secret.</span>
        </form>
    </div>
</div>
@endsection
