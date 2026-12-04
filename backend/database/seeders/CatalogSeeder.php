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
            ['free', 'Free', 0, 3, 1, 'Start here', 'Try the platform and list your ad at no cost.', false, false, false,
                ['seller' => ['3-day website listing', '1 photo upload'], 'buyer' => ['Interactive property & vehicle map'], 'both' => ['Contact options']]],
            ['basic', 'Basic', 1000, 30, 3, null, 'A longer listing with featured placement and social sharing.', true, false, false,
                ['seller' => ['30-day website listing', '3 photo uploads', 'Featured listings', 'Share on social media'], 'buyer' => ['Interactive property & vehicle map', 'Buyer wishlist'], 'both' => ['Contact options']]],
            ['standard', 'Standard', 1500, 60, 5, 'Most popular', 'Adds inquiry management and price drop alerts for buyers.', true, false, true,
                ['seller' => ['60-day website listing', '5 photo uploads', 'Featured listings', 'Share on social media', 'Buyer inquiry management'], 'buyer' => ['Interactive property & vehicle map', 'Buyer wishlist', 'Price drop alerts'], 'both' => ['Contact options']]],
            ['premium', 'Premium', 2000, 90, 10, 'Maximum exposure', 'Our most complete package. We create your ad and post it on Facebook.', true, true, true,
                ['seller' => ['90-day website listing', '10 photo uploads', 'Professional advertisement', 'Publish on our Facebook page', 'Featured listings', 'Share on social media', 'Buyer inquiry management'], 'buyer' => ['Interactive property & vehicle map', 'Buyer wishlist', 'Price drop alerts', 'Smart buyer alerts'], 'both' => ['Contact options', 'Offer & negotiation system']]],
        ];
        foreach ($plans as $i => [$key, $name, $price, $days, $photos, $ribbon, $desc, $featured, $offers, $alerts, $features]) {
            // only adds missing packages: prices edited in Admin > Settings are kept
            Plan::firstOrCreate(['key' => $key], [
                'name' => $name, 'price' => $price, 'days' => $days, 'photo_limit' => $photos, 'ribbon' => $ribbon,
                'description' => $desc, 'is_featured' => $featured, 'can_receive_offers' => $offers, 'can_receive_messages' => $alerts, // Standard + Premium
                'price_alerts' => $alerts, 'features' => $features, 'sort' => $i,
            ]);
        }

        foreach (Setting::DEFAULTS as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
