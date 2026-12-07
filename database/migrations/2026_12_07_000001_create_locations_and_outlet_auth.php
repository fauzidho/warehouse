<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name')->unique();
            $table->string('type')->default('outlet'); // warehouse | outlet
            $table->boolean('is_main')->default(false);
            $table->string('address')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('locations')->insert([
            [
                'code' => 'GUDANG-UTAMA',
                'name' => 'Gudang Utama (Pusat)',
                'type' => 'warehouse',
                'is_main' => true,
                'address' => 'Gudang Pusat Half Kopi',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'OUTLET-1',
                'name' => 'Outlet 1 - Kemang',
                'type' => 'outlet',
                'is_main' => false,
                'address' => 'Kemang, Jakarta Selatan',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'OUTLET-2',
                'name' => 'Outlet 2 - Sudirman',
                'type' => 'outlet',
                'is_main' => false,
                'address' => 'Sudirman, Jakarta Pusat',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'OUTLET-3',
                'name' => 'Outlet 3 - Senopati',
                'type' => 'outlet',
                'is_main' => false,
                'address' => 'Senopati, Jakarta Selatan',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'OUTLET-4',
                'name' => 'Outlet 4 - Bintaro',
                'type' => 'outlet',
                'is_main' => false,
                'address' => 'Bintaro, Tangerang Selatan',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'OUTLET-5',
                'name' => 'Outlet 5 - Kelapa Gading',
                'type' => 'outlet',
                'is_main' => false,
                'address' => 'Kelapa Gading, Jakarta Utara',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $mainLocationId = (int) DB::table('locations')->where('is_main', true)->value('id');
        $firstOutletId = (int) DB::table('locations')->where('is_main', false)->orderBy('id')->value('id');

        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->after('name');
            $table->foreignId('location_id')->nullable()->after('role')->constrained('locations')->nullOnDelete();
            $table->string('email')->nullable()->change();
        });

        // Migrasi data akun yang ada: isi username & location_id yang sesuai
        $existingUsers = DB::table('users')->get();
        foreach ($existingUsers as $user) {
            $isMainAdmin = in_array($user->role, ['admin', 'admin_gudang']);
            $base = $user->username;

            if (!$base) {
                if ($isMainAdmin) {
                    $base = 'admin_gudang';
                } elseif (!empty($user->email) && str_contains($user->email, '@')) {
                    $base = preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower(strstr($user->email, '@', true)));
                } else {
                    $base = 'user_' . $user->id;
                }
            }

            $candidate = $base;
            $suffix = 1;
            while (DB::table('users')->where('username', $candidate)->where('id', '!=', $user->id)->exists()) {
                $candidate = $base . '_' . $suffix++;
            }

            DB::table('users')->where('id', $user->id)->update([
                'username' => $candidate,
                'role' => $isMainAdmin ? 'admin_gudang' : 'admin_outlet',
                'location_id' => $user->location_id ?: ($isMainAdmin ? $mainLocationId : $firstOutletId),
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
        });

        // Tambahkan location_id ke seluruh tabel stok dan migrasikan data yang ada ke Gudang Utama
        Schema::table('items', function (Blueprint $table) use ($mainLocationId) {
            $table->foreignId('location_id')->default($mainLocationId)->after('category_id')->constrained('locations')->cascadeOnDelete();
        });
        DB::table('items')->whereNull('location_id')->update(['location_id' => $mainLocationId]);

        Schema::table('stock_transactions', function (Blueprint $table) use ($mainLocationId) {
            $table->foreignId('location_id')->default($mainLocationId)->after('user_id')->constrained('locations')->cascadeOnDelete();
        });
        DB::table('stock_transactions')->whereNull('location_id')->update(['location_id' => $mainLocationId]);

        Schema::table('stock_transaction_items', function (Blueprint $table) use ($mainLocationId) {
            $table->foreignId('location_id')->default($mainLocationId)->after('item_id')->constrained('locations')->cascadeOnDelete();
        });
        DB::table('stock_transaction_items')->whereNull('location_id')->update(['location_id' => $mainLocationId]);
    }

    public function down(): void
    {
        Schema::table('stock_transaction_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
        });

        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropConstrainedForeignId('location_id');
            $table->dropColumn('username');
        });

        Schema::dropIfExists('locations');
    }
};
