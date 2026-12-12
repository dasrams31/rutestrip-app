<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Services\SocialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * /admin/blog: write, edit, publish and delete the articles shown on RuteStrip Portal
 * (/blog), and remove comments. Articles are Markdown; pictures are re-encoded to JPEG
 * like Linimasa photos (SocialService::storePhoto) under storage/app/public/blog.
 */
class AdminBlogController extends Controller
{
    public function __construct(private SocialService $photos)
    {
    }

    public function index()
    {
        return view('admin.blog.index', [
            'posts'    => BlogPost::withCount(['comments', 'likes'])->latest('id')->paginate(30),
            'comments' => BlogComment::with(['user:id,name', 'post:id,title,slug'])->latest('id')->limit(20)->get(),
        ]);
    }

    public function create()
    {
        return view('admin.blog.form', ['post' => new BlogPost()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $post = new BlogPost(['user_id' => $request->user()->id]);
        $this->save($request, $post);

        return redirect()->route('admin.blog.edit', $post->id)->with('success', $this->savedMessage($post));
    }

    public function edit(int $post)
    {
        return view('admin.blog.form', ['post' => BlogPost::findOrFail($post)]);
    }

    public function update(Request $request, int $post): RedirectResponse
    {
        $post = BlogPost::findOrFail($post);
        $this->save($request, $post);

        return redirect()->route('admin.blog.edit', $post->id)->with('success', $this->savedMessage($post));
    }

    public function destroy(int $post): RedirectResponse
    {
        $post = BlogPost::findOrFail($post);
        if ($post->cover_path) {
            Storage::disk('public')->delete($post->cover_path);
        }
        $post->delete();

        return redirect()->route('admin.blog')->with('success', __('Tulisan dihapus.'));
    }

    public function destroyComment(int $comment): RedirectResponse
    {
        BlogComment::findOrFail($comment)->delete();

        return back()->with('success', __('Komentar dihapus.'));
    }

    /** A picture for the body of an article: answers the Markdown line to paste. */
    public function image(Request $request): JsonResponse
    {
        $file = $request->file('image');
        if (! $file) {
            return response()->json(['message' => __('Pilih gambar dulu.')], 422);
        }
        if ($error = $this->photos->photoError($file)) {
            return response()->json(['message' => $error], 422);
        }
        $url = Storage::disk('public')->url($this->photos->storePhoto($file, 'blog'));

        return response()->json(['url' => $url, 'markdown' => '![' . __('Tulis keterangan gambar') . '](' . $url . ')']);
    }

    private function save(Request $request, BlogPost $post): void
    {
        $data = $request->validate([
            'title'        => 'required|string|max:160',
            'slug'         => ['nullable', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('blog_posts', 'slug')->ignore($post->id)],
            'excerpt'      => 'nullable|string|max:300',
            'body'         => 'required|string|min:20|max:200000',
            'tags'         => 'nullable|string|max:200',
            'cover_alt'    => 'nullable|string|max:160',
            'status'       => ['required', Rule::in([BlogPost::DRAFT, BlogPost::PUBLISHED])],
            'published_at' => 'nullable|date',
        ], [
            'slug.regex'  => __('Alamat hanya boleh huruf kecil, angka, dan tanda hubung.'),
            'slug.unique' => __('Alamat ini sudah dipakai tulisan lain.'),
            'body.min'    => __('Isi tulisan masih terlalu pendek.'),
        ]);

        if ($cover = $request->file('cover')) {
            if ($error = $this->photos->photoError($cover)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['cover' => $error]);
            }
            $old = $post->cover_path;
            $post->cover_path = $this->photos->storePhoto($cover, 'blog');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        } elseif ($request->boolean('remove_cover') && $post->cover_path) {
            Storage::disk('public')->delete($post->cover_path);
            $post->cover_path = null;
        }

        $tags = collect(explode(',', (string) ($data['tags'] ?? '')))->map(fn ($t) => trim(preg_replace('/\s+/u', ' ', $t)))->filter()->unique()->take(8)->implode(', ');

        $post->fill([
            'title'     => trim($data['title']),
            // A published address stays as it is unless the admin types a new one: links to it must keep working.
            'slug'      => ($data['slug'] ?? null) ?: ($post->exists ? $post->slug : BlogPost::uniqueSlug($data['title'])),
            'excerpt'   => trim((string) ($data['excerpt'] ?? '')) ?: null,
            'body'      => $data['body'],
            'tags'      => $tags ?: null,
            'cover_alt' => trim((string) ($data['cover_alt'] ?? '')) ?: null,
            'status'    => $data['status'],
        ]);
        if ($data['status'] === BlogPost::PUBLISHED) {
            $post->published_at = ! empty($data['published_at']) ? \Illuminate\Support\Carbon::parse($data['published_at']) : ($post->published_at ?? now());
        }
        $post->save();
    }

    private function savedMessage(BlogPost $post): string
    {
        return match (true) {
            $post->isPublic()                    => __('Tulisan terbit dan bisa dibaca di portal.'),
            $post->status === BlogPost::PUBLISHED => __('Tulisan dijadwalkan terbit :when.', ['when' => $post->published_at->translatedFormat('j F Y, H:i')]),
            default                               => __('Draf disimpan. Belum tampil di portal.'),
        };
    }
}
