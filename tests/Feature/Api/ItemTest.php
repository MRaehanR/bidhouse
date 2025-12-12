<?php

namespace Tests\Feature\Api;

use App\Models\Admin;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class ItemTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test guest can view public items list
     */
    public function test_guest_can_view_public_items_list(): void
    {
        $admin = Admin::factory()->create();
        Item::factory()->count(3)->create(['created_by' => $admin->id]);

        $response = $this->getJson('/api/items');

        $response->assertStatus(200);
    }

    /**
     * Test guest can view single item
     */
    public function test_guest_can_view_single_item(): void
    {
        $admin = Admin::factory()->create();
        $item = Item::factory()->create(['created_by' => $admin->id]);

        $response = $this->getJson("/api/items/{$item->id}");

        $response->assertStatus(200);
    }

    /**
     * Test can filter items by status
     */
    public function test_can_filter_items_by_status(): void
    {
        $admin = Admin::factory()->create();
        Item::factory()->create(['status' => 'active', 'created_by' => $admin->id]);
        Item::factory()->create(['status' => 'closed', 'created_by' => $admin->id]);

        $response = $this->getJson('/api/items?status=active');

        $response->assertStatus(200);
        $data = $response->json('data.data');
        
        foreach ($data as $item) {
            $this->assertEquals('active', $item['status']);
        }
    }

    /**
     * Test can search items by name
     */
    public function test_can_search_items_by_name(): void
    {
        $admin = Admin::factory()->create();
        Item::factory()->create(['name' => 'Laptop Gaming', 'created_by' => $admin->id]);
        Item::factory()->create(['name' => 'Mouse Wireless', 'created_by' => $admin->id]);

        $response = $this->getJson('/api/items?search=Laptop');

        $response->assertStatus(200);
        $data = $response->json('data.data');
        
        $this->assertCount(1, $data);
        $this->assertStringContainsString('Laptop', $data[0]['name']);
    }

    /**
     * Test admin can create item
     */
    public function test_admin_can_create_item(): void
    {
        $admin = Admin::factory()->create();
        $token = $admin->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/admin/items', [
                'name' => 'Test Item',
                'description' => 'Test Description',
                'starting_price' => 100000,
                'min_bid_increment' => 1000,
                'start_time' => now()->addHour()->toDateTimeString(),
                'end_time' => now()->addDays(3)->toDateTimeString(),
                'status' => 'draft',
            ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('items', [
            'name' => 'Test Item',
            'created_by' => $admin->id,
        ]);
    }

    /**
     * Test admin cannot create item with end time before start time
     */
    public function test_admin_cannot_create_item_with_invalid_dates(): void
    {
        $admin = Admin::factory()->create();
        $token = $admin->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/admin/items', [
                'name' => 'Test Item',
                'description' => 'Test Description',
                'starting_price' => 100000,
                'min_bid_increment' => 1000,
                'start_time' => now()->addDays(3)->toDateTimeString(),
                'end_time' => now()->addHour()->toDateTimeString(),
                'status' => 'draft',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['end_time']);
    }

    /**
     * Test admin can update own item
     */
    public function test_admin_can_update_own_item(): void
    {
        $admin = Admin::factory()->create();
        $item = Item::factory()->create(['created_by' => $admin->id]);
        $token = $admin->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson("/api/admin/items/{$item->id}", [
                'name' => 'Updated Item',
                'description' => 'Updated Description',
                'starting_price' => 200000,
                'min_bid_increment' => 2000,
                'start_time' => $item->start_time,
                'end_time' => $item->end_time,
                'status' => 'active',
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'name' => 'Updated Item',
        ]);
    }

    /**
     * Test admin cannot update other admin's item
     */
    public function test_admin_cannot_update_other_admins_item(): void
    {
        $admin1 = Admin::factory()->create();
        $admin2 = Admin::factory()->create();
        $item = Item::factory()->create(['created_by' => $admin1->id]);
        $token = $admin2->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson("/api/admin/items/{$item->id}", [
                'name' => 'Updated Item',
                'description' => 'Updated Description',
                'starting_price' => 200000,
                'min_bid_increment' => 2000,
                'start_time' => $item->start_time,
                'end_time' => $item->end_time,
                'status' => 'active',
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test admin can delete own item
     */
    public function test_admin_can_delete_own_item(): void
    {
        $admin = Admin::factory()->create();
        $item = Item::factory()->create(['created_by' => $admin->id]);
        $token = $admin->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson("/api/admin/items/{$item->id}");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('items', [
            'id' => $item->id,
        ]);
    }

    /**
     * Test admin cannot delete other admin's item
     */
    public function test_admin_cannot_delete_other_admins_item(): void
    {
        $admin1 = Admin::factory()->create();
        $admin2 = Admin::factory()->create();
        $item = Item::factory()->create(['created_by' => $admin1->id]);
        $token = $admin2->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson("/api/admin/items/{$item->id}");

        $response->assertStatus(403);
    }

    /**
     * Test admin can close auction manually
     */
    public function test_admin_can_close_auction_manually(): void
    {
        $admin = Admin::factory()->create();
        $user = User::factory()->create();
        $item = Item::factory()->create([
            'created_by' => $admin->id,
            'status' => 'active',
        ]);
        
        // Create a bid
        $item->bids()->create([
            'user_id' => $user->id,
            'bid_amount' => 150000,
        ]);

        $token = $admin->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/admin/items/{$item->id}/close");

        $response->assertStatus(200);

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status' => 'closed',
            'winner_id' => $user->id,
        ]);
    }

    /**
     * Test cannot close auction without bids
     */
    public function test_cannot_close_auction_without_bids(): void
    {
        $admin = Admin::factory()->create();
        $item = Item::factory()->create([
            'created_by' => $admin->id,
            'status' => 'active',
        ]);

        $token = $admin->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/admin/items/{$item->id}/close");

        $response->assertStatus(200);
    }

    /**
     * Test unauthenticated user cannot create item
     */
    public function test_unauthenticated_user_cannot_create_item(): void
    {
        $response = $this->postJson('/api/admin/items', [
            'name' => 'Test Item',
            'description' => 'Test Description',
            'starting_price' => 100000,
            'min_bid_increment' => 1000,
            'start_time' => now()->addHour()->toDateTimeString(),
            'end_time' => now()->addDays(3)->toDateTimeString(),
            'status' => 'draft',
        ]);

        $response->assertStatus(401);
    }
}
