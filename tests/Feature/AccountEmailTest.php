<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** "Lupa kata sandi" and email verification (AccountEmailController). */
class AccountEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.sso.secret' => 'test-sso-secret', 'services.sso.cookie_domain' => '.rutestrip.test']);
    }

    private function hiker(array $extra = []): User
    {
        return User::factory()->create($extra + ['email' => 'rama@example.com', 'password' => 'rahasia123', 'role' => 'user'])->refresh();
    }

    public function test_login_page_links_to_the_forgot_password_form(): void
    {
        $this->get('/login')->assertOk()->assertSee(route('password.request'), false);
        $this->get('/lupa-sandi')->assertOk()->assertSee('action="' . route('password.email') . '"', false);
    }

    public function test_reset_link_is_sent_and_the_answer_does_not_reveal_who_has_an_account(): void
    {
        Notification::fake();
        $user = $this->hiker();

        $known = $this->from('/lupa-sandi')->post('/lupa-sandi', ['email' => 'rama@example.com']);
        $unknown = $this->from('/lupa-sandi')->post('/lupa-sandi', ['email' => 'tidak-ada@example.com']);

        $known->assertRedirect('/lupa-sandi')->assertSessionHas('success');
        $this->assertSame($known->getSession()->get('success'), $unknown->getSession()->get('success'));
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_admin_accounts_get_no_reset_link(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['email' => 'admin@example.com', 'role' => 'admin']);

        $this->post('/lupa-sandi', ['email' => 'admin@example.com'])->assertSessionHas('success');

        Notification::assertNothingSentTo($admin);
    }

    public function test_reset_email_is_in_indonesian_and_points_to_the_reset_form(): void
    {
        // Really sent (array mailer), with the site in English: the account's language wins.
        app()->setLocale('en');
        $user = $this->hiker(['locale' => 'id']);
        $user->notify(new ResetPassword('tok123'));
        $english = User::factory()->create(['locale' => 'en']);
        $english->notify(new ResetPassword('tok456'));

        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(2, $sent);
        $mail = $sent[0]->getOriginalMessage();

        $this->assertSame('Ganti kata sandi RuteStrip', $mail->getSubject());
        $this->assertSame('rama@example.com', $mail->getTo()[0]->getAddress());
        $this->assertStringContainsString('/reset-sandi/tok123?email=rama%40example.com', $mail->getHtmlBody());
        $this->assertStringContainsString('Halo ' . $user->name . ',', $mail->getHtmlBody());
        $this->assertStringContainsString('/reset-sandi/tok123?email=rama%40example.com', $mail->getTextBody());
        $this->assertStringNotContainsString('&amp;', $mail->getTextBody());
        $this->assertStringNotContainsString('—', $mail->getHtmlBody());
        $this->assertSame('Change your RuteStrip password', $sent[1]->getOriginalMessage()->getSubject());
    }

    public function test_new_password_works_signs_out_other_devices_and_verifies_the_email(): void
    {
        $user = $this->hiker(['email_verified_at' => null]);
        $before = (int) $user->sso_version;
        $token = Password::createToken($user);

        $this->get('/reset-sandi/' . $token . '?email=rama@example.com')->assertOk()->assertSee('value="rama@example.com"', false);

        $this->post('/reset-sandi', [
            'token' => $token, 'email' => 'rama@example.com',
            'password' => 'sandi-baru-1', 'password_confirmation' => 'sandi-baru-1',
        ])->assertRedirect(route('login'))->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('sandi-baru-1', $user->password));
        $this->assertSame($before + 1, (int) $user->sso_version);
        $this->assertNotNull($user->email_verified_at);

        // The link works once.
        $this->from('/reset-sandi/' . $token)->post('/reset-sandi', [
            'token' => $token, 'email' => 'rama@example.com',
            'password' => 'sandi-lain-22', 'password_confirmation' => 'sandi-lain-22',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('sandi-baru-1', $user->fresh()->password));
    }

    public function test_wrong_token_and_short_password_are_refused(): void
    {
        $user = $this->hiker();
        $token = Password::createToken($user);

        $this->post('/reset-sandi', ['token' => 'salah', 'email' => 'rama@example.com', 'password' => 'sandi-baru-1', 'password_confirmation' => 'sandi-baru-1'])
            ->assertSessionHasErrors('email');
        $this->post('/reset-sandi', ['token' => $token, 'email' => 'rama@example.com', 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('rahasia123', $user->fresh()->password));
    }

    public function test_verification_link_from_the_email_verifies_without_being_signed_in(): void
    {
        app()->setLocale('id');
        $user = $this->hiker(['email_verified_at' => null]);
        $mail = (new VerifyEmail)->toMail($user);
        $url = $mail->viewData['url'];

        $this->assertSame('Verifikasi email akun RuteStrip', $mail->subject);
        $this->get($url)->assertRedirect(route('login'))->assertSessionHas('success');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_tampered_verification_links_are_refused(): void
    {
        $user = $this->hiker(['email_verified_at' => null]);
        $other = User::factory()->create(['email_verified_at' => null]);

        $this->get('/email/verifikasi/' . $user->id . '/' . sha1($user->email))->assertForbidden();
        // A valid signature for the right account but the hash of another address.
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($other->email)]))->assertForbidden();

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_settings_shows_the_state_and_sends_the_link_again(): void
    {
        Notification::fake();
        $user = $this->hiker(['email_verified_at' => null]);

        $this->actingAs($user)->get('/settings')->assertOk()
            ->assertSee('Email belum diverifikasi.')
            ->assertSee('<form method="POST" action="' . route('verification.send') . '" id="verify-resend">', false);

        $this->actingAs($user)->post('/email/verifikasi/kirim')->assertRedirect(route('settings') . '#profile')->assertSessionHas('success');
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);

        $user->markEmailAsVerified();
        $this->actingAs($user)->get('/settings')->assertSee('Email sudah diverifikasi.')->assertDontSee('verify-resend" class', false);
        $this->post('/logout');
        $this->post('/email/verifikasi/kirim')->assertRedirect(route('login'));
    }

    public function test_changing_the_email_asks_for_verification_again(): void
    {
        Notification::fake();
        $user = $this->hiker();
        $this->assertNotNull($user->email_verified_at);

        $this->actingAs($user)->post('/settings', ['section' => 'profile', 'name' => $user->name, 'email' => $user->email])->assertSessionHasNoErrors();
        $this->assertNotNull($user->fresh()->email_verified_at);
        Notification::assertNothingSent();

        $this->actingAs($user)->post('/settings', ['section' => 'profile', 'name' => $user->name, 'email' => 'baru@example.com'])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    }

    public function test_a_mail_server_that_is_down_does_not_break_sending(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 2]);
        $user = $this->hiker(['email_verified_at' => null]);

        $this->post('/lupa-sandi', ['email' => $user->email])->assertSessionHas('success');
        $this->actingAs($user)->post('/email/verifikasi/kirim')->assertRedirect(route('settings') . '#profile');
    }
}
