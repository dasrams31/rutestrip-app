<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminEvaluationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ProvenanceController;
use App\Http\Controllers\RouteConditionsController;
use App\Http\Controllers\RouteController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SusResponseController;
use App\Http\Controllers\UsabilityTestController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Hike certificates. With CERTIFICATE_HOST set (certificate.rutestrip.ai.id) they live on
// that host and /sertifikat on the main site redirects there; without it they live under
// /sertifikat. Kept above the home route: on the certificate host "/" must match here first.
$certificateHost = config('services.certificate.host');
($certificateHost ? Route::domain($certificateHost) : Route::prefix('sertifikat'))
    ->name('certificates.')
    ->controller(\App\Http\Controllers\CertificateController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/ajukan', 'create')->name('create');
        Route::get('/cek', 'check')->middleware('throttle:30,1,certificate-check')->name('check');
        Route::get('/terbaru', 'latest')->middleware('throttle:60,1,certificate-latest')->name('latest');
        Route::get('/c/{certificate}', 'show')->name('show');
        Route::get('/c/{certificate}/unduh', 'download')->middleware('throttle:20,1,certificate-download')->name('download');
        Route::middleware('auth')->group(function () {
            Route::post('/ajukan', 'store')->middleware('throttle:5,1,certificate')->name('store');
            Route::delete('/c/{certificate}', 'destroy')->name('destroy');
        });
    });
if ($certificateHost) {
    Route::redirect('/sertifikat', 'https://' . $certificateHost . '/');
    Route::redirect('/sertifikat/ajukan', 'https://' . $certificateHost . '/ajukan');
    Route::get('/sertifikat/c/{code}', fn (string $code) => redirect('https://' . $certificateHost . '/c/' . rawurlencode($code)));
}

// Every RuteStrip service on one page. With HUB_HOST set (rutestrip.com) it is that
// domain's home page, with or without www, and /layanan on the main site redirects there.
if ($hubHost = config('services.hub.host')) {
    Route::domain('www.' . $hubHost)->get('/', fn () => redirect('https://' . $hubHost . '/', 301));
    Route::domain($hubHost)->get('/', [\App\Http\Controllers\HubController::class, 'show'])->name('hub');
    Route::redirect('/layanan', 'https://' . $hubHost . '/', 301);
} else {
    Route::get('/layanan', [\App\Http\Controllers\HubController::class, 'show'])->name('hub');
}

// Blog of RuteStrip Portal (BlogController; written under /admin/blog). It lives with the
// portal: on HUB_HOST when set, and /blog on the main site then redirects there.
($hubHost ? Route::domain($hubHost) : Route::prefix(''))
    ->name('blog.')
    ->controller(\App\Http\Controllers\BlogController::class)
    ->group(function () {
        Route::get('/blog', 'index')->name('index');
        Route::get('/blog/feed.xml', 'feed')->name('feed');
        Route::get('/blog/{post:slug}', 'show')->name('show');
        Route::post('/blog/{post:slug}/suka', 'like')->middleware('throttle:60,1,blog-like')->name('like');
        Route::middleware('auth')->group(function () {
            Route::post('/blog/{post:slug}/komentar', 'comment')->middleware('throttle:10,1,blog-comment')->name('comments.store');
            Route::delete('/blog/{post:slug}/komentar/{comment}', 'destroyComment')->whereNumber('comment')->name('comments.destroy');
        });
    });
if ($hubHost) {
    Route::get('/blog/{path?}', fn (?string $path = null) => redirect('https://' . $hubHost . '/blog' . ($path ? '/' . $path : ''), 301))
        ->where('path', '[A-Za-z0-9\-\.]+');
}

// Home - search page (served directly so the homepage itself is indexable)
Route::get('/', [SearchController::class, 'index'])->name('home');
// Member and certificate counts for the home page, asked again every minute while it is open.
Route::get('/angka-terkini', [SearchController::class, 'live'])->middleware('throttle:60,1,home-live')->name('home.live');

// Community microsite: social accounts and groups on one shareable page.
Route::view('/gabung', 'gabung')->name('gabung');

