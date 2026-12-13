<?php
namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * MustVerifyEmail: a new account gets the "confirm your email" message (Registered event).
 * Nothing on the site is closed to an unverified account; Settings shows the state.
 */
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    use HasFactory, Notifiable;

    /** Emails are written in the language the account uses on the site. */
    public function preferredLocale(): string
    {
        return app(\App\Services\SsoService::class)->normalizeLocale($this->locale);
    }

    /** A mail server that is down must not break sign-up: the link can be sent again from Settings. */
    public function sendEmailVerificationNotification(): void
    {
        try {
            parent::sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);
        }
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
