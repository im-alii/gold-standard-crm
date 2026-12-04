<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AllowedIp;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    use ResetsPasswords;

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Reset the given user's password, keeping the plain-text copy in sync.
     */
    protected function resetPassword($user, $password)
    {
        // The IP whitelist also gates the password-reset auto-login, or
        // the login form's restriction could be bypassed with a reset link.
        // Checked first: a blocked IP changes nothing and the token stays valid.
        if (! AllowedIp::allowsIp(request()->ip())) {
            throw ValidationException::withMessages([
                'email' => ['Login is not allowed from this IP address. Please contact the owner.'],
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'password_text' => $password,
            'remember_token' => Str::random(60),
        ])->save();

        event(new PasswordReset($user));

        $this->guard()->login($user);
    }
}
