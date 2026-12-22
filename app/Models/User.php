<?php
namespace App\Models;

use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Email verification is disabled for now (owner order, 21 December 2026): a new
 * account can sign in and use every feature right away, no confirmation email.
 */
class User extends Authenticatable implements HasLocalePreference
{
    use HasFactory, Notifiable;

    /** Emails are written in the language the account uses on the site. */
    public function preferredLocale(): string
    {
        return app(\App\Services\SsoService::class)->normalizeLocale($this->locale);
    }

    /** Verification is off: never send a confirmation email. */
    public function sendEmailVerificationNotification(): void
    {
    }

    /** Verification is off: every account counts as verified. */
    public function hasVerifiedEmail(): bool
    {
        return true;
    }

    protected $fillable = [
        'name',
        'bio',
        'email',
        'password',
        'role',
        'locale',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'sso_version'       => 'integer',
            'last_login_at'     => 'datetime',
            'login_count'       => 'integer',
            'notifications_read_at' => 'datetime',
        ];
    }

    /** Public address of the profile photo (storage/app/public/avatars), or null: the initial is shown. */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->avatar_path) : null;
    }

    // Check if user is admin
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // Relationships
    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function favoriteRoutes()
    {
        return $this->belongsToMany(HikingRoute::class, 'favorites');
    }

    public function searchHistories()
    {
        return $this->hasMany(SearchHistory::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    /** Routes this account uploaded (hiking_routes.uploaded_by). */
    public function uploads()
    {
        return $this->hasMany(HikingRoute::class, 'uploaded_by');
    }

    public function communityMessages()
    {
        return $this->hasMany(CommunityMessage::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    /** Linimasa posts. */
    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    /** People who follow this account (follows.followed_id = this user). */
    public function followers()
    {
        return $this->belongsToMany(User::class, 'follows', 'followed_id', 'follower_id');
    }

    /** People this account follows. */
    public function following()
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'followed_id');
    }
}
