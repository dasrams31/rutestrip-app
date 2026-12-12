<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\SsoService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * "Masuk dengan Google" (docs/GOOGLE-LOGIN.md): the OAuth 2.0 authorization code flow
 * against Google, written with the HTTP client so no package is needed.
 *
 * Off until GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET are set: the buttons are hidden
 * and both routes answer 404. The callback address is this host's /auth/google/callback,
 * so every host people sign in on has to be listed in the Google Cloud console.
 *
 * A Google account is matched by its Google id, then by its (Google-verified) email;
 * otherwise a new user account is made. Admin accounts keep signing in with a password.
 */
class GoogleAuthController extends Controller
{
    private const AUTH_URL  = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const USER_URL  = 'https://openidconnect.googleapis.com/v1/userinfo';

    private const APP_CACHE        = 'google_app:';
    private const APP_CODE_SECONDS = 120;

    public function __construct(private SsoService $sso)
    {
    }

    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    /**
     * GET /auth/google: send the visitor to Google's consent page.
     *
     * The Android app opens this in the phone's browser with ?app=<challenge>, where the
     * challenge is base64url(sha256(verifier)) of a secret the app keeps. The callback then
     * hands a one-time code back to the app through the rutestrip:// link, and only the
     * app that holds the verifier can swap it for a token (appClaim).
     */
    public function redirect(Request $request): RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        $challenge = $request->query('app');
        if (is_string($challenge) && preg_match('/^[A-Za-z0-9_-]{43}$/', $challenge)) {
            $request->session()->put('google_app_challenge', $challenge);
        } else {
            $request->session()->forget('google_app_challenge');
            if (Auth::check()) {
                return redirect()->route('user.dashboard');
            }
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        return redirect()->away(self::AUTH_URL . '?' . http_build_query([
            'client_id'     => config('services.google.client_id'),
            'redirect_uri'  => route('auth.google.callback'),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'prompt'        => 'select_account',
        ]));
    }

    /** GET /auth/google/callback?code=&state= */
    public function callback(Request $request): RedirectResponse|View
    {
        abort_unless(self::enabled(), 404);

        $challenge = $request->session()->pull('google_app_challenge');
        if (! is_string($challenge) && Auth::check()) {
            return redirect()->route('user.dashboard');
        }

        $state = $request->session()->pull('google_oauth_state');
        $code  = $request->query('code');
        if (! is_string($state) || ! is_string($code) || $code === '' || ! hash_equals($state, (string) $request->query('state'))) {
            // Also the visitor who pressed "Batal" on Google's page (error=access_denied).
            return $this->failed(__('Masuk dengan Google dibatalkan atau sudah kedaluwarsa. Coba lagi.'));
        }

        $profile = $this->profile($code);
        if ($profile === null) {
            return $this->failed(__('Google tidak bisa dihubungi. Coba lagi sebentar lagi, atau masuk dengan email dan kata sandi.'));
        }
        if (! $profile['verified']) {
            return $this->failed(__('Alamat email di akun Google itu belum terverifikasi, jadi belum bisa dipakai untuk masuk.'));
        }

        $user = User::where('google_id', $profile['id'])->first()
            ?? User::where('email', $profile['email'])->first();

        if ($user?->isAdmin()) {
            return redirect()->route('admin.login')
                ->withErrors(['email' => __('Akun admin masuk dengan email dan kata sandi.')]);
        }

        $created = false;
        if (! $user) {
            $user = new User([
                'name'     => $profile['name'],
                'email'    => $profile['email'],
                // Nobody knows this password: the account signs in through Google until one is set.
                'password' => Hash::make(Str::random(48)),
                'role'     => 'user',
                'locale'   => $this->sso->normalizeLocale(app()->getLocale()),
            ]);
            $user->forceFill(['google_id' => $profile['id'], 'email_verified_at' => now()])->save();
            event(new Registered($user));
            $created = true;
        } elseif ($user->google_id !== $profile['id']) {
            $user->forceFill(['google_id' => $profile['id']])->save();
        }

        if (is_string($challenge)) {
            // For the app: this browser is not signed in. The code works once, for two minutes,
            // and only together with the verifier behind the challenge.
            $code = Str::random(48);
            Cache::put(self::APP_CACHE . hash('sha256', $code), ['user' => $user->id, 'challenge' => $challenge], self::APP_CODE_SECONDS);

            return view('auth.google-app', ['link' => 'rutestrip://auth/google?code=' . $code, 'name' => $user->name]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        Cookie::queue($this->sso->cookie($user));

        return redirect()->intended(route('user.dashboard'))->with('success', $created
            ? __('account.register.success', ['name' => $user->name])
            : __('account.login.welcome', ['name' => $user->name]));
    }

    /** GET /api/v1/auth/google: tells the app whether to show its Google button. */
    public function appStatus(): JsonResponse
    {
        return response()->json(['enabled' => self::enabled()]);
    }

    /** POST /api/v1/auth/google {code, verifier}: the app's one-time code for the same answer as /api/sso/login. */
    public function appClaim(Request $request, ActivityLogger $activity): JsonResponse
    {
        abort_unless(self::enabled(), 404);

        $code     = $request->input('code');
        $verifier = $request->input('verifier');
        $entry    = is_string($code) && $code !== '' ? Cache::pull(self::APP_CACHE . hash('sha256', $code)) : null;
        $expected = is_string($verifier) ? rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=') : '';
        $user     = is_array($entry) && hash_equals((string) $entry['challenge'], $expected) ? User::find($entry['user']) : null;

        if (! $user || $user->isAdmin()) {
            return response()->json(['error' => __('Masuk dengan Google dibatalkan atau sudah kedaluwarsa. Coba lagi.')], 422);
        }

        $activity->recordLogin($user, 'app-google');

        return response()->json(['token' => $this->sso->issue($user), 'user' => $this->sso->userPayload($user)]);
    }

    /**
     * Swap the code for a token and read the account behind it.
     *
     * @return array{id: string, email: string, name: string, verified: bool}|null
     */
    private function profile(string $code): ?array
    {
        try {
            $token = Http::asForm()->timeout(10)->post(self::TOKEN_URL, [
                'code'          => $code,
                'client_id'     => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri'  => route('auth.google.callback'),
                'grant_type'    => 'authorization_code',
            ]);
            $access = $token->json('access_token');
            if (! $token->successful() || ! is_string($access) || $access === '') {
                return null;
            }

            $info = Http::withToken($access)->timeout(10)->get(self::USER_URL);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        $id    = $info->json('sub');
        $email = $info->json('email');
        if (! $info->successful() || ! is_string($id) || $id === '' || ! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        $name = trim(strip_tags((string) $info->json('name')));

        return [
            'id'       => $id,
            'email'    => mb_strtolower($email),
            'name'     => mb_substr($name !== '' ? $name : Str::before($email, '@'), 0, 255),
            'verified' => filter_var($info->json('email_verified'), FILTER_VALIDATE_BOOLEAN),
        ];
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
