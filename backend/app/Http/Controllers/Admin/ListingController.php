<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Category;
use App\Models\District;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\Plan;
use App\Models\User;
use App\Services\ImageService;
use App\Services\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ListingController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');
        $q = Listing::with(['plan', 'category', 'district', 'photos', 'user', 'payments', 'agent'])->withCount('inquiries');

        if ($status === 'live') {
            $q->live();
        } elseif ($status !== 'all') {
            $q->where('status', $status);
        }
        if ($term = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('ref', $term)->orWhere('title', 'like', "%{$term}%")
                ->orWhere('contact_phone', 'like', "%{$term}%")->orWhere('contact_name', 'like', "%{$term}%"));
        }
        if (in_array($deal = $request->query('deal'), ['sale', 'rent'], true)) {
            $q->where('deal', $deal);
        }
        if ($group = $request->query('group')) {
            $q->whereHas('category', fn ($c) => $c->where('group', $group));
        }
        if ($code = trim((string) $request->query('agent'))) {
            $q->whereHas('agent', fn ($a) => $a->where('code', Agent::normalizeCode($code)));
        }
        if ($plan = $request->query('plan')) {
            $q->whereHas('plan', fn ($p) => $p->where('key', $plan));
        }

        $counts = Listing::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');

        return view('admin.listings.index', [
            'listings' => $q->latest()->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => $counts,
            'plans' => Plan::orderBy('sort')->get(),
        ]);
    }

    public function show(Listing $listing): View
    {
        $listing->load(['plan', 'category', 'district', 'photos', 'user', 'payments.recorder', 'inquiries']);

        return view('admin.listings.show', [
            'l' => $listing,
            'categories' => Category::orderBy('group')->orderBy('sort')->get(),
            'districts' => District::orderBy('name')->get(),
            'plans' => Plan::orderBy('sort')->get(),
        ]);
    }

    public function update(Request $request, Listing $listing): RedirectResponse
    {
        $v = $request->validate([
            'title' => 'required|string|min:5|max:120',
            'price' => 'required|integer|min:1',
            'negotiable' => 'nullable|boolean',
            'deal' => 'required|in:sale,rent',
            'rent_period' => 'nullable|in:day,week,month',
            'price_unit' => 'nullable|in:total,perch',
            'category_id' => 'required|exists:categories,id',
            'district_id' => 'required|exists:districts,id',
            'plan_id' => 'required|exists:plans,id',
            'town' => 'required|string|max:60',
            'description' => 'required|string|min:10|max:3000',
            'specs' => 'nullable|string|max:300',
            'details' => 'nullable|string|max:2000',
            'features' => 'nullable|string|max:600',
            'contact_name' => 'required|string|max:80',
            'contact_phone' => ['required', 'regex:/^07\d{8}$/'],
            'expires_at' => 'nullable|date',
            'agent_code' => 'nullable|string|max:12',
        ]);

        // "4 Bed, 3 Bath" -> ['4 Bed', '3 Bath'];  "Land size: 20 perches" lines -> ['Land size' => '20 perches']
        $v['specs'] = array_values(array_filter(array_map('trim', explode(',', (string) ($v['specs'] ?? '')))));
        $details = [];
        foreach (preg_split('/\r?\n/', (string) ($v['details'] ?? '')) as $line) {
            if (str_contains($line, ':')) {
                [$k, $val] = array_map('trim', explode(':', $line, 2));
                if ($k !== '' && $val !== '') {
                    $details[$k] = $val;
                }
            }
        }
        $v['details'] = $details;
        $feats = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) ($v['features'] ?? ''))))));
        $v['features'] = $feats ? array_slice($feats, 0, 30) : null;
        $v['negotiable'] = $request->boolean('negotiable');
        $v['rent_period'] = $v['deal'] === 'rent' ? ($v['rent_period'] ?? 'month') : null;
        $v['price_unit'] = $v['deal'] === 'sale' && ($v['price_unit'] ?? '') === 'perch' ? 'perch' : null;

        // the agent credited for the ad (any agent, also a stopped one, so old ads can be corrected)
        $code = Agent::normalizeCode($v['agent_code'] ?? null);
        unset($v['agent_code']);
        $agent = $code === '' ? null : Agent::where('code', $code)->first();
        if ($code !== '' && ! $agent) {
            return back()->withInput()->withErrors(['agent_code' => "There is no agent with ID {$code}."]);
        }
        $v['agent_id'] = $agent?->id;

        $listing->update($v);
        if ($listing->wasChanged('agent_id')) { // count it for the new agent with today's rate
            $listing->forceFill(['agent_plan_id' => null, 'agent_commission' => null])->save();
            $listing->load('plan')->lockAgentCommission();
        }

        return back()->with('ok', "Ad {$listing->ref} saved.");
    }

    public function approve(Request $request, Listing $listing, Notifier $notifier): RedirectResponse
    {
        $listing->load('plan');
        if ($listing->needsPayment() && ! $request->boolean('force')) {
            return back()->withErrors(['approve' => "This is a {$listing->plan->name} ad and payment is not marked as paid yet. Record the payment first, or tick \"approve without payment\"."]);
        }
        if ($listing->published_at && $listing->expires_at?->isFuture()) {
            // an edited ad coming back from review keeps its original end date
            $listing->forceFill(['status' => 'active', 'rejection_reason' => null])->save();
        } else {
            $listing->publish();
        }
        if ($request->boolean('verified') && $listing->canBeVerified()) {
            $listing->forceFill(['verified_at' => now()])->save();
        }
        $notifier->toUser($listing->user, "Your ad {$listing->ref} is now live", 'Good news! Your ad is live', [
            "{$listing->title} ({$listing->ref}) is now on Trilink Holdings.",
            "It stays live until {$listing->expires_at->format('d M Y')}. Buyers will call or WhatsApp you on {$listing->contact_phone}.",
            'Share your ad link with friends and on social media to reach more buyers.',
        ], 'View your ad', route('ad', $listing->ref),
            "Good news! Your Trilink ad {$listing->ref} is now live until {$listing->expires_at->format('d M Y')}: " . route('ad', $listing->ref));

        return back()->with('ok', "Ad {$listing->ref} approved and live until {$listing->expires_at->format('d M Y')}.");
    }

    public function reject(Request $request, Listing $listing, Notifier $notifier): RedirectResponse
    {
        $v = $request->validate(['reason' => 'required|string|max:250']);
        $listing->update(['status' => 'rejected', 'rejection_reason' => $v['reason']]);
        $phone = \App\Models\Setting::get('site_phone');
        $notifier->toUser($listing->user, "Your ad {$listing->ref} was not approved", 'Your ad was not approved', [
            "{$listing->title} ({$listing->ref})",
            "Reason: {$v['reason']}",
            "Please call or WhatsApp us on {$phone} and we will help you fix it.",
        ], 'Contact us', route('contact'),
            "Your Trilink ad {$listing->ref} was not approved: {$v['reason']} Call {$phone} for help.");

        return back()->with('ok', "Ad {$listing->ref} rejected.");
    }

    public function status(Request $request, Listing $listing): RedirectResponse
    {
        $v = $request->validate(['status' => ['required', Rule::in(['pending', 'sold', 'expired'])]]);
        $listing->update(['status' => $v['status']]);

        return back()->with('ok', "Ad {$listing->ref} marked as {$v['status']}.");
    }

    /** Add or remove the "Verified" badge on a paid ad. */
    public function verify(Request $request, Listing $listing): RedirectResponse
    {
        $listing->load('plan');
        $on = $request->boolean('verified');
        if ($on && ! $listing->canBeVerified()) {
            return back()->withErrors(['verified' => 'Only ads on a paid package (Basic, Standard or Premium) can be marked as verified.']);
        }
        $listing->forceFill(['verified_at' => $on ? now() : null])->save();

        return back()->with('ok', $on ? "Ad {$listing->ref} is now marked as verified." : "Verified badge removed from ad {$listing->ref}.");
    }

    public function destroy(Listing $listing): RedirectResponse
    {
        $listing->delete();

        return redirect()->route('admin.listings.index')->with('ok', "Ad {$listing->ref} deleted.");
    }

    public function destroyPhoto(Listing $listing, ListingPhoto $photo, ImageService $images): RedirectResponse
    {
        abort_unless($photo->listing_id === $listing->id, 404);
        $images->delete($photo->path, $photo->thumb_path);
        $photo->delete();

        return back()->with('ok', 'Photo removed.');
    }
}
