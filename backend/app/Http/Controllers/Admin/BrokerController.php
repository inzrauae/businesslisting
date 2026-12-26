<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BrokerPackage;
use App\Models\BrokerSubscription;
use App\Models\Plan;
use App\Services\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Broker packages (what we sell) and broker orders (who bought, payment, ads used). */
class BrokerController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');
        $q = BrokerSubscription::with(['user', 'plan', 'agent'])->withCount(['listings as used_count' => fn ($l) => $l->where('status', '!=', 'rejected')]);
        match ($status) {
            'pending' => $q->where('status', 'pending'),
            'active' => $q->where('status', 'active')->where('ends_at', '>', now()),
            'ended' => $q->where(fn ($w) => $w->where('status', 'cancelled')->orWhere(fn ($a) => $a->where('status', 'active')->where('ends_at', '<=', now()))),
            default => null,
        };

        return view('admin.brokers.index', [
            'status' => $status,
            'subs' => $q->latest()->paginate(25)->withQueryString(),
            'packages' => BrokerPackage::with('plan')->withCount('subscriptions')->orderBy('sort')->orderBy('price')->get(),
            'plans' => Plan::where('price', '>', 0)->orderBy('sort')->get(),
            'counts' => [
                'pending' => BrokerSubscription::where('status', 'pending')->count(),
                'active' => BrokerSubscription::where('status', 'active')->where('ends_at', '>', now())->count(),
            ],
            'revenue' => (int) BrokerSubscription::whereNotNull('paid_at')->where('paid_at', '>=', now()->startOfMonth())->sum('price'),
        ]);
    }

    private function packageRules(): array
    {
        return [
            'name' => 'required|string|max:60',
            'ads_limit' => 'required|integer|min:1|max:10000',
            'months' => 'required|integer|min:1|max:24',
            'price' => 'required|integer|min:0|max:100000000',
            'agent_commission' => 'nullable|integer|min:0|max:100000000',
            'plan_id' => 'required|exists:plans,id',
            'description' => 'nullable|string|max:300',
            'sort' => 'nullable|integer|min:0|max:999',
        ];
    }

    public function storePackage(Request $request): RedirectResponse
    {
        $v = $request->validate($this->packageRules());
        $pkg = BrokerPackage::create(['agent_commission' => (int) ($v['agent_commission'] ?? 0)] + $v + ['is_active' => true, 'sort' => $v['sort'] ?? 0]);

        return back()->with('ok', "Broker package {$pkg->name} added. It now shows on the Packages page.");
    }

    public function updatePackage(Request $request, BrokerPackage $package): RedirectResponse
    {
        if ($request->has('is_active') && ! $request->has('name')) {
            $package->update(['is_active' => $request->boolean('is_active')]);

            return back()->with('ok', $package->is_active ? "{$package->name} is shown on the website again." : "{$package->name} is hidden from the website. Brokers who bought it keep it.");
        }
        $v = $request->validate($this->packageRules());
        $package->update(['agent_commission' => (int) ($v['agent_commission'] ?? 0)] + $v + ['sort' => $v['sort'] ?? $package->sort]);

        return back()->with('ok', "Broker package {$package->name} saved. Brokers who already bought it keep what they paid for.");
    }

    public function destroyPackage(BrokerPackage $package): RedirectResponse
    {
        if ($package->subscriptions()->exists()) {
            $package->update(['is_active' => false]);

            return back()->with('ok', "{$package->name} has orders, so it was hidden instead of deleted.");
        }
        $package->delete();

        return back()->with('ok', "Broker package {$package->name} deleted.");
    }

    /** Payment received: start the package now. */
    public function activate(Request $request, BrokerSubscription $sub, Notifier $notifier): RedirectResponse
    {
        abort_unless($sub->status === 'pending', 422, 'This order is not waiting for payment.');
        $v = $request->validate(['method' => 'required|in:bank_transfer,cash,online', 'reference' => 'nullable|string|max:100']);
        $sub->activate($v['method'], $v['reference'] ?? null, $request->user()->id);
        $sub->load('plan', 'user');

        $notifier->toUser($sub->user, "Your broker package {$sub->name} is active", 'Your broker package is ready', [
            "Thank you for your payment ({$sub->ref()}).",
            "You can now post up to {$sub->ads_limit} ads until {$sub->ends_at->format('j M Y')}. Each ad is a {$sub->plan->name} ad, with no payment per ad.",
            'On Post Ad, choose "Your broker package" in the package step.',
        ], 'Post an ad', route('post-ad'));

        return back()->with('ok', "Payment recorded. {$sub->user->name}'s {$sub->name} package is active until {$sub->ends_at->format('j M Y')}."
            . ($sub->agent_id ? ' Agent ' . ($sub->agent?->code ?? '') . ' earns Rs. ' . number_format((int) $sub->agent_commission) . ' for it.' : ''));
    }

    public function cancel(BrokerSubscription $sub): RedirectResponse
    {
        $sub->update(['status' => 'cancelled']);

        return back()->with('ok', "Broker order {$sub->ref()} cancelled. Ads already posted from it stay live.");
    }
}
