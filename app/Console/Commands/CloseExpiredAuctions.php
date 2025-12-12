<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Item;
use App\Models\Bid;

class CloseExpiredAuctions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'auctions:close-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Close expired auctions and determine winners';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking for expired auctions...');

        // Find all active items that have passed their end_time
        $expiredItems = Item::where('status', 'active')
            ->where('end_time', '<=', now())
            ->get();

        if ($expiredItems->isEmpty()) {
            $this->info('No expired auctions found.');
            return 0;
        }

        $closedCount = 0;

        foreach ($expiredItems as $item) {
            // Get highest bid
            $highestBid = Bid::where('item_id', $item->id)
                ->orderBy('bid_amount', 'desc')
                ->first();

            if ($highestBid) {
                $item->winner_id = $highestBid->user_id;
                $item->current_price = $highestBid->bid_amount;
                $this->info("Item '{$item->name}' won by user ID {$highestBid->user_id} with bid {$highestBid->bid_amount}");
            } else {
                $this->info("Item '{$item->name}' closed with no bids");
            }

            $item->status = 'closed';
            $item->save();
            $closedCount++;
        }

        $this->info("Successfully closed {$closedCount} auction(s).");
        return 0;
    }
}
