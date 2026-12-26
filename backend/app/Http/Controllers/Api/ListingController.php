<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Category;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\User;
use App\Services\ImageService;
use App\Services\Notifier;
use App\Support\Phone;
use App\Support\SiteData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ListingController extends Controller
{
    /** GET /api/listings — search with filters, sorting and pages. */
    public function index(Request $request): JsonResponse
    {
        $f = $request->validate([
            'type' => 'nullable|in:property,vehicle,rent',
            'group' => 'nullable|in:property,vehicle',
            'cat' => 'nullable|string|max:40',
            'district' => 'nullable|string|max:60',
            'q' => 'nullable|string|max:100',
            'min' => 'nullable|integer|min:0',
            'max' => 'nullable|integer|min:0',
            'verified' => 'nullable|boolean',
            'featured' => 'nullable|boolean',
            'sort' => 'nullable|in:rel,new,low,high',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:48',
        ]);
        $f = SiteData::rentalAliases($f);

        $page = Listing::live()->with(Listing::cardRelations())
            ->filter($f)->sorted($f['sort'] ?? 'rel')
            ->paginate($f['per_page'] ?? 9);

        return response()->json([
            'data' => SiteData::cards($page->items()),
            'meta' => ['total' => $page->total(), 'page' => $page->currentPage(), 'pages' => $page->lastPage(), 'per_page' => $page->perPage()],
        ]);
    }

    /** GET /api/listings/by-refs?refs=TL100001,TL100002 — saved ads for visitors who are not logged in. */
    public function byRefs(Request $request): JsonResponse
    {
        $refs = array_slice(array_filter(explode(',', (string) $request->query('refs'))), 0, 100);
        $ads = Listing::live()->with(Listing::cardRelations())->whereIn('ref', $refs)->get()
            ->sortBy(fn ($l) => array_search($l->ref, $refs));

        return response()->json(['data' => SiteData::cards($ads)]);
    }

    /** POST /api/listings — a seller submits a new ad (goes to admin review). */
    public function store(Request $request, ImageService $images, Notifier $notifier): JsonResponse
    {
        return $this->createAd($request, $images, $notifier, Auth::guard('web')->user(), null);
    }

    /** POST /api/agent/listings — an agent posts an ad for a customer from the agent account. */
    public function storeForAgent(Request $request, ImageService $images, Notifier $notifier): JsonResponse
    {
        $agent = Auth::guard('agent')->user();
        abort_unless($agent?->isActive(), 403, 'Your agent account is not active.');
        if ($agent->needsPayDetails()) {
            throw ValidationException::withMessages(['agent' => 'Please add your NIC and bank details in "My details" before posting ads.']);
        }

        return $this->createAd($request, $images, $notifier, null, $agent);
    }

    /**
     * Shared by both: $poster is the logged-in website user (their own ad), or $postingAgent is the agent
     * posting for a customer (the ad goes into the customer's account and is credited to the agent).
     */
    private function createAd(Request $request, ImageService $images, Notifier $notifier, ?User $poster, ?Agent $postingAgent): JsonResponse
    {
        $request->merge([
            'phone' => Phone::normalize($request->input('phone')) ?? $request->input('phone'),
            'email' => $request->filled('email') ? mb_strtolower(trim((string) $request->input('email'))) : null,
        ]);
        // "broker": the ad comes out of the seller's paid broker package (its ad level, no payment per ad)
        $broker = null;
        if ($request->input('plan') === 'broker') {
            $broker = $postingAgent ? null : $poster?->usableBrokerSubscription();
            if (! $broker) {
                throw ValidationException::withMessages(['plan' => 'Your broker package has no ads left or has ended. Please choose another package.']);
            }
            $request->merge(['plan' => $broker->plan->key]);
        }
        $plan = $broker ? $broker->plan : Plan::where('key', $request->input('plan'))->where('is_active', true)->first();
        // in email mode we need an address for the login code, approval and buyer messages
        // an agent posts for a customer, so the customer's email is always needed
        $needEmail = Notifier::channel() === 'mail' && ($postingAgent || ! $poster?->email);

        $v = $request->validate([
            'group' => 'required|in:property,vehicle',
            'deal' => 'nullable|in:sale,rent',
            'rent_period' => 'nullable|in:day,week,month',
            'price_unit' => 'nullable|in:total,perch',
            'cat' => ['required', Rule::exists('categories', 'key')->where('group', $request->input('group'))->where('is_active', true)],
            'title' => 'required|string|min:5|max:80',
            'price' => 'required|integer|min:1|max:99999999999',
            'negotiable' => 'nullable|boolean',
            'district' => 'required|exists:districts,name',
            'town' => 'required|string|max:60',
            'desc' => 'required|string|min:30|max:1500',
            'plan' => 'required|exists:plans,key',
            'photos' => 'required|array|min:1|max:' . ($plan?->photo_limit ?? 1),
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:8192',
            'name' => 'required|string|max:80',
            'phone' => ['required', 'regex:/^07\d{8}$/'],
            'email' => [$needEmail ? 'required' : 'nullable', 'email:rfc', 'max:120'],
            'whatsapp' => 'nullable|boolean',
            'agree' => 'accepted',
            'agent' => 'nullable|string|max:12',
            // required: make + model for vehicles; extent for land and property; floor area for property (not land)
            'make' => 'required_if:group,vehicle|nullable|string|max:40', 'model' => 'required_if:group,vehicle|nullable|string|max:40',
            'year' => 'nullable|integer|min:1950|max:' . (date('Y') + 1),
            'reg_year' => 'nullable|integer|min:1950|max:' . (date('Y') + 1),
            'grade' => 'nullable|string|max:40', 'engine' => 'nullable|integer|min:50|max:20000',
            'floor_area' => [Rule::requiredIf($request->input('group') === 'property' && $request->input('cat') !== 'land'), 'nullable', 'string', 'max:40'],
            'features' => 'nullable|array|max:30',
            'features.*' => ['string', Rule::in(array_merge(...array_values(Listing::FEATURES)))],
            'mileage' => 'nullable|integer|min:0|max:2000000',
            'fuel' => 'nullable|string|max:20', 'gear' => 'nullable|string|max:20', 'condition' => 'nullable|string|max:30',
            'size' => 'required_if:group,property|nullable|string|max:40', 'landType' => 'nullable|string|max:40',
            'beds' => 'nullable|integer|min:0|max:50', 'baths' => 'nullable|integer|min:0|max:50',
        ], ['phone.regex' => 'Enter a Sri Lankan mobile number like 0771234567.', 'agree.accepted' => 'Please accept the posting rules.',
            'make.required_if' => 'Please enter the make, e.g. Toyota.', 'model.required_if' => 'Please enter the model, e.g. Aqua.',
            'size.required_if' => 'Please enter the extent, e.g. 20 Perches.', 'floor_area.required' => 'Please enter the floor area in sqft, e.g. 1800.',
            'photos.required' => 'Please add at least 1 photo.', 'photos.min' => 'Please add at least 1 photo.',
            'photos.max' => 'Your package allows :max photos. Remove some or choose a bigger package.',
            'photos.*.uploaded' => 'A photo is too large to upload. Please choose a smaller photo (under 8 MB).',
            'photos.*.max' => 'A photo is too large. Please choose one under 8 MB.',
            'photos.*.image' => 'Please add photos only (JPG, PNG or WEBP).',
            'photos.*.mimes' => 'Please add photos only (JPG, PNG or WEBP).']);

        // the Trilink agent credited for this ad: the agent posting it, or the optional Agent ID a customer typed
        $agent = $postingAgent;
        if (! $agent && filled($v['agent'] ?? null)) {
            $agent = Agent::findActive($v['agent']);
            if (! $agent) {
                throw ValidationException::withMessages(['agent' => 'No Trilink agent has this ID. Check the ID with your agent, or leave it empty.']);
            }
        }
        // ads from a broker package earn no per-ad commission: the agent who sold the package gets a commission for the package
        if ($broker) {
            $agent = null;
        }
        // an agent's own ads from their normal user account count too when they type their ID (client, Dec 2026)
        $user = $this->sellerFor($v, $poster);
        $deal = $v['deal'] ?? 'sale';
        $rentPeriod = $deal === 'rent' ? ($v['rent_period'] ?? ($v['group'] === 'vehicle' ? 'day' : 'month')) : null;
        [$specs, $details] = $this->specsAndDetails($v);
        $allowed = Listing::FEATURES[$v['group'] === 'vehicle' ? 'vehicle' : ($v['cat'] === 'land' ? 'land' : 'property')];
        $features = array_values(array_intersect($allowed, $v['features'] ?? [])); // keeps the list order

        $listing = DB::transaction(function () use ($v, $user, $agent, $postingAgent, $broker, $plan, $deal, $rentPeriod, $specs, $details, $features) {
            $listing = Listing::create([
                'user_id' => $user->id,
                'agent_id' => $agent?->id,
                'agent_posted' => (bool) $postingAgent,
                'broker_subscription_id' => $broker?->id,
                'category_id' => Category::where('key', $v['cat'])->value('id'),
                'district_id' => District::where('name', $v['district'])->value('id'),
                'plan_id' => $plan->id,
                'deal' => $deal, 'rent_period' => $rentPeriod, 'town' => $v['town'], 'title' => $v['title'], 'description' => $v['desc'],
                'price' => $v['price'], 'price_unit' => $deal === 'sale' && $v['group'] === 'property' && ($v['price_unit'] ?? '') === 'perch' ? 'perch' : null,
                'negotiable' => (bool) ($v['negotiable'] ?? false),
                'specs' => $specs, 'details' => $details, 'features' => $features ?: null,
                'contact_name' => $v['name'], 'contact_phone' => $v['phone'], 'whatsapp' => (bool) ($v['whatsapp'] ?? true),
                'status' => 'pending',
            ]);
            if (! $plan->isFree() && ! $broker) {
                Payment::create(['listing_id' => $listing->id, 'user_id' => $user->id, 'plan_id' => $plan->id, 'amount' => $plan->price]);
            }

            return $listing;
        });

        foreach (array_values($request->file('photos', [])) as $i => $file) {
            $listing->photos()->create($images->store($file) + ['sort' => $i]);
        }

        // optional: free ads from sellers who confirmed their email / phone with a login code go live straight away
        if ($plan->isFree() && Setting::get('auto_approve_free') === '1' && ($user->email_verified_at || $user->phone_verified_at)) {
            $listing->publish();
        }

        $listing->refresh();
        $live = $listing->status === 'active';
        $bank = $plan->isFree() || $broker ? null : Setting::get('bank_details');
        $notifier->toUser($user, "We received your ad {$listing->ref}", $live ? 'Your ad is live' : 'Thanks, we received your ad',
            array_values(array_filter([
                "Ad ID: {$listing->ref} — {$listing->title}",
                $broker ? "Package: {$plan->name}, from your broker package {$broker->name} ({$broker->remaining()} of {$broker->ads_limit} ads left)"
                    : "Package: {$plan->name}" . ($plan->isFree() ? ' (free)' : ' — ' . $plan->priceLabel()),
                $live ? null : 'Our team will review your ad and contact you. You will get an email when it goes live.',
                $bank ? "Please pay {$plan->priceLabel()} using these details and use {$listing->ref} as the reference:" : null,
                $bank,
            ])), 'View my ads', route('my-ads'));

        $notifier->toAdmins("New ad {$listing->ref} ({$plan->name}) waiting for review", array_values(array_filter([
            "{$v['title']} — Rs. " . number_format($v['price']),
            "From {$v['name']}, {$v['phone']}" . ($user->email ? ", {$user->email}" : ''),
            $agent ? "Agent: {$agent->code} ({$agent->name})" . ($postingAgent ? ', posted from the agent account' : ', ID typed by the customer') : null,
        ])), route('admin.listings.show', $listing->ref));

        return response()->json([
            'ref' => $listing->ref,
            'status' => $listing->status,
            'email' => $user->email,
            'agent' => $agent?->code,
            'plan' => $plan->name,
            'amount' => $broker ? 0 : $plan->price,
            'bank_details' => $bank,
            'broker' => $broker ? ['name' => $broker->name, 'left' => $broker->remaining(), 'limit' => $broker->ads_limit] : null,
            'url' => route('ad', $listing->ref),
        ], 201);
    }

    /** POST /api/listings/{ref}/inquiries — a buyer sends a message or an offer to the seller. */
    public function inquiry(Request $request, string $ref, Notifier $notifier): JsonResponse
    {
        $listing = Listing::live()->with(['plan', 'user'])->where('ref', $ref)->firstOrFail();
        $request->merge(['phone' => Phone::normalize($request->input('phone')) ?? $request->input('phone')]);
        $v = $request->validate([
            'type' => 'required|in:inquiry', // offers use the bidding endpoints (OfferController)
            'name' => 'required|string|max:80',
            'phone' => ['required', 'regex:/^07\d{8}$/'],
            'message' => ['nullable', 'string', 'max:4000', function ($attr, $value, $fail) {
                if (str_word_count(preg_replace('/[^\pL\pN\s]/u', ' ', (string) $value)) > 600) {
                    $fail('Please keep your message under 600 words.');
                }
            }],
            'amount' => 'required_if:type,offer|nullable|integer|min:1',
        ], ['phone.regex' => 'Enter a Sri Lankan mobile number like 0771234567.']);

        if ($v['type'] === 'inquiry' && ! $listing->plan->can_receive_messages) {
            throw ValidationException::withMessages(['type' => 'This seller takes calls and WhatsApp only. Please call them.']);
        }
        if ($v['type'] === 'offer' && ! $listing->plan->can_receive_offers) {
            throw ValidationException::withMessages(['type' => 'This seller is not accepting offers online. Please call them.']);
        }

        Inquiry::create([
            'listing_id' => $listing->id, 'user_id' => auth()->id(), 'type' => $v['type'],
            'name' => $v['name'], 'phone' => $v['phone'], 'message' => $v['message'] ?? null,
            'offer_amount' => $v['type'] === 'offer' ? $v['amount'] : null,
        ]);

        $what = $v['type'] === 'offer' ? 'an offer of Rs. ' . number_format($v['amount']) : 'a message';
        $notifier->toUser($listing->user, $v['type'] === 'offer' ? "New offer on your ad {$listing->ref}" : "New message about your ad {$listing->ref}",
            $v['type'] === 'offer' ? 'You have a new offer' : 'A buyer sent you a message',
            array_values(array_filter([
                "Ad: {$listing->ref} — {$listing->title}",
                $v['type'] === 'offer' ? 'Offer: Rs. ' . number_format($v['amount']) . ' (asking Rs. ' . number_format($listing->price) . ')' : null,
                ! empty($v['message']) ? "Message: \"{$v['message']}\"" : null,
                "From: {$v['name']}, {$v['phone']}. Call or WhatsApp them to reply.",
            ])), 'See all messages', route('my-ads'),
            "Trilink: {$v['name']} ({$v['phone']}) sent {$what} for your ad {$listing->ref}.");

        return response()->json(['ok' => true, 'message' => $v['type'] === 'offer' ? 'Your offer was sent to the seller.' : 'Your message was sent to the seller.']);
    }

    /** The logged-in user, or (agent or admin posting for a customer) the customer's account by email or phone. */
    private function sellerFor(array $v, ?User $poster): User
    {
        $user = $poster;
        if (! $user || $user->isAdmin()) {
            $user = Notifier::channel() === 'mail' && ! empty($v['email'])
                ? User::firstOrCreate(['email' => $v['email']], ['name' => $v['name']])
                : User::firstOrCreate(['phone' => $v['phone']], ['name' => $v['name'], 'email' => $v['email'] ?? null]);
        }
        // fill in contact details the account does not have yet (only if no one else uses them)
        if (! $user->phone && ! User::where('phone', $v['phone'])->exists()) {
            $user->phone = $v['phone'];
        }
        if (! $user->email && ! empty($v['email']) && ! User::where('email', $v['email'])->exists()) {
            $user->email = $v['email'];
        }
        $user->isDirty() && $user->save();
        if ($user->isBlocked()) {
            throw ValidationException::withMessages(['phone' => 'This number cannot post ads. Please contact us.']);
        }

        return $user;
    }

    private function specsAndDetails(array $v): array
    {
        if ($v['group'] === 'vehicle') {
            $details = array_filter([
                'Make' => $v['make'] ?? null, 'Model' => $v['model'] ?? null, 'Grade' => $v['grade'] ?? null,
                'Manufacture year' => $v['year'] ?? null, 'Registration year' => $v['reg_year'] ?? null,
                'Engine capacity' => isset($v['engine']) ? number_format($v['engine']) . ' cc' : null,
                'Fuel type' => $v['fuel'] ?? null, 'Transmission' => $v['gear'] ?? null,
                'Mileage' => isset($v['mileage']) ? number_format($v['mileage']) . ' km' : null,
                'Condition' => $v['condition'] ?? null,
            ]);
            $specs = array_values(array_filter([
                $v['year'] ?? null, isset($v['mileage']) ? number_format($v['mileage']) . ' km' : null,
                isset($v['gear']) ? ($v['gear'] === 'Automatic' ? 'Auto' : $v['gear']) : null,
            ]));
        } elseif ($v['cat'] === 'land') {
            $details = array_filter(['Extent' => $v['size'] ?? null, 'Land type' => $v['landType'] ?? null]);
            $specs = array_values(array_filter([$v['size'] ?? null, $v['landType'] ?? null]));
        } else {
            $v['floor_area'] = Listing::floorArea($v['floor_area'] ?? null);
            $details = array_filter([
                'Extent' => $v['size'] ?? null, 'Floor area' => $v['floor_area'] ?? null,
                'No. of bedrooms' => $v['beds'] ?? null, 'No. of bathrooms' => $v['baths'] ?? null,
            ], fn ($x) => $x !== null && $x !== '');
            $specs = array_values(array_filter([
                isset($v['beds']) ? "{$v['beds']} Bed" : null, isset($v['baths']) ? "{$v['baths']} Bath" : null, $v['size'] ?? ($v['floor_area'] ?? null),
            ]));
        }
        if (! empty($v['negotiable'])) {
            $details['Price'] = 'Negotiable';
        }

        return [array_map('strval', $specs), array_map('strval', $details)];
    }
}
