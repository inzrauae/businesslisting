<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\District;
use App\Models\Plan;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/** Real business data: categories, districts and packages (from the business summary). Safe to re-run. */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $cats = [
            ['property', 'land', 'Lands', 'Residential & agricultural'],
            ['property', 'house', 'Houses', 'Single & two-storey homes'],
            ['property', 'apartment', 'Apartments', 'Apartments & condominiums'],
            ['property', 'commercial', 'Commercial', 'Shops, offices & warehouses'],
            ['property', 'chart', 'Other Real Estate', 'Investment opportunities'],
            ['vehicle', 'car', 'Cars', 'Sedans & hybrids'],
            ['vehicle', 'suv', 'SUVs & Crossovers', 'Family & off-road SUVs'],
            ['vehicle', 'van', 'Vans', 'Passenger & cargo vans'],
            ['vehicle', 'bike', 'Motorcycles', 'Scooters & sports bikes'],
            ['vehicle', 'tuk', 'Three-wheelers', 'Petrol & diesel'],
            ['vehicle', 'truck', 'Commercial Vehicles', 'Lorries, trucks & tippers'],
            ['vehicle', 'more', 'Other Vehicles', 'Tractors, buses & more'],
        ];
        foreach ($cats as $i => [$group, $key, $name, $desc]) {
            // only adds missing ones: names/descriptions edited in Admin > Settings are kept
            Category::firstOrCreate(['key' => $key], ['group' => $group, 'name' => $name, 'description' => $desc, 'sort' => $i]);
        }

        // [province, district, map x%, map y%]
        $districts = [
            ['Western', 'Colombo', 25, 74], ['Western', 'Gampaha', 28, 69], ['Western', 'Kalutara', 31, 81],
            ['Central', 'Kandy', 49, 65], ['Central', 'Matale', 48, 56], ['Central', 'Nuwara Eliya', 52, 72],
            ['Southern', 'Galle', 35, 91], ['Southern', 'Matara', 44, 94], ['Southern', 'Hambantota', 63, 89],
            ['Northern', 'Jaffna', 28, 9], ['Northern', 'Kilinochchi', 39, 15], ['Northern', 'Mannar', 28, 27],
            ['Northern', 'Vavuniya', 43, 30], ['Northern', 'Mullaitivu', 48, 20],
            ['Eastern', 'Batticaloa', 78, 54], ['Eastern', 'Ampara', 78, 64], ['Eastern', 'Trincomalee', 63, 35],
            ['North Western', 'Kurunegala', 36, 58], ['North Western', 'Puttalam', 24, 46],
            ['North Central', 'Anuradhapura', 41, 40], ['North Central', 'Polonnaruwa', 59, 49],
            ['Uva', 'Badulla', 61, 72], ['Uva', 'Monaragala', 71, 76],
            ['Sabaragamuwa', 'Ratnapura', 41, 80], ['Sabaragamuwa', 'Kegalle', 38, 65],
        ];
        $towns = [
            'Colombo' => ['Colombo 03', 'Colombo 05', 'Dehiwala', 'Nugegoda', 'Maharagama', 'Battaramulla', 'Kottawa', 'Homagama', 'Moratuwa', 'Kaduwela', 'Malabe', 'Piliyandala'],
            'Gampaha' => ['Negombo', 'Kadawatha', 'Ja-Ela', 'Wattala', 'Kiribathgoda', 'Gampaha'],
            'Kandy' => ['Kandy Town', 'Peradeniya', 'Katugastota', 'Gampola', 'Digana', 'Kundasale'],
            'Galle' => ['Galle Fort', 'Hikkaduwa', 'Unawatuna', 'Ambalangoda', 'Karapitiya', 'Baddegama'],
            'Kurunegala' => ['Kurunegala Town', 'Kuliyapitiya', 'Pannala', 'Narammala', 'Wariyapola', 'Polgahawela'],
        ];
        foreach ($districts as [$prov, $name, $x, $y]) {
            District::updateOrCreate(['name' => $name], ['province' => $prov, 'map_x' => $x, 'map_y' => $y, 'towns' => $towns[$name] ?? null]);
        }

        $plans = [
            // feature lists: Plan::LISTS (listing time and photo count are added automatically)
            ['free', 'Free', 0, 7, 3, 'Start here', 'Try the platform and list your ad at no cost.', false, false, false],
            ['basic', 'Basic', 1000, 30, 5, null, 'A longer listing with featured placement.', true, false, false],
            ['standard', 'Standard', 1500, 60, 10, 'Most popular', 'Adds social sharing and buyer inquiry management.', true, false, true],
            ['premium', 'Premium', 2000, 90, 15, 'Maximum exposure', 'Our most complete package. We create your ad and post it on Facebook.', true, true, true],
        ];
        foreach ($plans as $i => [$key, $name, $price, $days, $photos, $ribbon, $desc, $featured, $offers, $plus]) {
            // only adds missing packages: prices edited in Admin > Settings are kept
            Plan::firstOrCreate(['key' => $key], [
                'name' => $name, 'price' => $price, 'days' => $days, 'photo_limit' => $photos, 'ribbon' => $ribbon,
                'description' => $desc, 'is_featured' => $featured, 'can_receive_offers' => $offers,
                'can_receive_messages' => $plus, 'can_share' => $plus, 'price_alerts' => $plus, // Standard + Premium
                'features' => ['list' => Plan::LISTS[$key]], 'sort' => $i,
            ]);
        }
        // the client's broker packages (only when there are none yet; admin manages them in Admin > Brokers)
        if (! \App\Models\BrokerPackage::exists()) {
            foreach ([['Broker Starter', 10, 7500], ['Broker Plus', 20, 15000], ['Broker Pro', 30, 22500]] as $i => [$name, $ads, $price]) {
                \App\Models\BrokerPackage::create([
                    'name' => $name, 'ads_limit' => $ads, 'months' => 1, 'price' => $price, 'sort' => $i + 1, 'is_active' => true,
                    'plan_id' => Plan::where('key', 'standard')->value('id'),
                ]);
            }
        }

        foreach (Setting::DEFAULTS as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
