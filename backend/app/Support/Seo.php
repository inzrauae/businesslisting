<?php

namespace App\Support;

use App\Models\Listing;
use App\Models\Setting;

/**
 * Search engine and AI-assistant helpers: FAQ text, schema.org JSON-LD blocks,
 * and page titles for filtered ad lists.
 */
class Seo
{
    public const BRAND = 'Trilink Holdings';

    public const TAGLINE = 'Your Link to Better Deals';

    public const SUMMARY = 'Trilink Holdings is an online classified marketplace in Sri Lanka for buying, selling and renting properties (land, houses, apartments, commercial property) and vehicles (cars, SUVs, vans, motorcycles, three-wheelers, lorries). Sellers can post an ad free, or choose a paid package for longer listings and more reach. Buyers contact sellers directly by phone or WhatsApp. No commission is charged on sales.';

    public static function phone(): string
    {
        return (string) Setting::get('site_phone');
    }

    public static function phoneDisplay(): string
    {
        return preg_replace('/^(\d{4})(\d{3})(\d{3})$/', '$1 $2 $3', self::phone());
    }

    public static function phoneIntl(): string
    {
        return '+94' . ltrim(self::phone(), '0');
    }

    /** Questions and answers shown on Home, Packages and Contact (and given to search engines as FAQPage data). */
    public static function faqs(): array
    {
        $phone = self::phoneDisplay();

        return [
            'free' => ['Is it really free to post an ad?', 'Yes. The Free package lets you publish a property or vehicle ad with up to 3 photos for 7 days at no cost. Upgrade anytime for longer listings and more photos.'],
            'what' => ['What can I advertise on Trilink Holdings?', 'Lands, houses, apartments and commercial properties, plus cars, SUVs, vans, motorcycles, three-wheelers, commercial vehicles and other motor vehicles anywhere in Sri Lanka. You can post them for sale or for rent, including property rentals (houses, annexes, rooms, shops) and vehicle rentals (cars, vans and other vehicles for hire by the day, week or month).'],
            'featured' => ['What is a featured listing?', 'Featured ads (Basic, Standard and Premium) appear in highlighted spots on the home page and in search results, so more buyers see them.'],
            'pro' => ['What does "Professional advertisement" mean?', 'On the Premium package our team writes and designs your ad for you, then publishes it on the Trilink Holdings Facebook page.'],
            'alerts' => ['How do price drop alerts work?', 'Buyers who save an ad get an email when the seller lowers its price.'],
            'contact' => ['How do buyers contact sellers?', 'Every ad shows the seller\'s phone number, so buyers can call or WhatsApp the seller directly, or send a message through the site. Premium ads also let buyers bid: make an offer, and the seller can accept, reject or send a counteroffer.'],
            'pay' => ['How do I pay for a package?', "Post your ad and choose a package. You will see our bank details and a payment reference; pay by bank transfer or deposit, and your ad goes live once we confirm the payment. Questions? Call or WhatsApp {$phone}."],
            'commission' => ['Do you charge commission on sales?', 'No. You pay only for the advertising package. Any deal is made directly between the buyer and the seller.'],
        ];
    }

    /** Pick FAQs by key, as [question, answer] pairs. */
    public static function faqList(?array $keys = null): array
    {
        $all = self::faqs();

        return array_values($keys ? array_intersect_key($all, array_flip($keys)) : $all);
    }

    /* ---------------- schema.org JSON-LD ---------------- */

    public static function organization(): array
    {
        $sameAs = array_values(array_filter([Setting::get('facebook_url')]));

        return array_filter([
            '@type' => 'Organization',
            '@id' => url('/') . '#organization',
            'name' => self::BRAND,
            'alternateName' => 'Trilink',
            'url' => url('/'),
            'logo' => asset('assets/icon-512.png'),
            'slogan' => self::TAGLINE,
            'description' => self::SUMMARY,
            'telephone' => self::phoneIntl(),
            'areaServed' => ['@type' => 'Country', 'name' => 'Sri Lanka'],
            'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'LK'],
            'contactPoint' => [[
                '@type' => 'ContactPoint',
                'telephone' => self::phoneIntl(),
                'contactType' => 'customer service',
                'areaServed' => 'LK',
                'availableLanguage' => ['English', 'Sinhala', 'Tamil'],
            ]],
            'sameAs' => $sameAs ?: null,
        ]);
    }

