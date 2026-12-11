<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    public function test_health_endpoint_returns_ok(): void
    {
        $this->getJson('/api/v1/health')
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'database' => 'connected',
            ]);
    }

    public function test_pos_login_me_and_logout_with_username_and_bearer_token(): void
    {
        $this->getJson('/api/v1/items')->assertStatus(401);

        // WMS-only accounts cannot log into POS API
        $this->postJson('/api/v1/auth/login', [
            'username' => 'admin_gudang',
            'password' => 'password',
        ])->assertStatus(403);

        $this->postJson('/api/v1/auth/login', [
            'username' => 'outlet_cibeber',
            'password' => 'password',
        ])->assertStatus(403);

        $login = $this->postJson('/api/v1/auth/login', [
            'username' => 'kasir_cibeber',
            'password' => 'password',
            'device_name' => 'kasir-cibeber-1',
        ]);

        $login->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.username', 'kasir_cibeber')
            ->assertJsonPath('user.location.code', 'OUTLET-1');

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('user.username', 'kasir_cibeber');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertStatus(200);

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_pos_items_scoping_and_deduct_with_decimals_and_idempotency(): void
    {
        $kemang = User::where('username', 'kasir_cibeber')->firstOrFail();
        $cat = Category::create(['name' => 'Espresso Base', 'slug' => 'espresso-base']);

        $gudangItem = Item::create([
            'category_id' => $cat->id,
            'location_id' => Location::mainId(),
            'name' => 'Master Beans Pusat',
            'unit' => 'kg',
            'minimum_stock' => 2,
            'current_stock' => 20,
            'cost_price' => 150000,
        ]);

        $kemangItem = Item::create([
            'category_id' => $cat->id,
            'location_id' => $kemang->assignedLocationId(),
            'name' => 'Beans Kemang',
            'unit' => 'kg',
            'minimum_stock' => 0.5,
            'current_stock' => 5.00,
            'cost_price' => 150000,
        ]);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'kasir_cibeber',
            'password' => 'password',
        ])->json('token');

        // Kemang sees only Kemang item and gets 403 on Gudang item
        $itemsRes = $this->withToken($token)->getJson('/api/v1/items');
        $itemsRes->assertStatus(200)
            ->assertJsonFragment(['name' => 'Beans Kemang'])
            ->assertJsonMissing(['name' => 'Master Beans Pusat']);

        $this->withToken($token)->getJson('/api/v1/items/' . $gudangItem->id)->assertStatus(403);

        // POS Deduct with 0.5 + 2.25 = 2.75 kg
        $deductRes = $this->withToken($token)->postJson('/api/v1/pos/deduct', [
            'reference_number' => 'POS-KM-0001',
            'destination_or_reason' => 'Penjualan POS Struk #0001',
            'items' => [
                ['item_id' => $kemangItem->id, 'quantity' => 0.5],
                ['item_id' => $kemangItem->id, 'quantity' => 2.25],
            ],
        ]);

        $deductRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('idempotent_replay', false);

        $kemangItem->refresh();
        $this->assertEquals('2.25', $kemangItem->current_stock);

        // Replay same reference_number -> idempotent, must NOT deduct again
        $replayRes = $this->withToken($token)->postJson('/api/v1/pos/deduct', [
            'reference_number' => 'POS-KM-0001',
            'items' => [
                ['item_id' => $kemangItem->id, 'quantity' => 0.5],
            ],
        ]);

        $replayRes->assertStatus(200)
            ->assertJsonPath('idempotent_replay', true);

        $kemangItem->refresh();
        $this->assertEquals('2.25', $kemangItem->current_stock);

        // Insufficient stock -> 422 JSON
        $this->withToken($token)->postJson('/api/v1/pos/deduct', [
            'reference_number' => 'POS-KM-0002',
            'items' => [
                ['item_id' => $kemangItem->id, 'quantity' => 10],
            ],
        ])->assertStatus(422);

        // Cross-outlet deduct attempt -> 403 JSON
        $this->withToken($token)->postJson('/api/v1/pos/deduct', [
            'reference_number' => 'POS-KM-0003',
            'items' => [
                ['item_id' => $gudangItem->id, 'quantity' => 1],
            ],
        ])->assertStatus(403);
    }
}
