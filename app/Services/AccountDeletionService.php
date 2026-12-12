<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes an account for good (/hapus-akun and DELETE /api/v1/me).
 *
 * Gone with the user row (foreign keys cascade): likes, search history, reviews
 * and ratings, community messages, Linimasa posts, comments, likes, saves and
 * follows, live location links, hike certificates. Deleted here because nothing
 * cascades to them: post and certificate photo files, the AI Chat history (kept by webchat-api under "u:<id>"),
 * database sessions, password reset tokens and the account's own activity log.
 * Kept: uploaded routes and GPX versions, with the uploader set to null.
 */
class AccountDeletionService
{
    public function __construct(private SsoService $sso, private ActivityLogger $logger)
    {
    }

    public function delete(User $user): void
    {
        // While the account still exists: the chat API confirms the token with Laravel.
        $chatCleared = $this->clearChatHistory($user);

        $photos = DB::table('posts')->where('user_id', $user->getKey())->whereNotNull('photo_path')->pluck('photo_path')
            ->merge(DB::table('certificates')->where('user_id', $user->getKey())->pluck('photo_path'))
            ->merge(array_filter([$user->avatar_path]));

        DB::transaction(function () use ($user) {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->getKey())->delete();
            }
            if (Schema::hasTable('password_reset_tokens')) {
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            }
            // The account's own log entries carry its name in meta, so they go too.
            DB::table('activity_logs')->where('user_id', $user->getKey())->delete();
            $user->delete();
        });

        foreach ($photos as $path) {
            Storage::disk('public')->delete($path);
        }

        // No name, email or id in the log: only that an account was deleted.
        $this->logger->log('auth.account_deleted', false, null, ['chat_history_cleared' => $chatCleared]);
    }

    /** False means the chat history is still there and an admin has to clear it by hand. */
    private function clearChatHistory(User $user): bool
    {
        $processor = (string) config('services.python.processor_url');
        if ($processor === '') {
            return false;
        }

        try {
            $base = preg_replace('#/processor/?$#', '', rtrim($processor, '/'));

            return Http::timeout(8)->withToken($this->sso->issue($user))
                ->delete($base . '/api/chat/history')->successful();
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
