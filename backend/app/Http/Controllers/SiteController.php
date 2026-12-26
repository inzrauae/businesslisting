<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\District;
use App\Models\Listing;
use App\Models\Plan;
use App\Support\Seo;
use App\Support\SiteData;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Public pages. Each view gets window.BOOT data so the frontend scripts can render without extra requests,
 * plus plain HTML and schema.org data for search engines and AI assistants that do not run JavaScript.
 */
class SiteController extends Controller
{
    /** Ads per page; must match PER_PAGE in public/js/pages/listings.js so ?page=N means the same thing. */
    private const PER_PAGE = 9;

    public function home(): View
    {
        $base = Listing::live()->with(Listing::cardRelations());
        $featured = (clone $base)->whereHas('plan', fn ($p) => $p->where('is_featured', true))->sorted('rel')->limit(9)->get();
        $latest = (clone $base)->orderByDesc('published_at')->limit(6)->get();
        $faqs = Seo::faqList(['free', 'what', 'featured', 'pro', 'alerts', 'contact']);

        return $this->page('home', [
            'featured' => SiteData::cards($featured),
            'latest' => SiteData::cards($latest),
        ], [
            'jsonld' => Seo::graph(Seo::faqPage($faqs), Seo::itemList($featured->merge($latest)->unique('id'), 'Featured and latest ads')),
        ], ['faqs' => $faqs, 'ssrAds' => $featured->merge($latest)->unique('id')]);
    }

    public function listings(Request $request): View
    {
        $f = array_filter($request->only(['type', 'group', 'cat', 'district', 'q', 'min', 'max', 'verified', 'featured', 'sort']), fn ($v) => is_string($v) && $v !== '');
        $f = SiteData::rentalAliases($f);
        if (isset($f['type']) && ! in_array($f['type'], ['property', 'vehicle', 'rent'], true)) {
            unset($f['type']);
        }
        $cat = isset($f['cat']) ? Category::where('key', $f['cat'])->first() : null;
        $district = isset($f['district']) ? District::where('name', $f['district'])->first() : null;
        $type = $f['type'] ?? $cat?->group;
        $rentGroup = $type === 'rent' ? ($cat?->group ?? ($f['group'] ?? null)) : null;

        $ads = Listing::live()->with(['category', 'district'])
            ->filter($f)->sorted(in_array($f['sort'] ?? '', ['rel', 'new', 'low', 'high'], true) ? $f['sort'] : 'rel')
            ->paginate(self::PER_PAGE)->withQueryString();

        // same wording as titleFor() in listings.js
        $what = $cat?->name ?? match ($type) {
            'property' => 'Properties', 'vehicle' => 'Vehicles',
            'rent' => ['property' => 'Property Rentals', 'vehicle' => 'Vehicle Rentals'][$rentGroup] ?? 'Rentals', default => 'All Ads' };
        $verb = $type === 'rent' ? ($cat ? 'for Rent' : '') : (($cat || $type) ? 'for Sale' : '');
        $heading = trim(preg_replace('/\s+/', ' ', "{$what} {$verb}" . ($district ? " in {$district->name}" : '')));
        $place = $district ? "{$district->name}, Sri Lanka" : 'all 25 districts of Sri Lanka';
        $noun = $heading === 'All Ads' ? 'property and vehicle ads' : Str::lower(preg_replace('/ in .*$/', '', $heading));

        // filtered landing pages (category / type / district) are indexable; keyword and price searches are not
        $keep = array_filter(['type' => $type === 'rent' ? 'rent' : ($cat ? null : $type), 'group' => $cat ? null : $rentGroup, 'cat' => $cat?->key, 'district' => $district?->name,
            'page' => $ads->currentPage() > 1 ? $ads->currentPage() : null]);
        $searchOnly = isset($f['q']) || isset($f['min']) || isset($f['max']) || isset($f['verified']) || isset($f['featured']) || isset($f['sort']);

        $crumbs = ['Home' => url('/'), 'All ads' => url('/ads')];
        if ($heading !== 'All Ads') {
            $crumbs[$heading] = null;
        }

        return $this->page('listings', [], [
            'title' => $heading === 'All Ads' ? 'Properties & Vehicles for Sale in Sri Lanka' : "{$heading}" . ($district ? '' : ' in Sri Lanka'),
            'description' => "Browse {$ads->total()} {$noun} in {$place} on Trilink Holdings. Contact sellers directly by phone or WhatsApp. No commission.",
            'canonical' => url('/ads') . ($keep ? '?' . http_build_query($keep) : ''),
            'robots' => $searchOnly || $ads->isEmpty() ? 'noindex, follow' : null,
            'jsonld' => Seo::graph(Seo::breadcrumbs($crumbs), Seo::itemList($ads->items(), $heading)),
        ], ['ssrAds' => $ads, 'heading' => $heading]);
    }

