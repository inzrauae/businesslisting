<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Offer;
use App\Services\Notifier;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bidding on Premium ads (no messages, amounts only):
 *  1. a logged-in buyer makes an offer;
 *  2. the seller accepts, rejects (optionally letting the buyer offer again) or sends a counteroffer;
 *  3. the buyer accepts a counteroffer or offers a new amount;
 *  4. an accepted offer is "Agreement reached";
 *  5. the seller keeps receiving other offers until they reserve or sell the item;
 *  6. both sides are emailed on every step; 7. every step is kept, time-stamped;
 *  8. once the seller has answered, the buyer cannot change or withdraw that offer.
 */
class OfferController extends Controller
{
    public function __construct(private Notifier $notifier) {}

    /** POST /api/listings/{ref}/offers — a buyer offers (or offers again). */
    public function store(Request $request, string $ref): JsonResponse
    {
        $listing = Listing::live()->with(['plan', 'user'])->where('ref', $ref)->firstOrFail();
        $request->merge(['phone' => Phone::normalize($request->input('phone')) ?? $request->input('phone')]);
        $v = $request->validate([
            'amount' => 'required|integer|min:1|max:99999999999',
            'name' => 'required|string|max:80',
            'phone' => ['required', 'regex:/^07\d{8}$/'],
        ], ['phone.regex' => 'Enter a Sri Lankan mobile number like 0771234567.', 'amount.required' => 'Please enter your offer.']);

        $buyer = $request->user();
        if (! $listing->plan?->can_receive_offers) {
            throw ValidationException::withMessages(['amount' => 'This seller is not taking offers online. Please call them.']);
        }
        if ($listing->reserved_at) {
            throw ValidationException::withMessages(['amount' => 'This item is reserved, so the seller is not taking new offers.']);
        }
        if ($listing->user_id === $buyer->id) {
            throw ValidationException::withMessages(['amount' => 'You cannot make an offer on your own ad.']);
        }

        $offer = Offer::where('listing_id', $listing->id)->where('buyer_id', $buyer->id)->first();
        if ($offer && ! $offer->buyerCanOffer()) {
            throw ValidationException::withMessages(['amount' => match ($offer->status) {
                'agreed' => 'You already reached an agreement with the seller on this ad.',
                'rejected' => 'The seller rejected your offer and is not taking another one from you.',
                'pending' => 'The seller is looking at your offer. You can offer again if they reject it or counter it.',
                default => 'This negotiation is closed.',
            }]);
        }

        DB::transaction(function () use (&$offer, $listing, $buyer, $v) {
            $first = ! $offer;
            $offer ??= new Offer(['listing_id' => $listing->id, 'buyer_id' => $buyer->id]);
            $offer->fill([
                'buyer_name' => $v['name'], 'buyer_phone' => $v['phone'], 'amount' => $v['amount'],
                'status' => 'pending', 'can_revise' => false, 'seller_seen' => false, 'buyer_seen' => true,
            ])->save();
            $offer->log('buyer', $first ? 'offer' : 'revised', $v['amount']);
        });

        $this->notifier->toUser($listing->user, "New offer on your ad {$listing->ref}", 'You have a new offer', [
            "Ad: {$listing->ref} — {$listing->title}",
            'Offer: Rs. ' . number_format($v['amount']) . ' (asking ' . $this->asking($listing) . ')',
            "From: {$v['name']}, {$v['phone']}.",
            'Accept it, reject it or send a counteroffer from My Ads > Offers.',
        ], 'Answer the offer', route('my-ads') . '#offers',
            "Trilink: new offer Rs. " . number_format($v['amount']) . " on your ad {$listing->ref}. Answer in My Ads.");

        return response()->json(['ok' => true, 'message' => 'Your offer was sent. We will email you when the seller answers.',
            'offer' => $offer->fresh(['listing', 'events'])->toArrayFor('buyer')]);
    }

    /** GET /api/listings/{ref}/my-offer — the logged-in buyer's negotiation on this ad, if any. */
    public function mine(Request $request, string $ref): JsonResponse
    {
        $listing = Listing::where('ref', $ref)->firstOrFail();
        $offer = Offer::with(['listing', 'events'])->where('listing_id', $listing->id)->where('buyer_id', $request->user()->id)->first();

        return response()->json(['offer' => $offer?->toArrayFor('buyer')]);
    }

