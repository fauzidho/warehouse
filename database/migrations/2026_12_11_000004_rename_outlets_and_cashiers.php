<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $locations = [
            'OUTLET-1' => ['name' => 'Outlet Cibeber', 'address' => 'Cibeber', 'legacy_address' => 'Kemang, Jakarta Selatan'],
            'OUTLET-2' => ['name' => 'Outlet Temu Putih', 'address' => 'Temu Putih', 'legacy_address' => 'Sudirman, Jakarta Pusat'],
            'OUTLET-3' => ['name' => 'Outlet Taman', 'address' => 'Taman', 'legacy_address' => 'Senopati, Jakarta Selatan'],
            'OUTLET-4' => ['name' => 'Outlet Metro', 'address' => 'Metro', 'legacy_address' => 'Bintaro, Tangerang Selatan'],
            'OUTLET-5' => ['name' => 'Outlet Warnas', 'address' => 'Warnas', 'legacy_address' => 'Kelapa Gading, Jakarta Utara'],
        ];

        foreach ($locations as $code => $def) {
            $row = DB::table('locations')->where('code', $code)->first();
            if (! $row) {
                continue;
            }

            $payload = ['name' => $def['name'], 'updated_at' => now()];
            if ($row->address === null || $row->address === '' || $row->address === $def['legacy_address']) {
                $payload['address'] = $def['address'];
            }

            DB::table('locations')->where('code', $code)->update($payload);
        }

        $accounts = [
            'outlet_kemang' => ['username' => 'outlet_cibeber', 'name' => 'Admin Outlet Cibeber'],
            'outlet_sudirman' => ['username' => 'outlet_temu_putih', 'name' => 'Admin Outlet Temu Putih'],
            'outlet_senopati' => ['username' => 'outlet_taman', 'name' => 'Admin Outlet Taman'],
            'outlet_bintaro' => ['username' => 'outlet_metro', 'name' => 'Admin Outlet Metro'],
            'outlet_kelapagading' => ['username' => 'outlet_warnas', 'name' => 'Admin Outlet Warnas'],
            'kasir_kemang' => ['username' => 'kasir_cibeber', 'name' => 'Kasir Cibeber'],
            'kasir_sudirman' => ['username' => 'kasir_temu_putih', 'name' => 'Kasir Temu Putih'],
            'kasir_senopati' => ['username' => 'kasir_taman', 'name' => 'Kasir Taman'],
            'kasir_bintaro' => ['username' => 'kasir_metro', 'name' => 'Kasir Metro'],
            'kasir_kelapagading' => ['username' => 'kasir_warnas', 'name' => 'Kasir Warnas'],
        ];

        foreach ($accounts as $oldUsername => $def) {
            if (DB::table('users')->where('username', $def['username'])->exists()) {
                continue;
            }

            DB::table('users')->where('username', $oldUsername)->update([
                'username' => $def['username'],
                'name' => $def['name'],
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $locations = [
            'OUTLET-1' => ['name' => 'Outlet 1 - Kemang', 'address' => 'Kemang, Jakarta Selatan', 'current_address' => 'Cibeber'],
            'OUTLET-2' => ['name' => 'Outlet 2 - Sudirman', 'address' => 'Sudirman, Jakarta Pusat', 'current_address' => 'Temu Putih'],
            'OUTLET-3' => ['name' => 'Outlet 3 - Senopati', 'address' => 'Senopati, Jakarta Selatan', 'current_address' => 'Taman'],
            'OUTLET-4' => ['name' => 'Outlet 4 - Bintaro', 'address' => 'Bintaro, Tangerang Selatan', 'current_address' => 'Metro'],
            'OUTLET-5' => ['name' => 'Outlet 5 - Kelapa Gading', 'address' => 'Kelapa Gading, Jakarta Utara', 'current_address' => 'Warnas'],
        ];

        foreach ($locations as $code => $def) {
            $row = DB::table('locations')->where('code', $code)->first();
            if (! $row) {
                continue;
            }

            $payload = ['name' => $def['name'], 'updated_at' => now()];
            if ($row->address === $def['current_address']) {
                $payload['address'] = $def['address'];
            }

            DB::table('locations')->where('code', $code)->update($payload);
        }

        $accounts = [
            'outlet_cibeber' => ['username' => 'outlet_kemang', 'name' => 'Admin Outlet 1 - Kemang'],
            'outlet_temu_putih' => ['username' => 'outlet_sudirman', 'name' => 'Admin Outlet 2 - Sudirman'],
            'outlet_taman' => ['username' => 'outlet_senopati', 'name' => 'Admin Outlet 3 - Senopati'],
            'outlet_metro' => ['username' => 'outlet_bintaro', 'name' => 'Admin Outlet 4 - Bintaro'],
            'outlet_warnas' => ['username' => 'outlet_kelapagading', 'name' => 'Admin Outlet 5 - Kelapa Gading'],
            'kasir_cibeber' => ['username' => 'kasir_kemang', 'name' => 'Kasir Outlet 1 - Kemang'],
            'kasir_temu_putih' => ['username' => 'kasir_sudirman', 'name' => 'Kasir Outlet 2 - Sudirman'],
            'kasir_taman' => ['username' => 'kasir_senopati', 'name' => 'Kasir Outlet 3 - Senopati'],
            'kasir_metro' => ['username' => 'kasir_bintaro', 'name' => 'Kasir Outlet 4 - Bintaro'],
            'kasir_warnas' => ['username' => 'kasir_kelapagading', 'name' => 'Kasir Outlet 5 - Kelapa Gading'],
        ];

        foreach ($accounts as $currentUsername => $def) {
            if (DB::table('users')->where('username', $def['username'])->exists()) {
                continue;
            }

            DB::table('users')->where('username', $currentUsername)->update([
                'username' => $def['username'],
                'name' => $def['name'],
                'updated_at' => now(),
            ]);
        }
    }
};
