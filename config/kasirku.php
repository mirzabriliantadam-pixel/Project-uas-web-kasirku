<?php

return [

    // Identitas toko yang tampil di nota
    'store' => [
        'name' => env('STORE_NAME', 'KasirKu'),
        'address' => env('STORE_ADDRESS', 'Jl. Merdeka No. 10, Jakarta'),
        'phone' => env('STORE_PHONE', ''),
    ],

    // Metode pembayaran yang didukung: kode => label
    'payment_methods' => [
        'cash' => 'Tunai',
        'qris' => 'QRIS',
        'transfer' => 'Transfer',
    ],

    // Default batas stok menipis untuk produk baru
    'default_min_stock' => 5,

];
