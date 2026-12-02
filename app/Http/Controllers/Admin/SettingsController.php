<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OwnerSetting;
use App\Services\Telephony\OneTimeSecretConfig;
use App\Services\Telephony\VicidialConfig;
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
        $vicidial = VicidialConfig::resolve();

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
            'vicidial' => $vicidial,
            'vicidialHasPass' => ! empty($vicidial['api_pass']),
            'vicidialFromDatabase' => [
                'base_url' => OwnerSetting::get('vicidial.base_url') !== null,
                'api_user' => OwnerSetting::get('vicidial.api_user') !== null,
                'api_pass' => OwnerSetting::get('vicidial.api_pass') !== null,
                'closer_ingroup' => OwnerSetting::get('vicidial.closer_ingroup') !== null,
            ],
            'provider' => VicidialConfig::provider(),
            'providerFromDatabase' => OwnerSetting::get('telephony_provider') !== null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['nullable', 'email', 'max:255'],
            'api_token' => ['nullable', 'string', 'max:255'],
            // 'sometimes': the page has two forms (OneTimeSecret and
            // VICIdial); each posts only its own section.
            'region' => ['sometimes', 'required', 'string', 'in:'.implode(',', OneTimeSecretConfig::REGIONS)],
            'ttl_seconds' => ['sometimes', 'required', 'integer', 'min:60', 'max:86400'],
            'vicidial_base_url' => ['nullable', 'url', 'max:255'],
            'vicidial_api_user' => ['nullable', 'string', 'max:100'],
            'vicidial_api_pass' => ['nullable', 'string', 'max:255'],
            'vicidial_closer_ingroup' => ['nullable', 'string', 'max:100'],
            'telephony_provider' => ['sometimes', 'required', 'string', 'in:'.implode(',', VicidialConfig::PROVIDERS)],
        ]);

        // Each form on the page posts only its own section: update only
        // the keys that were actually submitted, so saving the VICIdial
        // card never touches the OneTimeSecret values (and vice versa).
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

        // VICIdial settings, same pattern: saved values override .env,
        // blank password keeps the saved one.
        if (array_key_exists('vicidial_base_url', $validated)) {
            OwnerSetting::set('vicidial.base_url', $validated['vicidial_base_url']);
        }

        if (array_key_exists('vicidial_api_user', $validated)) {
            OwnerSetting::set('vicidial.api_user', $validated['vicidial_api_user']);
        }

        if (array_key_exists('vicidial_closer_ingroup', $validated)) {
            OwnerSetting::set('vicidial.closer_ingroup', $validated['vicidial_closer_ingroup']);
        }

        if (! empty($validated['vicidial_api_pass'])) {
            OwnerSetting::set('vicidial.api_pass', $validated['vicidial_api_pass']);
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

    public function testVicidial(): RedirectResponse
    {
        $resolved = VicidialConfig::resolve();

        if (empty($resolved['base_url']) || empty($resolved['api_user']) || empty($resolved['api_pass'])) {
            return redirect()->route('admin.settings.edit')
                ->with('error', 'VICIdial server URL, API user and API password must be set before testing.');
        }

        if (VicidialConfig::testConnection()) {
            return redirect()->route('admin.settings.edit')
                ->with('success', 'VICIdial connection works (server version verified).');
        }

        $message = 'VICIdial connection failed. Check the server URL, API user and API password, and that the API user has the version function allowed.';

        if (VicidialConfig::$lastError !== null && str_contains(VicidialConfig::$lastError, 'SSL certificate')) {
            $message = 'VICIdial connection failed: this server could not verify the SSL certificate (cURL error 60). Install a CA bundle (cacert.pem) in PHP and set curl.cainfo in php.ini, then try again.';
        }

        return redirect()->route('admin.settings.edit')
            ->with('error', $message);
    }
}