    /** GET /api/my/offers — offers on my ads (as seller) and offers I made (as buyer). */
    public function index(Request $request): JsonResponse
    {
        $uid = $request->user()->id;
        $received = Offer::with(['listing', 'events'])->whereHas('listing', fn ($q) => $q->where('user_id', $uid))
            ->latest('updated_at')->limit(200)->get();
        $sent = Offer::with(['listing', 'events'])->where('buyer_id', $uid)->latest('updated_at')->limit(200)->get();

        $data = [
            'received' => $received->map->toArrayFor('seller')->values(),
            'sent' => $sent->map->toArrayFor('buyer')->values(),
        ];
        // opening the list marks everything as seen
        Offer::whereIn('id', $received->pluck('id'))->update(['seller_seen' => true]);
        Offer::whereIn('id', $sent->pluck('id'))->update(['buyer_seen' => true]);

        return response()->json($data);
    }

    /** GET /api/my/offers/count — new offers/answers waiting, for the badge. */
    public function count(Request $request): JsonResponse
    {
        $uid = $request->user()->id;

        return response()->json(['n' => Offer::whereHas('listing', fn ($q) => $q->where('user_id', $uid))->where('seller_seen', false)->count()
            + Offer::where('buyer_id', $uid)->where('buyer_seen', false)->count()]);
    }

    /** POST /api/my/offers/{id}/seller — accept | reject | counter. */
    public function seller(Request $request, int $id): JsonResponse
    {
        $offer = Offer::with(['listing.user', 'buyer'])->findOrFail($id);
        $l = $offer->listing;
        abort_unless($l && $l->user_id === $request->user()->id, 404);
        $v = $request->validate([
            'action' => 'required|in:accept,reject,counter',
            'amount' => 'required_if:action,counter|nullable|integer|min:1|max:99999999999',
            'allow_revise' => 'nullable|boolean',
        ], ['amount.required_if' => 'Enter your counteroffer.']);

        if ($offer->status !== 'pending') {
            throw ValidationException::withMessages(['action' => 'This offer was already answered.']);
        }
        if ($l->reserved_at || $l->status !== 'active') {
            throw ValidationException::withMessages(['action' => 'This ad is reserved or no longer live.']);
        }

        $amount = number_format($offer->amount);
        [$status, $event, $logAmount, $subject, $lines] = match ($v['action']) {
            'accept' => ['agreed', 'accepted', $offer->amount, "Agreement reached on {$l->ref}",
                ["The seller accepted your offer of Rs. {$amount}.", 'Agreement reached. Contact the seller to arrange the next steps: ' . $l->contact_phone . '.']],
            'reject' => ['rejected', 'rejected', $offer->amount, "Your offer on {$l->ref} was rejected",
                ["The seller rejected your offer of Rs. {$amount}.",
                    $request->boolean('allow_revise') ? 'You can send a new offer from the ad page or My Ads > Offers.' : 'The seller is not taking another offer from you on this ad.']],
            'counter' => ['countered', 'countered', (int) $v['amount'], "Counteroffer on {$l->ref}",
                ['You offered Rs. ' . $amount . '. The seller asks for Rs. ' . number_format($v['amount']) . '.', 'Accept the counteroffer or send a new offer from My Ads > Offers.']],
        };

        DB::transaction(function () use ($offer, $v, $status, $event, $logAmount, $request) {
            $offer->update([
                'status' => $status, 'can_revise' => $v['action'] === 'reject' && $request->boolean('allow_revise'),
                'counter_amount' => $v['action'] === 'counter' ? (int) $v['amount'] : $offer->counter_amount,
                'buyer_seen' => false, 'seller_seen' => true,
            ]);
            $offer->log('seller', $event, $logAmount);
        });

        $this->notifier->toUser($offer->buyer, $subject, $subject, array_merge(["Ad: {$l->ref} — {$l->title}"], $lines),
            'See the offer', route('my-ads') . '#offers', "Trilink: {$subject}. See My Ads > Offers.");

        return response()->json(['ok' => true, 'message' => match ($v['action']) {
            'accept' => 'Offer accepted. Agreement reached. We told the buyer.',
            'reject' => 'Offer rejected. We told the buyer.',
            'counter' => 'Counteroffer sent to the buyer.',
        }, 'offer' => $offer->fresh(['listing', 'events'])->toArrayFor('seller')]);
    }

