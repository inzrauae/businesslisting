<?php

namespace App\Support;

use App\Models\Category;
use App\Models\District;
use App\Models\Listing;
use App\Models\Plan;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Data the public pages need on every request, handed to the frontend as window.BOOT
 * (categories with live counts, districts, packages, contact settings, the signed-in user).
 */
class SiteData
{
    public static function boot(array $page = []): array
    {
        $user = auth('web')->user(); // on /agent pages the default guard is the agent one

        return array_merge(Cache::remember('site_boot', 300, fn () => self::catalog()), [
            'csrf' => csrf_token(),
            'auth' => \App\Services\Notifier::channel(), // mail | sms: how login codes are sent
            'user' => $user && ! $user->isAdmin() ? [
                'name' => $user->name,
                // accounts made by email login get their phone from their last ad
                'phone' => $user->phone ?: $user->listings()->latest()->value('contact_phone'),
                'email' => $user->email,
                'broker' => ($b = $user->usableBrokerSubscription()) ? [
                    'name' => $b->name, 'left' => $b->remaining(), 'limit' => $b->ads_limit,
                    'ends' => $b->ends_at->format('j M Y'), 'plan' => $b->plan?->key,
                ] : null,
                'saved' => $user->savedListings()->pluck('ref'),
            ] : null,
            // the agent logged in to the agent area in this browser (separate from the website login)
            'agent' => ($a = auth('agent')->user()) && $a->isActive() ? ['code' => $a->code, 'name' => $a->name] : null,
            'page' => $page,
        ]);
    }

    /** Cached for 5 minutes; cleared whenever an ad, plan or category changes. */
    public static function catalog(): array
    {
        $liveByCat = Listing::live()->where('deal', 'sale')->selectRaw('category_id, count(*) n')->groupBy('category_id')->pluck('n', 'category_id');
        $rentals = Listing::live()->where('deal', 'rent')->join('categories', 'categories.id', '=', 'listings.category_id')
            ->selectRaw('categories.`group` as g, count(*) n')->groupBy('categories.group')->pluck('n', 'g');
        $liveByDistrict = Listing::live()->selectRaw('district_id, count(*) n')->groupBy('district_id')->pluck('n', 'district_id');

        $cats = Category::where('is_active', true)->orderBy('sort')->get();
        $group = fn ($g) => $cats->where('group', $g)->map(fn ($c) => [
            'key' => $c->key, 'name' => $c->name, 'desc' => $c->description, 'n' => (int) ($liveByCat[$c->id] ?? 0),
        ])->values();
        $property = $group('property')->all();
        // rentals are a deal type, shown as category tiles: "rent" = property rentals, "vrent" = vehicle rentals
        array_splice($property, 4, 0, [['key' => 'rent', 'name' => 'Property Rentals', 'desc' => 'Houses, rooms & annexes', 'n' => (int) ($rentals['property'] ?? 0)]]);
        $vehicle = $group('vehicle')->all();
        $vehicle[] = ['key' => 'vrent', 'name' => 'Vehicle Rentals', 'desc' => 'Cars, vans & bikes for hire', 'n' => (int) ($rentals['vehicle'] ?? 0)];

        $districts = District::orderBy('name')->get();

        return [
            'categories' => ['property' => $property, 'vehicle' => $vehicle],
            'districts' => $districts->map(fn ($d) => [
                'name' => $d->name, 'province' => $d->province, 'x' => $d->map_x, 'y' => $d->map_y,
                'towns' => $d->towns ?? [], 'n' => (int) ($liveByDistrict[$d->id] ?? 0),
            ])->values()->all(),
            'features' => Listing::FEATURES,
            'plans' => Plan::where('is_active', true)->orderBy('sort')->get()->map(fn ($p) => [
                'key' => $p->key, 'name' => $p->name, 'price' => $p->priceLabel(), 'amount' => $p->price,
                'days' => $p->days, 'photos' => $p->photo_limit, 'ribbon' => $p->ribbon, 'desc' => $p->description,
                'dur' => $p->durationLabel(), 'list' => $p->featureList(), 'share' => (bool) $p->can_share,
                'cls' => $p->key === 'premium' ? 'premium' : ($p->ribbon === 'Most popular' ? 'plan-popular' : ''),
                'btn' => match (true) {
                    $p->isFree() => ['Post free ad', 'btn-outline'],
                    $p->key === 'basic' => ["Choose {$p->name}", 'btn-dark'],
                    default => ["Choose {$p->name}", 'btn-gold'],
                },
            ])->values()->all(),
            'settings' => [
                'phone' => Setting::get('site_phone'),
                'whatsapp' => Setting::get('site_whatsapp'),
                'hours' => Setting::get('support_hours'),
                'facebook' => Setting::get('facebook_url'),
            ],
        ];
    }

    public static function forget(): void
    {
        Cache::forget('site_boot');
        Cache::forget('sitemap.xml');
        Cache::forget('llms.txt');
    }

    /** Cards for a list of listings. */
    public static function cards($listings): array
    {
        return collect($listings)->map->toCard()->values()->all();
    }

    /** cat=rent / cat=vrent (the rental tiles) mean type=rent for property / vehicles. */
    public static function rentalAliases(array $f): array
    {
        $alias = ['rent' => 'property', 'vrent' => 'vehicle'][$f['cat'] ?? ''] ?? null;
        if ($alias) {
            $f['type'] = 'rent';
            $f['group'] = $alias;
            unset($f['cat']);
        }
        if (($f['type'] ?? null) !== 'rent') {
            unset($f['group']);
        }

        return $f;
    }

    public static function rentalName(?string $group): string
    {
        return ['property' => 'Property Rentals', 'vehicle' => 'Vehicle Rentals'][$group] ?? 'Rentals';
    }
}
