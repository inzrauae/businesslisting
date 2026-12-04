<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\ImageService;
use App\Support\SiteData;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = User::where('role', 'user')->withCount(['listings', 'listings as live_count' => fn ($l) => $l->live()]);
        if ($term = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
        }
        if ($request->query('filter') === 'unverified') {
            $q->where('is_verified', false);
        } elseif ($request->query('filter') === 'blocked') {
            $q->where('status', 'blocked');
        }

        return view('admin.users.index', ['users' => $q->latest()->paginate(25)->withQueryString()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 403);
        $v = $request->validate([
            'is_verified' => 'nullable|boolean',
            'status' => 'nullable|in:active,blocked',
            'seller_type' => 'nullable|in:owner,broker,agent',
        ]);
        $user->update(array_filter($v, fn ($x) => $x !== null));

        return back()->with('ok', "{$user->name} updated.");
    }

    /** Super admin only: delete a registered user with all their ads, photos, payments and saved ads. */
    public function destroy(Request $request, User $user, ImageService $images): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403, 'Only the super admin can delete users.');
        abort_if($user->isAdmin(), 403);

        $user->load('listings.photos');
        foreach ($user->listings as $listing) {
            foreach ($listing->photos as $p) {
                $images->delete($p->path, $p->thumb_path);
            }
        }
        $ads = $user->listings->count();
        $name = $user->name ?: ($user->email ?: $user->phone);

        DB::transaction(function () use ($user) {
            OtpCode::whereIn('target', array_filter([$user->email, $user->phone]))->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            foreach ($user->listings as $listing) {
                $listing->photos()->delete();
                $listing->delete(); // payments, inquiries and saves of the ad go with it
            }
            $user->savedListings()->detach();
            $user->delete();
        });
        SiteData::forget();

        return redirect()->route('admin.users.index')->with('ok', "{$name} was deleted" . ($ads ? " with {$ads} ad" . ($ads > 1 ? 's' : '') : '') . '.');
    }
}
