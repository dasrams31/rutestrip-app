<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Admin activity log (sign-ins, uploads, moderation, ...): App\Support\ActivitySubscriber.
        Event::subscribe(\App\Support\ActivitySubscriber::class);

        // Account emails (AccountEmailController). Both use one plain template and are written
        // in the account's language (User::preferredLocale).
        ResetPassword::toMailUsing(fn ($user, string $token) => $this->actionMail(
            __('Ganti kata sandi RuteStrip'),
            __('Ada permintaan untuk mengganti kata sandi akun RuteStrip dengan email ini.'),
            __('Buat kata sandi baru'),
            route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]),
            __('Tautan berlaku :n menit. Kalau bukan kamu yang meminta, abaikan email ini. Kata sandimu tidak berubah.', ['n' => config('auth.passwords.users.expire')]),
            $user->name,
        ));
        VerifyEmail::toMailUsing(fn ($user, string $url) => $this->actionMail(
            __('Verifikasi email akun RuteStrip'),
            __('Tekan tombol di bawah untuk memastikan email ini milikmu.'),
            __('Verifikasi email'),
            $url,
            __('Tautan berlaku :n menit. Kalau kamu tidak membuat akun RuteStrip, abaikan email ini.', ['n' => config('auth.verification.expire', 60)]),
            $user->name,
        ));
    }

    /** One message with one button: resources/views/emails/action.blade.php (+ plain text twin). */
    private function actionMail(string $subject, string $intro, string $button, string $url, string $note, string $name): MailMessage
    {
        return (new MailMessage)->subject($subject)
            ->view(['emails.action', 'emails.action-text'], compact('subject', 'intro', 'button', 'url', 'note', 'name'));
    }
}
