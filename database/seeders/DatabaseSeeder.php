<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockTransaction;
use App\Models\StockTransactionItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with 1 Gudang Utama, 5 Outlets, and username-based accounts (tanpa email).
     */
    public function run(): void
    {
        $locationDefs = [
            ['code' => 'GUDANG-UTAMA', 'name' => 'Gudang Utama (Pusat)', 'type' => 'warehouse', 'is_main' => true, 'address' => 'Gudang Pusat Half Kopi'],
            ['code' => 'OUTLET-1', 'name' => 'Outlet 1 - Kemang', 'type' => 'outlet', 'is_main' => false, 'address' => 'Kemang, Jakarta Selatan'],
            ['code' => 'OUTLET-2', 'name' => 'Outlet 2 - Sudirman', 'type' => 'outlet', 'is_main' => false, 'address' => 'Sudirman, Jakarta Pusat'],
            ['code' => 'OUTLET-3', 'name' => 'Outlet 3 - Senopati', 'type' => 'outlet', 'is_main' => false, 'address' => 'Senopati, Jakarta Selatan'],
            ['code' => 'OUTLET-4', 'name' => 'Outlet 4 - Bintaro', 'type' => 'outlet', 'is_main' => false, 'address' => 'Bintaro, Tangerang Selatan'],
            ['code' => 'OUTLET-5', 'name' => 'Outlet 5 - Kelapa Gading', 'type' => 'outlet', 'is_main' => false, 'address' => 'Kelapa Gading, Jakarta Utara'],
        ];

        $locations = [];
        foreach ($locationDefs as $def) {
            $locations[$def['code']] = Location::firstOrCreate(['code' => $def['code']], $def);
        }

        // Upgrade legacy email-based admin account in place to preserve existing transaction history
        $legacyAdmin = User::where('email', 'admin@halfkopi.com')->first();
        if ($legacyAdmin && !User::where('username', 'admin_gudang')->exists()) {
            $legacyAdmin->update([
                'name' => 'Admin Gudang Utama',
                'username' => 'admin_gudang',
                'email' => null,
                'role' => 'admin_gudang',
                'location_id' => $locations['GUDANG-UTAMA']->id,
                'is_active' => true,
            ]);
        }

        // Remove legacy email-based dummy staff accounts if they have no transactions
        User::whereIn('email', ['pegawai@halfkopi.com', 'barista@halfkopi.com'])
            ->doesntHave('stockTransactions')
            ->delete();

        $accounts = [
            [
                'username' => 'admin_gudang',
                'name' => 'Admin Gudang Utama',
                'role' => 'admin_gudang',
                'location_code' => 'GUDANG-UTAMA',
                'phone' => '0812-3456-7890',
            ],
            [
                'username' => 'outlet_kemang',
                'name' => 'Admin Outlet 1 - Kemang',
                'role' => 'admin_outlet',
                'location_code' => 'OUTLET-1',
                'phone' => '0811-1001-0001',
            ],
            [
                'username' => 'outlet_sudirman',
                'name' => 'Admin Outlet 2 - Sudirman',
                'role' => 'admin_outlet',
                'location_code' => 'OUTLET-2',
                'phone' => '0811-1001-0002',
            ],
            [
                'username' => 'outlet_senopati',
                'name' => 'Admin Outlet 3 - Senopati',
                'role' => 'admin_outlet',
                'location_code' => 'OUTLET-3',
                'phone' => '0811-1001-0003',
            ],
            [
                'username' => 'outlet_bintaro',
                'name' => 'Admin Outlet 4 - Bintaro',
                'role' => 'admin_outlet',
                'location_code' => 'OUTLET-4',
                'phone' => '0811-1001-0004',
            ],
            [
                'username' => 'outlet_kelapagading',
                'name' => 'Admin Outlet 5 - Kelapa Gading',
                'role' => 'admin_outlet',
                'location_code' => 'OUTLET-5',
                'phone' => '0811-1001-0005',
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['username' => $account['username']],
                [
                    'name' => $account['name'],
                    'email' => null,
                    'password' => Hash::make('password'),
                    'role' => $account['role'],
                    'location_id' => $locations[$account['location_code']]->id,
                    'phone' => $account['phone'],
                    'is_active' => true,
                ]
            );
        }

        // Seed contoh data bahan baku & mutasi dengan nilai desimal (kg) jika inventori masih kosong
        if (Item::count() === 0) {
            $coffeeCat = Category::firstOrCreate(
                ['slug' => 'biji-kopi'],
                ['name' => 'Biji Kopi', 'description' => 'Roasted beans dan bahan baku espresso', 'icon' => 'coffee']
            );

            $mainId = $locations['GUDANG-UTAMA']->id;
            $adminId = User::where('username', 'admin_gudang')->value('id');

            $beans = Item::create([
                'category_id' => $coffeeCat->id,
                'location_id' => $mainId,
                'name' => 'Aceh Gayo Wine',
                'unit' => 'kg',
                'minimum_stock' => 0.50,
                'current_stock' => 2.25,
                'cost_price' => 180000,
                'description' => 'Single origin roasted beans (satuan kg desimal)',
            ]);

            $txIn = StockTransaction::create([
                'transaction_code' => 'IN-' . date('Ymd') . '-0001',
                'type' => 'in',
                'date' => now()->toDateString(),
                'user_id' => $adminId,
                'location_id' => $mainId,
                'destination_or_reason' => 'Stok Awal Biji Kopi',
                'reference_number' => 'SEED-IN-01',
                'total_cost' => 2.75 * 180000,
            ]);

            StockTransactionItem::create([
                'stock_transaction_id' => $txIn->id,
                'item_id' => $beans->id,
                'location_id' => $mainId,
                'quantity' => 2.75,
                'unit_cost' => 180000,
                'subtotal' => 2.75 * 180000,
            ]);

            $txOut = StockTransaction::create([
                'transaction_code' => 'OUT-' . date('Ymd') . '-0001',
                'type' => 'out',
                'date' => now()->toDateString(),
                'user_id' => $adminId,
                'location_id' => $mainId,
                'destination_or_reason' => 'Pemakaian Bar Espresso',
                'reference_number' => 'SEED-OUT-01',
                'total_cost' => 0.50 * 180000,
            ]);

            StockTransactionItem::create([
                'stock_transaction_id' => $txOut->id,
                'item_id' => $beans->id,
                'location_id' => $mainId,
                'quantity' => 0.50,
                'unit_cost' => 180000,
                'subtotal' => 0.50 * 180000,
            ]);
        }
    }
}
