<?php

namespace App\Http\Controllers;

use App\Models\BlogComment;
use App\Models\BlogLike;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * The blog on RuteStrip Portal (/blog, on HUB_HOST when set): article list, article
 * page, RSS feed, likes (no login needed, like route likes) and comments (login).
 * Articles are written under /admin/blog (Admin\AdminBlogController).
 */
class BlogController extends Controller
{
    public function index(Request $request)
    {
        $tag = trim((string) $request->query('tag'));
        $posts = BlogPost::published()
            ->when($tag !== '', fn ($q) => $q->where('tags', 'like', '%' . str_replace(['%', '_'], ['\%', '\_'], $tag) . '%'))
            ->withCount(['comments', 'likes'])
            ->latest('published_at')->latest('id')
            ->paginate(9)->withQueryString();

        if ($tag !== '') {
            // "like" also matches a tag inside a longer one: keep only exact tags.
            $posts->setCollection($posts->getCollection()->filter(fn (BlogPost $p) => in_array(mb_strtolower($tag), array_map('mb_strtolower', $p->tagList()), true))->values());
        }

        return view('blog.index', ['posts' => $posts, 'tag' => $tag]);
    }

    public function show(Request $request, BlogPost $post)
    {
        // A draft opens only for admins, so they can read it before publishing.
        $admin = (bool) $request->user()?->isAdmin();
        abort_unless($post->isPublic() || $admin, 404);

        if ($post->isPublic() && ! $admin) {
            BlogPost::whereKey($post->getKey())->toBase()->increment('views');
        }
        if (! Auth::check()) {
            session()->put('url.intended', route('blog.show', $post) . '#komentar');
        }

        $userId = Auth::id();
        $visitorId = $userId ? null : RouteController::visitorId($request);

        return view('blog.show', [
            'post'     => $post->load('author:id,name'),
            'comments' => $post->comments()->with('user:id,name,avatar_path')->oldest('id')->get(),
            'likes'    => $post->likes()->count(),
            'liked'    => ($userId || $visitorId) && $this->likeOf($post, $userId, $visitorId)->exists(),
            'more'     => BlogPost::published()->whereKeyNot($post->getKey())->latest('published_at')->limit(3)->get(),
        ]);
    }

    /** Like / unlike. With liked=1|0 the request sets that state; without it the like is toggled. */
    public function like(Request $request, BlogPost $post)
    {
        abort_unless($post->isPublic(), 404);

        $userId = Auth::id();
        $visitorId = $userId ? null : RouteController::visitorId($request);
        $issueCookie = ! $userId && $visitorId === null;
        if ($issueCookie) {
            $visitorId = (string) Str::uuid();
        }

        $liked = $this->likeOf($post, $userId, $visitorId)->exists();
        $wanted = $request->has('liked') ? $request->boolean('liked') : ! $liked;
        if ($wanted && ! $liked) {
            try {
                BlogLike::create(['blog_post_id' => $post->id, 'user_id' => $userId, 'visitor_id' => $visitorId]);
            } catch (\Illuminate\Database\UniqueConstraintViolationException) {
                // A parallel request (double click) already stored this like.
            }
        } elseif (! $wanted && $liked) {
            $this->likeOf($post, $userId, $visitorId)->delete();
        }

        $count = $post->likes()->count();
        $response = $request->expectsJson()
            ? response()->json(['liked' => $wanted, 'count' => $count])
            : redirect()->to(route('blog.show', $post) . '#suka');

        // 2 years, HttpOnly, SameSite=Lax: the same visitor cookie as route likes.
        return $issueCookie
            ? $response->withCookie(cookie(RouteController::VISITOR_COOKIE, $visitorId, 60 * 24 * 365 * 2, '/', null, null, true, false, 'lax'))
            : $response;
    }

    public function comment(Request $request, BlogPost $post)
    {
        abort_unless($post->isPublic(), 404);

        $data = $request->validate(['body' => 'required|string|min:2|max:' . BlogComment::MAX], [
            'body.required' => __('Tulis komentarmu dulu.'),
            'body.max'      => __('Komentar maks. :max karakter.', ['max' => BlogComment::MAX]),
        ]);

        $comment = BlogComment::create([
            'blog_post_id' => $post->id,
            'user_id'      => $request->user()->id,
            'body'         => trim(preg_replace("/\R{3,}/u", "\n\n", $data['body'])),
        ]);

        return redirect()->to(route('blog.show', $post) . '#komentar-' . $comment->id)->with('success', __('Komentar terkirim.'));
    }

    /** The writer of a comment, or an admin, can delete it. */
    public function destroyComment(Request $request, BlogPost $post, BlogComment $comment)
    {
        abort_unless((int) $comment->blog_post_id === (int) $post->id, 404);
        abort_unless((int) $comment->user_id === (int) $request->user()->id || $request->user()->isAdmin(), 403);

        $comment->delete();

        return redirect()->to(route('blog.show', $post) . '#komentar')->with('success', __('Komentar dihapus.'));
    }

    /** RSS 2.0 feed of the latest 20 articles. */
    public function feed(): Response
    {
        $posts = BlogPost::published()->latest('published_at')->limit(20)->get();

        return response()->view('blog.feed', ['posts' => $posts])->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    private function likeOf(BlogPost $post, ?int $userId, ?string $visitorId)
    {
        return BlogLike::where('blog_post_id', $post->id)
            ->when($userId, fn ($q) => $q->where('user_id', $userId), fn ($q) => $q->whereNull('user_id')->where('visitor_id', $visitorId));
    }
}
