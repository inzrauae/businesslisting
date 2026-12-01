<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = User::where('role', 'user')->withCount(['listings', 'listings as live_count' => fn ($l) => $l->live()]);
        if ($term = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"));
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
            'seller_type' => 'nullable|in:owner,dealer,agent',
        ]);
        $user->update(array_filter($v, fn ($x) => $x !== null));

        return back()->with('ok', "{$user->name} updated.");
    }
}
