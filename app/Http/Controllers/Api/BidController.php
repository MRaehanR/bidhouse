<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Bid;
use App\Models\Item;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\Response as HttpFoundationResponse;

class BidController extends Controller
{
    /**
     * Place a bid on an item
     */
    public function store(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:items,id',
            'bid_amount' => 'required|numeric|min:0',
        ]);

        $item = Item::findOrFail($request->item_id);

        // Check if auction is active
        if (!$item->isActive()) {
            return Response::error('This auction is not active', HttpFoundationResponse::HTTP_BAD_REQUEST);
        }

        // Get current highest bid
        $highestBid = $item->bids()->orderBy('bid_amount', 'desc')->first();
        $minimumBid = $highestBid 
            ? $highestBid->bid_amount + ($item->min_bid_increment ?? 1000)
            : $item->starting_price;

        // Validate bid amount
        if ($request->bid_amount < $minimumBid) {
            return Response::error("Bid must be at least Rp " . number_format($minimumBid, 0, ',', '.'), HttpFoundationResponse::HTTP_BAD_REQUEST);
        }

        // Validate bid increment
        if ($highestBid && $request->bid_amount < ($highestBid->bid_amount + ($item->min_bid_increment ?? 1000))) {
            return Response::error("Bid increment must be at least Rp " . number_format($item->min_bid_increment ?? 1000, 0, ',', '.'), HttpFoundationResponse::HTTP_BAD_REQUEST);
        }

        // Check if user is trying to bid on their own last bid
        if ($highestBid && $highestBid->user_id === $request->user()->id) {
            return Response::error('You cannot bid consecutively. Wait for another user to bid.', HttpFoundationResponse::HTTP_BAD_REQUEST);
        }

        // Create bid
        $bid = Bid::create([
            'item_id' => $request->item_id,
            'user_id' => $request->user()->id,
            'bid_amount' => $request->bid_amount,
        ]);

        // Update item current price
        $item->current_price = $request->bid_amount;
        $item->save();

        return Response::success('Bid placed successfully', HttpFoundationResponse::HTTP_CREATED, [
            'bid' => $bid->load(['item', 'user']),
        ]);
    }

    /**
     * Get all bids for a specific item
     */
    public function index(Request $request, $itemId)
    {
        $item = Item::findOrFail($itemId);

        $bids = Bid::where('item_id', $itemId)
            ->with(['user:id,name,email'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return Response::success('Bids retrieved successfully', HttpFoundationResponse::HTTP_OK, $bids);
    }

    /**
     * Get user's bid history
     */
    public function myBids(Request $request)
    {
        $bids = Bid::where('user_id', $request->user()->id)
            ->with(['item'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return Response::success('Your bids retrieved successfully', HttpFoundationResponse::HTTP_OK, $bids);
    }
}
