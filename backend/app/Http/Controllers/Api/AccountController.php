<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Setting;
use App\Services\ImageService;
use App\Services\Notifier;
use App\Support\SiteData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Things a logged-in user does: saved ads, their own ads and buyer inquiries. */
class AccountController extends Controller
{
    /** POST /api/saved/{ref} — save or unsave an ad. */
    public function toggleSaved(Request $request, string $ref): JsonResponse
    {
        $listing = Listing::where('ref', $ref)->firstOrFail();
        $user = $request->user();
        $saved = $user->savedListings()->where('listing_id', $listing->id)->exists();
        $saved
            ? $user->savedListings()->detach($listing->id)
            : $user->savedListings()->attach($listing->id, ['price_when_saved' => $listing->price]);

        return response()->json(['saved' => ! $saved, 'refs' => $user->savedListings()->pluck('ref')]);
    }

    /** GET /api/saved — saved ads for the logged-in user. */
    public function saved(Request $request): JsonResponse
    {
        $ads = $request->user()->savedListings()->live()->with(Listing::cardRelations())->latest('saved_listings.created_at')->get();

        return response()->json(['data' => SiteData::cards($ads)]);
    }

    /** GET /api/my/listings — the seller's own ads, in every status. */
    public function myListings(Request $request): JsonResponse
    {
        $ads = $request->user()->listings()->with(Listing::cardRelations())->withCount([
            'inquiries', 'inquiries as new_inquiries' => fn ($q) => $q->where('status', 'new'),
        ])->with(['payments' => fn ($q) => $q->with('plan')->latest()])->latest()->get();

        return response()->json(['data' => $ads->map(fn ($l) => $l->toCard() + [
            'status' => $l->status,
            'plan' => $l->plan->name,
            'views' => $l->views,
            'inquiries' => $l->inquiries_count,
            'new_inquiries' => $l->new_inquiries,
            'expires' => $l->expires_at?->toDateString(),
            'reason' => $l->rejection_reason,
            'payment' => $l->payments->firstWhere('kind', 'listing')?->status,
            'amount' => $l->plan->price,
            'plan_key' => $l->plan->key,
            'plan_price' => (int) $l->plan->price,
            'upgrade' => ($u = $l->payments->first(fn ($p) => $p->kind === 'upgrade' && $p->status === 'pending'))
                ? ['plan' => $u->plan->name, 'amount' => (int) $u->amount] : null,
        ])]);
    }

    /** POST /api/my/listings/{ref}/sold */
    public function markSold(Request $request, string $ref): JsonResponse
    {
        $listing = $request->user()->listings()->where('ref', $ref)->firstOrFail();
        $listing->update(['status' => 'sold']);
        SiteData::forget();

        return response()->json(['ok' => true, 'status' => 'sold']);
    }

    /**
     * POST /api/my/listings/{ref}/upgrade — move a live ad to a bigger package.
     * The seller pays the difference by bank transfer; the change happens when the admin marks it paid.
     */
    public function upgrade(Request $request, string $ref, Notifier $notifier): JsonResponse
    {
        $listing = $request->user()->listings()->with('plan')->where('ref', $ref)->firstOrFail();
        $v = $request->validate(['plan' => 'required|string|exists:plans,key']);
        $plan = Plan::where('key', $v['plan'])->where('is_active', true)->first();

        if ($listing->status !== 'active' || ! $listing->isLive()) {
            throw ValidationException::withMessages(['plan' => 'Only live ads can be upgraded.']);
        }
        if (! $plan || $plan->price <= $listing->plan->price) {
            throw ValidationException::withMessages(['plan' => 'Please choose a bigger package than your current one.']);
        }
        if ($listing->payments()->where('kind', 'upgrade')->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['plan' => 'This ad already has an upgrade waiting for payment.']);
        }

        $amount = (int) ($plan->price - $listing->plan->price);
        Payment::create([
            'listing_id' => $listing->id, 'user_id' => $listing->user_id, 'plan_id' => $plan->id,
            'kind' => 'upgrade', 'from_plan_id' => $listing->plan_id, 'amount' => $amount,
        ]);

        $bank = Setting::get('bank_details');
        $notifier->toUser($request->user(), "Upgrade request for your ad {$listing->ref}", 'Almost done: please pay for your upgrade', array_values(array_filter([
            "Ad: {$listing->ref} — {$listing->title}",
            "Upgrade: {$listing->plan->name} → {$plan->name}",
            'Amount to pay: Rs. ' . number_format($amount) . " (use {$listing->ref} as the reference)",
            $bank,
            'Your ad stays live meanwhile. The new package starts as soon as we confirm the payment.',
        ])), 'View my ads', route('my-ads'));
        $notifier->toAdmins("Upgrade request: {$listing->ref} {$listing->plan->name} → {$plan->name}", [
            "{$listing->title}",
            'To collect: Rs. ' . number_format($amount) . " from {$listing->contact_name}, {$listing->contact_phone}",
        ], route('admin.payments.index'));

        return response()->json([
            'ok' => true, 'ref' => $listing->ref, 'plan' => $plan->name, 'amount' => $amount, 'bank_details' => $bank,
        ]);
    }

    /** DELETE /api/my/listings/{ref} */
    public function destroy(Request $request, string $ref, ImageService $images): JsonResponse
    {
        $listing = $request->user()->listings()->with('photos')->where('ref', $ref)->firstOrFail();
        foreach ($listing->photos as $p) {
            $images->delete($p->path, $p->thumb_path);
        }
        $listing->photos()->delete();
        $listing->delete();
        SiteData::forget();

        return response()->json(['ok' => true]);
    }

    /** GET /api/my/inquiries — messages and offers buyers sent to this seller. */
    public function inquiries(Request $request): JsonResponse
    {
        $items = Inquiry::whereHas('listing', fn ($q) => $q->where('user_id', $request->user()->id))
            ->with('listing:id,ref,title')->latest()->limit(200)->get();

        // opening the list marks them as read
        Inquiry::whereIn('id', $items->where('status', 'new')->pluck('id'))->update(['status' => 'read']);

        return response()->json(['data' => $items->map(fn ($i) => [
            'id' => $i->id, 'type' => $i->type, 'name' => $i->name, 'phone' => $i->phone,
            'message' => $i->message, 'amount' => $i->offer_amount, 'new' => $i->status === 'new',
            'ad' => $i->listing?->ref, 'ad_title' => $i->listing?->title, 'at' => $i->created_at->diffForHumans(),
        ])]);
    }
}
