<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * An article on RuteStrip Portal (/blog). Written by an admin in Markdown; public
 * once its status is "published" and its publish time has come.
 */
class BlogPost extends Model
{
    public const DRAFT = 'draft';
    public const PUBLISHED = 'published';

    protected $fillable = ['user_id', 'title', 'slug', 'excerpt', 'body', 'cover_path', 'cover_alt', 'tags', 'status', 'published_at'];

    protected $attributes = ['status' => self::DRAFT, 'views' => 0];

    protected $casts = ['published_at' => 'datetime', 'views' => 'integer'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function comments()
    {
        return $this->hasMany(BlogComment::class);
    }

    public function likes()
    {
        return $this->hasMany(BlogLike::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::PUBLISHED)->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isPublic(): bool
    {
        return $this->status === self::PUBLISHED && $this->published_at !== null && $this->published_at->lte(now());
    }

    /** The article as HTML. Raw HTML in the Markdown is dropped and unsafe links are refused. */
    public function html(): string
    {
        return Str::markdown((string) $this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /** The excerpt the admin wrote, or the opening of the article. */
    public function summary(int $limit = 160): string
    {
        $text = trim((string) $this->excerpt) ?: trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($this->html()), ENT_QUOTES | ENT_HTML5)));

        return Str::limit($text, $limit, '...');
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($this->html())) / 200));
    }

    /** @return string[] */
    public function tagList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->tags)), 'strlen'));
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    /** A slug no other article uses, made from [$text]. */
    public static function uniqueSlug(string $text, ?int $exceptId = null): string
    {
        $base = Str::limit(Str::slug($text) ?: 'tulisan', 150, '');
        $slug = $base;
        for ($i = 2; self::where('slug', $slug)->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }
}
