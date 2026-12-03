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
            ['Western', 'Colombo', 32, 69], ['Western', 'Gampaha', 34, 61], ['Western', 'Kalutara', 35, 78],
            ['Central', 'Kandy', 52, 58], ['Central', 'Matale', 51, 51], ['Central', 'Nuwara Eliya', 55, 66],
            ['Southern', 'Galle', 40, 88], ['Southern', 'Matara', 50, 91], ['Southern', 'Hambantota', 62, 86],
            ['Northern', 'Jaffna', 40, 9], ['Northern', 'Kilinochchi', 44, 15], ['Northern', 'Mannar', 33, 24],
            ['Northern', 'Vavuniya', 46, 25], ['Northern', 'Mullaitivu', 52, 19],
            ['Eastern', 'Batticaloa', 72, 51], ['Eastern', 'Ampara', 70, 63], ['Eastern', 'Trincomalee', 62, 32],
            ['North Western', 'Kurunegala', 40, 51], ['North Western', 'Puttalam', 30, 41],
            ['North Central', 'Anuradhapura', 43, 35], ['North Central', 'Polonnaruwa', 58, 43],
            ['Uva', 'Badulla', 63, 64], ['Uva', 'Monaragala', 66, 73],
            ['Sabaragamuwa', 'Ratnapura', 47, 74], ['Sabaragamuwa', 'Kegalle', 43, 62],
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
