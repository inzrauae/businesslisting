<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\District;
use App\Models\Listing;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * SAMPLE ads for testing the site (the same 18 ads as the original static pages), IDs TL901001-TL901018.
 * Run with: php artisan db:seed --class=DemoListingsSeeder   (do not run on the live site)
 */
class DemoListingsSeeder extends Seeder
{
    private const IMG = 'https://images.unsplash.com/%s?auto=format&fit=crop&w=1200&q=70';

    public function run(): void
    {
        $p = [
            'field' => 'photo-1500382017468-9049fed747ef', 'modern' => 'photo-1600596542815-ffad4c1539a9',
            'interior' => 'photo-1502672260266-1c1ef2d93688', 'towers' => 'photo-1486406146926-c627a92ad1ab',
            'house' => 'photo-1564013799919-ab600027ffc6', 'pool' => 'photo-1580587771525-78b9dba3b914',
            'villa' => 'photo-1512917774080-9991f1c4c750', 'office' => 'photo-1497366216548-37526070297c',
            'hatch' => 'photo-1549317661-bd32c8ce0db2', 'suv' => 'photo-1533473359331-0135ef1b58bf',
            'bike' => 'photo-1558981403-c5f9899a28bc', 'muscle' => 'photo-1494976388531-d1058494cdd8',
            'pickup' => 'photo-1559416523-140ddc3d238c', 'sport' => 'photo-1503376780353-7e6692767b70',
        ];

        $sellers = [
            'np' => ['Nimal Perera', '0770000001', 'owner', true, '-1 year'],
            'lm' => ['Lanka Motors', '0770000002', 'broker', true, '-2 years'],
            'sr' => ['Shanika Rajapaksha', '0770000003', 'owner', true, '-1 year'],
            'kd' => ['K. Dissanayake', '0770000004', 'agent', false, '-3 months'],
            'hp' => ['Hill Country Properties', '0770000005', 'agent', true, '-2 years'],
        ];
        $users = [];
        foreach ($sellers as $k => [$name, $phone, $type, $verified, $since]) {
            $users[$k] = User::firstOrCreate(['phone' => $phone], [
                'name' => $name, 'seller_type' => $type, 'is_verified' => $verified,
                'phone_verified_at' => now(), 'created_at' => now()->modify($since),
            ]);
        }

        // ref, cat, deal, title, district, town, price, specs, photos, plan, seller, hours ago, details, description
        $ads = [
            ['P1001', 'land', 'sale', '20 Perches Residential Land Close to Kandy Town', 'Kandy', 'Peradeniya', 7500000, ['20 Perches', 'Clear deed'], ['field', 'house', 'villa'], 'basic', 'np', 2,
                ['Land size' => '20 perches', 'Land type' => 'Residential', 'Road access' => '20 ft concrete road', 'Electricity' => 'Available', 'Water' => 'Pipe-borne', 'Deed' => 'Clear title'],
                'Flat, square residential land in a quiet neighbourhood, 4 km from Kandy town. Suitable for a family home. Electricity and water are available at the boundary. Bank loan facilities possible.'],
            ['P1002', 'house', 'sale', 'Modern Two-Storey House with Garden – Battaramulla', 'Colombo', 'Battaramulla', 68000000, ['4 Bed', '3 Bath', '12 Perches'], ['modern', 'interior', 'pool', 'villa', 'house'], 'premium', 'hp', 7,
                ['Bedrooms' => '4', 'Bathrooms' => '3', 'Land size' => '12 perches', 'Floor area' => '3,200 sqft', 'Parking' => '2 vehicles', 'Built' => '2022'],
                'Architect-designed modern house with an open-plan living area, landscaped garden and covered parking. Close to Parliament Road, schools and supermarkets. Ready to move in.'],
            ['V1003', 'car', 'sale', 'Toyota Aqua G Grade 2017 – Excellent Condition', 'Gampaha', 'Gampaha', 6950000, ['2017', '68,000 km', 'Auto'], ['hatch', 'sport', 'muscle'], 'standard', 'lm', 24,
                ['Make' => 'Toyota', 'Model' => 'Aqua G', 'Year' => '2017', 'Mileage' => '68,000 km', 'Fuel' => 'Hybrid', 'Transmission' => 'Automatic', 'Condition' => 'Registered (used)'],
                'Well maintained Toyota Aqua with full service records. Hybrid battery in excellent condition. Single owner, accident free. Leasing facilities available.'],
            ['P1004', 'apartment', 'sale', 'Luxury 3-Bedroom Apartment with Sea View', 'Colombo', 'Colombo 03', 95000000, ['3 Bed', '2 Bath', '1,650 sqft'], ['interior', 'towers', 'modern', 'pool'], 'premium', 'hp', 48,
                ['Bedrooms' => '3', 'Bathrooms' => '2', 'Floor area' => '1,650 sqft', 'Floor' => '18th', 'Parking' => '1 slot', 'Amenities' => 'Pool, gym, 24h security'],
                'High-floor apartment with uninterrupted ocean views, in a well-managed complex with a pool, gym and 24-hour security. Fully air-conditioned, with a modern pantry.'],
            ['V1005', 'suv', 'sale', 'Mitsubishi Montero Sport 2019 – Full Option', 'Kurunegala', 'Kurunegala Town', 24500000, ['2019', '45,000 km', 'Auto'], ['suv', 'muscle', 'hatch'], 'basic', 'lm', 72,
                ['Make' => 'Mitsubishi', 'Model' => 'Montero Sport', 'Year' => '2019', 'Mileage' => '45,000 km', 'Fuel' => 'Diesel', 'Transmission' => 'Automatic'],
                'Full option 4WD with sunroof, leather seats and reverse camera. Agent maintained. Genuine mileage.'],
            ['P1006', 'commercial', 'sale', 'Three-Storey Commercial Building on Main Road', 'Galle', 'Galle Fort', 120000000, ['6,200 sqft', '18 Perches'], ['towers', 'office', 'modern'], 'standard', 'kd', 96,
                ['Floor area' => '6,200 sqft', 'Land size' => '18 perches', 'Floors' => '3', 'Frontage' => '45 ft on main road', 'Parking' => '6 vehicles'],
                'Prime commercial building with high visibility on the main road. Currently leased on the ground floor. Ideal for a showroom, bank or office.'],
            ['V1007', 'bike', 'sale', 'Honda CB Shine 2021 – Single Owner', 'Matara', 'Matara', 585000, ['2021', '12,000 km'], ['bike'], 'basic', 'sr', 5,
                ['Make' => 'Honda', 'Model' => 'CB Shine', 'Year' => '2021', 'Mileage' => '12,000 km', 'Fuel' => 'Petrol', 'Engine' => '125 cc'],
                'Lady-owned, garage-kept motorcycle. Recently serviced, new tyres. All documents ready for transfer.'],
            ['P1008', 'house', 'sale', 'Brand New Single-Storey House in Quiet Area', 'Gampaha', 'Kadawatha', 32000000, ['3 Bed', '2 Bath', '10 Perches'], ['house', 'interior', 'villa'], 'standard', 'np', 26,
                ['Bedrooms' => '3', 'Bathrooms' => '2', 'Land size' => '10 perches', 'Floor area' => '1,800 sqft', 'Built' => '2026'],
                'Newly built house with quality finishes, 5 minutes from the Kadawatha highway entrance. Quiet residential lane, suitable for a young family.'],
            ['V1009', 'car', 'sale', 'Honda Vezel RS 2018 – Sensing Package', 'Colombo', 'Colombo 05', 12750000, ['2018', '52,000 km', 'Auto'], ['muscle', 'sport', 'hatch'], 'premium', 'lm', 12,
                ['Make' => 'Honda', 'Model' => 'Vezel RS', 'Year' => '2018', 'Mileage' => '52,000 km', 'Fuel' => 'Hybrid', 'Transmission' => 'Automatic'],
                'Top-of-the-range Vezel RS with Honda Sensing, paddle shifters and LED headlights. Full service history at the agent.'],
            ['P1010', 'land', 'sale', 'Coconut Land 2 Acres – Ideal for Investment', 'Kurunegala', 'Kuliyapitiya', 18000000, ['2 Acres'], ['field'], 'free', 'kd', 50,
                ['Land size' => '2 acres', 'Land type' => 'Agricultural (coconut)', 'Road access' => 'Main road frontage', 'Deed' => 'Clear title'],
                'Productive coconut land with around 150 bearing trees and main road frontage. Good monthly income. Can be divided.'],
            ['R1011', 'house', 'rent', 'Furnished Upstairs House for Rent', 'Colombo', 'Nugegoda', 95000, ['2 Bed', '1 Bath'], ['pool', 'interior'], 'free', 'sr', 30,
                ['Bedrooms' => '2', 'Bathrooms' => '1', 'Furnished' => 'Yes', 'Separate entrance' => 'Yes', 'Advance' => '6 months'],
                'Fully furnished upstairs unit with a separate entrance, close to Nugegoda junction. Suitable for a small family or professionals.'],
            ['V1012', 'van', 'sale', 'Toyota KDH High Roof 2015 – Good Condition', 'Gampaha', 'Negombo', 13900000, ['2015', '160,000 km'], ['pickup', 'suv'], 'free', 'lm', 60,
                ['Make' => 'Toyota', 'Model' => 'KDH High Roof', 'Year' => '2015', 'Mileage' => '160,000 km', 'Fuel' => 'Diesel', 'Seats' => '14'],
                'Well maintained van used for staff transport. A/C working, new tyres, ready for tour or office use.'],
            ['P1013', 'house', 'sale', 'Colonial Style House with Large Garden', 'Nuwara Eliya', 'Nuwara Eliya', 54000000, ['5 Bed', '4 Bath', '40 Perches'], ['villa', 'interior', 'house', 'modern'], 'premium', 'hp', 110,
                ['Bedrooms' => '5', 'Bathrooms' => '4', 'Land size' => '40 perches', 'Fireplace' => 'Yes', 'Parking' => '3 vehicles'],
                'Charming colonial bungalow with a fireplace, timber floors and a large garden with mountain views. Ideal as a holiday home or boutique guest house.'],
            ['V1014', 'car', 'sale', 'Suzuki Wagon R Stingray 2019', 'Kalutara', 'Kalutara', 5450000, ['2019', '38,000 km', 'Auto'], ['sport', 'hatch'], 'free', 'sr', 55,
                ['Make' => 'Suzuki', 'Model' => 'Wagon R Stingray', 'Year' => '2019', 'Mileage' => '38,000 km', 'Fuel' => 'Hybrid'],
                'Economical city car in excellent condition. Push start, reverse camera, alloy wheels.'],
            ['R1015', 'commercial', 'rent', 'Office Space for Rent Near Town Centre', 'Kandy', 'Kandy Town', 150000, ['1,200 sqft', 'Parking'], ['office', 'towers'], 'basic', 'kd', 40,
                ['Floor area' => '1,200 sqft', 'Floor' => '2nd', 'Parking' => '2 slots', 'Lift' => 'Yes', 'Advance' => '12 months'],
                'Modern office floor with a lift and backup generator, walking distance to Kandy town centre and banks.'],
            ['V1016', 'tuk', 'sale', 'Bajaj RE Three-Wheeler 2020 – 4 Stroke', 'Ratnapura', 'Ratnapura', 1650000, ['2020', '40,000 km'], ['pickup'], 'free', 'np', 70,
                ['Make' => 'Bajaj', 'Model' => 'RE 4 Stroke', 'Year' => '2020', 'Mileage' => '40,000 km', 'Fuel' => 'Petrol'],
                'Family-used three-wheeler in good running condition. Meter and hood in good shape.'],
            ['P1017', 'land', 'sale', 'Beach-Side Land 30 Perches – Hikkaduwa', 'Galle', 'Hikkaduwa', 42000000, ['30 Perches', 'Beach access'], ['field', 'villa'], 'premium', 'hp', 20,
                ['Land size' => '30 perches', 'Land type' => 'Residential / tourism', 'Beach' => '100 m', 'Deed' => 'Clear title'],
                'Rare land close to the beach in Hikkaduwa, ideal for a villa or boutique hotel. All utilities available.'],
            ['V1018', 'truck', 'sale', 'Isuzu ELF 14.5 ft Lorry 2016', 'Anuradhapura', 'Anuradhapura', 8900000, ['2016', '210,000 km'], ['pickup', 'suv'], 'basic', 'lm', 100,
                ['Make' => 'Isuzu', 'Model' => 'ELF', 'Year' => '2016', 'Mileage' => '210,000 km', 'Fuel' => 'Diesel', 'Body' => '14.5 ft'],
                'Strong lorry used for agricultural transport. Engine and gearbox in excellent condition.'],
            ['V1019', 'car', 'rent', 'Toyota Axio Hybrid for Rent – With or Without Driver', 'Colombo', 'Dehiwala', 8500, ['Auto', 'Hybrid', 'A/C'], ['hatch', 'sport'], 'standard', 'lm', 12,
                ['Make' => 'Toyota', 'Model' => 'Axio Hybrid', 'Year' => '2017', 'Fuel' => 'Hybrid', 'Transmission' => 'Automatic', 'Driver' => 'Optional (Rs. 3,000 per day)', 'Mileage limit' => '100 km per day'],
                'Clean, well-maintained Axio for daily, weekly or monthly rental. Airport pick-up and drop-off available. Driver on request.'],
            ['V1020', 'van', 'rent', 'KDH Van for Hire – Tours & Weddings (14 Seats)', 'Kandy', 'Peradeniya', 18000, ['14 Seats', 'A/C', 'With driver'], ['pickup', 'suv'], 'basic', 'kd', 26,
                ['Make' => 'Toyota', 'Model' => 'KDH High Roof', 'Seats' => '14', 'Driver' => 'Included', 'Fuel' => 'Diesel'],
                'Comfortable A/C van with an experienced driver for tours, weddings and airport transfers anywhere in the island.'],
        ];

        foreach ($ads as [$ref, $cat, $deal, $title, $district, $town, $price, $specs, $photos, $planKey, $sk, $hours, $details, $desc]) {
            $ref = 'TL9' . str_pad(substr($ref, 1), 5, '0', STR_PAD_LEFT); // P1001 -> TL901001 (a range real ads never reach)
            if (Listing::withTrashed()->where('ref', $ref)->orWhere(fn ($q) => $q->where('user_id', $users[$sk]->id)->where('title', $title))->exists()) {
                continue;
            }
            $plan = Plan::where('key', $planKey)->first();
            $published = now()->subHours($hours);
            $l = Listing::create([
                'ref' => $ref, 'user_id' => $users[$sk]->id,
                'category_id' => Category::where('key', $cat)->value('id'),
                'district_id' => District::where('name', $district)->value('id'),
                'plan_id' => $plan->id, 'deal' => $deal, 'rent_period' => $deal === 'rent' ? (Category::where('key', $cat)->value('group') === 'vehicle' ? 'day' : 'month') : null, 'town' => $town, 'title' => $title, 'description' => $desc,
                'price' => $price, 'specs' => $specs, 'details' => $details,
                'contact_name' => $users[$sk]->name, 'contact_phone' => $users[$sk]->phone,
                'status' => 'active', 'published_at' => $published,
                'expires_at' => $published->copy()->addDays(max($plan->days, 30)),
                'views' => random_int(20, 900),
            ]);
            foreach ($photos as $i => $key) {
                $l->photos()->create(['path' => sprintf(self::IMG, $p[$key]), 'thumb_path' => str_replace('w=1200', 'w=600', sprintf(self::IMG, $p[$key])), 'sort' => $i]);
            }
        }
    }
}
