<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OwnerSetting;
use App\Services\Telephony\OneTimeSecretConfig;
use App\Services\Telephony\TwilioConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class SettingsController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:settings.manage'),
        ];
    }

    public function edit(): View
    {
        $resolved = OneTimeSecretConfig::resolve();
        $twilio = TwilioConfig::resolve();

        return view('admin.settings.edit', [
            'username' => $resolved['username'],
            'hasToken' => ! empty($resolved['api_token']),
            'region' => $resolved['region'],
            'ttlSeconds' => $resolved['ttl_seconds'],
            'regions' => OneTimeSecretConfig::regions(),
            'fromDatabase' => [
                'username' => OwnerSetting::get('onetime_secret.username') !== null,
                'api_token' => OwnerSetting::get('onetime_secret.api_token') !== null,
                'region' => OwnerSetting::get('onetime_secret.region') !== null,
                'ttl_seconds' => OwnerSetting::get('onetime_secret.ttl_seconds') !== null,
            ],
            'twilio' => $twilio,
            'twilioHasToken' => ! empty($twilio['auth_token']),
            'twilioFromDatabase' => [
                'account_sid' => OwnerSetting::get('twilio.account_sid') !== null,
                'auth_token' => OwnerSetting::get('twilio.auth_token') !== null,
                'phone_number' => OwnerSetting::get('twilio.phone_number') !== null,
            ],
            'provider' => TwilioConfig::provider(),
            'providerFromDatabase' => OwnerSetting::get('telephony_provider') !== null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['nullable', 'email', 'max:255'],
            'api_token' => ['nullable', 'string', 'max:255'],
            'region' => ['sometimes', 'required', 'string', 'in:'.implode(',', OneTimeSecretConfig::REGIONS)],
            'ttl_seconds' => ['sometimes', 'required', 'integer', 'min:60', 'max:86400'],
            'twilio_account_sid' => ['nullable', 'string', 'max:255'],
            'twilio_auth_token' => ['nullable', 'string', 'max:255'],
            'twilio_phone_number' => ['nullable', 'string', 'max:30'],
            'telephony_provider' => ['sometimes', 'required', 'string', 'in:'.implode(',', TwilioConfig::PROVIDERS)],
        ]);

        // Update only the keys that were actually submitted.
        if (array_key_exists('username', $validated)) {
            OwnerSetting::set('onetime_secret.username', $validated['username']);
        }

        if (array_key_exists('region', $validated)) {
            OwnerSetting::set('onetime_secret.region', $validated['region']);
        }

        if (array_key_exists('ttl_seconds', $validated)) {
            OwnerSetting::set('onetime_secret.ttl_seconds', (string) $validated['ttl_seconds']);
        }

        // A blank token keeps the saved one (or the .env fallback when none
        // is saved yet); it never wipes a working credential by accident.
        if (! empty($validated['api_token'])) {
            OwnerSetting::set('onetime_secret.api_token', $validated['api_token']);
        }

        // Twilio credentials, same pattern: saved values override .env,
        // blank token keeps the saved one. Each form on the page posts
        // only its own section, so saving the Twilio card never touches
        // the OneTimeSecret values (and vice versa).
        if (array_key_exists('twilio_account_sid', $validated)) {
            OwnerSetting::set('twilio.account_sid', $validated['twilio_account_sid']);
        }

        if (array_key_exists('twilio_phone_number', $validated)) {
            OwnerSetting::set('twilio.phone_number', $validated['twilio_phone_number']);
        }

        if (! empty($validated['twilio_auth_token'])) {
            OwnerSetting::set('twilio.auth_token', $validated['twilio_auth_token']);
        }

        if (array_key_exists('telephony_provider', $validated)) {
            OwnerSetting::set('telephony_provider', $validated['telephony_provider']);
        }

        return redirect()->route('admin.settings.edit')
            ->with('success', 'Settings saved.');
    }

    public function testOneTimeSecret(): RedirectResponse
    {
        $resolved = OneTimeSecretConfig::resolve();

        if (empty($resolved['username']) || empty($resolved['api_token'])) {
            return redirect()->route('admin.settings.edit')
                ->with('error', 'OneTimeSecret username and API token must be set before testing.');
        }

        if (OneTimeSecretConfig::testConnection()) {
            return redirect()->route('admin.settings.edit')
                ->with('success', 'OneTimeSecret connection works ('.$resolved['region'].' region). Test secret created and burned.');
        }

        $message = 'OneTimeSecret connection failed. Check the username, API token and region.';

        if (OneTimeSecretConfig::$lastError !== null && str_contains(OneTimeSecretConfig::$lastError, 'SSL certificate')) {
            $message = 'OneTimeSecret connection failed: this server could not verify the SSL certificate (cURL error 60). Install a CA bundle (cacert.pem) in PHP and set curl.cainfo in php.ini, then try again.';
        }

        return redirect()->route('admin.settings.edit')
            ->with('error', $message);
    }

    public function testTwilio(): RedirectResponse
    {
        $resolved = TwilioConfig::resolve();

        if (empty($resolved['account_sid']) || empty($resolved['auth_token'])) {
            return redirect()->route('admin.settings.edit')
                ->with('error', 'Twilio Account SID and Auth Token must be set before testing.');
        }

        if (TwilioConfig::testConnection()) {
            return redirect()->route('admin.settings.edit')
                ->with('success', 'Twilio connection works (Account SID verified).');
        }

        $message = 'Twilio connection failed. Check the Account SID and Auth Token.';

        if (TwilioConfig::$lastError !== null && str_contains(TwilioConfig::$lastError, 'SSL certificate')) {
            $message = 'Twilio connection failed: this server could not verify the SSL certificate (cURL error 60). Install a CA bundle (cacert.pem) in PHP and set curl.cainfo in php.ini, then try again.';
        }

        return redirect()->route('admin.settings.edit')
            ->with('error', $message);
    }
}
