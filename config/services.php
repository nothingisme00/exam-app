<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Pembayaran langganan sekolah, lihat App\Support\PembayaranGateway.
    // Alamat mode uji https://tripay.co.id/api-sandbox, sungguhan
    // https://tripay.co.id/api.
    'tripay' => [
        'alamat' => env('TRIPAY_ALAMAT', 'https://tripay.co.id/api-sandbox'),
        'api_key' => env('TRIPAY_API_KEY'),
        'private_key' => env('TRIPAY_PRIVATE_KEY'),
        'kode_merchant' => env('TRIPAY_KODE_MERCHANT'),
    ],

    // Notifikasi HP pengawas saat siswa keluar halaman, lihat
    // App\Support\NotifikasiPengawas. Kuncinya dibuat sekali lewat
    // php artisan ujian:buat-kunci-notifikasi. Kosong berarti mati.
    // openssl_conf hanya untuk laptop Windows, yang PHP-nya tidak bisa membuat
    // kunci tanpa letak openssl.cnf.
    // Laporan server dan perintah perawatan untuk pemilik aplikasi, lihat
    // App\Support\Telegram. Kosong berarti mati. Rahasia adalah teks acak yang
    // dikirim Telegram di tajuk setiap pesan masuk.
    'telegram' => [
        'token' => env('TELEGRAM_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        'rahasia' => env('TELEGRAM_RAHASIA'),
        // False untuk server tanpa rclone, misalnya Domainesia sebulan yang
        // memakai snapshot penyedia. Tanpa itu pemantau melapor gagal terus.
        'pantau_cadangan' => env('PANTAU_CADANGAN', true),
        // Kata sandi pengunci cadangan malam ke Telegram, lihat
        // ujian:cadangan-telegram. Kosong berarti cadangan ke Telegram mati.
        // Wajib juga disimpan di luar server, tanpa itu cadangan tidak terbuka.
        'cadangan_sandi' => env('CADANGAN_SANDI'),
        // Bot hanya boleh mengirim berkas sampai 50 MB.
        'cadangan_bagian_byte' => 45 * 1024 * 1024,
    ],

    'notifikasi' => [
        'publik' => env('NOTIFIKASI_KUNCI_PUBLIK'),
        'rahasia' => env('NOTIFIKASI_KUNCI_RAHASIA'),
        'subjek' => env('NOTIFIKASI_SUBJEK', env('APP_URL')),
        'openssl_conf' => env('NOTIFIKASI_OPENSSL_CONF'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
