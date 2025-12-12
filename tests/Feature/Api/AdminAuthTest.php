<?php

namespace Tests\Feature\Api;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test admin login with valid credentials
     */
    public function test_admin_can_login_with_valid_credentials(): void
    {
        $admin = Admin::factory()->create([
            'username' => 'admin',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->postJson('/api/admin/login', [
            'username' => 'admin',
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
    }

    /**
     * Test admin login with invalid credentials
     */
    public function test_admin_cannot_login_with_invalid_credentials(): void
    {
        Admin::factory()->create([
            'username' => 'admin',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->postJson('/api/admin/login', [
            'username' => 'admin',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401);
    }

    /**
     * Test admin login without username
     */
    public function test_admin_cannot_login_without_username(): void
    {
        $response = $this->postJson('/api/admin/login', [
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['username']);
    }

    /**
     * Test admin logout
     */
    public function test_admin_can_logout(): void
    {
        $admin = Admin::factory()->create();
        $token = $admin->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/admin/logout');

        $response->assertStatus(200);
    }

    /**
     * Test get authenticated admin details
     */
    public function test_admin_can_get_own_details(): void
    {
        $admin = Admin::factory()->create();
        $token = $admin->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/admin/me');

        $response->assertStatus(200);
    }

    /**
     * Test unauthenticated admin cannot access protected routes
     */
    public function test_unauthenticated_admin_cannot_access_protected_routes(): void
    {
        $response = $this->getJson('/api/admin/me');

        $response->assertStatus(401);
    }
}
