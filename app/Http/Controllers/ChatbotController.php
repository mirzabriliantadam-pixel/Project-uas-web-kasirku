<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\TransactionItem;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Chatbot barista virtual "Mina" bergaya visual novel.
 *
 * Sumber kebenaran menu adalah tabel products (hanya menu aktif & stok > 0).
 * AI diminta membalas JSON terstruktur; frontend memakai kartu rekomendasi
 * yang datanya selalu diambil ulang dari database, bukan dari teks AI.
 */
class ChatbotController extends Controller
{
    private const HISTORY_LIMIT = 10;
    private const MAX_RECOMMENDATIONS = 3;

    public function sendMessage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:800'],
            'history' => ['nullable', 'array', 'max:12'],
            'history.*.role' => ['nullable', 'string', Rule::in(['user', 'assistant', 'model'])],
            'history.*.text' => ['nullable', 'string', 'max:1200'],
        ], [
            'message.required' => 'Tulis pertanyaanmu dulu, ya.',
            'message.max' => 'Pesan terlalu panjang. Coba ringkas jadi maksimal 800 karakter.',
        ]);

        $message = trim(preg_replace('/\s+/u', ' ', (string) $data['message']) ?? '');
        if ($message === '') {
            return response()->json(['message' => 'Tulis pertanyaanmu dulu, ya.'], 422);
        }

        $products = Product::query()
            ->active()
            ->with('category')
            ->where('stock', '>', 0)
            ->orderBy('name')
            ->get();

        $sold = $this->soldCounts();
        $table = session('order.table');
        $history = $this->cleanHistory($data['history'] ?? []);

        $fallback = $this->localRecommendation($message, $products, $sold);

        if ($products->isEmpty()) {
            return $this->jsonResponse(
                'Maaf, saat ini belum ada menu yang tersedia. Coba tanyakan lagi sebentar lagi, ya!',
                'thinking',
                [],
                'fallback'
            );
        }

        $apiKey = trim((string) config('services.gemini.key'));
        if ($apiKey === '') {
            return $this->jsonResponse(
                $fallback['reply'],
                $fallback['expression'],
                $fallback['recommendations'],
                'fallback'
            );
        }

        try {
            $response = $this->requestGemini($apiKey, $message, $history, $products, $sold, $table);

            if (! $response->successful()) {
                Log::warning('Chatbot Gemini request gagal.', [
                    'status' => $response->status(),
                    'body' => Str::limit($response->body(), 400),
                ]);

                return $this->jsonResponse(
                    $fallback['reply'],
                    $fallback['expression'],
                    $fallback['recommendations'],
                    'fallback'
                );
            }

            $ai = $this->parseAiResponse($response);
            if ($ai === null) {
                Log::warning('Chatbot Gemini mengembalikan JSON yang tidak valid.');

                return $this->jsonResponse(
                    $fallback['reply'],
                    $fallback['expression'],
                    $fallback['recommendations'],
                    'fallback'
                );
            }

            $recommendations = $this->resolveRecommendations($ai['recommendations'] ?? [], $products);
            $reply = trim((string) ($ai['reply'] ?? ''));
            if ($reply === '') {
                $reply = $fallback['reply'];
            }

            return $this->jsonResponse(
                Str::limit($reply, 1200, '…'),
                (string) ($ai['expression'] ?? 'normal'),
                $recommendations,
                'ai'
            );
        } catch (Throwable $e) {
            Log::warning('Chatbot Gemini exception: '.$e->getMessage());

            return $this->jsonResponse(
                $fallback['reply'],
                $fallback['expression'],
                $fallback['recommendations'],
                'fallback'
            );
        }
    }

    /**
     * @param  array<int, array{role?: string|null, text?: string|null}>  $history
     * @return array<int, array{role: string, text: string}>
     */
    private function cleanHistory(array $history): array
    {
        return collect($history)
            ->filter(fn ($h) => is_array($h) && filled($h['text'] ?? null))
            ->take(-self::HISTORY_LIMIT)
            ->map(fn ($h) => [
                'role' => ($h['role'] ?? 'user') === 'user' ? 'user' : 'assistant',
                'text' => Str::limit(trim((string) $h['text']), 1200, '…'),
            ])
            ->values()
            ->all();
    }

    private function requestGemini(
        string $apiKey,
        string $message,
        array $history,
        Collection $products,
        Collection $sold,
        mixed $table
    ): Response {
        $contents = [];
        foreach ($history as $item) {
            $contents[] = [
                'role' => $item['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $item['text']]],
            ];
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $this->systemPrompt($products, $sold, $table)]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.9,
                'topP' => 0.95,
                'maxOutputTokens' => 1000,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'reply' => [
                            'type' => 'STRING',
                            'description' => 'Jawaban ramah dan ceria dalam Bahasa Indonesia, maksimal sekitar 3 kalimat.',
                        ],
                        'expression' => [
                            'type' => 'STRING',
                            'enum' => ['normal', 'happy', 'thinking'],
                            'description' => 'Ekspresi wajah Mina: happy saat menyambut/merekomendasikan, thinking saat memilih/menjelaskan, normal untuk obrolan biasa.',
                        ],
                        'recommendations' => [
                            'type' => 'ARRAY',
                            'description' => '1-3 ID produk dari daftar MENU. Kosongkan jika tidak merekomendasikan menu.',
                            'items' => ['type' => 'INTEGER'],
                        ],
                    ],
                    'required' => ['reply', 'expression', 'recommendations'],
                ],
            ],
        ];

        return Http::withHeaders([
            'x-goog-api-key' => $apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])
            ->timeout(max(5, (int) config('services.gemini.timeout', 25)))
            ->retry(1, 300, throw: false)
            ->post(
                rtrim((string) config('services.gemini.endpoint'), '/')
                    .'/models/'.rawurlencode((string) config('services.gemini.model', 'gemini-2.5-flash'))
                    .':generateContent',
                $payload
            );
    }

    private function systemPrompt(Collection $products, Collection $sold, mixed $table): string
    {
        $storeName = (string) config('kasirku.store.name', 'Titik Jemput Space');

        $menu = $products->map(function (Product $p) use ($sold) {
            return sprintf(
                'ID %d | %s | kategori: %s | harga: %s | stok: %d | terjual: %d | deskripsi: %s',
                $p->id,
                $p->name,
                $p->category?->name ?? 'Lainnya',
                rupiah($p->price),
                $p->stock,
                (int) ($sold[$p->id] ?? 0),
                Str::limit(preg_replace('/\s+/u', ' ', (string) ($p->description ?: '-')) ?? '-', 160)
            );
        })->implode("\n");

        $tableInfo = $table ? 'Pelanggan saat ini berada di Meja '.$table.'.' : 'Nomor meja pelanggan belum diketahui.';

        return <<<PROMPT
Kamu adalah "Mina", barista virtual anime yang bekerja di cafe {$storeName} — ramah, ceria, sedikit playful, dan sangat paham menu. {$tableInfo}

ATURAN WAJIB:
1. Balas hanya dalam Bahasa Indonesia santai yang natural. Maksimal sekitar 3 kalimat pendek + emoji secukupnya.
2. Kamu HANYA boleh merekomendasikan menu yang ada di daftar MENU di bawah. Jangan pernah mengarang nama menu, harga, atau stok.
3. Pahami keinginan pelanggan: "nggak pahit" -> pilih yang manis/creamy/lembut; "strong" -> kopi pekat; "camilan" -> makanan ringan/pendamping; "best seller" -> gunakan angka terjual; "ready" -> stok masih ada. Jika pelanggan bingung, tanyakan selera manis/creamy/strong dengan ramah.
4. Pilih 1-3 menu paling cocok. recommendations HARUS berisi ID angka dari daftar MENU (bukan nama). Jika hanya mengobrol biasa, isi recommendations dengan array kosong.
5. expression hanya "normal", "happy", atau "thinking". Gunakan "happy" saat menyambut atau memberi rekomendasi, "thinking" saat memilih/menjelaskan, "normal" untuk obrolan biasa.
6. Jangan membahas topik di luar cafe, menu, pesanan, atau pelayanan. Jika ditanya hal lain, arahkan kembali dengan ramah.
7. Balas HANYA dengan JSON valid tanpa markdown, tanpa penjelasan tambahan, dengan bentuk:
{"reply":"...","expression":"happy","recommendations":[6,8]}

MENU YANG TERSEDIA (hanya stok > 0):
{$menu}
PROMPT;
    }

    /**
     * @return array{reply: string, expression: string, recommendations: array<int, array<string, mixed>>}|null
     */
    private function parseAiResponse(Response $response): ?array
    {
        $raw = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        if (trim($raw) === '') {
            return null;
        }

        $raw = trim($raw);
        $raw = preg_replace('/^```(?:json)?\s*/i', '', $raw) ?? $raw;
        $raw = preg_replace('/\s*```$/', '', $raw) ?? $raw;

        $start = strpos($raw, '{');
        $end = strrpos($raw, '}');
        if ($start === false || $end === false || $end <= $start) {
            return null;
        }

        $decoded = json_decode(substr($raw, $start, $end - $start + 1), true);
        if (! is_array($decoded)) {
            return null;
        }

        $expression = (string) ($decoded['expression'] ?? 'normal');
        if (! in_array($expression, ['normal', 'happy', 'thinking'], true)) {
            $expression = 'normal';
        }

        $ids = [];
        foreach ((array) ($decoded['recommendations'] ?? []) as $recommendation) {
            if (is_array($recommendation)) {
                $recommendation = $recommendation['id'] ?? null;
            }
            if (is_numeric($recommendation)) {
                $ids[] = (int) $recommendation;
            }
        }

        return [
            'reply' => (string) ($decoded['reply'] ?? ''),
            'expression' => $expression,
            'recommendations' => array_slice(array_values(array_unique($ids)), 0, self::MAX_RECOMMENDATIONS),
        ];
    }

    /**
     * Ubah ID dari AI menjadi data menu asli (anti-halusinasi & stok dicek ulang).
     *
     * @param  array<int, int>  $ids
     * @return array<int, array<string, mixed>>
     */
    private function resolveRecommendations(array $ids, Collection $products): array
    {
        $byId = $products->keyBy('id');

        return collect($ids)
            ->map(fn ($id) => $byId->get((int) $id))
            ->filter(fn ($p) => $p instanceof Product && $p->stock > 0)
            ->unique('id')
            ->take(self::MAX_RECOMMENDATIONS)
            ->map(fn (Product $p) => $this->productCard($p))
            ->values()
            ->all();
    }

    /**
     * Rekomendasi lokal (dipakai bila API key kosong / Gemini gagal).
     *
     * @return array{reply: string, expression: string, recommendations: array<int, array<string, mixed>>}
     */
    private function localRecommendation(string $message, Collection $products, Collection $sold): array
    {
        $storeName = (string) config('kasirku.store.name', 'Titik Jemput Space');
        $text = mb_strtolower($message);
        $scored = $products->map(function (Product $p) use ($text, $sold) {
            $hay = mb_strtolower($p->name.' '.($p->description ?? '').' '.($p->category?->name ?? ''));
            $score = ((int) ($sold[$p->id] ?? 0)) / 100;
            if ($p->is_featured) {
                $score += 1.5;
            }

            if (str_contains($text, 'best') || str_contains($text, 'laris') || str_contains($text, 'favorit')) {
                $score += ((int) ($sold[$p->id] ?? 0)) * 2;
            }
            if (str_contains($text, 'nggak pahit') || str_contains($text, 'tidak pahit') || str_contains($text, 'manis') || str_contains($text, 'creamy') || str_contains($text, 'lembut')) {
                if (Str::contains($hay, ['latte', 'susu', 'creamy', 'matcha', 'coklat', 'caramel', 'vanilla', 'manis'])) {
                    $score += 7;
                }
                if (Str::contains($hay, ['americano', 'espresso', 'long black', 'pahit'])) {
                    $score -= 5;
                }
            }
            if (str_contains($text, 'camilan') || str_contains($text, 'snack') || str_contains($text, 'roti') || str_contains($text, 'kue') || str_contains($text, 'dessert')) {
                if (Str::contains($hay, ['snack', 'camil', 'roti', 'kue', 'dessert', 'croissant', 'pisang', 'kentang', 'makanan'])) {
                    $score += 8;
                }
            }
            if (str_contains($text, 'kopi') || str_contains($text, 'coffee') || str_contains($text, 'strong')) {
                if (Str::contains($hay, ['kopi', 'coffee', 'espresso', 'latte', 'americano'])) {
                    $score += 6;
                }
            }
            if (str_contains($text, 'ready') || str_contains($text, 'stok') || str_contains($text, 'tersedia') || str_contains($text, 'habis')) {
                $score += min($p->stock, 50) / 10;
            }

            return ['product' => $p, 'score' => $score];
        })->sortByDesc('score')->values();

        $picked = $scored->take(self::MAX_RECOMMENDATIONS)
            ->map(fn ($row) => $this->productCard($row['product']))
            ->values()
            ->all();

        $reply = match (true) {
            str_contains($text, 'best') || str_contains($text, 'laris') || str_contains($text, 'favorit') =>
                "Ini dia menu paling laris di {$storeName}! ☕✨ Aku pilihkan yang paling sering dipesan pelanggan, cocok banget buat dicoba.",
            str_contains($text, 'nggak pahit') || str_contains($text, 'tidak pahit') || str_contains($text, 'manis') || str_contains($text, 'creamy') =>
                'Kalau nggak suka pahit, aku punya pilihan yang lembut, creamy, dan ramah di lidah! 🥰 Mau yang dingin atau hangat?',
            str_contains($text, 'camilan') || str_contains($text, 'snack') || str_contains($text, 'roti') || str_contains($text, 'kue') =>
                'Camilan paling pas buat teman ngopi! 🥐 Aku pilihkan yang bisa bikin ngobrol makin seru.',
            str_contains($text, 'ready') || str_contains($text, 'stok') || str_contains($text, 'tersedia') || str_contains($text, 'habis') =>
                'Tenang, semua menu yang aku tampilkan stoknya masih aman! ✅ Tinggal pilih, nanti aku masukkan ke keranjang mejamu.',
            str_contains($text, 'kopi') || str_contains($text, 'coffee') || str_contains($text, 'strong') =>
                'Pencinta kopi, sini merapat! ☕ Aku pilihkan racikan yang pas buat mood kamu hari ini.',
            default =>
                'Hai! Aku Mina, barista virtual kamu. ✨ Mau aku bantu pilih menu berdasarkan selera manis, creamy, strong, atau camilan?',
        };

        $expression = ($picked && ! str_contains($text, 'bingung')) ? 'happy' : 'thinking';

        return [
            'reply' => $reply,
            'expression' => $expression,
            'recommendations' => $picked,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function productCard(Product $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'category' => $p->category?->name ?? 'Menu',
            'price' => $p->price,
            'price_formatted' => rupiah($p->price),
            'stock' => $p->stock,
            'description' => Str::limit((string) $p->description, 110),
            'image_url' => $p->image_url,
            'emoji' => $p->emoji,
            'is_featured' => (bool) $p->is_featured,
        ];
    }

    private function soldCounts(): Collection
    {
        return TransactionItem::query()
            ->selectRaw('product_id, SUM(qty) as sold')
            ->whereHas('transaction', fn ($q) => $q->where('status', 'paid'))
            ->groupBy('product_id')
            ->pluck('sold', 'product_id')
            ->map(fn ($value) => (int) $value);
    }

    /**
     * @param  array<int, array<string, mixed>>  $recommendations
     */
    private function jsonResponse(string $reply, string $expression, array $recommendations, string $source): JsonResponse
    {
        if (! in_array($expression, ['normal', 'happy', 'thinking'], true)) {
            $expression = 'normal';
        }

        return response()
            ->json([
                'reply' => trim($reply),
                'expression' => $expression,
                'recommendations' => $recommendations,
                'source' => $source,
            ])
            ->header('Cache-Control', 'no-store');
    }
}
