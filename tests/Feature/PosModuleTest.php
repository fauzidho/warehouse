<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\PosMenu;
use App\Models\PosOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    public function test_login_supports_target_wms_or_pos_with_role_separation(): void
    {
        // Kasir logs into POS
        $this->post('/login', [
            'username' => 'kasir_kemang',
            'password' => 'password',
            'login_target' => 'pos',
        ])->assertRedirect(route('pos.index'));

        $this->post('/logout');

        // Kasir cannot log into WMS
        $this->post('/login', [
            'username' => 'kasir_kemang',
            'password' => 'password',
            'login_target' => 'wms',
        ])->assertSessionHasErrors('username');

        // Outlet WMS admin logs into WMS
        $this->post('/login', [
            'username' => 'outlet_kemang',
            'password' => 'password',
            'login_target' => 'wms',
        ])->assertRedirect(route('dashboard'));

        $this->post('/logout');

        // Outlet WMS admin cannot log into POS
        $this->post('/login', [
            'username' => 'outlet_kemang',
            'password' => 'password',
            'login_target' => 'pos',
        ])->assertSessionHasErrors('username');

        // Admin Utama can log into both POS and WMS
        $this->post('/login', [
            'username' => 'admin_utama',
            'password' => 'password',
            'login_target' => 'pos',
        ])->assertRedirect(route('pos.index'));

        $this->post('/logout');

        $this->post('/login', [
            'username' => 'admin_utama',
            'password' => 'password',
            'login_target' => 'wms',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_pos_checkout_automatically_deducts_outlet_warehouse_stock_by_recipe(): void
    {
        $adminUtama = User::where('username', 'admin_utama')->firstOrFail();
        $adminGudang = User::where('username', 'admin_gudang')->firstOrFail();
        $wmsKemang = User::where('username', 'outlet_kemang')->firstOrFail();
        $kasirKemang = User::where('username', 'kasir_kemang')->firstOrFail();
        $kasirSudirman = User::where('username', 'kasir_sudirman')->firstOrFail();
        $cat = Category::create(['name' => 'Bahan Kopi', 'slug' => 'bahan-kopi']);

        $beansKemang = Item::create([
            'category_id' => $cat->id,
            'location_id' => $kasirKemang->assignedLocationId(),
            'name' => 'Biji Kopi',
            'unit' => 'kg',
            'minimum_stock' => 0.5,
            'current_stock' => 2.00,
            'cost_price' => 180000,
        ]);

        $milkKemang = Item::create([
            'category_id' => $cat->id,
            'location_id' => $kasirKemang->assignedLocationId(),
            'name' => 'Fresh Milk',
            'unit' => 'liter',
            'minimum_stock' => 1,
            'current_stock' => 5.00,
            'cost_price' => 22000,
        ]);

        $beansSudirman = Item::create([
            'category_id' => $cat->id,
            'location_id' => $kasirSudirman->assignedLocationId(),
            'name' => 'Biji Kopi',
            'unit' => 'kg',
            'minimum_stock' => 0.5,
            'current_stock' => 10.00,
            'cost_price' => 180000,
        ]);

        // WMS-only users cannot open POS
        $this->actingAs($adminGudang)->get(route('pos.index'))->assertStatus(403);
        $this->actingAs($wmsKemang)->get(route('pos.index'))->assertStatus(403);
        // Kasir cannot open WMS
        $this->actingAs($kasirKemang)->get(route('dashboard'))->assertStatus(403);

        // Admin Utama creates menu + recipe
        $this->actingAs($adminUtama)->post(route('pos.menus.store'), [
            'name' => 'Kopi Susu',
            'category' => 'Kopi',
            'price' => 25000,
            'is_active' => 1,
            'ingredients' => [
                ['item_name' => 'Biji Kopi', 'quantity' => 0.02, 'unit' => 'kg'],
                ['item_name' => 'Fresh Milk', 'quantity' => 0.15, 'unit' => 'liter'],
            ],
        ])->assertRedirect(route('pos.menus.index'));

        $menu = PosMenu::where('name', 'Kopi Susu')->firstOrFail();

        // Kasir at Kemang sells 2x Kopi Susu
        $res = $this->actingAs($kasirKemang)->postJson(route('pos.checkout'), [
            'items' => [
                ['pos_menu_id' => $menu->id, 'quantity' => 2],
            ],
            'payment_method' => 'cash',
            'cash_received' => 50000,
            'customer_name' => 'Andi',
        ]);

        $res->assertStatus(201)->assertJsonPath('success', true);

        $beansKemang->refresh();
        $milkKemang->refresh();
        $beansSudirman->refresh();

        $this->assertEquals('1.96', $beansKemang->current_stock); // 2.00 - (0.02 * 2)
        $this->assertEquals('4.70', $milkKemang->current_stock);  // 5.00 - (0.15 * 2)
        $this->assertEquals('10.00', $beansSudirman->current_stock); // untouched!

        $order = PosOrder::firstOrFail();
        $this->assertNotNull($order->stock_transaction_id);

        // Receipt & orders pages render
        $this->actingAs($kasirKemang)->get(route('pos.orders.show', $order))->assertStatus(200)->assertSee('Kopi Susu');
        $this->actingAs($kasirSudirman)->get(route('pos.orders.show', $order))->assertStatus(403);
    }

    public function test_admin_utama_can_switch_pos_outlet_and_update_address(): void
    {
        $admin = User::where('username', 'admin_utama')->firstOrFail();
        $senopati = Location::where('code', 'OUTLET-3')->firstOrFail();

        $this->actingAs($admin)->post(route('pos.settings.update'), [
            'location_id' => $senopati->id,
            'address' => 'Jl. Senopati No. 88, Jakarta Selatan',
        ])->assertRedirect(route('pos.settings'));

        $senopati->refresh();
        $this->assertEquals('Jl. Senopati No. 88, Jakarta Selatan', $senopati->address);

        $this->actingAs($admin)->get(route('pos.index'))
            ->assertStatus(200)
            ->assertSee('Outlet 3 - Senopati')
            ->assertSee('Jl. Senopati No. 88, Jakarta Selatan');
    }
}
