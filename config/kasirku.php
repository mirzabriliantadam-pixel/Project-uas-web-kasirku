<?php

return [

    // Identitas toko / cafe yang tampil di nota, menu pelanggan, dan QR meja
    'store' => [
        'name' => env('STORE_NAME', 'Titik Jemput Space'),
        'tagline' => env('STORE_TAGLINE', 'Coffee & Eatery'),
        'address' => env('STORE_ADDRESS', 'Jl. Merdeka No. 10, Jakarta'),
        'phone' => env('STORE_PHONE', '0812-3456-7890'),
    ],

    // Metode pembayaran yang didukung: kode => label
    'payment_methods' => [
        'cash' => 'Tunai',
        'qris' => 'QRIS',
        'ewallet' => 'E-Wallet',
        'transfer' => 'Transfer',
    ],

    // Metode pembayaran untuk pemesanan mandiri pelanggan (scan QR meja)
    'customer_payment_methods' => [
        'cash' => [
            'label' => 'Bayar di Kasir',
            'desc' => 'Pesan dulu, bayar tunai di kasir.',
            'icon' => 'cash',
        ],
        'qris' => [
            'label' => 'QRIS',
            'desc' => 'Scan QRIS saat konfirmasi di kasir.',
            'icon' => 'qr',
        ],
        'ewallet' => [
            'label' => 'E-Wallet',
            'desc' => 'GoPay, OVO, DANA, ShopeePay.',
            'icon' => 'wallet',
        ],
    ],

    // Jumlah meja maksimal (dipakai untuk validasi nomor meja & generator QR)
    'max_tables' => (int) env('CAFE_MAX_TABLES', 20),

    // Default batas stok menipis untuk produk baru
    'default_min_stock' => 5,

];
