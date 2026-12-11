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
            ['code' => 'OUTLET-1', 'name' => 'Outlet Cibeber', 'type' => 'outlet', 'is_main' => false, 'address' => 'Cibeber'],
            ['code' => 'OUTLET-2', 'name' => 'Outlet Temu Putih', 'type' => 'outlet', 'is_main' => false, 'address' => 'Temu Putih'],
            ['code' => 'OUTLET-3', 'name' => 'Outlet Taman', 'type' => 'outlet', 'is_main' => false, 'address' => 'Taman'],
            ['code' => 'OUTLET-4', 'name' => 'Outlet Metro', 'type' => 'outlet', 'is_main' => false, 'address' => 'Metro'],
            ['code' => 'OUTLET-5', 'name' => 'Outlet Warnas', 'type' => 'outlet', 'is_main' => false, 'address' => 'Warnas'],
        ];

        $legacyAddresses = [
            'Kemang, Jakarta Selatan',
            'Sudirman, Jakarta Pusat',
            'Senopati, Jakarta Selatan',
            'Bintaro, Tangerang Selatan',
            'Kelapa Gading, Jakarta Utara',
        ];

        $locations = [];
        foreach ($locationDefs as $def) {
            $location = Location::firstOrCreate(['code' => $def['code']], $def);
            $payload = ['name' => $def['name']];
            if ($location->address === null || in_array($location->address, $legacyAddresses, true)) {
                $payload['address'] = $def['address'];
            }
            $location->update($payload);
            $locations[$def['code']] = $location;
        }

        $usernameRenames = [
            'outlet_kemang' => 'outlet_cibeber',
            'outlet_sudirman' => 'outlet_temu_putih',
            'outlet_senopati' => 'outlet_taman',
            'outlet_bintaro' => 'outlet_metro',
            'outlet_kelapagading' => 'outlet_warnas',
            'kasir_kemang' => 'kasir_cibeber',
            'kasir_sudirman' => 'kasir_temu_putih',
            'kasir_senopati' => 'kasir_taman',
            'kasir_bintaro' => 'kasir_metro',
            'kasir_kelapagading' => 'kasir_warnas',
        ];

        foreach ($usernameRenames as $oldUsername => $newUsername) {
            if (! User::where('username', $newUsername)->exists()) {
                User::where('username', $oldUsername)->update(['username' => $newUsername]);
            }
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
                'username' => 'outlet_cibeber',
                'name' => 'Admin Outlet Cibeber',
                'role' => 'admin_outlet',
                'location_code' => 'OUTLET-1',
                'phone' => '0811-1001-0001',
            ],
            [
                'username' => 'outlet_temu_putih',
                'name' => 'Admin Outlet Temu Putih',
                'role' => 'admin_outlet',
                'location_code' => 'OUTLET-2',
                'phone' => '0811-1001-0002',
            ],
            [
                'username' => 'outlet_taman',
                'name' => 'Admin Outlet Taman',
                'role' => 'admin_outlet',
                'location_code' => 'OUTLET-3',
                'phone' => '0811-1001-0003',
            ],
            [
                'username' => 'outlet_metro',
                'name' => 'Admin Outlet Metro',
                'role' => 'admin_outlet',
                'location_code' => 'OUTLET-4',
                'phone' => '0811-1001-0004',
            ],
            [
                'username' => 'outlet_warnas',
                'name' => 'Admin Outlet Warnas',
                'role' => 'admin_outlet',
                'location_code' => 'OUTLET-5',
                'phone' => '0811-1001-0005',
            ],
            [
                'username' => 'kasir_cibeber',
                'name' => 'Kasir Cibeber',
                'role' => 'kasir',
                'location_code' => 'OUTLET-1',
                'phone' => '0811-2001-0001',
            ],
            [
                'username' => 'kasir_temu_putih',
                'name' => 'Kasir Temu Putih',
                'role' => 'kasir',
                'location_code' => 'OUTLET-2',
                'phone' => '0811-2001-0002',
            ],
            [
                'username' => 'kasir_taman',
                'name' => 'Kasir Taman',
                'role' => 'kasir',
                'location_code' => 'OUTLET-3',
                'phone' => '0811-2001-0003',
            ],
            [
                'username' => 'kasir_metro',
                'name' => 'Kasir Metro',
                'role' => 'kasir',
                'location_code' => 'OUTLET-4',
                'phone' => '0811-2001-0004',
            ],
            [
                'username' => 'kasir_warnas',
                'name' => 'Kasir Warnas',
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
