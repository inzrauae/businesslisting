<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\District;
use App\Models\Listing;
use App\Models\Plan;
use App\Models\Setting;
use App\Support\Seo;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** sitemap.xml, robots.txt and llms.txt, so search engines and AI assistants find every live ad. */
class SeoController extends Controller
{
    private const PAGES = [
        '/' => ['daily', '1.0'],
        '/ads' => ['hourly', '0.9'],
        '/districts' => ['weekly', '0.6'],
        '/map' => ['weekly', '0.5'],
        '/packages' => ['monthly', '0.6'],
        '/post-ad' => ['monthly', '0.7'],
        '/how-it-works' => ['monthly', '0.4'],
        '/about' => ['monthly', '0.4'],
        '/contact' => ['monthly', '0.4'],
        '/legal' => ['yearly', '0.2'],
    ];

    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', 3600, function () {
            $urls = [];
            foreach (self::PAGES as $path => [$freq, $priority]) {
                $urls[] = $this->url(url($path), null, $freq, $priority);
            }

            // category and district landing pages
            foreach (Category::where('is_active', true)->orderBy('sort')->pluck('key') as $key) {
                $urls[] = $this->url(url('/ads?cat=' . $key), null, 'daily', '0.7');
            }
            $urls[] = $this->url(url('/ads?type=rent'), null, 'daily', '0.7');
            foreach (District::orderBy('name')->pluck('name') as $name) {
                $urls[] = $this->url(url('/ads?' . http_build_query(['district' => $name])), null, 'daily', '0.6');
            }

            Listing::live()->select(['id', 'ref', 'updated_at'])->orderByDesc('id')
                ->limit(45000) // a sitemap file may hold 50,000 addresses at most
                ->each(function (Listing $l) use (&$urls) {
                    $urls[] = $this->url(route('ad', $l->ref), $l->updated_at?->toAtomString(), 'weekly', '0.8');
                });

            return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
                . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
                . implode("\n", $urls) . "\n</urlset>\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /api/',
            'Disallow: /install',
            'Disallow: /login',
            'Disallow: /my-ads',
            'Disallow: /saved',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** llms.txt: a plain summary of the site for AI assistants (see llmstxt.org). */
    public function llms(): Response
    {
        $txt = Cache::remember('llms.txt', 3600, function () {
            $plans = Plan::where('is_active', true)->orderBy('sort')->get()->map(fn ($p) => "- **{$p->name}** (" . ($p->isFree() ? 'free' : "{$p->priceLabel()} per ad") . "): live for {$p->days} days, up to {$p->photo_limit} " . Str::plural('photo', $p->photo_limit) . ". {$p->description}"
                . ' Includes: ' . implode('; ', array_merge($p->features['seller'] ?? [], $p->features['buyer'] ?? [], $p->features['both'] ?? [])) . '.')->implode("\n");
            $cats = fn ($g) => Category::where('is_active', true)->where('group', $g)->orderBy('sort')->get()
                ->map(fn ($c) => "- [{$c->name}](" . url('/ads?cat=' . $c->key) . ')')->implode("\n");
            $faqs = collect(Seo::faqList())->map(fn ($qa) => "### {$qa[0]}\n{$qa[1]}")->implode("\n\n");
            $live = Listing::live()->count();

            return implode("\n", [
                '# ' . Seo::BRAND,
                '',
                '> ' . Seo::SUMMARY,
                '',
                '- Website: ' . url('/'),
                '- Tagline: ' . Seo::TAGLINE,
                '- Country: Sri Lanka (all 25 districts)',
                '- Phone / WhatsApp: ' . Seo::phoneDisplay() . ' (' . Seo::phoneIntl() . ')',
                '- Support hours: ' . Setting::get('support_hours'),
                "- Live ads right now: {$live}",
                '',
                '## Key pages',
                '- [All ads](' . url('/ads') . '): search properties and vehicles by category, district, price and keyword',
                '- [Browse by district](' . url('/districts') . ')',
                '- [Advertising packages and prices](' . url('/packages') . ')',
                '- [Post an ad](' . url('/post-ad') . '): free to start',
                '- [How it works and safety tips](' . url('/how-it-works') . ')',
                '- [About](' . url('/about') . ')',
                '- [Contact and help](' . url('/contact') . ')',
                '- [Terms, privacy and posting rules](' . url('/legal') . ')',
                '- [Sitemap of every live ad](' . url('/sitemap.xml') . ')',
                '',
                '## Property categories',
                $cats('property'),
                '- [Rentals](' . url('/ads?type=rent') . ')',
                '',
                '## Vehicle categories',
                $cats('vehicle'),
                '',
                '## Advertising packages (prices in Sri Lankan Rupees)',
                $plans,
                '',
                'Paid packages are paid by bank transfer or deposit after posting; the ad goes live once payment is confirmed and the ad is reviewed. No commission is charged on sales.',
                '',
                '## How it works',
                '- Sellers post an ad (property or vehicle) with photos and choose a package. Every ad is reviewed before it is published.',
                '- Buyers search by category, district and price, then call or WhatsApp the seller directly, or send a message through the site.',
                '- Ad pages: ' . url('/ad/{AD-ID}') . ' (for example ' . url('/ad/TL100001') . '). Ad IDs start with TL.',
                '- Safety: never pay before seeing the property or vehicle in person; check deeds and survey plans for land, and the CR book for vehicles.',
                '',
                '## Frequently asked questions',
                '',
                $faqs,
                '',
            ]);
        });

        return response($txt, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function url(string $loc, ?string $lastmod, string $freq, string $priority): string
    {
        return '  <url><loc>' . e($loc) . '</loc>'
            . ($lastmod ? "<lastmod>{$lastmod}</lastmod>" : '')
            . "<changefreq>{$freq}</changefreq><priority>{$priority}</priority></url>";
    }
}
