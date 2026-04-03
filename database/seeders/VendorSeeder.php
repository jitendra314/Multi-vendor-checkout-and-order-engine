<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

class VendorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $vendors = [
            [
                'name'        => 'TechNova Electronics',
                'slug'        => 'technova-electronics',
                'email'       => 'vendor@technova.test',
                'description' => 'Your go-to destination for the latest gadgets, laptops, and smart home devices.',
                'is_active'   => true,
                'products'    => [
                    ['name' => 'Wireless Noise-Cancelling Headphones', 'price' => 149.99, 'stock' => 50, 'description' => 'Premium over-ear headphones with 30-hour battery life.'],
                    ['name' => 'USB-C 100W Fast Charger',              'price' => 29.99,  'stock' => 120,'description' => '100W GaN charger compatible with laptops, tablets, and phones.'],
                    ['name' => '4K Ultra HD Webcam',                   'price' => 89.99,  'stock' => 35, 'description' => 'Crystal-clear 4K webcam with built-in ring light.'],
                    ['name' => 'Mechanical Keyboard RGB',              'price' => 119.99, 'stock' => 40, 'description' => 'Tactile blue-switch mechanical keyboard with per-key RGB.'],
                    ['name' => 'Portable SSD 1TB',                     'price' => 99.99,  'stock' => 60, 'description' => 'NVMe portable SSD with USB 3.2 Gen 2 speeds up to 1050MB/s.'],
                ],
            ],
            [
                'name'        => 'GreenLeaf Organics',
                'slug'        => 'greenleaf-organics',
                'email'       => 'vendor@greenleaf.test',
                'description' => 'Certified organic food, supplements, and wellness products.',
                'is_active'   => true,
                'products'    => [
                    ['name' => 'Cold-Pressed Coconut Oil 500ml',   'price' => 14.99, 'stock' => 200,'description' => 'Virgin cold-pressed coconut oil, USDA certified organic.'],
                    ['name' => 'Organic Matcha Powder 100g',       'price' => 24.99, 'stock' => 150,'description' => 'Ceremonial grade matcha from Uji, Japan.'],
                    ['name' => 'Multivitamin Gummies (60 count)',  'price' => 19.99, 'stock' => 90, 'description' => 'All-natural adult multivitamin gummies, no artificial colours.'],
                    ['name' => 'Chia Seeds 500g',                  'price' => 9.99,  'stock' => 300,'description' => 'Raw organic chia seeds, high in Omega-3 and fibre.'],
                    ['name' => 'Protein Powder – Vanilla 1kg',     'price' => 54.99, 'stock' => 70, 'description' => 'Plant-based pea protein, 25g protein per serving.'],
                ],
            ],
            [
                'name'        => 'UrbanThreads Apparel',
                'slug'        => 'urbanthreads-apparel',
                'email'       => 'vendor@urbanthreads.test',
                'description' => 'Sustainable streetwear and everyday essentials made ethically.',
                'is_active'   => true,
                'products'    => [
                    ['name' => 'Classic Crew-Neck Tee',       'price' => 29.99, 'stock' => 180,'description' => '100% organic cotton tee in 12 colours.'],
                    ['name' => 'Slim-Fit Chinos',             'price' => 59.99, 'stock' => 80, 'description' => 'Stretch cotton-blend chinos, machine washable.'],
                    ['name' => 'Insulated Puffer Jacket',     'price' => 119.99,'stock' => 45, 'description' => 'Recycled-fill puffer jacket, water-resistant shell.'],
                    ['name' => 'Everyday Canvas Backpack',    'price' => 49.99, 'stock' => 60, 'description' => '20L waxed canvas backpack with laptop sleeve.'],
                    ['name' => 'Merino Wool Socks (3-pack)',  'price' => 22.99, 'stock' => 220,'description' => 'Temperature-regulating merino socks, seamless toe.'],
                ],
            ],
        ];

        foreach ($vendors as $vendorData) {
            $products = $vendorData['products'];
            unset($vendorData['products']);

            $vendor = Vendor::updateOrCreate(
                ['slug' => $vendorData['slug']],
                $vendorData
            );

            foreach ($products as $productData) {
                Product::updateOrCreate(
                    ['name' => $productData['name'], 'vendor_id' => $vendor->id],
                    array_merge($productData, ['vendor_id' => $vendor->id, 'is_active' => true])
                );
            }
        }

        $this->command->info('✔ Vendors and products seeded.');
    }
}
