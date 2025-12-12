<?php

namespace Tests\Feature\Api;

use App\Models\Admin;
use App\Models\Bid;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class BidTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test user can place bid on active auction
     */
    public function test_user_can_place_bid_on_active_auction(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();
        $item = Item::factory()->active()->create([
            'created_by' => $admin->id,
            'starting_price' => 100000,
            'min_bid_increment' => 1000,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/bids', [
                'item_id' => $item->id,
                'bid_amount' => 100000,
            ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('bids', [
            'item_id' => $item->id,
            'user_id' => $user->id,
            'bid_amount' => 100000,
        ]);
    }

    /**
     * Test user cannot place bid below minimum amount
     */
    public function test_user_cannot_place_bid_below_minimum(): void
    {
        $admin = Admin::factory()->create();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $item = Item::factory()->active()->create([
            'created_by' => $admin->id,
            'starting_price' => 100000,
            'min_bid_increment' => 1000,
        ]);

        // User1 places first bid
        $item->bids()->create([
            'user_id' => $user1->id,
            'bid_amount' => 100000,
        ]);

        $token = $user2->createToken('auth_token')->plainTextToken;

        // User2 tries to bid below minimum increment
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/bids', [
                'item_id' => $item->id,
                'bid_amount' => 100500, // Less than 101000
            ]);

        $response->assertStatus(400);
    }

    /**
     * Test user cannot place consecutive bids
     */
    public function test_user_cannot_place_consecutive_bids(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();
        $item = Item::factory()->active()->create([
            'created_by' => $admin->id,
            'starting_price' => 100000,
            'min_bid_increment' => 1000,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        // First bid
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/bids', [
                'item_id' => $item->id,
                'bid_amount' => 100000,
            ]);

        // Second consecutive bid from same user
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/bids', [
                'item_id' => $item->id,
                'bid_amount' => 101000,
            ]);

        $response->assertStatus(400);
    }

    /**
     * Test user cannot bid on inactive auction
     */
    public function test_user_cannot_bid_on_inactive_auction(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();
        $item = Item::factory()->create([
            'created_by' => $admin->id,
            'status' => 'closed',
            'starting_price' => 100000,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/bids', [
                'item_id' => $item->id,
                'bid_amount' => 100000,
            ]);

        $response->assertStatus(400);
    }

    /**
     * Test user cannot bid on non-existent item
     */
    public function test_user_cannot_bid_on_non_existent_item(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/bids', [
                'item_id' => 99999,
                'bid_amount' => 100000,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['item_id']);
    }

    /**
     * Test can get all bids for an item
     */
    public function test_can_get_all_bids_for_item(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();
        $item = Item::factory()->create(['created_by' => $admin->id]);
        
        Bid::factory()->count(3)->create([
            'item_id' => $item->id,
            'user_id' => $user->id,
        ]);

        $response = $this->getJson("/api/items/{$item->id}/bids");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'code',
                'message',
                'data' => [
                    'data' => [
                        '*' => ['id', 'item_id', 'user_id', 'bid_amount']
                    ]
                ]
            ]);

        $this->assertCount(3, $response->json('data.data'));
    }

    /**
     * Test user can get own bid history
     */
    public function test_user_can_get_own_bid_history(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();
        $item = Item::factory()->create(['created_by' => $admin->id]);
        
        Bid::factory()->count(5)->create([
            'item_id' => $item->id,
            'user_id' => $user->id,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/my-bids');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'code',
                'message',
                'data' => [
                    'data' => [
                        '*' => ['id', 'item_id', 'user_id', 'bid_amount', 'item']
                    ]
                ]
            ]);

        $this->assertCount(5, $response->json('data.data'));
    }

    /**
     * Test unauthenticated user cannot place bid
     */
    public function test_unauthenticated_user_cannot_place_bid(): void
    {
        $admin = Admin::factory()->create();
        $item = Item::factory()->create([
            'created_by' => $admin->id,
            'status' => 'active',
        ]);

        $response = $this->postJson('/api/bids', [
            'item_id' => $item->id,
            'bid_amount' => 100000,
        ]);

        $response->assertStatus(401);
    }

    /**
     * Test unauthenticated user cannot get bid history
     */
    public function test_unauthenticated_user_cannot_get_bid_history(): void
    {
        $response = $this->getJson('/api/my-bids');

        $response->assertStatus(401);
    }

    /**
     * Test bid validation requires bid amount
     */
    public function test_bid_validation_requires_bid_amount(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();
        $item = Item::factory()->create([
            'created_by' => $admin->id,
            'status' => 'active',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/bids', [
                'item_id' => $item->id,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['bid_amount']);
    }

    /**
     * Test bid amount must be numeric
     */
    public function test_bid_amount_must_be_numeric(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();
        $item = Item::factory()->create([
            'created_by' => $admin->id,
            'status' => 'active',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/bids', [
                'item_id' => $item->id,
                'bid_amount' => 'not-a-number',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['bid_amount']);
    }
}
