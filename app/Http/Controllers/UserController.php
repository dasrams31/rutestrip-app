<?php
namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Favorite;
use App\Models\HikingRoute;
use App\Models\LiveShare;
use App\Models\Post;
use App\Services\BadgeService;
use App\Services\SocialPresenter;
use App\Services\SocialService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * User Dashboard
     */
    public function dashboard(BadgeService $badges, SocialService $socialService, SocialPresenter $presenter)
    {
        $user = Auth::user();

        $stats = [
            'favorites' => $user->favorites()->count(),
            'searches'  => $user->searchHistories()->count(),
            'comments'  => $user->comments()->count(),
            'ratings'   => $user->ratings()->count(),
        ];

        $recentFavorites = $user->favoriteRoutes()->with('activeGpxVersion')->latest('favorites.created_at')->take(4)->get();
        $recentSearches  = $user->searchHistories()->latest()->take(5)->get();

        // Hiking record (same numbers as the public profile) and certificates still with the admin.
        $hiking = $badges->forUser($user);
        $pendingCertificates = Certificate::where('user_id', $user->id)->where('status', Certificate::PENDING)->count();

        // Linimasa: own counts, what is new since the notification list was last opened, last posts.
        $social = [
            'profile' => $presenter->profile($user, $user),
            'unread'  => $socialService->unreadNotifications($user),
            'posts'   => Post::visible()->where('user_id', $user->id)->latest('id')->take(3)->get(),
        ];

        // Own uploads and app recordings, whatever their review status (as on /akun/kiriman).
        $submissionQuery = fn () => HikingRoute::withoutGlobalScope('published')->where('uploaded_by', $user->id);
        $submissions = $submissionQuery()->latest('id')->take(3)
            ->get(['id', 'name', 'distance_km', 'source', 'review_status', 'review_note', 'created_at']);
        $submissionTotal = $submissionQuery()->count();

        // Live position links that are still open (started in the Android app).
        $liveShares = LiveShare::active()->where('user_id', $user->id)->orderByDesc('id')->get();

        // Saved trip plans: the coming ones first, then the ones already over.
        $today = \Carbon\Carbon::now(\App\Services\RouteConditionsService::TIMEZONE)->format('Y-m-d');
        $tripPlans = \App\Models\TripPlan::where('user_id', $user->id)->whereHas('route')->with('route')->get()
            ->sortBy(fn ($plan) => [$plan->hike_date->format('Y-m-d') < $today ? 1 : 0, $plan->hike_date->format('Y-m-d'), $plan->start])->values();

        return view('user.dashboard', compact(
            'user', 'stats', 'recentFavorites', 'recentSearches', 'hiking', 'pendingCertificates',
            'social', 'submissions', 'submissionTotal', 'liveShares', 'tripPlans',
        ));
    }

    /**
     * API endpoint for realtime dashboard stats
     */
    public function statsApi()
    {
        $user = Auth::user();

        return response()->json([
            'favorites' => $user->favorites()->count(),
            'searches'  => $user->searchHistories()->count(),
            'comments'  => $user->comments()->count(),
            'ratings'   => $user->ratings()->count(),
            'timestamp' => now()->format('H:i:s'),
        ]);
    }

    /**
     * Show all favorites
     */
    public function favorites()
    {
        $favorites = Auth::user()->favoriteRoutes()->paginate(12);
        return view('user.favorites', compact('favorites'));
    }

    /**
     * Toggle favorite route
     */
    public function toggleFavorite(HikingRoute $route)
    {
        $user     = Auth::user();
        $favorite = Favorite::where('user_id', $user->id)
            ->where('hiking_route_id', $route->id)
            ->first();

        if ($favorite) {
            $favorite->delete();
            return back()->with('success', __('Jalur dihapus dari favoritmu.'));
        }

        Favorite::create([
            'user_id'         => $user->id,
            'hiking_route_id' => $route->id,
        ]);

        return back()->with('success', __('Jalur disimpan ke favoritmu.'));
    }

    /**
     * Search history
     */
    public function history()
    {
        $histories = Auth::user()->searchHistories()->latest()->paginate(20);
        return view('user.history', compact('histories'));
    }

    /**
     * Edit profile form
     */
    public function editProfile()
    {
        return view('user.profile', ['user' => Auth::user()]);
    }

    /**
     * Update profile
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
        ]);

        $user->update($validated);

        return back()->with('success', 'Profil berhasil diperbarui!');
    }

    /**
     * Update password
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required',
            'password'         => 'required|string|min:6|confirmed',
        ]);

        $user = Auth::user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini salah.']);
        }

        $user->update(['password' => Hash::make($validated['password'])]);

        return back()->with('success', 'Password berhasil diperbarui!');
    }
}