// Android app (APK from storage/app/downloads, see AppDownloadController).
// The throttle prefix keeps this counter apart from other "throttle:20,1" routes.
Route::middleware('throttle:20,1,app-download')->group(function () {
    Route::get('/install', [\App\Http\Controllers\AppDownloadController::class, 'arm64'])->name('app.download');
    Route::get('/install/lama', [\App\Http\Controllers\AppDownloadController::class, 'legacy'])->name('app.download.legacy');
});

// Search engines
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

// Mountains: a view over the route list (MountainService), one page per mountain.
Route::get('/gunung', [\App\Http\Controllers\MountainController::class, 'index'])->name('mountains.index');
Route::get('/gunung/{mountain}', [\App\Http\Controllers\MountainController::class, 'show'])->where('mountain', '[a-z0-9-]+')->name('mountains.show');

// GPX upload (single & batch): the pages are public (guests are asked to log in),
// submitting requires a logged-in user and is rate limited. The uploader is recorded.
Route::get('/routes/create', [RouteController::class, 'create'])->name('routes.create');
Route::get('/routes-batch', [RouteController::class, 'createBatch'])->name('routes.batch');
Route::middleware(['auth', 'throttle:10,1'])->group(function () {
    Route::post('/routes', [RouteController::class, 'store'])->name('routes.store');
    Route::post('/routes-batch', [RouteController::class, 'storeBatch'])->name('routes.batch.store');
});
// Asked every few seconds by the upload page while it waits; own limit, so the checks
// do not use up the upload limit above.
Route::get('/routes/upload-status', [RouteController::class, 'uploadStatus'])
    ->middleware(['auth', 'throttle:60,1,upload-status'])->name('routes.upload-status');

