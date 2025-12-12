<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Item;
use App\Models\Bid;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\Response as HttpFoundationResponse;

class ItemController extends Controller
{
    /**
     * Display a listing of the resource with pagination and search
     */
    public function index(Request $request)
    {
        $query = Item::with(['admin', 'highestBid.user']);

        // Search by name or description
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter active items only
        if ($request->has('active') && $request->active) {
            $query->active();
        }

        // Sort by latest
        $query->orderBy('created_at', 'desc');

        $items = $query->paginate($request->per_page ?? 15);

        return Response::success('Items retrieved successfully', HttpFoundationResponse::HTTP_OK, $items);
    }

    /**
     * Store a newly created resource in storage (Admin only)
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'starting_price' => 'required|numeric|min:0',
            'min_bid_increment' => 'required|numeric|min:0',
            'image_url' => 'nullable|url',
            'start_time' => 'required|date|after_or_equal:now',
            'end_time' => 'required|date|after:start_time',
            'status' => 'nullable|in:draft,active,closed,cancelled',
        ]);

        $item = Item::create([
            'name' => $request->name,
            'description' => $request->description,
            'starting_price' => $request->starting_price,
            'current_price' => $request->starting_price,
            'min_bid_increment' => $request->min_bid_increment,
            'image_url' => $request->image_url,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'status' => $request->status ?? 'draft',
            'created_by' => $request->user()->id,
        ]);

        return Response::success('Item created successfully', HttpFoundationResponse::HTTP_CREATED, [
            'item' => $item->load(['admin']),
        ]);
    }

    /**
     * Display the specified resource with bids history
     */
    public function show(string $id)
    {
        $item = Item::with(['admin', 'bids.user', 'winner'])
            ->findOrFail($id);

        return Response::success('Item retrieved successfully', HttpFoundationResponse::HTTP_OK, ['item' => $item]);
    }

    /**
     * Update the specified resource in storage (Admin only)
     */
    public function update(Request $request, string $id)
    {
        $item = Item::findOrFail($id);

        // Check if item belongs to the authenticated admin
        if ($item->created_by !== $request->user()->id) {
            return Response::error('Unauthorized to update this item', HttpFoundationResponse::HTTP_FORBIDDEN);
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'starting_price' => 'sometimes|required|numeric|min:0',
            'min_bid_increment' => 'sometimes|required|numeric|min:0',
            'image_url' => 'nullable|url',
            'start_time' => 'sometimes|required|date',
            'end_time' => 'sometimes|required|date|after:start_time',
            'status' => 'sometimes|in:draft,active,closed,cancelled',
        ]);

        $item->update($request->only([
            'name',
            'description',
            'starting_price',
            'min_bid_increment',
            'image_url',
            'start_time',
            'end_time',
            'status',
        ]));

        return Response::success('Item updated successfully', HttpFoundationResponse::HTTP_OK, [
            'item' => $item->load(['admin']),
        ]);
    }

    /**
     * Remove the specified resource from storage (Admin only)
     */
    public function destroy(Request $request, string $id)
    {
        $item = Item::findOrFail($id);

        // Check if item belongs to the authenticated admin
        if ($item->created_by !== $request->user()->id) {
            return Response::error('Unauthorized to delete this item', HttpFoundationResponse::HTTP_FORBIDDEN);
        }

        $item->delete();

        return Response::success('Item deleted successfully', HttpFoundationResponse::HTTP_OK);
    }

    /**
     * Close auction and determine winner (Admin only)
     */
    public function closeAuction(Request $request, string $id)
    {
        $item = Item::with(['bids'])->findOrFail($id);

        // Check if item belongs to the authenticated admin
        if ($item->created_by !== $request->user()->id) {
            return Response::error('Unauthorized to close this auction', HttpFoundationResponse::HTTP_FORBIDDEN);
        }

        if ($item->status === 'closed') {
            return Response::error('Auction is already closed', HttpFoundationResponse::HTTP_BAD_REQUEST);
        }

        // Get highest bid
        $highestBid = $item->bids()->orderBy('bid_amount', 'desc')->first();

        if ($highestBid) {
            $item->winner_id = $highestBid->user_id;
            $item->current_price = $highestBid->bid_amount;
        }

        $item->status = 'closed';
        $item->save();

        return Response::success('Auction closed successfully', HttpFoundationResponse::HTTP_OK, [
            'item' => $item->load(['winner', 'highestBid']),
        ]);
    }
}
