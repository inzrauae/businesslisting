<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Services\ImageService;
use App\Support\SiteData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        ])->with(['payments' => fn ($q) => $q->latest()])->latest()->get();

        return response()->json(['data' => $ads->map(fn ($l) => $l->toCard() + [
            'status' => $l->status,
            'plan' => $l->plan->name,
            'views' => $l->views,
            'inquiries' => $l->inquiries_count,
            'new_inquiries' => $l->new_inquiries,
            'expires' => $l->expires_at?->toDateString(),
            'reason' => $l->rejection_reason,
            'payment' => $l->payments->first()?->status,
            'amount' => $l->plan->price,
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