// Public Routes - View
Route::get('/routes', [RouteController::class, 'index'])->name('routes.index');
Route::get('/routes/{route}', [RouteController::class, 'show'])->name('routes.show');
Route::get('/routes/{route}/provenance', [ProvenanceController::class, 'show'])->name('routes.provenance');
Route::get('/routes/{route}/provenance/{version}/download', [ProvenanceController::class, 'downloadVersion'])->name('routes.provenance.download-version');
// Day plan for a route (schedule, turnaround time, forecast, packing list). The plan is the query string.
Route::get('/routes/{route}/rencana', [\App\Http\Controllers\TripPlanController::class, 'show'])->name('routes.plan');
Route::get('/routes/{route}/similar',[RouteController::class, 'similarRoutes'])->name('routes.similar');
// Route page extras: lazily fetched live conditions (external APIs, cached) and
// "log in to review" redirect that remembers the route page.
Route::get('/routes/{route}/conditions', [RouteConditionsController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('routes.conditions');
Route::get('/routes/{route}/review/login', [RouteConditionsController::class, 'loginToReview'])->name('routes.review.login');

// Reviews & Ratings (Auth required)
Route::middleware('auth')->group(function () {
    Route::post('/routes/{route}/review', [RouteController::class, 'storeReview'])->name('routes.review.store');
    // Trail condition report from a hiker; public after an admin approves it.
    // Saved trip plans: keep the inputs of "Rencana pendakian" on the account.
    Route::get('/routes/{route}/rencana/masuk', [\App\Http\Controllers\TripPlanController::class, 'signedIn'])->name('routes.plan.login');
    Route::post('/routes/{route}/rencana/simpan', [\App\Http\Controllers\TripPlanController::class, 'store'])->middleware('throttle:20,1,trip-plan')->name('routes.plan.store');
    Route::delete('/user/rencana/{plan}', [\App\Http\Controllers\TripPlanController::class, 'destroy'])->whereNumber('plan')->name('user.plans.destroy');
    Route::post('/routes/{route}/laporan', [\App\Http\Controllers\TrailReportController::class, 'store'])->middleware('throttle:5,1,trail-report')->name('routes.trail-reports.store');
    Route::get('/routes/{route}/versions/create', [ProvenanceController::class, 'createVersion'])->name('routes.versions.create');
    Route::post('/routes/{route}/versions', [ProvenanceController::class, 'storeVersion'])->name('routes.versions.store');
    Route::get('/routes/{route}/provenance/export-verification-logs', [ProvenanceController::class, 'exportVerificationLogs'])->name('routes.provenance.export-verification-logs');
    Route::post('/routes/{route}/provenance/{version}/verify', [ProvenanceController::class, 'verify'])->name('routes.provenance.verify');
    Route::post('/routes/{route}/provenance/{version}/restore', [ProvenanceController::class, 'restore'])->name('routes.provenance.restore');
});

// Admin Only - Delete Route
Route::delete('/routes/{route}', [RouteController::class, 'destroy'])
    ->name('routes.destroy')
    ->middleware('auth');

// Search
Route::get('/search', [SearchController::class, 'index'])->name('search.index');

// AI chat lives at the dedicated webchat (WEBCHAT_URL, default chat.rutestrip.ai.id).
// Old /chat links redirect there; the RAG endpoints below stay available.
Route::redirect('/chat', config('services.webchat.url'), 302)->name('chat.index');
Route::redirect('/chat/new', config('services.webchat.url'), 302)->name('chat.new');
Route::post('/chat/send', [ChatController::class, 'send'])->name('chat.send');
Route::get('/chat/history', [ChatController::class, 'history'])->name('chat.history');
Route::post('/search', [SearchController::class, 'search'])->name('search.submit');

// SUS usability evaluation
Route::get('/evaluation/sus', [SusResponseController::class, 'create'])->name('evaluation.sus.create');
Route::post('/evaluation/sus', [SusResponseController::class, 'store'])->name('evaluation.sus.store');

// Usability test of the app prototype (six tasks + SUS)
Route::get('/uji-kegunaan', [UsabilityTestController::class, 'create'])->name('usability.create');
Route::post('/uji-kegunaan', [UsabilityTestController::class, 'store'])->middleware('throttle:10,1')->name('usability.store');

// Documentation
Route::get('/arsitektur', function () {
    return view('architecture');
})->name('architecture');

// Cookie policy (linked from the cookie notice and the footer).
Route::view('/kebijakan-cookie', 'legal.cookies')->name('cookies.policy');

// Privacy policy and account deletion for the site, the AI Chat and the Android app
// (both addresses are given to the app store, so they stay public and stable).
Route::view('/kebijakan-privasi', 'legal.privacy')->name('privacy.policy');
Route::get('/hapus-akun', [\App\Http\Controllers\AccountDeletionController::class, 'show'])->name('account.delete');
Route::delete('/hapus-akun', [\App\Http\Controllers\AccountDeletionController::class, 'destroy'])
    ->middleware(['auth', 'throttle:5,1'])->name('account.destroy');

// Thesis defense slides, exported from the PowerPoint deck (python/tools/export_introduction_slides.py).
Route::get('/introduction', function () {
    $data = json_decode((string) file_get_contents(resource_path('data/introduction.json')), true);

    return view('introduction', ['slides' => $data['slides'] ?? []]);
})->name('introduction');

// User Authentication (Guest only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit')->middleware('throttle:5,1');
    Route::get('/admin/login', [AuthController::class, 'showAdminLoginForm'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'adminLogin'])->name('admin.login.submit');
});
// Account emails. Not in the guest group: the links are opened from a mail app, where the
// browser may or may not be signed in. Sending is throttled per address and per minute.
Route::controller(\App\Http\Controllers\AccountEmailController::class)->group(function () {
    Route::get('/lupa-sandi', 'forgot')->name('password.request');
    Route::post('/lupa-sandi', 'sendResetLink')->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-sandi/{token}', 'resetForm')->name('password.reset');
    Route::post('/reset-sandi', 'reset')->middleware('throttle:10,1')->name('password.update');
    Route::get('/email/verifikasi/{id}/{hash}', 'verify')->whereNumber('id')->middleware(['signed', 'throttle:20,1'])->name('verification.verify');
    Route::post('/email/verifikasi/kirim', 'resendVerification')->middleware(['auth', 'throttle:3,10'])->name('verification.send');
});
// "Masuk dengan Google": 404 until GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET are set.
// Not in the guest group: the Android app opens these in the phone's browser (?app=),
// where somebody may already be signed in. Without ?app= a signed-in visitor goes to the dashboard.
Route::get('/auth/google', [\App\Http\Controllers\GoogleAuthController::class, 'redirect'])->middleware('throttle:20,1')->name('auth.google');
Route::get('/auth/google/callback', [\App\Http\Controllers\GoogleAuthController::class, 'callback'])->middleware('throttle:20,1')->name('auth.google.callback');

