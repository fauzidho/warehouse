<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    public function test_login_page_renders_successfully_with_username_field(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('HALF KOPI');
        $response->assertSee('Username');
        $response->assertDontSee('type="email"', false);
    }

    public function test_locations_table_has_one_main_warehouse_and_five_outlets(): void
    {
        $this->assertEquals(1, Location::main()->count());
        $this->assertEquals(5, Location::outlets()->count());
        $this->assertDatabaseHas('locations', [
            'code' => 'GUDANG-UTAMA',
            'name' => 'Gudang Utama (Pusat)',
            'is_main' => true,
        ]);
    }

    public function test_seeded_accounts_cover_main_warehouse_and_five_outlets_without_email(): void
    {
        $mainId = Location::mainId();
        $this->assertDatabaseHas('users', [
            'username' => 'admin_utama',
            'role' => 'admin_utama',
            'location_id' => $mainId,
            'email' => null,
        ]);

        $this->assertDatabaseHas('users', [
            'username' => 'admin_gudang',
            'role' => 'admin_gudang',
            'location_id' => $mainId,
            'email' => null,
        ]);

        $outletAccounts = [
            'outlet_kemang' => 'OUTLET-1',
            'outlet_sudirman' => 'OUTLET-2',
            'outlet_senopati' => 'OUTLET-3',
            'outlet_bintaro' => 'OUTLET-4',
            'outlet_kelapagading' => 'OUTLET-5',
        ];

        foreach ($outletAccounts as $username => $code) {
            $locId = Location::where('code', $code)->value('id');
            $this->assertDatabaseHas('users', [
                'username' => $username,
                'role' => 'admin_outlet',
                'location_id' => $locId,
                'email' => null,
            ]);
        }

        $kasirAccounts = [
            'kasir_kemang' => 'OUTLET-1',
            'kasir_sudirman' => 'OUTLET-2',
            'kasir_senopati' => 'OUTLET-3',
            'kasir_bintaro' => 'OUTLET-4',
            'kasir_kelapagading' => 'OUTLET-5',
        ];

        foreach ($kasirAccounts as $username => $code) {
            $locId = Location::where('code', $code)->value('id');
            $this->assertDatabaseHas('users', [
                'username' => $username,
                'role' => 'kasir',
                'location_id' => $locId,
                'email' => null,
            ]);
        }
    }

    public function test_user_can_login_with_username_and_password(): void
    {
        $admin = User::where('username', 'admin_gudang')->firstOrFail();

        $response = $this->post('/login', [
            'username' => 'admin_gudang',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_outlet_account_can_login_with_username_and_password(): void
    {
        $outletUser = User::where('username', 'outlet_kemang')->firstOrFail();

        $response = $this->post('/login', [
            'username' => 'outlet_kemang',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($outletUser);
    }

    public function test_admin_utama_can_access_and_create_wms_and_kasir_users_without_email(): void
    {
        $adminUtama = User::where('username', 'admin_utama')->firstOrFail();
        $adminGudang = User::where('username', 'admin_gudang')->firstOrFail();
        $kasirKemang = User::where('username', 'kasir_kemang')->firstOrFail();
        $kemangId = Location::where('code', 'OUTLET-1')->value('id');

        $this->actingAs($adminGudang)->get('/users')->assertStatus(403);
        $this->actingAs($kasirKemang)->get('/users')->assertStatus(403);
        $this->actingAs($kasirKemang)->get('/dashboard')->assertStatus(403);
        $this->actingAs($kasirKemang)->get('/items')->assertStatus(403);
        $this->actingAs($kasirKemang)->get('/stock-in')->assertStatus(403);

        $response = $this->actingAs($adminUtama)->get('/users');
        $response->assertStatus(200);
        $response->assertSee('Manajemen Pengguna');

        $createResponse = $this->actingAs($adminUtama)->post('/users', [
            'name' => 'Barista Kemang 2',
            'username' => 'kemang_shift2',
            'role' => 'admin_outlet',
            'location_id' => $kemangId,
            'password' => 'secret123',
        ]);

        $createResponse->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'username' => 'kemang_shift2',
            'role' => 'admin_outlet',
            'location_id' => $kemangId,
            'email' => null,
        ]);

        $createKasirResponse = $this->actingAs($adminUtama)->post('/users', [
            'name' => 'Kasir Kemang Shift 2',
            'username' => 'kasir_kemang_2',
            'role' => 'kasir',
            'location_id' => $kemangId,
            'password' => 'secret123',
        ]);

        $createKasirResponse->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'username' => 'kasir_kemang_2',
            'role' => 'kasir',
            'location_id' => $kemangId,
            'email' => null,
        ]);
    }

    public function test_admin_outlet_is_forbidden_from_user_management_and_other_locations(): void
    {
        $kemang = User::where('username', 'outlet_kemang')->firstOrFail();
        $sudirman = User::where('username', 'outlet_sudirman')->firstOrFail();
        $mainId = Location::mainId();
        $kemangId = $kemang->assignedLocationId();
        $sudirmanId = $sudirman->assignedLocationId();
        $cat = Category::create(['name' => 'Kopi Test', 'slug' => 'kopi-test']);

        $gudangItem = Item::create([
            'category_id' => $cat->id,
            'location_id' => $mainId,
            'name' => 'Stok Pusat Eksklusif',
            'unit' => 'kg',
            'minimum_stock' => 5,
            'current_stock' => 20,
            'cost_price' => 100000,
        ]);

        $kemangItem = Item::create([
            'category_id' => $cat->id,
            'location_id' => $kemangId,
            'name' => 'Stok Kemang Eksklusif',
            'unit' => 'kg',
            'minimum_stock' => 2,
            'current_stock' => 8,
            'cost_price' => 100000,
        ]);

        $sudirmanTx = StockTransaction::create([
            'transaction_code' => 'IN-TEST-SUDIRMAN',
            'type' => 'in',
            'date' => Carbon::today()->toDateString(),
            'user_id' => $sudirman->id,
            'location_id' => $sudirmanId,
            'destination_or_reason' => 'Test Sudirman',
            'total_cost' => 100000,
        ]);

        $this->actingAs($kemang)->get('/users')->assertStatus(403);
        $this->actingAs($kemang)->get('/items/' . $gudangItem->id)->assertStatus(403);
        $this->actingAs($kemang)->get('/stock-in/' . $sudirmanTx->id)->assertStatus(403);
        $this->actingAs($kemang)->get('/items/' . $kemangItem->id)->assertStatus(200);

        $listResponse = $this->actingAs($kemang)->get('/items');
        $listResponse->assertStatus(200);
        $listResponse->assertSee('Stok Kemang Eksklusif');
        $listResponse->assertDontSee('Stok Pusat Eksklusif');

        // Admin Gudang dapat mengakses semua lokasi
        $admin = User::where('username', 'admin_gudang')->firstOrFail();
        $adminList = $this->actingAs($admin)->get('/items');
        $adminList->assertStatus(200);
        $adminList->assertSee('Stok Kemang Eksklusif');
        $adminList->assertSee('Stok Pusat Eksklusif');
        $this->actingAs($admin)->get('/stock-in/' . $sudirmanTx->id)->assertStatus(200);
    }

    public function test_stock_in_increases_item_quantity(): void
    {
        $outlet = User::where('username', 'outlet_kemang')->firstOrFail();
        $cat = Category::create(['name' => 'Kopi Test', 'slug' => 'kopi-test']);
        $item = Item::create([
            'category_id' => $cat->id,
            'location_id' => $outlet->assignedLocationId(),
            'name' => 'Biji Kopi Test',
            'unit' => 'kg',
            'minimum_stock' => 5,
            'current_stock' => 10,
            'cost_price' => 100000,
        ]);
        $initialStock = floatval($item->current_stock);

        $response = $this->actingAs($outlet)->post('/stock-in', [
            'date' => Carbon::today()->toDateString(),
            'destination_or_reason' => 'Penerimaan Test',
            'reference_number' => 'TEST-PO-01',
            'items' => [
                [
                    'item_id' => $item->id,
                    'quantity' => 10,
                    'unit_cost' => 150000,
                    'expiry_date' => Carbon::today()->addMonths(3)->toDateString(),
                ]
            ]
        ]);

        $response->assertRedirect();
        $item->refresh();

        $this->assertEquals($initialStock + 10, floatval($item->current_stock));
        $this->assertDatabaseHas('stock_transactions', [
            'reference_number' => 'TEST-PO-01',
            'location_id' => $outlet->assignedLocationId(),
        ]);
        $this->assertDatabaseHas('stock_transaction_items', [
            'item_id' => $item->id,
            'location_id' => $outlet->assignedLocationId(),
        ]);
    }

    public function test_stock_out_decreases_item_quantity(): void
    {
        $outlet = User::where('username', 'outlet_kemang')->firstOrFail();
        $cat = Category::create(['name' => 'Kopi Test 2', 'slug' => 'kopi-test-2']);
        $item = Item::create([
            'category_id' => $cat->id,
            'location_id' => $outlet->assignedLocationId(),
            'name' => 'Biji Kopi Test 2',
            'unit' => 'kg',
            'minimum_stock' => 5,
            'current_stock' => 15,
            'cost_price' => 100000,
        ]);
        $initialStock = floatval($item->current_stock);

        $response = $this->actingAs($outlet)->post('/stock-out', [
            'date' => Carbon::today()->toDateString(),
            'destination_or_reason' => 'Pemakaian Bar Espresso',
            'reference_number' => 'TEST-REQ-01',
            'items' => [
                [
                    'item_id' => $item->id,
                    'quantity' => 2,
                    'notes' => 'Test pemakaian shift pagi',
                ]
            ]
        ]);

        $response->assertRedirect();
        $item->refresh();

        $this->assertEquals($initialStock - 2, floatval($item->current_stock));
    }

    public function test_stock_out_fails_if_quantity_exceeds_stock(): void
    {
        $outlet = User::where('username', 'outlet_kemang')->firstOrFail();
        $cat = Category::create(['name' => 'Kopi Test 3', 'slug' => 'kopi-test-3']);
        $item = Item::create([
            'category_id' => $cat->id,
            'location_id' => $outlet->assignedLocationId(),
            'name' => 'Biji Kopi Test 3',
            'unit' => 'kg',
            'minimum_stock' => 5,
            'current_stock' => 5,
            'cost_price' => 100000,
        ]);

        $excessQuantity = floatval($item->current_stock) + 99999;

        $response = $this->actingAs($outlet)->post('/stock-out', [
            'date' => Carbon::today()->toDateString(),
            'destination_or_reason' => 'Pemakaian Bar Espresso',
            'items' => [
                [
                    'item_id' => $item->id,
                    'quantity' => $excessQuantity,
                ]
            ]
        ]);

        $response->assertSessionHasErrors(['items']);
    }

    public function test_decimal_kg_quantities_0_5_and_2_25_across_all_stock_modules_and_reports(): void
    {
        $outlet = User::where('username', 'outlet_kemang')->firstOrFail();
        $admin = User::where('username', 'admin_gudang')->firstOrFail();
        $cat = Category::create(['name' => 'Kopi Desimal', 'slug' => 'kopi-desimal']);

        // 1. Create Item dengan minimum_stock 0.5 dan current_stock 2.25
        $this->actingAs($admin)->post('/items', [
            'category_id' => $cat->id,
            'location_id' => $outlet->assignedLocationId(),
            'name' => 'Ethiopia Sidamo',
            'unit' => 'kg',
            'minimum_stock' => 0.5,
            'current_stock' => 2.25,
            'cost_price' => 200000,
        ])->assertRedirect();

        $item = Item::where('name', 'Ethiopia Sidamo')->firstOrFail();
        $this->assertEquals('2.25', $item->current_stock);
        $this->assertEquals('0.50', $item->minimum_stock);

        // 2. Stock In: +0.5 dan +2.25 -> 2.25 + 0.5 + 2.25 = 5.00
        $this->actingAs($outlet)->post('/stock-in', [
            'date' => Carbon::today()->toDateString(),
            'destination_or_reason' => 'Restock Desimal',
            'reference_number' => 'DEC-IN-1',
            'items' => [
                ['item_id' => $item->id, 'quantity' => 0.5, 'unit_cost' => 200000],
                ['item_id' => $item->id, 'quantity' => 2.25, 'unit_cost' => 200000],
            ],
        ])->assertRedirect();

        $item->refresh();
        $this->assertEquals('5.00', $item->current_stock);

        // 3. Stock Out: -0.5 dan -2.25 -> 5.00 - 0.5 - 2.25 = 2.25
        $this->actingAs($outlet)->post('/stock-out', [
            'date' => Carbon::today()->toDateString(),
            'destination_or_reason' => 'Pemakaian Bar Espresso',
            'reference_number' => 'DEC-OUT-1',
            'items' => [
                ['item_id' => $item->id, 'quantity' => 0.5],
                ['item_id' => $item->id, 'quantity' => 2.25],
            ],
        ])->assertRedirect();

        $item->refresh();
        $this->assertEquals('2.25', $item->current_stock);

        // 4. Stock Adjustment (Opname): fisik 0.5 -> selisih -1.75
        $this->actingAs($outlet)->post('/adjustments', [
            'date' => Carbon::today()->toDateString(),
            'reference_number' => 'DEC-ADJ-1',
            'adjustments' => [
                ['item_id' => $item->id, 'physical_stock' => 0.5, 'reason' => 'Opname desimal'],
            ],
        ])->assertRedirect();

        $item->refresh();
        $this->assertEquals('0.50', $item->current_stock);
        $this->assertDatabaseHas('stock_transaction_items', [
            'item_id' => $item->id,
            'quantity' => -1.75,
        ]);

        // 5. Laporan & Dashboard menampilkan nilai desimal dan SUM DB secara akurat
        $reportRes = $this->actingAs($outlet)->get('/reports');
        $reportRes->assertStatus(200);
        $reportRes->assertSee('2,75'); // SUM(0.5 + 2.25)
        $reportRes->assertSee('2,25');
        $reportRes->assertSee('0,5');

        $dashRes = $this->actingAs($outlet)->get('/dashboard');
        $dashRes->assertStatus(200);
        $dashRes->assertSee('2,25');
        $dashRes->assertSee('0,5');
    }
}
