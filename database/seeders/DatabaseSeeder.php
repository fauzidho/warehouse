<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed only master locations (1 Gudang Utama + 5 Outlets) and outlet user accounts (tanpa data dummy).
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
                'username' => 'admin_utama',
                'name' => 'Admin Utama (WMS & POS)',
                'role' => 'admin_utama',
                'location_code' => 'GUDANG-UTAMA',
                'phone' => '0812-0000-0000',
            ],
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
            [
                'username' => 'kasir_kemang',
                'name' => 'Kasir Outlet 1 - Kemang',
                'role' => 'kasir',
                'location_code' => 'OUTLET-1',
                'phone' => '0811-2001-0001',
            ],
            [
                'username' => 'kasir_sudirman',
                'name' => 'Kasir Outlet 2 - Sudirman',
                'role' => 'kasir',
                'location_code' => 'OUTLET-2',
                'phone' => '0811-2001-0002',
            ],
            [
                'username' => 'kasir_senopati',
                'name' => 'Kasir Outlet 3 - Senopati',
                'role' => 'kasir',
                'location_code' => 'OUTLET-3',
                'phone' => '0811-2001-0003',
            ],
            [
                'username' => 'kasir_bintaro',
                'name' => 'Kasir Outlet 4 - Bintaro',
                'role' => 'kasir',
                'location_code' => 'OUTLET-4',
                'phone' => '0811-2001-0004',
            ],
            [
                'username' => 'kasir_kelapagading',
                'name' => 'Kasir Outlet 5 - Kelapa Gading',
                'role' => 'kasir',
                'location_code' => 'OUTLET-5',
                'phone' => '0811-2001-0005',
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
    }
}
