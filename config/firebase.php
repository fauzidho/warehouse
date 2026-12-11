<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Firebase Credentials & Project Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for project: toko-kopi-8abbd
    |
    */

    'api_key' => env('VITE_FIREBASE_API_KEY') ?: 'AIzaSyDSfrl6WclAYdSoPtxsFt1Pvh5N2NReqMw',
    'auth_domain' => env('VITE_FIREBASE_AUTH_DOMAIN') ?: 'toko-kopi-8abbd.firebaseapp.com',
    'database_url' => env('VITE_FIREBASE_DATABASE_URL') ?: 'https://toko-kopi-8abbd-default-rtdb.asia-southeast1.firebasedatabase.app',
    'project_id' => env('VITE_FIREBASE_PROJECT_ID') ?: 'toko-kopi-8abbd',
    'storage_bucket' => env('VITE_FIREBASE_STORAGE_BUCKET') ?: 'toko-kopi-8abbd.firebasestorage.app',
    'messaging_sender_id' => env('VITE_FIREBASE_MESSAGING_SENDER_ID') ?: '1076301234300',
    'app_id' => env('VITE_FIREBASE_APP_ID') ?: '1:1076301234300:web:8fc39d721282f5ec70c9f9',
];
