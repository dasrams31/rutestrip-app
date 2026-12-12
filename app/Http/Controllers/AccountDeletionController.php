<?php

namespace App\Http\Controllers;

use App\Services\AccountDeletionService;
use App\Services\SsoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * /hapus-akun: a public page that says how to delete an account and what goes
 * (the address given to app stores), with the form itself for a signed-in user.
 */
class AccountDeletionController extends Controller
{
    public function show(Request $request)
    {
        if (! Auth::check()) {
            // After signing in from this page, come back here.
            $request->session()->put('url.intended', route('account.delete'));
        }

        return view('legal.delete-account', ['user' => Auth::user()]);
    }

    public function destroy(Request $request, AccountDeletionService $accounts, SsoService $sso): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => 'required|string|max:1024',
            'confirm'          => 'accepted',
        ], [
            'current_password.required' => __('Ketik kata sandimu untuk melanjutkan.'),
            'confirm.accepted'          => __('Centang kotak ini kalau kamu yakin.'),
        ]);

        if ($user->isAdmin()) {
            throw ValidationException::withMessages(['current_password' => __('Akun admin tidak bisa dihapus dari halaman ini.')]);
        }
        if (! Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => __('account.settings.current_password_wrong')]);
        }

        Auth::logout();
        $accounts->delete($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Cookie::queue($sso->forgetCookie());

        return redirect()->route('account.delete')->with('deleted', true);
    }
}