// ALTCHA challenge for the register form. Fetched by the widget without
// X-Requested-With, so it runs without the session: otherwise it becomes the
// "previous URL" and a failed register would redirect the user to this JSON.
Route::get('/altcha/challenge', [AuthController::class, 'altchaChallenge'])
    ->name('altcha.challenge')
    ->middleware('throttle:30,1')
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ]);

// Logout
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// User Dashboard
Route::prefix('user')->name('user.')->middleware('auth')->group(function () {
    Route::get('/dashboard', [UserController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard/stats', [UserController::class, 'statsApi'])->name('dashboard.stats');
    Route::get('/favorites', [UserController::class, 'favorites'])->name('favorites');
    Route::post('/favorite/{route}', [UserController::class, 'toggleFavorite'])->name('favorite.toggle');
    Route::get('/history', [UserController::class, 'history'])->name('history');
    // user.profile, user.profile.update, user.password.update: see "Account settings" below.
});

// Admin Dashboard (role "admin" only: EnsureAdmin answers 403 to everyone else)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    // Users, activity, logs and moderation (App\Http\Controllers\Admin).
    Route::get('/pengguna', [\App\Http\Controllers\Admin\AdminUserController::class, 'index'])->name('users.index');
    Route::get('/pengguna/{user}', [\App\Http\Controllers\Admin\AdminUserController::class, 'show'])->whereNumber('user')->name('users.show');
    Route::post('/pengguna/{user}/peran', [\App\Http\Controllers\Admin\AdminUserController::class, 'updateRole'])->whereNumber('user')->name('users.role');
    Route::get('/uji-kegunaan', [UsabilityTestController::class, 'index'])->name('usability');
    Route::get('/uji-kegunaan/export', [UsabilityTestController::class, 'export'])->name('usability.export');
    Route::get('/aktivitas', [\App\Http\Controllers\Admin\AdminActivityController::class, 'index'])->name('activity');
    Route::get('/pengunjung', [\App\Http\Controllers\Admin\AdminVisitorController::class, 'index'])->name('visitors');
    Route::get('/sertifikat', [\App\Http\Controllers\Admin\AdminCertificateController::class, 'index'])->name('certificates');
    Route::post('/sertifikat/{certificate}/terbitkan', [\App\Http\Controllers\Admin\AdminCertificateController::class, 'approve'])->name('certificates.approve');
    Route::post('/sertifikat/{certificate}/tolak', [\App\Http\Controllers\Admin\AdminCertificateController::class, 'reject'])->name('certificates.reject');
    Route::get('/laporan-jalur', [\App\Http\Controllers\Admin\AdminTrailReportController::class, 'index'])->name('trail-reports');
    Route::post('/laporan-jalur/{report}/tampilkan', [\App\Http\Controllers\Admin\AdminTrailReportController::class, 'approve'])->whereNumber('report')->name('trail-reports.approve');
    Route::post('/laporan-jalur/{report}/tolak', [\App\Http\Controllers\Admin\AdminTrailReportController::class, 'reject'])->whereNumber('report')->name('trail-reports.reject');
    Route::delete('/laporan-jalur/{report}', [\App\Http\Controllers\Admin\AdminTrailReportController::class, 'destroy'])->whereNumber('report')->name('trail-reports.destroy');
    // Blog of RuteStrip Portal: write and publish articles, remove comments.
    Route::controller(\App\Http\Controllers\Admin\AdminBlogController::class)->prefix('blog')->group(function () {
        Route::get('/', 'index')->name('blog');
        Route::get('/tulis', 'create')->name('blog.create');
        Route::post('/', 'store')->name('blog.store');
        Route::post('/gambar', 'image')->middleware('throttle:30,1,admin-blog-image')->name('blog.image');
        Route::get('/{post}', 'edit')->whereNumber('post')->name('blog.edit');
        Route::put('/{post}', 'update')->whereNumber('post')->name('blog.update');
        Route::delete('/{post}', 'destroy')->whereNumber('post')->name('blog.destroy');
        Route::delete('/komentar/{comment}', 'destroyComment')->whereNumber('comment')->name('blog.comments.destroy');
    });
    Route::get('/log', [\App\Http\Controllers\Admin\AdminLogController::class, 'index'])->name('logs');
    Route::get('/moderasi', [\App\Http\Controllers\Admin\AdminModerationController::class, 'index'])->name('moderation');
    Route::delete('/moderasi/{message}', [\App\Http\Controllers\Admin\AdminModerationController::class, 'destroy'])->whereNumber('message')->name('moderation.destroy');
    Route::get('/kiriman', [\App\Http\Controllers\Admin\AdminSubmissionController::class, 'index'])->name('submissions');
    Route::post('/kiriman/{route}/setujui', [\App\Http\Controllers\Admin\AdminSubmissionController::class, 'approve'])->whereNumber('route')->name('submissions.approve');
    Route::post('/kiriman/{route}/tolak', [\App\Http\Controllers\Admin\AdminSubmissionController::class, 'reject'])->whereNumber('route')->name('submissions.reject');
    Route::post('/moderasi/{message}/abaikan', [\App\Http\Controllers\Admin\AdminModerationController::class, 'dismiss'])->whereNumber('message')->name('moderation.dismiss');
    // Linimasa posts and comments that hikers reported (same page, own forms).
    Route::delete('/moderasi/kiriman/{post}', [\App\Http\Controllers\Admin\AdminModerationController::class, 'destroyPost'])->whereNumber('post')->name('moderation.posts.destroy');
    Route::post('/moderasi/kiriman/{post}/abaikan', [\App\Http\Controllers\Admin\AdminModerationController::class, 'dismissPost'])->whereNumber('post')->name('moderation.posts.dismiss');
    Route::delete('/moderasi/komentar/{comment}', [\App\Http\Controllers\Admin\AdminModerationController::class, 'destroyComment'])->whereNumber('comment')->name('moderation.comments.destroy');
    Route::post('/moderasi/komentar/{comment}/abaikan', [\App\Http\Controllers\Admin\AdminModerationController::class, 'dismissComment'])->whereNumber('comment')->name('moderation.comments.dismiss');
    Route::post('/bulk-provenance-action', [AdminController::class, 'bulkProvenanceAction'])->name('bulk-provenance-action');
    Route::get('/paper-readiness', [AdminController::class, 'paperReadiness'])->name('paper-readiness');
    Route::get('/paper-readiness/export', [AdminController::class, 'exportPaperReadiness'])->name('paper-readiness.export');
    Route::get('/export-csv', [AdminController::class, 'exportCsv'])->name('export.csv');
    Route::get('/export-embeddings', [AdminController::class, 'exportEmbeddings'])->name('export.embeddings');
    Route::get('/evaluation/provenance', [AdminEvaluationController::class, 'provenance'])->name('evaluation.provenance');
    Route::get('/evaluation/provenance/export-summary', [AdminEvaluationController::class, 'exportSummary'])->name('evaluation.provenance.export-summary');
    Route::get('/evaluation/provenance/export-versions', [AdminEvaluationController::class, 'exportVersions'])->name('evaluation.provenance.export-versions');
    Route::get('/paper-outputs/provenance', [AdminEvaluationController::class, 'paperOutputs'])->name('paper-outputs.provenance');
    Route::post('/paper-outputs/provenance/capture-evaluation-snapshot', [AdminEvaluationController::class, 'captureEvaluationSnapshot'])->name('paper-outputs.provenance.capture-evaluation-snapshot');
    Route::get('/paper-outputs/provenance/export-integrity', [AdminEvaluationController::class, 'exportIntegrityTable'])->name('paper-outputs.provenance.export-integrity');
    Route::get('/paper-outputs/provenance/export-version-recovery', [AdminEvaluationController::class, 'exportVersionRecoveryTable'])->name('paper-outputs.provenance.export-version-recovery');
    Route::get('/paper-outputs/provenance/export-black-box-testing', [AdminEvaluationController::class, 'exportBlackBoxTestingTable'])->name('paper-outputs.provenance.export-black-box-testing');
    Route::get('/paper-outputs/provenance/export-sus-responses', [AdminEvaluationController::class, 'exportSusResponses'])->name('paper-outputs.provenance.export-sus-responses');
    Route::get('/paper-outputs/provenance/export-recommendation-precision', [AdminEvaluationController::class, 'exportRecommendationPrecisionTable'])->name('paper-outputs.provenance.export-recommendation-precision');
    Route::get('/paper-outputs/provenance/export-before-after', [AdminEvaluationController::class, 'exportBeforeAfterTable'])->name('paper-outputs.provenance.export-before-after');
    Route::get('/paper-outputs/provenance/export-evaluation-results', [AdminEvaluationController::class, 'exportEvaluationResults'])->name('paper-outputs.provenance.export-evaluation-results');
});

