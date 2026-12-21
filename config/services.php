<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Layanan Pihak Ketiga
    |--------------------------------------------------------------------------
    |
    | Di sini kita menyimpan kredensial layanan eksternal. Chatbot barista
    | virtual memakai Google Gemini; bila GEMINI_API_KEY kosong, chatbot
    | otomatis memakai rekomendasi lokal dari database menu.
    |
    */

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'endpoint' => env('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 25),
    ],

];