    /** POST /api/my/offers/{id}/buyer — accept_counter | withdraw. (A new amount goes through store().) */
    public function buyer(Request $request, int $id): JsonResponse
    {
        $offer = Offer::with(['listing.user'])->where('buyer_id', $request->user()->id)->findOrFail($id);
        $l = $offer->listing;
        $v = $request->validate(['action' => 'required|in:accept_counter,withdraw']);

        if ($v['action'] === 'accept_counter') {
            if ($offer->status !== 'countered' || ! $l->acceptsOffers()) {
                throw ValidationException::withMessages(['action' => 'This counteroffer can no longer be accepted.']);
            }
            DB::transaction(function () use ($offer) {
                $offer->update(['status' => 'agreed', 'amount' => $offer->counter_amount, 'seller_seen' => false, 'buyer_seen' => true]);
                $offer->log('buyer', 'accepted', $offer->counter_amount);
            });
            $this->notifier->toUser($l->user, "Agreement reached on {$l->ref}", 'The buyer accepted your counteroffer', [
                "Ad: {$l->ref} — {$l->title}",
                "{$offer->buyer_name} accepted your counteroffer of Rs. " . number_format($offer->counter_amount) . '.',
                "Contact them on {$offer->buyer_phone}. You can mark the ad as reserved in My Ads.",
            ], 'See the offer', route('my-ads') . '#offers', "Trilink: agreement reached on {$l->ref} with {$offer->buyer_name} ({$offer->buyer_phone}).");

            return response()->json(['ok' => true, 'message' => 'You accepted the counteroffer. Agreement reached.',
                'offer' => $offer->fresh(['listing', 'events'])->toArrayFor('buyer')]);
        }

        // withdraw: only before the seller has answered
        if ($offer->status !== 'pending' || $offer->sellerResponded()) {
            throw ValidationException::withMessages(['action' => 'The seller already answered, so this offer cannot be withdrawn.']);
        }
        DB::transaction(function () use ($offer) {
            $offer->update(['status' => 'withdrawn', 'seller_seen' => false]);
            $offer->log('buyer', 'withdrawn', $offer->amount);
        });
        $this->notifier->toUser($l->user, "An offer on {$l->ref} was withdrawn", 'An offer was withdrawn', [
            "Ad: {$l->ref} — {$l->title}", "{$offer->buyer_name} withdrew their offer of Rs. " . number_format($offer->amount) . '.',
        ], 'See offers', route('my-ads') . '#offers');

        return response()->json(['ok' => true, 'message' => 'Offer withdrawn.', 'offer' => $offer->fresh(['listing', 'events'])->toArrayFor('buyer')]);
    }

    /** POST /api/my/listings/{ref}/reserve — reserve (or release) the item; open offers are closed on reserve. */
    public function reserve(Request $request, string $ref): JsonResponse
    {
        $l = $request->user()->listings()->where('ref', $ref)->whereIn('status', ['active'])->firstOrFail();
        $reserve = ! $l->reserved_at;
        $l->update(['reserved_at' => $reserve ? now() : null]);
        if ($reserve) {
            self::closeOpen($l, 'reserved', $this->notifier);
        }

        return response()->json(['ok' => true, 'reserved' => $reserve,
            'message' => $reserve ? 'Marked as reserved. New offers are turned off.' : 'No longer reserved. Buyers can make offers again.']);
    }

    /** Close the open negotiations on an ad that was reserved or sold, and tell those buyers. */
    public static function closeOpen(Listing $l, string $why, Notifier $notifier): void
    {
        $open = Offer::with('buyer')->where('listing_id', $l->id)->whereIn('status', ['pending', 'countered'])->get();
        foreach ($open as $offer) {
            $offer->update(['status' => 'closed', 'buyer_seen' => false]);
            $offer->log('seller', 'closed');
            $notifier->toUser($offer->buyer, "Offers on {$l->ref} are closed", 'The seller closed offers on this ad', [
                "Ad: {$l->ref} — {$l->title}", "The item is now {$why}, so your offer was closed.",
            ], 'See your offers', route('my-ads') . '#offers');
        }
    }

    private function asking(Listing $l): string
    {
        return 'Rs. ' . number_format($l->price) . ($l->priceSuffix() ? ' ' . $l->priceSuffix() : '');
    }
}
