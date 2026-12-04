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
<div class="card card-primary card-outline shadow">
    <div class="card-header"><h3 class="card-title">Twilio</h3></div>
    <div class="card-body">
        <p class="text-muted">Account SID + Auth Token from the Twilio Console, and the Twilio phone number that acts as the shared DID. Values saved here override the matching <code>.env</code> values. The Auth Token is stored encrypted and is never shown in full. Never paste credentials in chat — enter them here.</p>
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="telephony_provider" class="form-label">Telephony provider</label>
                    <select name="telephony_provider" id="telephony_provider" class="form-select">
                        <option value="null" {{ old('telephony_provider', $provider) === 'null' ? 'selected' : '' }}>Demo mode — no live calls</option>
                        <option value="twilio" {{ old('telephony_provider', $provider) === 'twilio' ? 'selected' : '' }}>Twilio — live warm transfers</option>
                    </select>
                    @error('telephony_provider')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @if (! $providerFromDatabase)<div class="form-text">Currently from <code>.env</code> (TELEPHONY_PROVIDER).</div>@endif
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="twilio_account_sid" class="form-label">Account SID</label>
                    <input type="text" name="twilio_account_sid" id="twilio_account_sid" class="form-control @error('twilio_account_sid') is-invalid @enderror" value="{{ old('twilio_account_sid', $twilio['account_sid']) }}" maxlength="255" autocomplete="off">
                    @error('twilio_account_sid')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if (! $twilioFromDatabase['account_sid'])<div class="form-text">Currently from <code>.env</code>.</div>@endif
                </div>
                <div class="col-md-6 mb-3">
                    <label for="twilio_auth_token" class="form-label">Auth Token</label>
                    <input type="password" name="twilio_auth_token" id="twilio_auth_token" class="form-control @error('twilio_auth_token') is-invalid @enderror" value="" maxlength="255" autocomplete="new-password" placeholder="{{ $twilioHasToken ? '•••••••• — leave blank to keep the saved token' : 'Paste the Auth Token from the Twilio Console' }}">
                    @error('twilio_auth_token')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if (! $twilioFromDatabase['auth_token'])<div class="form-text">Currently from <code>.env</code>.</div>@endif
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="twilio_phone_number" class="form-label">Twilio phone number (shared DID)</label>
                    <input type="text" name="twilio_phone_number" id="twilio_phone_number" class="form-control @error('twilio_phone_number') is-invalid @enderror" value="{{ old('twilio_phone_number', $twilio['phone_number']) }}" maxlength="30" autocomplete="off" placeholder="+1...">
                    @error('twilio_phone_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if (! $twilioFromDatabase['phone_number'])<div class="form-text">Currently from <code>.env</code>.</div>@endif
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Webhook base URL</label>
                    <input type="text" class="form-control" value="{{ config('telephony.webhook_base_url') }}" disabled>
                    <div class="form-text">Twilio calls back here. Set TELEPHONY_WEBHOOK_BASE_URL to a public URL (ngrok while demoing locally); otherwise APP_URL is used.</div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Save Settings</button>
        </form>
        <hr>
        <form method="POST" action="{{ route('admin.settings.test-twilio') }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary">Test Twilio Connection</button>
            <span class="text-muted ms-2">Verifies the Account SID and Auth Token against Twilio. No call is placed.</span>
        </form>
    </div>
</div>
@endsection
