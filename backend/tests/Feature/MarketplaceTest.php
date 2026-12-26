<?php

namespace Tests\Feature;

use App\Mail\NoticeMail;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Services\SmsService;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\DemoListingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    /** SMS messages "sent" during a test. */
    private array $sms = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CatalogSeeder::class, DemoListingsSeeder::class]);
        Mail::fake();
        config(['services.notify.channel' => 'mail', 'services.admin_alert_emails' => 'owner@trilink.lk']);
        $this->app->instance(SmsService::class, new class($this->sms) extends SmsService {
            public function __construct(private array &$box) {}

            public function send(string $to, string $message): bool
            {
                $this->box[] = [$to, $message];

                return true;
            }
        });
        // photos uploaded in tests go to a throw-away folder (deleted in tearDown)
        $this->app->instance(\App\Services\ImageService::class, new class extends \App\Services\ImageService {
            public function store(\Illuminate\Http\UploadedFile $file, string $folder = 'listings'): array
            {
                return parent::store($file, 'phpunit-tmp');
            }
        });
    }

    protected function tearDown(): void
    {
        \Illuminate\Support\Facades\File::deleteDirectory(public_path('uploads/phpunit-tmp'));
        parent::tearDown();
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'a@t.lk', 'password' => 'secret123', 'role' => 'admin']);
    }

    /** Ad form data. Posting needs an account, so this also logs in as the seller whose email is in the form. */
    private function adPayload(array $over = []): array
    {
        $email = strtolower(($over['email'] ?? '') ?: 'seller@test.lk');
        $this->actingAs(User::firstOrCreate(['email' => $email], ['name' => 'Test Seller']), 'web');

        return array_merge([
            'group' => 'property', 'deal' => 'sale', 'cat' => 'house', 'title' => 'Nice family house',
            'price' => 15000000, 'district' => 'Kandy', 'town' => 'Peradeniya', 'plan' => 'free',
            'desc' => 'A nice family house close to schools, shops and the main road.',
            'name' => 'Test Seller', 'phone' => '077 123 4567', 'email' => 'Seller@Test.lk', 'agree' => 1, 'beds' => 3,
            'size' => '20 Perches', 'floor_area' => '1800',
            'photos' => [\Illuminate\Http\UploadedFile::fake()->image('front.jpg', 1200, 800)],
        ], $over);
    }

    public function test_public_pages_load(): void
    {
        foreach (['/', '/ads', '/ad/TL901002', '/districts', '/map', '/packages', '/how-it-works', '/about', '/contact', '/saved', '/login', '/legal'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/ad/UNKNOWN')->assertNotFound();
        $this->get('/my-ads')->assertRedirect('/login?next=%2Fmy-ads');
        $this->get('/listings.html?type=vehicle')->assertRedirect('/ads?type=vehicle');
    }

    public function test_search_filters_and_sorting(): void
    {
        $this->getJson('/api/listings?type=vehicle&district=Gampaha')
            ->assertOk()->assertJsonPath('meta.total', 2);

        $low = $this->getJson('/api/listings?type=vehicle&sort=low')->json('data.0.price');
        $this->assertSame(585000, $low);

        $this->getJson('/api/listings?cat=rent')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/listings?cat=vrent')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/listings?type=rent')->assertJsonPath('meta.total', 4);
        $this->getJson('/api/listings?q=Toyota')->assertJsonPath('meta.total', 3);
    }

    public function test_pending_and_expired_ads_are_hidden(): void
    {
        Listing::where('ref', 'TL901001')->update(['status' => 'pending']);
        Listing::where('ref', 'TL901002')->update(['expires_at' => now()->subDay()]);

        $this->get('/ad/TL901001')->assertNotFound();
        $this->get('/ad/TL901002')->assertNotFound();
        $refs = collect($this->getJson('/api/listings?per_page=48')->json('data'))->pluck('id');
        $this->assertNotContains('TL901001', $refs);
        $this->assertNotContains('TL901002', $refs);
    }

    public function test_guest_can_post_a_paid_ad_with_photos(): void
    {
        $res = $this->post('/api/listings', $this->adPayload([
            'plan' => 'standard',
            'photos' => [UploadedFile::fake()->image('a.jpg', 1200, 900), UploadedFile::fake()->image('b.png', 800, 600)],
        ]), ['Accept' => 'application/json'])->assertCreated();

        $listing = Listing::where('ref', $res->json('ref'))->firstOrFail();
        $this->assertSame('pending', $listing->status);
        $this->assertSame('0771234567', $listing->contact_phone);
        $this->assertSame(['3 Bed', '20 Perches'], $listing->specs);
        $this->assertCount(2, $listing->photos);
        $this->assertFileExists(public_path($listing->photos[0]->path));
        $this->assertSame(1500, Payment::where('listing_id', $listing->id)->value('amount'));
        $this->assertNotNull($res->json('bank_details'));
        $this->assertSame('seller@test.lk', $listing->user->email);
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->hasTo('seller@test.lk') && str_contains(implode(' ', $m->lines), $listing->ref));
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->hasTo('owner@trilink.lk'));

        foreach ($listing->photos as $p) { // clean up test uploads
            @unlink(public_path($p->path));
            @unlink(public_path($p->thumb_path));
        }
    }

    public function test_photo_limit_follows_the_package(): void
    {
        $this->post('/api/listings', $this->adPayload([
            'plan' => 'free',
            'photos' => array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 4)), // Free allows 3
        ]), ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('photos');
    }

    public function test_ad_validation_messages(): void
    {
        $this->postJson('/api/listings', $this->adPayload(['phone' => '12345', 'agree' => 0, 'cat' => 'car', 'email' => '']))
            ->assertUnprocessable()->assertJsonValidationErrors(['phone', 'agree', 'cat']);
    }

    public function test_email_code_login_flow(): void
    {
        // a new address must give a name
        $this->postJson('/api/auth/otp', ['email' => 'new@user.lk'])->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->postJson('/api/auth/otp', ['email' => 'New@User.lk', 'name' => 'New User', 'mode' => 'register'])
            ->assertOk()->assertJsonPath('channel', 'mail');
        $code = null;
        Mail::assertSent(NoticeMail::class, function ($m) use (&$code) {
            $code = $m->code;

            return $m->hasTo('new@user.lk') && $m->code !== null;
        });

        $this->postJson('/api/auth/verify', ['email' => 'new@user.lk', 'code' => '000000'])->assertUnprocessable();
        $this->postJson('/api/auth/verify', ['email' => 'new@user.lk', 'code' => $code, 'saved' => ['TL901001']])
            ->assertOk()->assertJsonPath('user.name', 'New User');

        $user = User::where('email', 'new@user.lk')->first();
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
        $this->assertEquals(['TL901001'], $user->savedListings()->pluck('ref')->all());

        // the same code cannot be used twice
        auth()->logout();
        $this->postJson('/api/auth/verify', ['email' => 'new@user.lk', 'code' => $code])->assertUnprocessable();
    }

    public function test_switching_to_sms_later_works(): void
    {
        config(['services.notify.channel' => 'sms']);
        $this->postJson('/api/auth/otp', ['phone' => '0779998887', 'name' => 'Sms User'])->assertOk()->assertJsonPath('channel', 'sms');
        preg_match('/code is (\d{6})/', end($this->sms)[1], $m);
        $this->postJson('/api/auth/verify', ['phone' => '0779998887', 'code' => $m[1]])->assertOk();
        $this->assertNotNull(User::where('phone', '0779998887')->value('phone_verified_at'));
        Mail::assertNothingSent();
    }

    public function test_offers_only_on_premium_ads(): void
    {
        // offers are bids now: an account is needed, and only Premium ads take them
        $bid = ['amount' => 60000000, 'name' => 'Buyer', 'phone' => '0711111111'];
        $this->postJson('/api/listings/TL901002/offers', $bid)->assertUnauthorized();
        $buyer = User::create(['name' => 'Buyer', 'email' => 'buyer@test.lk']);
        $this->actingAs($buyer)->postJson('/api/listings/TL901002/offers', $bid)->assertOk();
        $this->actingAs($buyer)->postJson('/api/listings/TL901001/offers', $bid)->assertUnprocessable();
        // the old "offer" message type is gone: no messages through bidding
        $this->postJson('/api/listings/TL901002/inquiries', ['type' => 'offer', 'amount' => 1, 'name' => 'Buyer', 'phone' => '0711111111'])
            ->assertUnprocessable();
        auth()->logout();
        // messages: Standard (TL901003) and Premium only; Basic (TL901001) is call / WhatsApp only
        $this->postJson('/api/listings/TL901001/inquiries', ['type' => 'inquiry', 'name' => 'Buyer', 'phone' => '0711111111', 'message' => 'Still available?'])
            ->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->postJson('/api/listings/TL901003/inquiries', ['type' => 'inquiry', 'name' => 'Buyer', 'phone' => '0711111111', 'message' => 'Still available?'])
            ->assertOk();
        // 600 words at most
        $this->postJson('/api/listings/TL901003/inquiries', ['type' => 'inquiry', 'name' => 'Buyer', 'phone' => '0711111111', 'message' => str_repeat('word ', 601)])
            ->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->assertSame(1, Inquiry::count()); // the message; offers are bids, not inquiries

        $this->get('/ad/TL901001')->assertOk();
        $this->assertFalse($this->get('/ad/TL901001')->viewData('boot')['page']['listing']['can_message']);
        $this->assertTrue($this->get('/ad/TL901003')->viewData('boot')['page']['listing']['can_message']);
    }

    public function test_seller_upgrades_a_live_ad_and_it_applies_when_paid(): void
    {
        $seller = User::where('phone', '0770000001')->first();
        $seller->update(['email' => 'nimal@test.lk']);
        $ad = Listing::where('ref', 'TL901001')->first(); // Basic, live, owned by $seller
        $this->assertSame('basic', $ad->plan->key);
        $oldEnd = $ad->expires_at;

        // smaller or same package: refused
        $this->actingAs($seller)->postJson('/api/my/listings/TL901001/upgrade', ['plan' => 'free'])->assertUnprocessable();
        // someone else's ad: not found
        $this->actingAs(User::where('phone', '0770000002')->first())->postJson('/api/my/listings/TL901001/upgrade', ['plan' => 'premium'])->assertNotFound();

        $res = $this->actingAs($seller)->postJson('/api/my/listings/TL901001/upgrade', ['plan' => 'premium'])->assertOk();
        $this->assertSame(1000, $res->json('amount')); // Rs. 2,000 - Rs. 1,000
        $this->actingAs($seller)->postJson('/api/my/listings/TL901001/upgrade', ['plan' => 'standard'])->assertUnprocessable(); // one at a time

        $my = collect($this->actingAs($seller)->getJson('/api/my/listings')->json('data'))->firstWhere('id', 'TL901001');
        $this->assertSame(['plan' => 'Premium', 'amount' => 1000], $my['upgrade']);
        $this->assertSame('basic', $ad->fresh()->plan->key); // nothing changes before payment

        $payment = \App\Models\Payment::where('kind', 'upgrade')->firstOrFail();
        $this->actingAs($this->admin(), 'admin')->post("/admin/payments/{$payment->id}/paid", ['method' => 'bank_transfer', 'reference' => 'SLIP1'])
            ->assertSessionHasNoErrors();

        $ad->refresh();
        $this->assertSame('premium', $ad->plan->key);
        $this->assertSame('active', $ad->status);
        $this->assertTrue($ad->expires_at->gte(now()->addDays(89)) && $ad->expires_at->gte($oldEnd));
        Mail::assertSent(\App\Mail\NoticeMail::class, fn ($m) => $m->hasTo('nimal@test.lk') && str_contains($m->subjectLine, 'is now Premium'));
    }

    public function test_seller_sees_only_their_own_ads(): void
    {
        $seller = User::where('phone', '0770000001')->first();
        $other = User::where('phone', '0770000002')->first();
        $ref = $other->listings()->value('ref');

        $this->actingAs($seller)->getJson('/api/my/listings')->assertOk()->assertJsonCount($seller->listings()->count(), 'data');
        $this->actingAs($seller)->postJson("/api/my/listings/{$ref}/sold")->assertNotFound();
        $this->actingAs($seller)->deleteJson("/api/my/listings/{$ref}")->assertNotFound();
        $this->getJson('/api/my/listings')->assertOk(); // still logged in as seller
        auth()->logout();
        $this->getJson('/api/my/listings')->assertUnauthorized();
    }

    public function test_admin_must_record_payment_before_approving_a_paid_ad(): void
    {
        $ref = $this->postJson('/api/listings', $this->adPayload(['plan' => 'premium']))->json('ref');
        $listing = Listing::where('ref', $ref)->first();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post("/admin/listings/{$ref}/approve")->assertSessionHasErrors('approve');
        $this->assertSame('pending', $listing->fresh()->status);

        $payment = Payment::where('listing_id', $listing->id)->first();
        $this->actingAs($admin, 'admin')->post("/admin/payments/{$payment->id}/paid", ['method' => 'bank_transfer', 'reference' => 'X1', 'publish' => 1])
            ->assertSessionHas('ok');

        $listing->refresh();
        $this->assertTrue($listing->isLive());
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->hasTo('seller@test.lk') && str_contains($m->subjectLine, 'not approved') === false);
        $this->assertSame(90, (int) round($listing->published_at->diffInDays($listing->expires_at)));
        $this->get("/ad/{$ref}")->assertOk();
    }

    public function test_seller_is_emailed_about_approval_and_buyer_offers(): void
    {
        $ref = $this->postJson('/api/listings', $this->adPayload(['plan' => 'free']))->json('ref');
        $this->actingAs($this->admin(), 'admin')->post("/admin/listings/{$ref}/approve")->assertSessionHas('ok');
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->hasTo('seller@test.lk') && $m->subjectLine === "Your ad {$ref} is now live");

        Listing::where('ref', $ref)->first()->plan->update(['can_receive_offers' => true]);
        $this->actingAs(User::create(['name' => 'Buyer', 'email' => 'buyer@test.lk']), 'web')
            ->postJson("/api/listings/{$ref}/offers", ['amount' => 14000000, 'name' => 'Buyer', 'phone' => '0711111111'])->assertOk();
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->hasTo('seller@test.lk') && $m->subjectLine === "New offer on your ad {$ref}");
    }

    public function test_vehicles_and_property_can_be_posted_for_rent(): void
    {
        $res = $this->post('/api/listings', $this->adPayload([
            'group' => 'vehicle', 'cat' => 'car', 'deal' => 'rent', 'title' => 'Toyota Prius for rent', 'price' => 9000, 'beds' => null, 'make' => 'Toyota', 'model' => 'Prius',
        ]), ['Accept' => 'application/json'])->assertCreated();
        $car = Listing::where('ref', $res->json('ref'))->firstOrFail();
        $this->assertSame(['rent', 'day'], [$car->deal, $car->rent_period]); // vehicles default to per day
        $this->assertSame('/day', $car->toCard()['per']);

        $res = $this->post('/api/listings', $this->adPayload(['deal' => 'rent', 'rent_period' => 'week', 'email' => 'landlord@test.lk', 'phone' => '0771239999']), ['Accept' => 'application/json'])->assertCreated();
        $this->assertSame('week', Listing::where('ref', $res->json('ref'))->value('rent_period'));

        // admin can filter rentals and change the period
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->get('/admin/listings?status=all&deal=rent&group=vehicle')
            ->assertOk()->assertSee('Toyota Prius for rent')->assertDontSee('Nice family house');
        $this->actingAs($admin, 'admin')->get('/admin')->assertOk()->assertSee('for rent');

        // once live, vehicle rentals are found by the rentals search, separately from property rentals
        Listing::whereIn('id', [$car->id])->update(['status' => 'active', 'published_at' => now(), 'expires_at' => now()->addDays(5)]);
        $refs = fn ($url) => collect($this->getJson($url)->assertOk()->json('data'))->pluck('id')->all();
        $this->assertContains($car->ref, $refs('/api/listings?type=rent&group=vehicle'));
        $this->assertContains($car->ref, $refs('/api/listings?cat=vrent'));
        $this->assertContains($car->ref, $refs('/api/listings?type=rent&cat=car'));
        $this->assertNotContains($car->ref, $refs('/api/listings?type=rent&group=property'));
        $this->assertNotContains($car->ref, $refs('/api/listings?type=vehicle')); // "Vehicles" = for sale
        $this->get('/ads?type=rent&group=vehicle')->assertOk()->assertSee('Vehicle Rentals')->assertSee('Toyota Prius for rent');
        $this->get('/ad/' . $car->ref)->assertOk()->assertSee('Vehicle Rentals');

        foreach (Listing::with('photos')->whereIn('deal', ['rent'])->get()->pluck('photos')->flatten() as $p) {
            @unlink(public_path($p->path));
            @unlink(public_path($p->thumb_path));
        }
    }

    private function editPayload(Listing $l, array $over = []): array
    {
        return array_merge([
            'title' => $l->title, 'price' => $l->price, 'negotiable' => $l->negotiable ? 1 : 0,
            'district' => $l->district->name, 'town' => $l->town, 'desc' => $l->description,
            'details' => collect($l->details ?? [])->except('Price')->all(), 'features' => $l->features ?? [],
        ], $over);
    }

    public function test_seller_edits_own_ad_price_live_and_content_back_to_review(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class); // many saves in one test
        $ad = Listing::with(['user', 'district', 'photos'])->where('ref', 'TL901003')->firstOrFail(); // Standard: price alerts on
        $seller = $ad->user;
        $seller->forceFill(['email' => 'seller3@test.lk'])->save();
        $buyer = User::create(['name' => 'Buyer', 'email' => 'buyer@test.lk']);
        $buyer->savedListings()->attach($ad->id, ['price_when_saved' => $ad->price]);
        $endDate = $ad->expires_at->toDateTimeString();

        // the edit page opens for the owner only
        $this->actingAs($seller)->get('/my-ads/TL901003/edit')->assertOk()->assertSee('Edit your ad');
        $this->actingAs($buyer)->get('/my-ads/TL901003/edit')->assertNotFound();
        $this->actingAs($buyer)->post('/api/my/listings/TL901003/edit', $this->editPayload($ad), ['Accept' => 'application/json'])->assertNotFound();

        // 1) lower the price only: stays live, buyer gets a price drop email
        $this->actingAs($seller)->post('/api/my/listings/TL901003/edit', $this->editPayload($ad, ['price' => $ad->price - 500000]), ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('review', false)->assertJsonPath('status', 'active');
        $this->assertSame($ad->price - 500000, (int) $ad->fresh()->price);
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->hasTo('buyer@test.lk') && str_contains($m->subjectLine, 'Price drop'));

        // 2) change the title, a detail and facilities: back to review, admins told
        $ad->refresh()->load('district');
        $res = $this->actingAs($seller)->post('/api/my/listings/TL901003/edit', $this->editPayload($ad, [
            'title' => 'Brand new title for this ad', 'details' => ['Grade' => 'G Limited', 'Year' => '2017', 'No. of bedrooms' => 'ignored'], 'features' => ['ABS', 'Airbags'],
        ]), ['Accept' => 'application/json'])->assertOk()->assertJsonPath('review', true);
        $ad->refresh();
        $this->assertSame('pending', $ad->status);
        $this->assertSame('G Limited', $ad->details['Grade']);
        $this->assertArrayNotHasKey('No. of bedrooms', $ad->details);     // not a vehicle field
        $this->assertSame(['ABS', 'Airbags'], $ad->features);
        $this->assertContains('2017', $ad->specs);
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->hasTo('owner@trilink.lk') && str_contains($m->subjectLine, 'Edited ad to review'));
        $this->getJson('/api/listings/by-refs?refs=TL901003')->assertJsonCount(0, 'data'); // hidden while in review

        // 3) admin approves again: the end date does not restart
        $this->actingAs($this->admin(), 'admin')->post("/admin/listings/{$ad->ref}/approve", ['force' => 1])->assertRedirect();
        $this->assertSame('active', $ad->fresh()->status);
        $this->assertSame($endDate, $ad->fresh()->expires_at->toDateTimeString());

        // 4) photos: at least 1, at most the package limit
        $ad->refresh()->load(['district', 'photos']);
        $this->actingAs($seller)->post('/api/my/listings/TL901003/edit', $this->editPayload($ad, ['remove_photos' => $ad->photos->pluck('id')->all()]), ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('photos');
        $tooMany = array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg", 600, 400), range(1, 8)); // 3 kept + 8 new > 10
        $this->actingAs($seller)->post('/api/my/listings/TL901003/edit', $this->editPayload($ad, ['photos' => $tooMany]), ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('photos');

        // house facilities are refused on a car
        $this->actingAs($seller)->post('/api/my/listings/TL901003/edit', $this->editPayload($ad, ['features' => ['Garden']]), ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('features.0');

        // 5) sold ads cannot be edited
        $ad->update(['status' => 'sold']);
        $this->actingAs($seller)->post('/api/my/listings/TL901003/edit', $this->editPayload($ad), ['Accept' => 'application/json'])->assertStatus(422);
        $this->actingAs($seller)->get('/my-ads/TL901003/edit')->assertRedirect('/my-ads');
    }

    public function test_ads_save_the_new_property_and_vehicle_fields_and_facilities(): void
    {
        $res = $this->post('/api/listings', $this->adPayload([
            'size' => '12 perches', 'floor_area' => '2,100 sqft', 'beds' => 4, 'baths' => 3,
            'features' => ['Garden', 'Water', 'Parking Space'],
        ]), ['Accept' => 'application/json'])->assertCreated();
        $house = Listing::where('ref', $res->json('ref'))->firstOrFail();
        $this->assertSame(['Extent' => '12 perches', 'Floor area' => '2,100 sqft', 'No. of bedrooms' => '4', 'No. of bathrooms' => '3'], $house->details);
        $this->assertSame(['Water', 'Garden', 'Parking Space'], $house->features); // in the standard order

        $res = $this->post('/api/listings', $this->adPayload([
            'group' => 'vehicle', 'cat' => 'car', 'title' => 'Toyota Premio 2018', 'beds' => null, 'email' => 'car@test.lk', 'phone' => '0771230000',
            'make' => 'Toyota', 'model' => 'Premio', 'grade' => 'G Superior', 'year' => 2018, 'reg_year' => 2019, 'engine' => 1500,
            'fuel' => 'Petrol', 'gear' => 'Automatic', 'mileage' => 45000,
            'features' => ['ABS', 'Reverse Camera', 'Garden'], // Garden is not a vehicle feature: dropped
        ]), ['Accept' => 'application/json'])->assertCreated();
        $car = Listing::where('ref', $res->json('ref'))->firstOrFail();
        $this->assertSame('G Superior', $car->details['Grade']);
        $this->assertSame('2019', $car->details['Registration year']);
        $this->assertSame('1,500 cc', $car->details['Engine capacity']);
        $this->assertSame(['Reverse Camera', 'ABS'], $car->features);

        $this->post('/api/listings', $this->adPayload(['features' => ['Helipad']]), ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('features.0');

        foreach ([$house, $car] as $l) {
            foreach ($l->photos as $p) {
                @unlink(public_path($p->path));
                @unlink(public_path($p->thumb_path));
            }
        }
    }

    public function test_an_email_can_register_only_once(): void
    {
        User::create(['name' => 'Kamal', 'email' => 'kamal@test.lk', 'phone' => '0779990001']);

        // Register with a used email is refused; Log in with it still works
        $this->postJson('/api/auth/otp', ['email' => 'Kamal@Test.lk', 'name' => 'Someone else', 'mode' => 'register'])
            ->assertStatus(422)->assertJsonPath('errors.email.0', 'This email is already registered. Please log in instead.');
        $this->postJson('/api/auth/otp', ['email' => 'kamal@test.lk', 'mode' => 'login'])->assertOk();
        $this->postJson('/api/auth/otp', ['email' => 'new.person@test.lk', 'name' => 'New Person', 'mode' => 'register'])->assertOk();

    }

    public function test_posting_an_ad_needs_an_account(): void
    {
        // Post Free Ad sends guests to Log in / Register, then back to the form
        $this->get('/post-ad?plan=premium')->assertRedirect('/login?next=' . urlencode('/post-ad?plan=premium'));
        $payload = $this->adPayload();
        auth()->logout();
        $this->postJson('/api/listings', $payload)->assertUnauthorized();
        $this->assertSame(0, Listing::where('title', 'Nice family house')->count());

        // logged in, the ad goes to the seller's own account
        $seller = User::where('email', 'seller@test.lk')->first();
        $this->actingAs($seller)->get('/post-ad')->assertOk();
        $this->actingAs($seller)->postJson('/api/listings', $this->adPayload())->assertCreated();
        $this->assertSame(1, $seller->listings()->count());
    }

    public function test_only_the_super_admin_can_delete_users(): void
    {
        $seller = Listing::where('ref', 'TL901001')->firstOrFail()->user;
        $adCount = $seller->listings()->count();
        $this->assertGreaterThan(0, $adCount);

        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->get('/admin/users')->assertOk()->assertDontSee('permanently');
        $this->actingAs($admin, 'admin')->delete("/admin/users/{$seller->id}")->assertForbidden();

        $admin->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($admin, 'admin')->get('/admin/users')->assertOk()->assertSee('permanently');
        $this->actingAs($admin, 'admin')->delete("/admin/users/{$admin->id}")->assertForbidden(); // admins cannot be deleted here
        $this->actingAs($admin, 'admin')->delete("/admin/users/{$seller->id}")->assertRedirect('/admin/users');

        $this->assertNull(User::find($seller->id));
        $this->assertSame(0, Listing::where('user_id', $seller->id)->count());
        $this->getJson('/api/listings/by-refs?refs=TL901001')->assertJsonCount(0, 'data');
    }

    public function test_admin_forgot_password_emails_a_reset_link(): void
    {
        $admin = $this->admin();
        $this->get('/admin/login')->assertSee('Forgot password?');

        // unknown email: same answer, nothing sent
        $this->post('/admin/forgot-password', ['email' => 'nobody@t.lk'])->assertSessionHas('ok');
        Mail::assertNothingSent();

        $this->post('/admin/forgot-password', ['email' => 'A@T.lk'])->assertSessionHas('ok');
        $url = null;
        Mail::assertSent(NoticeMail::class, function ($m) use (&$url) {
            $url = $m->actionUrl;

            return $m->hasTo('a@t.lk') && str_contains($m->actionUrl, '/admin/reset-password/');
        });
        $token = basename(parse_url($url, PHP_URL_PATH));
        $this->get(parse_url($url, PHP_URL_PATH) . '?' . parse_url($url, PHP_URL_QUERY))->assertOk()->assertSee('Choose a new password');

        // wrong token and weak password are refused
        $this->post('/admin/reset-password', ['token' => 'bad', 'email' => 'a@t.lk', 'password' => 'NewPass12345', 'password_confirmation' => 'NewPass12345'])
            ->assertSessionHasErrors('email');
        $this->post('/admin/reset-password', ['token' => $token, 'email' => 'a@t.lk', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');

        $this->post('/admin/reset-password', ['token' => $token, 'email' => 'a@t.lk', 'password' => 'NewPass12345', 'password_confirmation' => 'NewPass12345'])
            ->assertRedirect('/admin/login');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewPass12345', $admin->fresh()->password));

        // the link works only once
        $this->post('/admin/reset-password', ['token' => $token, 'email' => 'a@t.lk', 'password' => 'Other12345x', 'password_confirmation' => 'Other12345x'])
            ->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => 'a@t.lk', 'password' => 'NewPass12345'])->assertRedirect('/admin');
    }

    public function test_admin_pages_need_an_admin(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs(User::where('role', 'user')->first())->get('/admin')->assertRedirect('/admin/login');
        $admin = $this->admin();
        foreach (['/admin', '/admin/listings', '/admin/listings/TL901001', '/admin/payments', '/admin/users', '/admin/messages', '/admin/settings', '/admin/sms-log'] as $url) {
            $this->actingAs($admin, 'admin')->get($url)->assertOk();
        }
    }

    public function test_expired_ads_are_closed_by_the_scheduler(): void
    {
        Listing::where('ref', 'TL901001')->update(['expires_at' => now()->subMinute()]);
        $this->artisan('ads:expire')->assertSuccessful();
        $this->assertSame('expired', Listing::where('ref', 'TL901001')->value('status'));
    }

    public function test_seller_is_emailed_once_before_the_ad_ends_and_when_it_ends(): void
    {
        $ref = $this->postJson('/api/listings', $this->adPayload(['plan' => 'basic']))->json('ref');
        $ad = Listing::where('ref', $ref)->first();
        $ad->update(['status' => 'active', 'published_at' => now(), 'expires_at' => now()->addDays(5)]);
        $soon = fn ($m) => $m->hasTo('seller@test.lk') && str_starts_with($m->subjectLine, "Your ad {$ref} ends");

        // 5 days left: too early for a 30-day package
        $this->artisan('ads:remind-expiring')->assertSuccessful();
        Mail::assertNotSent(NoticeMail::class, $soon);

        // 2 days left: one reminder, and running again does not repeat it
        $ad->update(['expires_at' => now()->addDays(2)->addMinute()]);
        $this->artisan('ads:remind-expiring');
        $this->artisan('ads:remind-expiring');
        Mail::assertSent(NoticeMail::class, fn ($m) => $soon($m) && $m->subjectLine === "Your ad {$ref} ends in 2 days");
        $this->assertCount(1, Mail::sent(NoticeMail::class, $soon));
        $this->assertNotNull($ad->fresh()->expiry_reminded_at);

        // renewed: the new end date gets its own reminder later
        $ad->fresh()->update(['expires_at' => now()->addDays(30)]);
        $this->assertNull($ad->fresh()->expiry_reminded_at);

        // short Free package: reminded only on the last day
        $ad->plan()->associate(\App\Models\Plan::where('key', 'free')->first())->save();
        $ad->update(['expires_at' => now()->addDays(2)]);
        $this->artisan('ads:remind-expiring');
        $this->assertNull($ad->fresh()->expiry_reminded_at);
        $ad->update(['expires_at' => now()->addHours(20)]);
        $this->artisan('ads:remind-expiring');
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->subjectLine === "Your ad {$ref} ends tomorrow");

        // ended: marked expired and the seller is told
        $ad->update(['expires_at' => now()->subMinute()]);
        $this->artisan('ads:expire')->assertSuccessful();
        $this->assertSame('expired', $ad->fresh()->status);
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->hasTo('seller@test.lk') && $m->subjectLine === "Your ad {$ref} has ended");
    }

    public function test_contact_form_and_spam_trap(): void
    {
        $this->postJson('/api/contact', ['name' => 'Ann', 'phone' => '0712345678', 'topic' => 'general', 'msg' => 'Hello, I have a question about packages.'])
            ->assertOk();
        $this->postJson('/api/contact', ['name' => 'Bot', 'phone' => '0712345678', 'topic' => 'general', 'msg' => 'Buy cheap things now!!!', 'website' => 'http://spam'])
            ->assertUnprocessable();
    }

    public function test_installer_is_off_without_a_token(): void
    {
        $this->get('/install')->assertNotFound();
        $this->get('/install?token=anything')->assertNotFound();
    }

    public function test_sitemap_lists_live_ads_only_and_robots_points_to_it(): void
    {
        Listing::where('ref', 'TL901001')->update(['status' => 'pending']);
        $res = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $res->assertSee('/ad/TL901002', false)->assertDontSee('/ad/TL901001<', false)->assertSee('/packages', false);

        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: ' . url('/sitemap.xml'), false)->assertSee('Disallow: /admin');
    }

    public function test_branded_error_pages(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('We could not find that page')->assertSee('Browse ads');
    }

    public function test_pages_carry_content_and_structured_data_without_javascript(): void
    {
        // an ad: real title, price, details and schema.org data in the HTML itself
        $ad = Listing::where('ref', 'TL901003')->first();
        $this->get('/ad/TL901003')->assertOk()
            ->assertSee('<h1>' . e($ad->title) . '</h1>', false)
            ->assertSee('Rs. ' . number_format($ad->price))
            ->assertSee('"@type":["Car","Product"]', false)
            ->assertSee('"priceCurrency":"LKR"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);

        // landing page for a category + district: proper heading, canonical, indexable
        $this->get('/ads?cat=land&district=Kandy')->assertOk()
            ->assertSee('<h1 id="resultsTitle">Lands for Sale in Kandy</h1>', false)
            ->assertSee('<link rel="canonical" href="' . url('/ads?cat=land&amp;district=Kandy') . '">', false)
            ->assertDontSee('noindex');
        // keyword searches are not indexed
        $this->get('/ads?q=toyota')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);

        // FAQs are in the HTML, with FAQPage data
        $this->get('/packages')->assertOk()->assertSee('Do you charge commission on sales?')->assertSee('"@type":"FAQPage"', false)
            ->assertSee('"@type":"OfferCatalog"', false);
        $this->get('/')->assertOk()->assertSee('"@type":"Organization"', false)->assertSee('"@type":"SearchAction"', false)
            ->assertSee('Is it really free to post an ad?');

        $this->get('/llms.txt')->assertOk()->assertSee('# Trilink Holdings')->assertSee('Premium')->assertSee(url('/packages'));
    }

    public function test_production_redirects_www_and_http_to_the_main_address(): void
    {
        config(['app.url' => 'https://trilink.lk']);
        $this->app['env'] = 'production';

        $this->get('http://www.trilink.lk/ads?cat=car')->assertRedirect('https://trilink.lk/ads?cat=car')->assertStatus(301);
        $this->get('http://trilink.lk/packages')->assertRedirect('https://trilink.lk/packages');
        $this->get('https://trilink.lk/packages')->assertOk();
    }

    public function test_bidding_accept_reject_counter_reserve_and_history(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $ad = Listing::where('ref', 'TL901002')->firstOrFail(); // Premium
        $seller = tap($ad->user)->update(['email' => 'seller2@test.lk']);
        [$a, $b, $c, $d] = collect(['a', 'b', 'c', 'd'])->map(fn ($n) => User::create(['name' => "Buyer {$n}", 'email' => "{$n}@buyer.lk"]))->all();
        $bid = fn (User $u, int $amount) => $this->actingAs($u, 'web')->postJson('/api/listings/TL901002/offers', ['amount' => $amount, 'name' => $u->name, 'phone' => '0711111111']);
        $seller_do = fn (int $id, array $body) => $this->actingAs($seller, 'web')->postJson("/api/my/offers/{$id}/seller", $body);
        $subject = fn (string $to, string $s) => Mail::assertSent(NoticeMail::class, fn ($m) => $m->hasTo($to) && $m->subjectLine === $s);

        // 1. a buyer offers; the seller is emailed; the seller cannot bid on their own ad
        $id = $bid($a, 60000000)->assertOk()->json('offer.id');
        $subject($seller->email, 'New offer on your ad TL901002');
        $bid($seller, 1)->assertUnprocessable();
        // before any answer the buyer may change the amount
        $bid($a, 61000000)->assertOk();

        // 2. counteroffer: the buyer is emailed and can no longer withdraw (8.)
        $seller_do($id, ['action' => 'counter', 'amount' => 66000000])->assertOk();
        $subject('a@buyer.lk', 'Counteroffer on TL901002');
        $this->actingAs($a, 'web')->postJson("/api/my/offers/{$id}/buyer", ['action' => 'withdraw'])->assertUnprocessable();
        $seller_do($id, ['action' => 'accept'])->assertUnprocessable(); // already answered

        // 3. the buyer offers again; the seller rejects without allowing another offer
        $bid($a, 63000000)->assertOk();
        $seller_do($id, ['action' => 'reject'])->assertOk();
        $bid($a, 64000000)->assertUnprocessable();

        // 4. another buyer: accepted = Agreement reached; the seller keeps receiving other offers (5.)
        $idB = $bid($b, 65000000)->assertOk()->json('offer.id');
        $seller_do($idB, ['action' => 'accept'])->assertOk()->assertJsonPath('offer.label', 'Agreement reached');
        $subject('b@buyer.lk', 'Agreement reached on TL901002');
        $idC = $bid($c, 62000000)->assertOk()->json('offer.id');

        // a rejected buyer who is allowed to revise can offer again
        $idD = $bid($d, 50000000)->assertOk()->json('offer.id');
        $seller_do($idD, ['action' => 'reject', 'allow_revise' => 1])->assertOk();
        $bid($d, 55000000)->assertOk();

        // someone else cannot answer the seller's offers
        $this->actingAs($b, 'web')->postJson("/api/my/offers/{$idC}/seller", ['action' => 'accept'])->assertNotFound();

        // 5. reserve: open offers are closed and their buyers told; no new offers
        $this->actingAs($seller, 'web')->postJson('/api/my/listings/TL901002/reserve')->assertOk()->assertJsonPath('reserved', true);
        $subject('c@buyer.lk', 'Offers on TL901002 are closed');
        $this->assertSame('closed', \App\Models\Offer::find($idC)->status);
        $this->assertSame('agreed', \App\Models\Offer::find($idB)->status);
        $bid(User::create(['name' => 'Late', 'email' => 'late@buyer.lk']), 70000000)->assertUnprocessable();
        $this->assertTrue($this->get('/ad/TL901002')->viewData('boot')['page']['listing']['reserved']);

        // 7. full, time-stamped history, visible to both sides
        $mine = collect($this->actingAs($a, 'web')->getJson('/api/my/offers')->json('sent'))->firstWhere('id', $id);
        $this->assertSame(['offer', 'revised', 'countered', 'revised', 'rejected'], array_column($mine['history'], 'action'));
        $this->assertNotEmpty($mine['history'][0]['at']);
        $received = $this->actingAs($seller, 'web')->getJson('/api/my/offers')->json('received');
        $this->assertCount(4, $received);
    }

    public function test_packages_v2_durations_feature_lists_sharing_price_per_perch_and_cover_photo(): void
    {
        $plans = collect($this->get('/packages')->viewData('boot')['plans'])->keyBy('key');
        $this->assertSame(['7 days', '1 month', '2 months', '3 months'], $plans->pluck('dur')->values()->all());
        $this->assertSame([3, 5, 10, 15], $plans->pluck('photos')->map(fn ($n) => (int) $n)->values()->all());
        $this->assertSame(['1 month website listing', '5 photos', 'Interactive property and vehicle map', 'Contact options', 'Verified badge', 'Featured listings'],
            $plans['basic']['list']);
        $this->assertSame(['7 days website listing', '3 photos', 'Interactive property and vehicle map', 'Contact options'], $plans['free']['list']);
        $this->assertSame('Publish on our Facebook page', last($plans['premium']['list']));
        $all = $plans->pluck('list')->flatten()->all();
        foreach (['Buyer wishlist', 'Price drop alerts', 'Smart buyer alerts'] as $gone) {
            $this->assertNotContains($gone, $all);
        }

        $this->assertNotContains('Share on social media', $plans['basic']['list']);
        $this->assertContains('Share on social media', $plans['standard']['list']);
        $this->get('/packages')->assertDontSee('Buyer &amp; Seller', false);

        // Share button: Standard and Premium ads only
        $this->assertFalse($this->get('/ad/TL901001')->viewData('boot')['page']['listing']['can_share']); // Basic
        $this->assertTrue($this->get('/ad/TL901002')->viewData('boot')['page']['listing']['can_share']);  // Premium

        // price per perch for land / property sales (not for vehicles)
        $ref = $this->postJson('/api/listings', $this->adPayload(['cat' => 'land', 'price' => 450000, 'price_unit' => 'perch']))->assertCreated()->json('ref');
        $land = Listing::where('ref', $ref)->first();
        $this->assertSame('perch', $land->price_unit);
        $this->assertSame('/perch', $land->toCard()['per']);
        $this->assertSame('Rs. 450,000 per perch', \App\Support\Seo::price($land));
        $ref2 = $this->postJson('/api/listings', $this->adPayload(['group' => 'vehicle', 'cat' => 'car', 'price_unit' => 'perch', 'beds' => null, 'make' => 'Toyota', 'model' => 'Aqua']))->assertCreated()->json('ref');
        $this->assertNull(Listing::where('ref', $ref2)->value('price_unit'));

        // cover photo: the seller picks which photo is shown first
        $ad = Listing::where('ref', 'TL901003')->firstOrFail();
        $ids = $ad->photos->pluck('id')->all();
        $this->assertGreaterThan(1, count($ids));
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->actingAs($ad->user, 'web')->post('/api/my/listings/TL901003/edit', $this->editPayload($ad, ['cover' => 'id:' . end($ids)]), ['Accept' => 'application/json'])->assertOk();
        $this->assertSame(end($ids), $ad->fresh()->photos()->first()->id);
        $this->assertSame('active', $ad->fresh()->status); // a new cover alone does not need review
    }

    public function test_admin_panel_and_website_logins_do_not_log_each_other_out(): void
    {
        $admin = $this->admin();
        $seller = User::where('phone', '0770000001')->firstOrFail();

        // one browser: logged in to the admin panel with a password...
        $this->post('/admin/login', ['email' => 'a@t.lk', 'password' => 'secret123'])->assertRedirect('/admin');
        // ...and to the website as a seller
        $this->actingAs($seller, 'web');
        $this->get('/admin')->assertOk();
        $this->getJson('/api/auth/me')->assertJsonPath('user.email', $seller->email);
        $this->assertSame($admin->id, auth('admin')->id());

        // website log out keeps the admin panel logged in
        $this->postJson('/api/auth/logout')->assertOk();
        $this->getJson('/api/auth/me')->assertJsonPath('user', null);
        $this->get('/admin')->assertOk();

        // admin log out keeps the website login
        $this->actingAs($seller, 'web');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->getJson('/api/auth/me')->assertJsonPath('user.email', $seller->email);
    }

    public function test_admin_can_change_own_password(): void
    {
        $admin = $this->admin(); // password: secret123
        $this->actingAs($admin, 'admin')->get('/admin/account')->assertOk()->assertSee('Change password');

        // wrong current password: nothing changes
        $this->actingAs($admin, 'admin')->put('/admin/account', ['name' => 'Admin', 'email' => 'a@t.lk', 'current_password' => 'nope',
            'password' => 'NewPass2026x', 'password_confirmation' => 'NewPass2026x'])->assertSessionHasErrors('current_password');
        // too weak
        $this->actingAs($admin, 'admin')->put('/admin/account', ['name' => 'Admin', 'email' => 'a@t.lk', 'current_password' => 'secret123',
            'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');

        $this->actingAs($admin, 'admin')->put('/admin/account', ['name' => 'Owner', 'email' => 'Owner@T.lk', 'current_password' => 'secret123',
            'password' => 'NewPass2026x', 'password_confirmation' => 'NewPass2026x'])->assertSessionHasNoErrors();
        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => 'owner@t.lk', 'password' => 'secret123'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => 'owner@t.lk', 'password' => 'NewPass2026x'])->assertRedirect('/admin');
    }

    public function test_reseeding_keeps_prices_edited_in_admin(): void
    {
        \App\Models\Plan::where('key', 'basic')->update(['price' => 1250]);
        $this->seed(CatalogSeeder::class);
        $this->assertSame(1250, (int) \App\Models\Plan::where('key', 'basic')->value('price'));
    }

    public function test_photos_are_required_ids_start_with_tl_and_photos_are_watermarked(): void
    {
        $this->postJson('/api/listings', $this->adPayload(['photos' => []]))
            ->assertUnprocessable()->assertJsonValidationErrors('photos');

        // a plain photo: after saving, the centre must contain the logo
        $res = $this->postJson('/api/listings', $this->adPayload([
            'photos' => [\Illuminate\Http\UploadedFile::fake()->image('plain.jpg', 1600, 1000)],
        ]))->assertCreated();
        $ref = $res->json('ref');
        $this->assertMatchesRegularExpression('/^TL\d{6}$/', $ref);

        $photo = Listing::where('ref', $ref)->first()->photos()->first();
        $img = imagecreatefromjpeg(public_path($photo->path));
        [$w, $h] = [imagesx($img), imagesy($img)];
        // the plain photo is one colour, so any much brighter pixel in the middle is the white logo
        $bright = fn ($c) => ((($c >> 16) & 255) + (($c >> 8) & 255) + ($c & 255)) / 3;
        $plain = $bright(imagecolorat($img, 5, 5));
        $marked = 0;
        for ($x = (int) ($w * 0.3); $x < $w * 0.7; $x += 6) {
            for ($y = (int) ($h * 0.25); $y < $h * 0.75; $y += 6) {
                $marked += $bright(imagecolorat($img, $x, $y)) - $plain > 40 ? 1 : 0;
            }
        }
        $this->assertGreaterThan(20, $marked, 'watermark not found in the centre');
    }

    public function test_post_ad_is_prefilled_for_logged_in_seller(): void
    {
        $user = User::create(['name' => 'Kamal', 'email' => 'kamal@test.lk']);
        Listing::where('ref', 'TL901001')->update(['user_id' => $user->id, 'contact_phone' => '0712223334']);

        $boot = $this->actingAs($user)->get('/post-ad')->assertOk()->viewData('boot');
        $this->assertSame(['Kamal', '0712223334', 'kamal@test.lk'], [$boot['user']['name'], $boot['user']['phone'], $boot['user']['email']]);
    }

    public function test_admin_can_mark_paid_ads_as_verified_only(): void
    {
        $admin = $this->admin();
        $paid = $this->postJson('/api/listings', $this->adPayload(['plan' => 'basic']))->json('ref');
        $free = $this->postJson('/api/listings', $this->adPayload(['plan' => 'free']))->json('ref');
        $before = $this->getJson('/api/listings?verified=1')->json('meta.total'); // demo ads from verified sellers

        // approve the paid ad with the "Verified ad" tick box
        $this->actingAs($admin, 'admin')->post("/admin/listings/{$paid}/approve", ['force' => 1, 'verified' => 1])->assertSessionHas('ok');
        $this->assertNotNull(Listing::where('ref', $paid)->first()->verified_at);
        $this->actingAs($admin, 'admin')->get("/admin/listings/{$paid}")->assertOk()->assertSee('Remove Verified badge');
        $this->actingAs($admin, 'admin')->get("/admin/listings?status=all&q={$paid}")->assertOk()->assertSee('✔ Verified', false);
        $this->getJson('/api/listings?verified=1')->assertJsonPath('meta.total', $before + 1);
        $this->getJson("/api/listings/by-refs?refs={$paid}")->assertJsonPath('data.0.verified', true);

        // a free ad can't be verified, even if the box is sent
        $this->actingAs($admin, 'admin')->post("/admin/listings/{$free}/approve", ['verified' => 1])->assertSessionHas('ok');
        $this->assertNull(Listing::where('ref', $free)->first()->verified_at);
        $this->actingAs($admin, 'admin')->get("/admin/listings/{$free}")->assertOk()->assertSee('Only paid packages');
        $this->actingAs($admin, 'admin')->post("/admin/listings/{$free}/verify", ['verified' => 1])->assertSessionHasErrors('verified');

        // remove the badge again
        $this->actingAs($admin, 'admin')->post("/admin/listings/{$paid}/verify", ['verified' => 0])->assertSessionHas('ok');
        $this->assertNull(Listing::where('ref', $paid)->first()->verified_at);
        $this->getJson('/api/listings?verified=1')->assertJsonPath('meta.total', $before);
        $this->getJson("/api/listings/by-refs?refs={$paid}")->assertJsonPath('data.0.verified', false);
    }

    public function test_agents_register_log_in_separately_and_get_credited_for_ads(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class); // this test posts many ads in a row
        $admin = $this->admin();
        $free = Plan::where('key', 'free')->first();
        $basic = Plan::where('key', 'basic')->first();
        $this->actingAs($admin, 'admin')->put('/admin/agents/commission', ['commission' => [$free->id => 50, $basic->id => 200]])->assertSessionHas('ok');

        // 1) an agent applies with the registration form (NIC number required; bank details are not asked here)
        $form = ['name' => 'Nimal Perera', 'email' => 'Nimal@Agent.lk', 'phone' => '0779998881', 'nic' => '199012345678',
            'address' => '12 Temple Road, Kandy', 'district' => 'Kandy', 'password' => 'agentpass1', 'password_confirmation' => 'agentpass1', 'agree' => 1];
        $this->get('/agent/register')->assertOk()->assertSee('Become a Trilink agent')->assertDontSee('Account holder name');
        $this->post('/agent/register', ['nic' => '123'] + $form)->assertSessionHasErrors('nic');
        $this->post('/agent/register', $form + ['bank_name' => 'Ignored Bank'])->assertRedirect('/agent/login');
        $nimal = \App\Models\Agent::where('email', 'nimal@agent.lk')->first();
        $this->assertSame('pending', $nimal->status);
        $this->assertNull($nimal->code);
        $this->assertNull($nimal->bank_name);

        // can't log in before approval; the dashboard needs the agent login (not the website login)
        $this->post('/agent/login', ['login' => 'nimal@agent.lk', 'password' => 'agentpass1'])->assertSessionHasErrors('login');
        $this->get('/agent')->assertRedirect('/agent/login');
        $this->actingAs(User::create(['name' => 'Web User', 'email' => 'web@user.lk']), 'web')->get('/agent')->assertRedirect('/agent/login');

        // 2) admin approves: the agent gets an ID (different from the email) and an email
        $this->actingAs($admin, 'admin')->get('/admin/agents')->assertOk()->assertSee('New applications')->assertSee('Nimal Perera');
        $this->actingAs($admin, 'admin')->post("/admin/agents/{$nimal->id}/approve")->assertSessionHas('ok');
        $nimal->refresh();
        $this->assertSame(['TLA001', 'active'], [$nimal->code, $nimal->status]);
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->hasTo('nimal@agent.lk') && str_contains($m->subjectLine, 'TLA001'));

        // 3) log in with the agent ID only (not the email); posting needs NIC photos + bank details first
        $this->post('/agent/login', ['login' => 'nimal@agent.lk', 'password' => 'agentpass1'])->assertSessionHasErrors('login');
        $this->assertGuest('agent');
        $this->post('/agent/login', ['login' => 'tla1', 'password' => 'wrong'])->assertSessionHasErrors('login');
        $this->post('/agent/login', ['login' => 'tla1', 'password' => 'agentpass1'])->assertRedirect('/agent');
        $this->get('/agent')->assertOk()->assertSee('TLA001')->assertSee('Please add your NIC and bank details');
        $this->get('/agent/post-ad')->assertRedirect('/agent/my-details');
        $this->get('/agent/my-details')->assertOk()->assertSee('NIC photos')->assertSee('Bank passbook front page photo');
        $details = ['phone' => '0779998881', 'nic' => '199012345678', 'address' => '12 Temple Road, Kandy',
            'bank_name' => 'Commercial Bank', 'bank_branch' => 'Kandy', 'account_name' => 'N Perera', 'account_number' => '8001234567'];
        $this->put('/agent/my-details', $details)->assertSessionHasErrors(['nic_front', 'nic_back', 'passbook']);
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->put('/agent/my-details', $details + ['nic_front' => UploadedFile::fake()->image('front.jpg'), 'nic_back' => UploadedFile::fake()->image('back.jpg'),
            'passbook' => UploadedFile::fake()->create('passbook.pdf', 50, 'application/pdf')])->assertRedirect('/agent');
        $this->assertFalse($nimal->fresh()->needsPayDetails());
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($nimal->fresh()->passbook);
        $this->get('/agent/documents/nic_front')->assertOk();
        $this->put('/agent/my-details', $details)->assertRedirect('/agent'); // photos already added: no need to upload again
        $this->get('/agent/post-ad')->assertOk()->assertSee('posting as Trilink agent')->assertViewHas('boot', fn ($b) => $b['agentMode']['code'] === 'TLA001' && $b['user'] === null);

        // 4) the agent posts for a new customer: customer's account, agent ID filled in automatically
        $payload = $this->adPayload(['plan' => 'basic', 'email' => 'customer@test.lk', 'name' => 'Kamala Customer', 'phone' => '0712345678']);
        $byAgent = $this->post('/api/agent/listings', $payload, ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('agent', 'TLA001')->json('ref');
        $ad = Listing::where('ref', $byAgent)->first();
        $this->assertSame('customer@test.lk', $ad->user->email);
        $this->assertTrue([$ad->agent_id, $ad->agent_posted] === [$nimal->id, true]);

        // 5) a customer posts on their own and types the agent ID ("ag1" works too); a wrong ID is refused
        $this->postJson('/api/listings', $this->adPayload(['agent' => 'TLA999']))->assertUnprocessable()->assertJsonValidationErrors('agent');
        $own = $this->postJson('/api/listings', $this->adPayload(['agent' => 'tla1']))->assertCreated()->assertJsonPath('agent', 'TLA001')->json('ref');
        $this->assertFalse(Listing::where('ref', $own)->value('agent_posted'));
        // the agent's personal ads from their normal user account are credited too when they type their own ID
        $personal = $this->postJson('/api/listings', $this->adPayload(['email' => 'nimal@agent.lk', 'agent' => 'TLA001']))->assertCreated()->json('ref');
        $this->assertSame($nimal->id, Listing::where('ref', $personal)->value('agent_id'));
        $this->assertFalse(Listing::where('ref', $personal)->value('agent_posted'));

        // 6) counted only after approval; the dashboard shows agent ads and customer ads separately
        $this->actingAs($admin, 'admin')->post("/admin/listings/{$own}/approve")->assertSessionHas('ok');
        $this->actingAs($admin, 'admin')->post("/admin/listings/{$byAgent}/approve", ['force' => 1])->assertSessionHas('ok');
        $this->actingAs($nimal->fresh(), 'agent')->get('/agent')->assertOk()->assertSee('Rs. 250')
            ->assertSee('Ads you posted as an agent')->assertSee('Ads customers posted with your agent ID')
            ->assertViewHas('stats', fn ($s) => $s['ads'] === 2 && $s['self'] === 1 && $s['customer'] === 1 && $s['commission'] === 250)
            ->assertViewHas('mine', fn ($m) => $m->pluck('ref')->all() === [$byAgent])
            ->assertViewHas('customers', fn ($c) => $c->pluck('ref')->sort()->values()->all() === collect([$own, $personal])->sort()->values()->all());

        // a new rate doesn't change ads already counted; admin sees the split and the CSV has the bank details
        $this->actingAs($admin, 'admin')->put('/admin/agents/commission', ['commission' => [$free->id => 999, $basic->id => 999]]);
        $this->actingAs($admin, 'admin')->get('/admin/agents')->assertOk()
            ->assertViewHas('totals', fn ($t) => $t['ads'] === 2 && $t['self'] === 1 && $t['customer'] === 1 && $t['commission'] === 250);
        $this->actingAs($admin, 'admin')->get("/admin/agents/{$nimal->id}")->assertOk()->assertSee('8001234567');
        $csv = $this->actingAs($admin, 'admin')->get('/admin/agents/export?month=' . now()->format('Y-m'))->assertOk()->streamedContent();
        $this->assertStringContainsString('TLA001,"Nimal Perera",199012345678,0779998881,nimal@agent.lk,Active,"Commercial Bank",Kandy,"N Perera",8001234567,1,1,0,0,1,1,2,0,0,250,1', $csv); // the personal ad waits for approval
        $this->actingAs($admin, 'admin')->get('/admin/listings?status=all&agent=TLA001')->assertOk()->assertSee($byAgent)->assertSee('Agent TLA001');
        $this->actingAs($admin, 'admin')->get("/admin/agents/{$nimal->id}/documents/passbook")->assertOk();

        // the agent edits and upgrades the ad they posted (not ads customers posted themselves)
        $this->actingAs($nimal->fresh(), 'agent')->get('/agent')->assertSee("/agent/ads/{$byAgent}/edit")->assertDontSee("/agent/ads/{$own}/edit");
        $this->get("/agent/ads/{$byAgent}/edit")->assertOk()->assertSee("Edit customer's ad", false)
            ->assertViewHas('boot', fn ($b) => $b['page']['ad']['id'] === $byAgent && str_contains($b['page']['ad']['save_url'], "/api/agent/listings/{$byAgent}/edit"));
        $this->get("/agent/ads/{$own}/edit")->assertNotFound();
        $edit = ['title' => 'Edited by the agent', 'price' => 4000000, 'district' => $ad->district->name, 'town' => $ad->town, 'desc' => $ad->description];
        $this->postJson("/api/agent/listings/{$byAgent}/edit", $edit)->assertOk()->assertJsonPath('ok', true);
        $this->assertSame('Edited by the agent', $ad->fresh()->title);
        $this->postJson("/api/agent/listings/{$own}/edit", $edit)->assertNotFound();
        $ad->fresh()->publish();
        $this->post("/agent/ads/{$byAgent}/upgrade", ['plan' => 'premium'])->assertSessionHas('ok', fn ($m) => str_contains($m, 'Upgrade of'));
        $this->assertTrue($ad->payments()->where('kind', 'upgrade')->where('status', 'pending')->exists());
        $this->post("/agent/ads/{$own}/upgrade", ['plan' => 'premium'])->assertNotFound();

        // a stopped agent can't log in or be credited
        $this->actingAs($admin, 'admin')->put("/admin/agents/{$nimal->id}", ['status' => 'stopped'])->assertSessionHas('ok');
        auth('agent')->logout();
        $this->post('/agent/login', ['login' => 'TLA001', 'password' => 'agentpass1'])->assertSessionHasErrors('login');
        $this->postJson('/api/listings', $this->adPayload(['agent' => 'TLA001']))->assertUnprocessable()->assertJsonValidationErrors('agent');

        // admin deletes the agent: the login and photos go, the ads stay without an agent
        $docs = $nimal->fresh()->passbook;
        $this->actingAs($admin, 'admin')->delete("/admin/agents/{$nimal->id}")->assertRedirect('/admin/agents')->assertSessionHas('ok');
        $this->assertNull(\App\Models\Agent::find($nimal->id));
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing($docs);
        $this->assertNull($ad->fresh()->agent_id);
        $this->assertSame(0, Listing::where('agent_id', $nimal->id)->count());
    }

    public function test_agent_earns_commission_per_broker_package_not_per_broker_ad(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $admin = $this->admin();
        $standard = Plan::where('key', 'standard')->first();
        $standard->update(['agent_commission' => 100]);
        $agent = \App\Models\Agent::create(['code' => 'TLA001', 'name' => 'Sunil Agent', 'email' => 'sunil@agent.lk', 'phone' => '0771112223', 'status' => 'active', 'password' => 'agentpass1']);

        // admin sets the commission on the package
        $this->actingAs($admin, 'admin')->post('/admin/brokers/packages', ['name' => 'Broker Mini', 'ads_limit' => 2, 'months' => 1, 'price' => 7500,
            'agent_commission' => 750, 'plan_id' => $standard->id])->assertSessionHas('ok');
        $pkg = \App\Models\BrokerPackage::where('name', 'Broker Mini')->first();
        $this->assertSame(750, $pkg->agent_commission);
        $this->get('/packages?agent=TLA001')->assertOk()->assertSee('Trilink agent ID');

        // the broker types the agent ID when choosing the package (a wrong ID is refused)
        $broker = User::create(['name' => 'Ravi Broker', 'email' => 'ravi@broker.lk']);
        $this->actingAs($broker, 'web')->postJson('/api/broker/subscribe', ['package' => $pkg->id, 'agent' => 'TLA999'])->assertUnprocessable()->assertJsonValidationErrors('agent');
        $this->postJson('/api/broker/subscribe', ['package' => $pkg->id, 'agent' => 'tla1'])->assertCreated()->assertJsonPath('agent', 'TLA001');
        $sub = \App\Models\BrokerSubscription::first();
        $this->assertSame($agent->id, $sub->agent_id);
        $this->actingAs($agent, 'agent')->get('/agent')->assertOk()->assertSee($sub->ref())->assertSee('Waiting for payment')
            ->assertViewHas('stats', fn ($s) => $s['packages'] === 0 && $s['commission'] === 0);

        // counted when admin records the payment, at the package's rate then
        $this->actingAs($admin, 'admin')->post("/admin/brokers/orders/{$sub->id}/paid", ['method' => 'bank_transfer'])->assertSessionHas('ok', fn ($m) => str_contains($m, 'Rs. 750'));
        $pkg->update(['agent_commission' => 999]);
        $this->assertSame(750, $sub->fresh()->agent_commission);

        // ads from the package earn nothing per ad, even with the agent ID typed
        $ref = $this->actingAs($broker->fresh(), 'web')->postJson('/api/listings', $this->adPayload(['email' => 'ravi@broker.lk', 'plan' => 'broker', 'agent' => 'TLA001']))->assertCreated()->json('ref');
        $this->actingAs($admin, 'admin')->post("/admin/listings/{$ref}/approve")->assertSessionHas('ok');
        $this->assertNull(Listing::where('ref', $ref)->value('agent_id'));

        $this->actingAs($agent->fresh(), 'agent')->get('/agent')->assertOk()->assertSee('Broker packages sold with your agent ID')
            ->assertViewHas('stats', fn ($s) => $s['packages'] === 1 && $s['package_rs'] === 750 && $s['ads'] === 0 && $s['commission'] === 750);
        $this->actingAs($admin, 'admin')->get('/admin/agents')->assertOk()->assertViewHas('totals', fn ($t) => $t['packages'] === 1 && $t['commission'] === 750);
        $csv = $this->actingAs($admin, 'admin')->get('/admin/agents/export')->assertOk()->streamedContent();
        $this->assertStringContainsString(',0,0,0,1,750,750,0', $csv);

        // a cancelled order is not counted
        $this->actingAs($admin, 'admin')->post("/admin/brokers/orders/{$sub->id}/cancel")->assertSessionHas('ok');
        $this->assertSame([], \App\Support\AgentStats::forMonth(\App\Support\AgentStats::month(null), [$agent->id]));
    }

    public function test_broker_package_lets_a_broker_post_many_ads_without_paying_per_ad(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $admin = $this->admin();
        $standard = Plan::where('key', 'standard')->first();

        // admin adds a small package: 2 Standard ads for 1 month
        $this->actingAs($admin, 'admin')->post('/admin/brokers/packages', ['name' => 'Broker Mini', 'ads_limit' => 2, 'months' => 1, 'price' => 700, 'plan_id' => $standard->id])->assertSessionHas('ok');
        $pkg = \App\Models\BrokerPackage::where('name', 'Broker Mini')->first();
        $this->get('/packages')->assertOk()->assertSee('Broker Packages')->assertSee('Broker Mini')->assertSee('Broker Starter')->assertSee('Rs. 22,500');

        // the broker reserves it: pending, nothing can be posted from it yet
        $broker = User::create(['name' => 'Ravi Broker', 'email' => 'ravi@broker.lk']);
        $this->postJson('/api/broker/subscribe', ['package' => $pkg->id])->assertUnauthorized();
        $ref = $this->actingAs($broker, 'web')->postJson('/api/broker/subscribe', ['package' => $pkg->id])->assertCreated()->assertJsonPath('price', 'Rs. 700')->json('ref');
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->hasTo('ravi@broker.lk') && str_contains($m->subjectLine, $ref));
        $this->get('/my-ads')->assertOk()->assertSee('Waiting for payment');
        $form = fn () => $this->adPayload(['email' => 'ravi@broker.lk', 'plan' => 'broker']);
        $this->postJson('/api/listings', $form())->assertUnprocessable()->assertJsonValidationErrors('plan');

        // admin records the payment: the package starts
        $sub = \App\Models\BrokerSubscription::first();
        $this->actingAs($admin, 'admin')->get('/admin/brokers')->assertOk()->assertSee($ref)->assertSee('Ravi Broker');
        $this->actingAs($admin, 'admin')->post("/admin/brokers/orders/{$sub->id}/paid", ['method' => 'bank_transfer', 'reference' => 'SLIP9'])->assertSessionHas('ok');
        $this->assertTrue($sub->fresh()->isRunning());
        $this->assertSame('broker', $broker->fresh()->seller_type);
        $boot = $this->actingAs($broker->fresh(), 'web')->get('/post-ad')->viewData('boot');
        $this->assertSame(['Broker Mini', 2, 'standard'], [$boot['user']['broker']['name'], $boot['user']['broker']['left'], $boot['user']['broker']['plan']]);

        // two ads from the package: Standard, no payment, ready to approve; then it is used up
        $first = $this->postJson('/api/listings', $form())->assertCreated()->assertJsonPath('amount', 0)->assertJsonPath('broker.left', 1)->json('ref');
        $ad = Listing::where('ref', $first)->first();
        $this->assertSame('standard', $ad->plan->key);
        $this->assertSame(0, Payment::where('listing_id', $ad->id)->count());
        $this->assertFalse($ad->needsPayment());
        $this->postJson('/api/listings', $form())->assertCreated()->assertJsonPath('broker.left', 0);
        $this->postJson('/api/listings', $form())->assertUnprocessable()->assertJsonValidationErrors('plan');

        // a rejected ad gives its place back
        $this->actingAs($admin, 'admin')->post("/admin/listings/{$first}/reject", ['reason' => 'Duplicate ad.']);
        $this->assertSame(1, $sub->fresh()->remaining());
        $this->actingAs($admin, 'admin')->post('/admin/listings/' . Listing::where('broker_subscription_id', $sub->id)->where('status', 'pending')->value('ref') . '/approve')
            ->assertSessionHas('ok')->assertSessionDoesntHaveErrors();

        // after the end date nothing more can be posted
        $sub->update(['ends_at' => now()->subMinute()]);
        $this->postJson('/api/listings', $form())->assertUnprocessable()->assertJsonValidationErrors('plan');

        // a normal (personal) ad from the same broker: My Ads tells them apart; "Broker" shows only on package ads
        $personal = $this->actingAs($broker->fresh(), 'web')->postJson('/api/listings', $this->adPayload(['email' => 'ravi@broker.lk', 'plan' => 'free']))->assertCreated()->json('ref');
        $mine = collect($this->getJson('/api/my/listings')->assertOk()->json('data'))->keyBy('id');
        $this->assertFalse($mine[$personal]['broker']);
        $this->assertTrue($mine->where('broker', true)->isNotEmpty());
        $this->assertSame('Owner', Listing::where('ref', $personal)->first()->toCard()['seller']['type']);
        $this->assertSame('Broker', Listing::whereNotNull('broker_subscription_id')->first()->toCard()['seller']['type']);

        // admin can hide or delete packages; one with orders is only hidden
        $this->actingAs($admin, 'admin')->delete("/admin/brokers/packages/{$pkg->id}")->assertSessionHas('ok');
        $this->assertFalse($pkg->fresh()->is_active);
        $this->get('/packages')->assertDontSee('Broker Mini');
    }

    public function test_make_model_extent_and_floor_area_are_required(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->postJson('/api/listings', $this->adPayload(['size' => '', 'floor_area' => '']))->assertUnprocessable()->assertJsonValidationErrors(['size', 'floor_area']);
        // land needs the extent but has no floor area
        $this->postJson('/api/listings', $this->adPayload(['cat' => 'land', 'floor_area' => null, 'beds' => null]))->assertCreated();
        $this->postJson('/api/listings', $this->adPayload(['cat' => 'land', 'size' => '']))->assertUnprocessable()->assertJsonValidationErrors('size');
        // vehicles need make and model
        $car = ['group' => 'vehicle', 'cat' => 'car', 'title' => 'Toyota Aqua 2018', 'size' => null, 'floor_area' => null, 'beds' => null];
        $this->postJson('/api/listings', $this->adPayload($car))->assertUnprocessable()->assertJsonValidationErrors(['make', 'model'])->assertJsonMissingValidationErrors('size');
        $this->postJson('/api/listings', $this->adPayload($car + ['make' => 'Toyota', 'model' => 'Aqua']))->assertCreated();
    }

    public function test_ad_views_count_once_per_visitor_per_day(): void
    {
        $ref = $this->postJson('/api/listings', $this->adPayload())->assertCreated()->json('ref');
        $ad = Listing::where('ref', $ref)->first();
        $ad->publish();
        $views = fn () => (int) $ad->fresh()->views;
        $browser = ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/131.0'];

        // the seller opening their own ad is not counted
        $this->get("/ad/{$ref}", $browser)->assertOk();
        $this->assertSame(0, $views());

        // a visitor: once, again only the next day
        auth('web')->logout();
        $this->flushSession();
        $this->get("/ad/{$ref}", $browser)->assertOk();
        $this->get("/ad/{$ref}", $browser)->assertOk();
        $this->assertSame(1, $views());
        $this->travel(25)->hours();
        $this->get("/ad/{$ref}", $browser)->assertOk();
        $this->assertSame(2, $views());

        // another visitor counts; WhatsApp link previews and admins don't
        $this->flushSession();
        $this->get("/ad/{$ref}", $browser)->assertOk();
        $this->assertSame(3, $views());
        $this->flushSession();
        $this->get("/ad/{$ref}", ['User-Agent' => 'WhatsApp/2.23.20.0'])->assertOk();
        $this->actingAs($this->admin(), 'admin')->get("/ad/{$ref}", $browser)->assertOk();
        $this->assertSame(3, $views());
    }

    public function test_floor_area_typed_as_a_number_gets_sqft(): void
    {
        $ref = $this->postJson('/api/listings', $this->adPayload(['floor_area' => '40000']))->assertCreated()->json('ref');
        $ad = Listing::where('ref', $ref)->first();
        $this->assertSame('40,000 sqft', $ad->details['Floor area']);
        $this->assertContains('40,000 sqft', Listing::specsFromDetails('property', ['Floor area' => $ad->details['Floor area']]));
        $this->assertSame('2,100 sqft', Listing::floorArea('2,100 sqft'));
        $this->assertSame('1,850.5 sqft', Listing::floorArea('1850.5'));
        $this->assertNull(Listing::floorArea(' '));
    }
}
