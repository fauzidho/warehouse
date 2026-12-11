<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\FirebaseAuthService;
use App\Services\FirestoreService;
use Illuminate\Console\Command;

class SyncToFirebase extends Command
{
    protected $signature = 'firebase:sync {--password=password : Password default untuk akun yang belum terdaftar di Firebase Auth}';
    protected $description = 'Upload data lokal (locations, users, stok, transaksi) ke Firestore dan daftarkan akun ke Firebase Auth';

    public function handle(FirestoreService $firestore, FirebaseAuthService $firebaseAuth): int
    {
        $this->info('Mengunggah data lokal ke Firestore...');
        $result = $firestore->syncAll();

        foreach ($result as $collection => $count) {
            $this->line(" - {$collection}: {$count} dokumen tersinkron");
        }

        $this->info('Memverifikasi / mendaftarkan akun ke Firebase Auth (<username>@halfkopi.local)...');
        $defaultPassword = (string) $this->option('password');

        foreach (User::all() as $user) {
            $res = $firebaseAuth->signInWithUsernamePassword($user, $defaultPassword);
            if ($res['ok'] && in_array($res['source'], ['firebase', 'firebase_provisioned'], true)) {
                $this->line(" - {$user->username} ({$res['auth_email']}) -> {$res['source']} (UID: {$res['firebase_uid']})");
            } else {
                $this->warn(" - {$user->username} ({$res['auth_email']}) -> {$res['source']}");
            }
        }

        return self::SUCCESS;
    }
}
