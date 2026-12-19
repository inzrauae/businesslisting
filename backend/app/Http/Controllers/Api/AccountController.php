<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\District;
use App\Models\ListingPhoto;
use Illuminate\Validation\Rule;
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
            'broker' => (bool) $l->broker_subscription_id, // posted from a broker package (not a normal personal ad)
            'can_offer' => (bool) $l->plan->can_receive_offers,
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
        OfferController::closeOpen($listing, 'sold', app(\App\Services\Notifier::class));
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

        return response()->json(self::requestUpgrade($listing, $v['plan'], $notifier));
    }

    /** Asks for a bigger package for a live ad (used by the seller and by the agent who posted it). */
    public static function requestUpgrade(Listing $listing, string $planKey, Notifier $notifier): array
    {
        $plan = Plan::where('key', $planKey)->where('is_active', true)->first();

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
        $notifier->toUser($listing->user, "Upgrade request for your ad {$listing->ref}", 'Almost done: please pay for your upgrade', array_values(array_filter([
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

        return ['ok' => true, 'ref' => $listing->ref, 'plan' => $plan->name, 'amount' => $amount, 'bank_details' => $bank];
    }

    /** Ads the seller may still edit (not sold, not expired). */
    public const EDITABLE = ['pending', 'active', 'rejected'];

    /** Everything the edit page needs about one of the seller's ads. */
    public static function editData(Listing $l): array
    {
        $kind = $l->kind();
        $details = collect($l->details ?? [])->except('Price')->all();

        return [
            'id' => $l->ref, 'status' => $l->status, 'title' => $l->title, 'price' => (int) $l->price,
            'negotiable' => (bool) $l->negotiable, 'deal' => $l->deal, 'rent_period' => $l->rent_period ?: 'month',
            'price_unit' => $l->price_unit ?: 'total', 'per_perch_ok' => $l->deal === 'sale' && $l->category->group === 'property',
            'kind' => $kind, 'cat' => $l->category->name, 'plan' => $l->plan->name, 'photo_limit' => (int) $l->plan->photo_limit,
            'district' => $l->district->name, 'town' => $l->town, 'desc' => $l->description,
            // the standard fields first, then any older labels the ad already has
            'fields' => array_values(array_unique(array_merge(Listing::DETAIL_FIELDS[$kind], array_keys($details)))),
            'details' => $details, 'features' => $l->features ?? [], 'feature_list' => Listing::FEATURES[$kind],
            'photos' => $l->photos->sortBy('sort')->map(fn ($p) => ['id' => $p->id, 'url' => $p->thumbUrl()])->values()->all(),
        ];
    }

    /**
     * POST /api/my/listings/{ref}/edit — the seller changes their own ad.
     * Price, "negotiable" and rent period apply straight away (and send price drop alerts);
     * changes to the text, details, facilities or photos send a live ad back to review.
     */
    public function update(Request $request, string $ref, ImageService $images, Notifier $notifier): JsonResponse
    {
        $listing = $request->user()->listings()->with(['plan', 'category', 'district', 'photos'])->where('ref', $ref)->firstOrFail();

        return response()->json(self::saveEdit($request, $listing, $images, $notifier));
    }

    /** Saves an edited ad (used by the seller and by the agent who posted it). */
    public static function saveEdit(Request $request, Listing $listing, ImageService $images, Notifier $notifier, ?string $editor = null): array
    {
        if (! in_array($listing->status, self::EDITABLE, true)) {
            throw ValidationException::withMessages(['title' => 'Sold and expired ads cannot be edited. Please post a new ad.']);
        }
        $kind = $listing->kind();
        $v = $request->validate([
            'title' => 'required|string|min:5|max:80',
            'price' => 'required|integer|min:1|max:99999999999',
            'negotiable' => 'nullable|boolean',
            'rent_period' => 'nullable|in:day,week,month',
            'price_unit' => 'nullable|in:total,perch',
            'cover' => ['nullable', 'regex:/^(id|new):\d+$/'],
            'district' => 'required|exists:districts,name',
            'town' => 'required|string|max:60',
            'desc' => 'required|string|min:30|max:1500',
            'details' => 'nullable|array|max:20',
            'details.*' => 'nullable|string|max:80',
            'features' => 'nullable|array|max:30',
            'features.*' => ['string', Rule::in(Listing::FEATURES[$kind])],
            'remove_photos' => 'nullable|array',
            'remove_photos.*' => 'integer',
            'photos' => 'nullable|array|max:15',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:8192',
        ], [
            'photos.*.uploaded' => 'A photo is too large to upload. Please choose a smaller photo (under 8 MB).',
            'photos.*.max' => 'A photo is too large. Please choose one under 8 MB.',
            'photos.*.image' => 'Please add photos only (JPG, PNG or WEBP).',
            'photos.*.mimes' => 'Please add photos only (JPG, PNG or WEBP).',
        ]);

        $remove = $listing->photos->whereIn('id', $v['remove_photos'] ?? []);
        $newFiles = $request->file('photos', []);
        $count = $listing->photos->count() - $remove->count() + count($newFiles);
        if ($count < 1) {
            throw ValidationException::withMessages(['photos' => 'Please keep at least 1 photo.']);
        }
        if ($count > $listing->plan->photo_limit) {
            throw ValidationException::withMessages(['photos' => "Your {$listing->plan->name} package allows {$listing->plan->photo_limit} photos. Remove some first, or upgrade your package."]);
        }

        // details: known labels only, empty values removed; "Price: Negotiable" follows the tick box
        $allowed = array_unique(array_merge(Listing::DETAIL_FIELDS[$kind], array_keys($listing->details ?? [])));
        $details = collect((array) $request->input('details', []))->only($allowed)->map(fn ($x) => trim((string) $x))->filter(fn ($x) => $x !== '')->all();
        $details = collect($allowed)->filter(fn ($k) => isset($details[$k]))->mapWithKeys(fn ($k) => [$k => $details[$k]])->all(); // standard order
        if (isset($details['Floor area'])) {
            $details['Floor area'] = Listing::floorArea($details['Floor area']);
        }
        $features = array_values(array_intersect(Listing::FEATURES[$kind], $v['features'] ?? []));
        $districtId = District::where('name', $v['district'])->value('id');

        $oldDetails = collect($listing->details ?? [])->except('Price')->all();
        $contentChanged = $v['title'] !== $listing->title || trim($v['desc']) !== trim($listing->description)
            || $v['town'] !== $listing->town || (int) $districtId !== (int) $listing->district_id
            || $details != $oldDetails || $features != ($listing->features ?? [])
            || $remove->isNotEmpty() || $newFiles;

        if ($request->boolean('negotiable')) {
            $details['Price'] = 'Negotiable';
        }

        foreach ($remove as $p) {
            $images->delete($p->path, $p->thumb_path);
            $p->delete();
        }
        $next = (int) $listing->photos()->max('sort') + 1;
        $created = [];
        foreach (array_values($newFiles) as $i => $file) {
            $created[] = $listing->photos()->create($images->store($file) + ['sort' => $next + $i]);
        }
        // the photo the seller chose as cover goes first (a new photo is checked with the rest of the changes)
        if (! empty($v['cover'])) {
            [$kind, $n] = explode(':', $v['cover']);
            $coverPhoto = $kind === 'new' ? ($created[(int) $n] ?? null) : $listing->photos()->whereKey((int) $n)->first();
            if ($coverPhoto) { // renumber: cover 0, the others keep their order after it
                $listing->photos()->get()->sortBy(fn ($p) => [$p->id === $coverPhoto->id ? 0 : 1, $p->sort, $p->id])
                    ->values()->each(fn ($p, $i) => $p->update(['sort' => $i]));
                $listing->unsetRelation('photos');
            }
        }

        $wasLive = $listing->status === 'active';
        $toReview = $contentChanged && $listing->status !== 'pending';
        $listing->fill([
            'title' => $v['title'], 'price' => $v['price'], 'negotiable' => $request->boolean('negotiable'),
            'rent_period' => $listing->deal === 'rent' ? ($v['rent_period'] ?? $listing->rent_period ?? 'month') : null,
            'price_unit' => $listing->deal === 'sale' && $listing->category->group === 'property' && ($v['price_unit'] ?? $listing->price_unit) === 'perch' ? 'perch' : null,
            'district_id' => $districtId, 'town' => $v['town'], 'description' => trim($v['desc']),
            'details' => $details, 'features' => $features ?: null,
            'specs' => Listing::specsFromDetails($kind, $details),
        ]);
        if ($toReview) {
            $listing->status = 'pending';
            $listing->rejection_reason = null;
        }
        $listing->save(); // a lower price on a live ad sends price drop alerts
        SiteData::forget();

        if ($toReview) {
            $notifier->toAdmins("Edited ad to review: {$listing->ref}", [
                "{$listing->title}",
                ($editor ? "Edited by {$editor}. " : '') . ($wasLive ? 'The seller edited this live ad. It is hidden until you approve it again (it keeps its end date).' : 'The seller edited and re-sent this ad.'),
            ], route('admin.listings.show', $listing));
        }

        return [
            'ok' => true, 'ref' => $listing->ref, 'status' => $listing->status, 'review' => $toReview,
            'message' => $toReview
                ? 'Saved. Your changes are being checked by our team. The ad shows again once approved, usually within a few hours.'
                : 'Saved. Your changes are live now.',
        ];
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
