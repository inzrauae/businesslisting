<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Support\AgentStats;
use App\Support\SiteData;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The Trilink field agent's own dashboard: ads brought in under their agent ID and the commission for each month. */
class AgentController extends Controller
{
    public function dashboard(Request $request): View
    {
        $agent = $request->user();
        abort_unless($agent->isAgent(), 403, 'This page is only for Trilink agents.');

        $month = AgentStats::month($request->query('month'));
        $stats = AgentStats::forMonth($month, [$agent->id])[$agent->id] ?? AgentStats::empty();
        $end = $month->endOfMonth();
        $ads = Listing::withTrashed()->with('plan')->where('agent_id', $agent->id)
            ->where(fn ($q) => $q->whereBetween('created_at', [$month, $end])->orWhereBetween('first_published_at', [$month, $end]))
            ->latest()->get();

        return view('site.agent', [
            'boot' => SiteData::boot(),
            'meta' => [],
            'agent' => $agent,
            'month' => $month,
            'months' => collect(range(0, 11))->map(fn ($i) => now()->startOfMonth()->subMonthsNoOverflow($i)),
            'plans' => AgentStats::plans(),
            'stats' => $stats,
            'ads' => $ads,
            'allTime' => Listing::withTrashed()->where('agent_id', $agent->id)->whereNotNull('first_published_at')->count(),
            'link' => route('post-ad', ['agent' => $agent->agent_code]),
        ]);
    }

    /** Short status label for an agent's ad. */
    public static function statusLabel(Listing $l): string
    {
        return match (true) {
            $l->trashed() => 'Deleted',
            $l->isLive() => 'Live',
            $l->status === 'pending' => 'Waiting for approval',
            $l->status === 'rejected' => 'Rejected',
            $l->status === 'sold' => 'Sold',
            default => 'Ended',
        };
    }
}