// ---------------------------------------------------------------------------
// Account settings (unified account for the site and the chat, docs/SSO.md).
// The old profile page redirects here; its form routes keep their names and
// go through SettingsController so a password change always bumps sso_version.
// SSO JSON API: routes/api.php.
// ---------------------------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'show'])->name('settings');
    Route::post('/settings', [\App\Http\Controllers\SettingsController::class, 'update'])->name('settings.update');
    Route::get('/user/profile', fn () => redirect()->route('settings', status: 301))->name('user.profile');
    Route::put('/user/profile', [\App\Http\Controllers\SettingsController::class, 'updateProfile'])->name('user.profile.update');
    Route::put('/user/password', [\App\Http\Controllers\SettingsController::class, 'updatePassword'])->name('user.password.update');
    // Own uploads and app recordings with their review status (pending / published / rejected).
    Route::get('/akun/kiriman', [\App\Http\Controllers\SubmissionController::class, 'index'])->name('account.submissions');
});

// ---------------------------------------------------------------------------
// Linimasa (social timeline, docs/API.md): the timeline, post and profile pages are
// public and read-only for guests (noindex); the "following" feed, search, saved
// posts and every action need a login. The two "/masuk" links are where a guest's
// like, save and follow buttons point: login first, then back to the page.
// Actions are CSRF forms that answer JSON when fetched (LinimasaController).
// ---------------------------------------------------------------------------
Route::controller(\App\Http\Controllers\LinimasaController::class)->group(function () {
    Route::middleware('throttle:120,1,web-social-read')->group(function () {
        Route::get('/linimasa', 'index')->name('linimasa');
        Route::get('/p/{post}', 'show')->whereNumber('post')->name('posts.show');
        Route::get('/p/{post}/masuk', 'login')->whereNumber('post')->name('posts.login');
        Route::get('/u/{user}', 'profile')->whereNumber('user')->name('profiles.show');
        Route::get('/u/{user}/pengikut', 'followers')->whereNumber('user')->name('profiles.followers');
        Route::get('/u/{user}/mengikuti', 'following')->whereNumber('user')->name('profiles.following');
    });
    Route::middleware('auth')->group(function () {
        Route::get('/linimasa/masuk', fn () => redirect()->route('linimasa'))->name('linimasa.login');
        Route::get('/u/{user}/masuk', fn (string $user) => redirect()->route('profiles.show', $user))->whereNumber('user')->name('profiles.login');
        Route::get('/linimasa/cari', 'search')->middleware('throttle:60,1,web-user-search')->name('linimasa.search');
        Route::get('/linimasa/notifikasi', 'notifications')->name('linimasa.notifications');
        Route::get('/akun/disimpan', 'saved')->name('account.saved');
        Route::post('/linimasa', 'store')->middleware('throttle:10,1,web-post')->name('posts.store');
        Route::delete('/p/{post}', 'destroy')->whereNumber('post')->middleware('throttle:30,1,web-post-delete')->name('posts.destroy');
        Route::match(['post', 'delete'], '/p/{post}/suka', 'like')->whereNumber('post')->middleware('throttle:60,1,web-post-like')->name('posts.like');
        Route::match(['post', 'delete'], '/p/{post}/simpan', 'save')->whereNumber('post')->middleware('throttle:60,1,web-post-save')->name('posts.save');
        Route::post('/p/{post}/komentar', 'comment')->whereNumber('post')->middleware('throttle:20,1,web-comment')->name('posts.comments.store');
        Route::delete('/komentar/{comment}', 'destroyComment')->whereNumber('comment')->middleware('throttle:30,1,web-comment-delete')->name('comments.destroy');
        Route::post('/p/{post}/laporkan', 'report')->whereNumber('post')->middleware('throttle:20,1,web-social-report')->name('posts.report');
        Route::post('/komentar/{comment}/laporkan', 'reportComment')->whereNumber('comment')->middleware('throttle:20,1,web-social-report')->name('comments.report');
        Route::match(['post', 'delete'], '/u/{user}/ikuti', 'follow')->whereNumber('user')->middleware('throttle:30,1,web-follow')->name('profiles.follow');
    });
});

