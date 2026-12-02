@extends('layouts.app')
@section('page-title', 'Settings')
@section('content')
<div class="card card-gold">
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
            <button type="submit" class="btn btn-gold">Save Settings</button>
        </form>
        <hr>
        <form method="POST" action="{{ route('admin.settings.test-onetime-secret') }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary">Test OneTimeSecret Connection</button>
            <span class="text-muted ms-2">Creates and immediately burns a throwaway secret.</span>
        </form>
    </div>
</div>
<div class="card card-gold">
    <div class="card-header"><h3 class="card-title">VICIdial</h3></div>
    <div class="card-body">
        <p class="text-muted">The live dialer. The API user needs user_level 8+ in VICIdial with the <code>transfer_conference</code>, <code>external_hangup</code>, <code>agent_stats</code> and <code>version</code> functions allowed (restrict it by IP in VICIdial). Values saved here override the matching <code>.env</code> values. The API password is stored encrypted and is never shown in full. Never paste credentials in chat — enter them here.</p>
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="telephony_provider" class="form-label">Telephony provider</label>
                    <select name="telephony_provider" id="telephony_provider" class="form-select @error('telephony_provider') is-invalid @enderror">
                        <option value="null" {{ old('telephony_provider', $provider) === 'null' ? 'selected' : '' }}>Demo mode (no real calls)</option>
                        <option value="vicidial" {{ old('telephony_provider', $provider) === 'vicidial' ? 'selected' : '' }}>VICIdial (live dialer)</option>
                    </select>
                    @error('telephony_provider')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @if (! $providerFromDatabase)<div class="form-text">Currently from <code>.env</code>.</div>@endif
                </div>
                <div class="col-md-6 mb-3">
                    <label for="vicidial_base_url" class="form-label">VICIdial server URL</label>
                    <input type="url" name="vicidial_base_url" id="vicidial_base_url" class="form-control @error('vicidial_base_url') is-invalid @enderror" value="{{ old('vicidial_base_url', $vicidial['base_url']) }}" maxlength="255" autocomplete="off" placeholder="https://dialer.example.com">
                    @error('vicidial_base_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if (! $vicidialFromDatabase['base_url'])<div class="form-text">Currently from <code>.env</code>.</div>@endif
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="vicidial_api_user" class="form-label">API user</label>
                    <input type="text" name="vicidial_api_user" id="vicidial_api_user" class="form-control @error('vicidial_api_user') is-invalid @enderror" value="{{ old('vicidial_api_user', $vicidial['api_user']) }}" maxlength="100" autocomplete="off">
                    @error('vicidial_api_user')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if (! $vicidialFromDatabase['api_user'])<div class="form-text">Currently from <code>.env</code>.</div>@endif
                </div>
                <div class="col-md-6 mb-3">
                    <label for="vicidial_api_pass" class="form-label">API password</label>
                    <input type="password" name="vicidial_api_pass" id="vicidial_api_pass" class="form-control @error('vicidial_api_pass') is-invalid @enderror" value="" maxlength="255" autocomplete="new-password" placeholder="{{ $vicidialHasPass ? '•••••••• — leave blank to keep the saved password' : 'Paste the API user password from VICIdial' }}">
                    @error('vicidial_api_pass')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if (! $vicidialFromDatabase['api_pass'])<div class="form-text">Currently from <code>.env</code>.</div>@endif
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="vicidial_closer_ingroup" class="form-label">Closer in-group</label>
                    <input type="text" name="vicidial_closer_ingroup" id="vicidial_closer_ingroup" class="form-control @error('vicidial_closer_ingroup') is-invalid @enderror" value="{{ old('vicidial_closer_ingroup', $vicidial['closer_ingroup']) }}" maxlength="100" autocomplete="off" placeholder="CLOSERS">
                    @error('vicidial_closer_ingroup')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">The in-group the live call is transferred to (LOCAL_CLOSER).</div>
                    @if (! $vicidialFromDatabase['closer_ingroup'])<div class="form-text">Currently from <code>.env</code>.</div>@endif
                </div>
            </div>
            <button type="submit" class="btn btn-gold">Save Settings</button>
        </form>
        <hr>
        <form method="POST" action="{{ route('admin.settings.test-vicidial') }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary">Test VICIdial Connection</button>
            <span class="text-muted ms-2">Verifies the server URL and API user against VICIdial. No call is placed.</span>
        </form>
    </div>
</div>
@endsection