    public function listing(Request $request, string $ref): View|Response
    {
        $listing = Listing::with(Listing::cardRelations())->where('ref', $ref)->first();
        $owner = $listing && auth()->id() === $listing->user_id;
        $admin = auth()->user()?->isAdmin();

        // only live ads are public; owners and admins can preview their pending ads
        if (! $listing || (! $listing->isLive() && ! $owner && ! $admin)) {
            return response($this->page('listing', ['listing' => null], ['title' => 'Ad not found', 'robots' => 'noindex']), 404);
        }

        // a view = one visitor (browser) per ad per day; the seller, admins and link-preview bots are not counted
        $seen = $request->session()->get("viewed.{$ref}");
        $bot = (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|telegram|preview|curl|wget|python|headless/i', (string) $request->userAgent());
        if ($listing->isLive() && ! $owner && ! $bot && ! auth('admin')->check() && (! is_int($seen) || $seen < now()->subDay()->getTimestamp())) {
            $listing->increment('views');
            $request->session()->put("viewed.{$ref}", now()->getTimestamp());
        }

        $similar = Listing::live()->with(Listing::cardRelations())
            ->where('id', '!=', $listing->id)
            ->where(fn ($q) => $q->where('category_id', $listing->category_id)->orWhere('deal', $listing->deal))
            ->sorted('rel')->limit(6)->get();

        $catUrl = url('/ads?' . ($listing->deal === 'rent' ? 'type=rent&group=' . $listing->category->group : 'cat=' . $listing->category->key));
        $where = $listing->town && strcasecmp($listing->town, $listing->district->name) !== 0
            ? "{$listing->town}, {$listing->district->name}" : $listing->district->name;

        return $this->page('listing', [
            'listing' => $listing->toDetail() + ['status' => $listing->status],
            'similar' => SiteData::cards($similar),
        ], [
            'title' => "{$listing->title} – " . Seo::price($listing) . " – {$where}",
            'description' => Str::limit(Seo::price($listing) . " · {$where}. " . preg_replace('/\s+/', ' ', $listing->description), 158),
            'image' => $listing->photos->first()?->thumbUrl(), // 600px copy: small enough for WhatsApp/Facebook link previews
            'og_type' => 'product',
            'robots' => $listing->isLive() ? null : 'noindex',
            'jsonld' => Seo::graph(
                Seo::breadcrumbs(['Home' => url('/'), $listing->deal === 'rent' ? SiteData::rentalName($listing->category->group) : $listing->category->name => $catUrl, $listing->title => null]),
                Seo::listing($listing),
            ),
        ], ['ad' => $listing, 'catUrl' => $catUrl, 'similarAds' => $similar]);
    }

    public function map(): View
    {
        // light card data for every live ad (the map shows them all)
        $ads = Listing::live()->with(Listing::cardRelations())->sorted('rel')->limit(500)->get();

        return $this->page('map', ['listings' => SiteData::cards($ads)]);
    }

    public function packages(): View
    {
        $plans = Plan::where('is_active', true)->orderBy('sort')->get();
        $faqs = Seo::faqList(['free', 'featured', 'pro', 'alerts', 'pay', 'commission']);
        $brokerPackages = \App\Models\BrokerPackage::with('plan')->where('is_active', true)->orderBy('sort')->orderBy('price')->get();

        return $this->page('packages', [], [
            'jsonld' => Seo::graph(Seo::faqPage($faqs), [
                '@type' => 'Service',
                'name' => 'Property and vehicle classified advertising in Sri Lanka',
                'serviceType' => 'Online classified advertising',
                'provider' => ['@id' => url('/') . '#organization'],
                'areaServed' => ['@type' => 'Country', 'name' => 'Sri Lanka'],
                'url' => url('/packages'),
                'hasOfferCatalog' => [
                    '@type' => 'OfferCatalog',
                    'name' => 'Advertising packages',
                    'itemListElement' => $plans->map(fn ($p) => [
                        '@type' => 'Offer',
                        'name' => "{$p->name} package",
                        'description' => "{$p->description} Ad stays live for {$p->durationLabel()} with up to {$p->photo_limit} " . Str::plural('photo', $p->photo_limit) . ".",
                        'price' => (int) $p->price,
                        'priceCurrency' => 'LKR',
                        'url' => url('/post-ad?plan=' . $p->key),
                    ])->values()->all(),
                ],
            ]),
        ], ['faqs' => $faqs, 'plans' => $plans, 'brokerPackages' => $brokerPackages]);
    }

    public function contact(): View
    {
        $faqs = Seo::faqList();

        return $this->page('contact', [], ['jsonld' => Seo::graph(Seo::faqPage($faqs))], ['faqs' => $faqs]);
    }

    public function districts(): View
    {
        $counts = Listing::live()->selectRaw('district_id, count(*) n')->groupBy('district_id')->pluck('n', 'district_id');

        return $this->page('districts', [], [], [
            'districtLinks' => District::orderBy('province')->orderBy('name')->get()
                ->map(fn ($d) => ['name' => $d->name, 'province' => $d->province, 'n' => (int) ($counts[$d->id] ?? 0)]),
        ]);
    }

    /** /my-ads/{ref}/edit — the seller's edit page for one of their ads. */
    public function editAd(Request $request, string $ref): View|\Illuminate\Http\RedirectResponse
    {
        $listing = $request->user()->listings()->with(['plan', 'category', 'district', 'photos'])->where('ref', $ref)->firstOrFail();
        if (! in_array($listing->status, \App\Http\Controllers\Api\AccountController::EDITABLE, true)) {
            return redirect()->route('my-ads');
        }

        return $this->page('edit-ad', ['ad' => \App\Http\Controllers\Api\AccountController::editData($listing)]);
    }

    public function simple(string $view): View
    {
        return $this->page($view);
    }

    private function page(string $view, array $data = [], array $meta = [], array $vars = []): View
    {
        return view("site.{$view}", ['boot' => SiteData::boot($data), 'meta' => array_filter($meta)] + $vars);
    }
}
