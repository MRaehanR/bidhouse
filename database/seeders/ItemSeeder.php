<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Item;
use App\Models\Admin;
use Carbon\Carbon;

class ItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = Admin::first();

        if (!$admin) {
            $this->command->error('No admin found. Please run AdminSeeder first.');
            return;
        }

        $items = [
            [
                'name' => 'Vintage Rolex Watch',
                'description' => 'Authentic vintage Rolex Submariner from 1960s. Excellent condition with original box and papers.',
                'starting_price' => 75000000.00,
                'current_price' => 75000000.00,
                'min_bid_increment' => 1000000.00,
                'image_url' => 'https://images.unsplash.com/photo-1523170335258-f5ed11844a49',
                'start_time' => Carbon::now()->subHours(2),
                'end_time' => Carbon::now()->addDays(3),
                'status' => 'active',
                'created_by' => $admin->id,
            ],
            [
                'name' => 'MacBook Pro M3 Max',
                'description' => 'Brand new MacBook Pro 16-inch with M3 Max chip, 64GB RAM, 2TB SSD. Factory sealed.',
                'starting_price' => 45000000.00,
                'current_price' => 45000000.00,
                'min_bid_increment' => 500000.00,
                'image_url' => 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8',
                'start_time' => Carbon::now()->subHour(),
                'end_time' => Carbon::now()->addDays(5),
                'status' => 'active',
                'created_by' => $admin->id,
            ],
            [
                'name' => 'Antique Mahogany Desk',
                'description' => 'Beautiful Victorian era mahogany writing desk. Restored to original condition.',
                'starting_price' => 12000000.00,
                'current_price' => 12000000.00,
                'min_bid_increment' => 250000.00,
                'image_url' => 'https://images.unsplash.com/photo-1518455027359-f3f8164ba6bd',
                'start_time' => Carbon::now(),
                'end_time' => Carbon::now()->addDays(7),
                'status' => 'active',
                'created_by' => $admin->id,
            ],
            [
                'name' => 'Limited Edition Sneakers',
                'description' => 'Nike Air Jordan 1 Retro High OG, limited edition colorway. Size 10 US, never worn.',
                'starting_price' => 7500000.00,
                'current_price' => 7500000.00,
                'min_bid_increment' => 200000.00,
                'image_url' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff',
                'start_time' => Carbon::now()->addHours(2),
                'end_time' => Carbon::now()->addDays(4),
                'status' => 'active',
                'created_by' => $admin->id,
            ],
            [
                'name' => 'Canon EOS R5 Camera',
                'description' => 'Professional mirrorless camera with 45MP full-frame sensor. Includes 2 batteries and charger.',
                'starting_price' => 38000000.00,
                'current_price' => 38000000.00,
                'min_bid_increment' => 750000.00,
                'image_url' => 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32',
                'start_time' => Carbon::now()->subDays(1),
                'end_time' => Carbon::now()->addDays(2),
                'status' => 'active',
                'created_by' => $admin->id,
            ],
            [
                'name' => 'Rare Pokemon Card Collection',
                'description' => 'Complete 1st edition Base Set including Charizard. All cards professionally graded.',
                'starting_price' => 150000000.00,
                'current_price' => 150000000.00,
                'min_bid_increment' => 2000000.00,
                'image_url' => 'https://images.unsplash.com/photo-1606503153255-59d5c98d3e44',
                'start_time' => Carbon::now()->addDays(1),
                'end_time' => Carbon::now()->addDays(8),
                'status' => 'draft',
                'created_by' => $admin->id,
            ],
            [
                'name' => 'Vintage Gibson Les Paul',
                'description' => '1959 Gibson Les Paul Standard, sunburst finish. One of the most sought-after guitars.',
                'starting_price' => 2250000000.00,
                'current_price' => 2280000000.00,
                'min_bid_increment' => 10000000.00,
                'image_url' => 'https://images.unsplash.com/photo-1516924962500-2b4b3b99ea02',
                'start_time' => Carbon::now()->subDays(5),
                'end_time' => Carbon::now()->subDays(2),
                'status' => 'closed',
                'winner_id' => 1,
                'created_by' => $admin->id,
            ],
            [
                'name' => 'Designer Handbag',
                'description' => 'Louis Vuitton Neverfull MM, monogram canvas. Authentic with certificate.',
                'starting_price' => 18000000.00,
                'current_price' => 18000000.00,
                'min_bid_increment' => 300000.00,
                'image_url' => 'https://images.unsplash.com/photo-1584917865442-de89df76afd3',
                'start_time' => Carbon::now()->addDays(2),
                'end_time' => Carbon::now()->addDays(9),
                'status' => 'draft',
                'created_by' => $admin->id,
            ],
        ];

        foreach ($items as $item) {
            Item::create($item);
        }
    }
}
