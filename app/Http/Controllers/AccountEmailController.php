<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The two account emails: "forgot password" and "confirm your email address".
 * The mail texts are in AppServiceProvider (resources/views/emails/action*.blade.php).
 */
class AccountEmailController extends Controller
{
    /** GET /lupa-sandi */
    public function forgot(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * POST /lupa-sandi. The answer is the same whether or not the address has an account,
     * so the form cannot be used to find out who is registered. Admin accounts never get
     * a reset link: their password is set on the server (php artisan user:password).
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email|max:255'], ...AuthController::validationTexts());

        $user = User::where('email', $data['email'])->first();
        if ($user && ! $user->isAdmin()) {
            try {
                Password::sendResetLink(['email' => $user->email]);
            } catch (\Throwable $e) {
                report($e); // mail server down: the visitor still gets the neutral answer
            }
        }

        return back()->with('success', __('Kalau email itu terdaftar, tautan untuk mengganti kata sandi sudah kami kirim. Cek kotak masuk dan folder spam.'));
    }

    /** GET /reset-sandi/{token}?email= */
    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    /**
     * POST /reset-sandi. A new password signs out every other browser, the chat and the app
     * (sso_version), and counts as proof of the inbox, so the address becomes verified.
     */
    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token'    => 'required|string',
            'email'    => 'required|email|max:255',
            'password' => 'required|string|min:8|confirmed',
        ], ...AuthController::validationTexts());

        $status = Password::reset($data + ['password_confirmation' => $request->input('password_confirmation')], function (User $user, string $password) {
            if ($user->isAdmin()) {
                abort(403);
            }
            $user->forceFill([
                'password'          => Hash::make($password),
                'remember_token'    => Str::random(60),
                'sso_version'       => (int) $user->sso_version + 1,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput(['email' => $data['email']])
                ->withErrors(['email' => __('Tautan ini tidak berlaku lagi. Minta tautan baru.')]);
        }

        return redirect()->route('login')->with('success', __('Kata sandi diganti. Masuk dengan kata sandi baru.'));
    }

    /**
     * GET /email/verifikasi/{id}/{hash} (signed link from the email). Works without being
     * signed in, so the link can be opened on another device than the one that registered.
     */
    public function verify(int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->route(Auth::check() ? 'settings' : 'login')->with('success', __('Email kamu sudah diverifikasi.'));
    }

    /** POST /email/verifikasi/kirim: send the link again (signed-in account, from Settings). */
    public function resendVerification(Request $request): RedirectResponse
    {
        $user = $request->user();
        $to = redirect()->to(route('settings') . '#profile');

        if ($user->hasVerifiedEmail()) {
            return $to->with('success', __('Email kamu sudah diverifikasi.'));
        }
        $user->sendEmailVerificationNotification();

        return $to->with('success', __('Email verifikasi dikirim ke :email. Cek kotak masuk dan folder spam.', ['email' => $user->email]));
    }
}