// ---------------------------------------------------------------------------
// Site UI: language switch (ID | EN, rs_lang cookie, see SetLocale) and likes
// without login (guests are identified by the rs_vid visitor cookie).
// ---------------------------------------------------------------------------
// Live position link opened by family or the basecamp (no login, secret token, noindex).
Route::get('/lacak', [\App\Http\Controllers\LiveShareController::class, 'enter'])->middleware('throttle:30,1')->name('live.enter');
Route::get('/lacak/{token}', [\App\Http\Controllers\LiveShareController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{1,64}')->middleware('throttle:60,1')->name('live.show');
Route::get('/lacak/{token}/data', [\App\Http\Controllers\LiveShareController::class, 'data'])
    ->where('token', '[A-Za-z0-9]{1,64}')->middleware('throttle:60,1')->name('live.data');

Route::get('/lang/{locale}', [\App\Http\Controllers\LocaleController::class, 'switch'])
    ->whereIn('locale', \App\Http\Middleware\SetLocale::SUPPORTED)
    ->name('lang.switch');
Route::post('/routes/{route}/like', [RouteController::class, 'toggleLike'])
    ->middleware('throttle:30,1')
    ->name('routes.like.toggle');

// ---------------------------------------------------------------------------
// Floating widgets (components/floating-assistants):
// - right: "Asisten RuteStrip" Q&A chatbot for everyone (POST JSON
//   {message, history} -> {reply}; CSRF, rate limited per IP in the controller);
// - left: "Obrolan Pendaki", community chat between logged-in hikers (JSON,
//   auth, guests get 401; limits in CommunityChatController). The guest
//   "Daftar / Masuk" link brings the visitor back to the page afterwards;
//   /assistant/chat/login is the old address of that link.
// ---------------------------------------------------------------------------
Route::post('/assistant', [\App\Http\Controllers\AssistantController::class, 'ask'])->name('assistant.ask');
Route::get('/komunitas/masuk', [\App\Http\Controllers\CommunityChatController::class, 'login'])->name('community.login');
Route::get('/assistant/chat/login', [\App\Http\Controllers\CommunityChatController::class, 'login'])->name('assistant.chat.login');
// Throttle prefixes keep these counters apart from other "throttle:x,y" routes
// (without a prefix every such route shares one counter per user).
Route::prefix('komunitas/chat')->name('community.chat.')->middleware('auth')
    ->controller(\App\Http\Controllers\CommunityChatController::class)->group(function () {
        Route::get('/', 'index')->middleware('throttle:90,1,cc-read')->name('index');
        Route::get('/latest', 'latest')->middleware('throttle:30,1,cc-latest')->name('latest');
        Route::post('/', 'store')->name('store');
        Route::delete('/{message}', 'destroy')->whereNumber('message')->middleware('throttle:30,1,cc-delete')->name('destroy');
        Route::post('/{message}/report', 'report')->whereNumber('message')->middleware('throttle:20,1,cc-report')->name('report');
    });
