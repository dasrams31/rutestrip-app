<?php
namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Favorite;
use App\Models\HikingRoute;
use App\Models\Rating;
use App\Services\GpxTrackCleaner;
use App\Services\GpxVersionService;
use App\Services\PythonProcessorService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RouteController extends Controller
{
    private PythonProcessorService $pythonService;
    private GpxVersionService $gpxVersionService;
    private GpxTrackCleaner $trackCleaner;

    public function __construct(PythonProcessorService $pythonService, GpxVersionService $gpxVersionService, GpxTrackCleaner $trackCleaner)
    {
        $this->trackCleaner = $trackCleaner;
        $this->pythonService      = $pythonService;
        $this->gpxVersionService = $gpxVersionService;
    }

    /**
     * Display a listing of hiking routes
     */
    public function index(Request $request)
    {
        $filter = $request->query('provenance_filter');

        $routesQuery = HikingRoute::with(['activeGpxVersion', 'uploader'])->withCount('likes')->latest();

        match ($filter) {
            'invalid' => $routesQuery->whereHas('activeGpxVersion', fn($query) => $query->where('verification_status', 'invalid')),
            'verified' => $routesQuery->whereHas('activeGpxVersion', fn($query) => $query->where('verification_status', 'verified')),
            default => null,
        };

        $routes = $routesQuery->paginate(12)->withQueryString();

        return view('routes.index', compact('routes', 'filter'));
    }

    /**
     * Show the form for uploading a new GPX file
     */
    public function create()
    {
        $this->rememberUploadPage();

        return view('routes.create');
    }

    /**
     * Store a newly created hiking route
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'gpx_file'    => 'required|file|max:10240', // Max 10MB
            'change_log'  => 'nullable|string|max:1000',
            'clean_track' => 'nullable|boolean',
        ]);

        // The upload page posts with fetch() and asks for JSON, so a slow server never
        // leaves the browser on a blank page; a plain form post still gets redirects.
        $fail = fn (string $message) => $request->expectsJson()
            ? response()->json(['message' => $message, 'errors' => ['gpx_file' => [$message]]], 422)
            : back()->withErrors(['gpx_file' => $message])->withInput();

        // Validate file extension
        $gpxFile   = $request->file('gpx_file');
        $extension = strtolower($gpxFile->getClientOriginalExtension());
        if (! in_array($extension, ['gpx', 'xml'])) {
            return $fail('File harus berformat GPX atau XML.');
        }

        if (! $this->isValidGpx($gpxFile->getRealPath())) {
            return $fail('Isi file bukan GPX yang valid.');
        }

        // Store GPX file under a safe name with a .gpx extension
        $filePath = $this->storeGpx($gpxFile);
        $fullPath = \Illuminate\Support\Facades\Storage::disk('public')->path($filePath);

        try {
            // Drop the way back down, loops, side trips and stray tracks before measuring.
            $cleaning  = $request->boolean('clean_track', true) ? $this->trackCleaner->clean($fullPath, $request->name) : [];
            $cleanNote = GpxTrackCleaner::summary($cleaning, 'id'); // the stored history note stays Indonesian

            // Process GPX with Python
            $result = $this->pythonService->ingest($fullPath);

            // Combine manual description with auto-generated narrative (Data Fusion)
            $narrativeText = $result['narrative_text'] ?? '';
            if ($request->filled('description')) {
                $narrativeText = $request->description . ' ' . $narrativeText;
            }

            // Create hiking route record
            $route = HikingRoute::create([
                'name'                   => $request->name,
                'description'            => $request->description,
                'gpx_file_path'          => $filePath,
                'uploaded_by'            => Auth::id(),
                'route_coordinates'      => $result['route_coordinates'] ?? null,
                'distance_km'            => $result['distance_km'] ?? null,
                'elevation_gain_m'       => $result['elevation_gain_m'] ?? null,
                'naismith_duration_hour' => $result['naismith_duration_hour'] ?? null,
                'average_grade_pct'      => $result['average_grade_pct'] ?? null,
                'steepest_grade_pct'     => $result['steepest_grade_pct'] ?? null,
                'summit_route'           => ! preg_match(GpxTrackCleaner::KEEP_WHOLE_PATTERN, $request->name),
                'narrative_text'         => $narrativeText,
                'sbert_embedding'        => $result['embedding'] ?? null,
            ]);

            $this->gpxVersionService->createInitialVersion(
                $route,
                $filePath,
                Auth::id(),
                trim($request->input('change_log') . ' ' . $cleanNote) ?: null
            );

            $success = trim(__('Jalur pendakian berhasil ditambahkan!') . ' ' . GpxTrackCleaner::summary($cleaning));

            if ($request->expectsJson()) {
                $request->session()->flash('success', $success);

                return response()->json(['redirect' => route('routes.index')]);
            }

            return redirect()->route('routes.index')->with('success', $success);

        } catch (\Exception $e) {
            // Delete uploaded file if processing fails
            Storage::disk('public')->delete($filePath);

            return $fail('Gagal memproses file GPX: ' . $e->getMessage());
        }
    }

    /**
     * GET /routes/upload-status?since=<unix time the upload page was opened>.
     * The upload page asks this when its own request was cut off (phone browsers give
     * up on a request after about a minute): did a trail of mine arrive since then?
     */
    public function uploadStatus(Request $request)
    {
        // The success note of the finished upload is flashed for one request. Keep it
        // through these checks so the trail list still shows it.
        $request->session()->reflash();

        $since = max((int) $request->query('since'), now()->subHour()->timestamp);

        $route = HikingRoute::withoutGlobalScopes()
            ->where('uploaded_by', Auth::id())
            ->where('created_at', '>=', \Illuminate\Support\Carbon::createFromTimestamp($since))
            ->whereHas('gpxVersions')
            ->latest('id')
            ->first();

        return response()->json([
            'done'     => (bool) $route,
            'redirect' => $route ? route('routes.index') : null,
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Display the specified hiking route with similar recommendations
     */
    public function show(HikingRoute $route)
    {
        $route->load(['activeGpxVersion', 'gpxVersions.uploader']);
        $similarRoutes = collect([]);

        // Calculate similar routes using cosine similarity
        if ($route->sbert_embedding) {
            $routeEmbedding = $route->sbert_embedding;

            $allRoutes = HikingRoute::where('id', '!=', $route->id)
                ->whereNotNull('sbert_embedding')
                ->with('activeGpxVersion')
                ->get();

            $similarRoutes = $allRoutes->map(function ($otherRoute) use ($routeEmbedding) {
                $otherEmbedding = $otherRoute->sbert_embedding;

                // Calculate cosine similarity
                $dotProduct = 0;
                $normA      = 0;
                $normB      = 0;

                for ($i = 0; $i < count($routeEmbedding); $i++) {
                    $dotProduct += $routeEmbedding[$i] * $otherEmbedding[$i];
                    $normA += $routeEmbedding[$i] ** 2;
                    $normB += $otherEmbedding[$i] ** 2;
                }

                $normA = sqrt($normA);
                $normB = sqrt($normB);

                $similarity = ($normA * $normB) > 0 ? $dotProduct / ($normA * $normB) : 0;

                $otherRoute->similarity_score = round($similarity * 100, 1);
                return $otherRoute;
            })
                ->sortByDesc('similarity_score')
                ->take(4);
        }

        $likedByViewer = $route->isLikedByViewer(Auth::id(), Auth::check() ? null : self::visitorId(request()));

        return view('routes.show', compact('route', 'similarRoutes', 'likedByViewer'));
    }

    /**
     * Remove the specified hiking route
     */
    public function destroy(HikingRoute $route)
    {
        abort_unless(Auth::check() && Auth::user()->isAdmin(), 403);

        $this->gpxVersionService->deleteFilesForRoute($route);

        $route->delete();

        return redirect()->route('routes.index')
            ->with('success', __('Jalur pendakian berhasil dihapus!'));
    }

    /**
     * Show the form for batch uploading GPX files
     */
    public function createBatch()
    {
        $this->rememberUploadPage();

        return view('routes.batch');
    }

    /**
     * Guests see a "login to upload" card; send them back here after login.
     */
    private function rememberUploadPage(): void
    {
        if (Auth::guest()) {
            session()->put('url.intended', url()->current());
        }
    }

    /**
     * Store multiple hiking routes from batch upload
     */
    public function storeBatch(Request $request)
    {
        // PHP silently drops files beyond max_file_uploads, so validate against it
        $maxFiles = min(50, (int) ini_get('max_file_uploads') ?: 20);
        $request->validate([
            'gpx_files'   => "required|array|min:1|max:{$maxFiles}",
            'gpx_files.*' => 'required|file|max:10240',
            'clean_track' => 'nullable|boolean',
        ], [
            'gpx_files.required' => 'Pilih minimal satu file GPX (total ukuran maksimal ' . ini_get('post_max_size') . ').',
            'gpx_files.max'      => "Maksimal {$maxFiles} file per batch.",
        ]);

        // Additional validation for file extensions
        $allowedExtensions = ['gpx', 'xml'];
        foreach ($request->file('gpx_files') as $index => $file) {
            $extension = strtolower($file->getClientOriginalExtension());
            if (! in_array($extension, $allowedExtensions) || ! $this->isValidGpx($file->getRealPath())) {
                return back()->withErrors([
                    'gpx_files' => "File #{$index}: {$file->getClientOriginalName()} bukan file GPX/XML yang valid.",
                ])->withInput();
            }
        }

        $results = [
            'success' => [],
            'failed'  => [],
            'cleaned' => [],
        ];
        $clean = $request->boolean('clean_track', true);

        foreach ($request->file('gpx_files') as $gpxFile) {
            $originalName = $gpxFile->getClientOriginalName();
            $routeName    = pathinfo($originalName, PATHINFO_FILENAME);

            // Store GPX file under a safe name with a .gpx extension
            $filePath = $this->storeGpx($gpxFile);
            $fullPath = \Illuminate\Support\Facades\Storage::disk('public')->path($filePath);

            try {
                $cleanNote = $clean ? GpxTrackCleaner::summary($this->trackCleaner->clean($fullPath, $routeName), 'id') : null;

                // Process GPX with Python
                $result = $this->pythonService->ingest($fullPath);

                if (! isset($result['success']) || ! $result['success']) {
                    throw new \Exception($result['error'] ?? 'Unknown error');
                }

                // Create hiking route record
                $route = HikingRoute::create([
                    'name'                   => $routeName,
                    'gpx_file_path'          => $filePath,
                    'uploaded_by'            => Auth::id(),
                    'route_coordinates'      => $result['route_coordinates'] ?? null,
                    'distance_km'            => $result['distance_km'] ?? null,
                    'elevation_gain_m'       => $result['elevation_gain_m'] ?? null,
                    'naismith_duration_hour' => $result['naismith_duration_hour'] ?? null,
                    'average_grade_pct'      => $result['average_grade_pct'] ?? null,
                    'steepest_grade_pct'     => $result['steepest_grade_pct'] ?? null,
                    'summit_route'           => ! preg_match(GpxTrackCleaner::KEEP_WHOLE_PATTERN, $routeName),
                    'narrative_text'         => $result['narrative_text'] ?? null,
                    'sbert_embedding'        => $result['embedding'] ?? null,
                ]);

                $this->gpxVersionService->createInitialVersion(
                    $route,
                    $filePath,
                    Auth::id(),
                    trim('Initial GPX upload from batch import. ' . $cleanNote)
                );

                $results['success'][] = $originalName;
                if ($cleanNote) {
                    $results['cleaned'][] = ['file' => $originalName, 'note' => $cleanNote];
                }

            } catch (\Exception $e) {
                // Delete uploaded file if processing fails
                Storage::disk('public')->delete($filePath);
                $results['failed'][] = [
                    'file'  => $originalName,
                    'error' => $e->getMessage(),
                ];
            }
        }

        $successCount = count($results['success']);
        $failedCount  = count($results['failed']);
        $cleanedNote  = $results['cleaned']
            ? ' ' . __(':count jalur dirapikan otomatis (bagian turun, loop, cabang, atau track ganda dibuang). Rinciannya ada di riwayat file tiap jalur.', ['count' => count($results['cleaned'])])
            : '';

        if ($failedCount === 0) {
            return redirect()->route('routes.index')
                ->with('success', __('Berhasil mengupload :count file GPX!', ['count' => $successCount]) . $cleanedNote);
        } elseif ($successCount === 0) {
            return back()
                ->withErrors(['gpx_files' => 'Semua file gagal diproses.'])
                ->with('batch_results', $results);
        } else {
            return redirect()->route('routes.index')
                ->with('warning', __('Berhasil: :ok file, Gagal: :failed file.', ['ok' => $successCount, 'failed' => $failedCount]) . $cleanedNote)
                ->with('batch_results', $results);
        }
    }

    /**
     * Store a review (comment + rating) for a route
     */
    public function storeReview(Request $request, HikingRoute $route)
    {
        $validated = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $userId = Auth::id();

        // Update or create rating
        $rating = Rating::updateOrCreate(
            ['user_id' => $userId, 'hiking_route_id' => $route->id],
            ['rating' => $validated['rating']]
        );

        // Create comment if provided
        if (! empty($validated['comment'])) {
            Comment::create([
                'user_id'         => $userId,
                'hiking_route_id' => $route->id,
                'content'         => $validated['comment'],
            ]);
        }

        // One entry per review sent (rating + optional comment), logged here because
        // the two rows are written separately. Never breaks the review (see ActivityLogger).
        app(\App\Services\ActivityLogger::class)->log('review.created', null, $route, [
            'name'    => $route->name,
            'rating'  => (int) $validated['rating'],
            'comment' => ! empty($validated['comment']),
            'repeat'  => ! $rating->wasRecentlyCreated,
        ]);

        return back()->with('success', __('Review berhasil dikirim!'));
    }

    /**
     * Like / unlike a route. Works without login: guests are recognised by the
     * rs_vid cookie (random UUID), logged-in users by their id.
     * With liked=1|0 the request sets that state (a repeated click stays
     * idempotent); without it the like is toggled.
     */
    public function toggleLike(Request $request, HikingRoute $route)
    {
        $userId    = Auth::id();
        $visitorId   = $userId ? null : self::visitorId($request);
        $issueCookie = ! $userId && $visitorId === null;
        if ($issueCookie) {
            $visitorId = (string) Str::uuid();
        }

        $owner = fn() => Favorite::where('hiking_route_id', $route->id)
            ->when($userId, fn($q) => $q->where('user_id', $userId), fn($q) => $q->whereNull('user_id')->where('visitor_id', $visitorId));

        $liked  = $owner()->exists();
        $wanted = $request->has('liked') ? $request->boolean('liked') : ! $liked;

        if ($wanted && ! $liked) {
            try {
                Favorite::create([
                    'user_id'         => $userId,
                    'visitor_id'      => $visitorId,
                    'hiking_route_id' => $route->id,
                ]);
            } catch (\Illuminate\Database\UniqueConstraintViolationException) {
                // A parallel request (double click) already stored this like.
            }
        } elseif (! $wanted && $liked) {
            $owner()->delete();
        }

        $count = $route->likes()->count();

        $response = $request->expectsJson()
            ? response()->json(['liked' => $wanted, 'count' => $count])
            : back()->with('success', $wanted ? __('Rute disukai!') : __('Like dihapus'));

        if ($issueCookie) {
            $response->withCookie(self::visitorCookie($visitorId));
        }

        return $response;
    }

    public const VISITOR_COOKIE = 'rs_vid';

    /**
     * Anonymous visitor id from the rs_vid cookie, or null when missing/malformed.
     */
    public static function visitorId(Request $request): ?string
    {
        $id = $request->cookie(self::VISITOR_COOKIE);

        return is_string($id) && Str::isUuid($id) ? strtolower($id) : null;
    }

    private static function visitorCookie(string $visitorId): \Symfony\Component\HttpFoundation\Cookie
    {
        // 2 years, HttpOnly, SameSite=Lax; only Laravel reads it.
        return cookie(self::VISITOR_COOKIE, $visitorId, 60 * 24 * 365 * 2, '/', null, null, true, false, 'lax');
    }

    /**
     * Show similar routes page
     */
    public function similarRoutes(HikingRoute $route)
    {
        $similarRoutes = collect([]);

        if ($route->sbert_embedding) {
            $routeEmbedding = $route->sbert_embedding;

            $allRoutes = HikingRoute::where('id', '!=', $route->id)
                ->whereNotNull('sbert_embedding')
                ->get();

            $similarRoutes = $allRoutes->map(function ($otherRoute) use ($routeEmbedding) {
                $otherEmbedding = $otherRoute->sbert_embedding;

                $dotProduct = 0;
                $normA      = 0;
                $normB      = 0;

                for ($i = 0; $i < count($routeEmbedding); $i++) {
                    $dotProduct += $routeEmbedding[$i] * $otherEmbedding[$i];
                    $normA += $routeEmbedding[$i] ** 2;
                    $normB += $otherEmbedding[$i] ** 2;
                }

                $normA      = sqrt($normA);
                $normB      = sqrt($normB);
                $similarity = ($normA * $normB) > 0 ? $dotProduct / ($normA * $normB) : 0;

                $otherRoute->similarity_score = round($similarity * 100, 1);
                $otherRoute->cosine_value     = round($similarity, 4);
                return $otherRoute;
            })
                ->filter(fn($r) => $r->similarity_score > 30) // Min 30% similarity
                ->sortByDesc('similarity_score')
                ->take(20);
        }

        return view('routes.similar', compact('route', 'similarRoutes'));
    }

    /**
     * Store an uploaded GPX under a sanitised name, always with a .gpx
     * extension (never .xml, which browsers could render as XHTML).
     */
    public static function storeGpx(UploadedFile $file): string
    {
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'route';

        return $file->storeAs('gpx_files', time() . '_' . Str::random(8) . '_' . $base . '.gpx', 'public');
    }

    /**
     * The file must be well-formed XML whose root element is <gpx>.
     * Network access is disabled while parsing.
     */
    public static function isValidGpx(?string $path): bool
    {
        if (! $path || ! is_file($path)) {
            return false;
        }

        $previous = libxml_use_internal_errors(true);
        $xml      = simplexml_load_file($path, \SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $xml !== false && strtolower($xml->getName()) === 'gpx';
    }
}
