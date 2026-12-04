<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $monthStart = now()->startOfMonth();

        return view('admin.dashboard', [
            'stats' => [
                'pending' => Listing::where('status', 'pending')->count(),
                'live' => Listing::live()->count(),
                'live_rent' => Listing::live()->where('deal', 'rent')->count(),
                'unpaid' => Payment::where('status', 'pending')->count(),
                'unpaid_sum' => (int) Payment::where('status', 'pending')->sum('amount'),
                'revenue_month' => (int) Payment::where('status', 'paid')->where('paid_at', '>=', $monthStart)->sum('amount'),
                'messages' => ContactMessage::where('status', 'new')->count(),
                'inquiries_week' => Inquiry::where('created_at', '>=', now()->subWeek())->count(),
                'users' => User::where('role', 'user')->count(),
                'new_users_week' => User::where('role', 'user')->where('created_at', '>=', now()->subWeek())->count(),
                'expiring' => Listing::live()->whereBetween('expires_at', [now(), now()->addDays(3)])->count(),
            ],
            'pendingAds' => Listing::with(['plan', 'category', 'district', 'photos', 'payments'])
                ->where('status', 'pending')->oldest()->limit(8)->get(),
            'recentPayments' => Payment::with(['listing', 'plan'])->latest()->limit(6)->get(),
            'byPlan' => Listing::live()->join('plans', 'plans.id', '=', 'listings.plan_id')
                ->selectRaw('plans.name, count(*) n')->groupBy('plans.name', 'plans.sort')->orderBy('plans.sort')->pluck('n', 'name'),
        ]);
    }
}