    public static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => url('/') . '#website',
            'name' => self::BRAND,
            'url' => url('/'),
            'inLanguage' => 'en-LK',
            'publisher' => ['@id' => url('/') . '#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => url('/ads') . '?q={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /** @param array<string,string|null> $crumbs  name => url (null for the current page) */
    public static function breadcrumbs(array $crumbs): array
    {
        $items = [];
        $i = 1;
        foreach ($crumbs as $name => $url) {
            $items[] = array_filter(['@type' => 'ListItem', 'position' => $i++, 'name' => $name, 'item' => $url ?? url()->current()]);
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    public static function faqPage(array $list): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($qa) => [
                '@type' => 'Question',
                'name' => $qa[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
            ], $list),
        ];
    }

    /** One ad as schema.org data: a vehicle (Car / Motorcycle / Vehicle) or a RealEstateListing. */
    public static function listing(Listing $l): array
    {
        $url = route('ad', $l->ref);
        $d = $l->details ?? [];
        $photos = $l->photos->map(fn ($p) => $p->url())->values()->all();
        $place = [
            '@type' => 'Place',
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'addressLocality' => $l->town,
                'addressRegion' => $l->district?->name . ' District',
                'addressCountry' => 'LK',
            ]),
        ];
        $offer = array_filter([
            '@type' => 'Offer',
            'url' => $url,
            'price' => (int) $l->price,
            'priceCurrency' => 'LKR',
            'availability' => 'https://schema.org/InStock',
            'businessFunction' => $l->deal === 'rent' ? 'http://purl.org/goodrelations/v1#LeaseOut' : 'http://purl.org/goodrelations/v1#Sell',
            'priceValidUntil' => $l->expires_at?->toDateString(),
            'availableAtOrFrom' => $place,
            'seller' => array_filter([
                '@type' => $l->user?->seller_type === 'broker' || $l->user?->seller_type === 'agent' ? 'Organization' : 'Person',
                'name' => $l->contact_name ?: $l->user?->name,
            ]),
        ]);

        if ($l->category?->group === 'vehicle') {
            $type = match ($l->category->key) {
                'car', 'suv', 'van' => 'Car',
                'bike' => 'Motorcycle',
                default => 'Vehicle',
            };
            $km = isset($d['Mileage']) ? (int) preg_replace('/\D/', '', $d['Mileage']) : null;

            return array_filter([
                '@type' => [$type, 'Product'],
                'name' => $l->title,
                'description' => $l->description,
                'url' => $url,
                'sku' => $l->ref,
                'image' => $photos ?: null,
                'category' => $l->category->name,
                'brand' => isset($d['Make']) ? ['@type' => 'Brand', 'name' => $d['Make']] : null,
                'model' => $d['Model'] ?? null,
                'vehicleModelDate' => $d['Year'] ?? null,
                'mileageFromOdometer' => $km ? ['@type' => 'QuantitativeValue', 'value' => $km, 'unitCode' => 'KMT'] : null,
                'fuelType' => $d['Fuel'] ?? null,
                'vehicleTransmission' => $d['Transmission'] ?? null,
                'itemCondition' => isset($d['Condition']) && stripos($d['Condition'], 'brand new') !== false
                    ? 'https://schema.org/NewCondition' : 'https://schema.org/UsedCondition',
                'offers' => $offer,
            ]);
        }

        return array_filter([
            '@type' => 'RealEstateListing',
            'name' => $l->title,
            'description' => $l->description,
            'url' => $url,
            'image' => $photos ?: null,
            'datePosted' => ($l->published_at ?? $l->created_at)?->toAtomString(),
            'contentLocation' => $place,
            'about' => ['@type' => 'Thing', 'name' => $l->category?->name],
            'offers' => $offer,
        ]);
    }

    /** A list of ad links (for the ads list and the home page). */
    public static function itemList(iterable $listings, string $name): array
    {
        $items = [];
        $i = 1;
        foreach ($listings as $l) {
            $items[] = ['@type' => 'ListItem', 'position' => $i++, 'url' => route('ad', $l->ref), 'name' => $l->title];
        }

        return ['@type' => 'ItemList', 'name' => $name, 'numberOfItems' => count($items), 'itemListElement' => $items];
    }

    /** Wrap blocks in one @graph script body. */
    public static function graph(array ...$blocks): string
    {
        return json_encode(['@context' => 'https://schema.org', '@graph' => array_values(array_filter($blocks))],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    public static function price(Listing $l): string
    {
        return 'Rs. ' . number_format((float) $l->price) . ($l->deal === 'rent' ? ' per ' . ($l->rent_period ?: 'month') : ($l->price_unit === 'perch' ? ' per perch' : ''));
    }
}
