<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutException;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Alur pemesanan mandiri pelanggan (self-order) lewat scan QR meja — tanpa login.
 * Nomor meja dikunci di session setelah pelanggan membuka /meja/{nomor} atau /order?meja={nomor}.
 */
class CustomerController extends Controller
{
    private const SESSION_KEY = 'order.table';

    /** Halaman utama langsung menuju login staf (dashboard bila sudah masuk). */
    public function home(): RedirectResponse
    {
        return auth()->check()
            ? redirect()->route('dashboard')
            : redirect()->route('login');
    }

    /** Halaman pilih nomor meja — dipakai untuk "Ganti Meja" dan tautan QR pelanggan. */
    public function chooseTable(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        return view('customer.home', [
            'maxTables' => $this->maxTables(),
            'store' => config('kasirku.store'),
        ]);
    }

    /** /order?meja=1 — set meja dari query lalu arahkan ke menu. */
    public function order(Request $request): RedirectResponse
    {
        $max = $this->maxTables();
        $data = $request->validateWithBag('table', [
            'meja' => ['required', 'integer', 'min:1', 'max:'.$max],
        ], [
            'meja.required' => 'Silakan masukkan nomor meja Anda.',
            'meja.integer' => 'Nomor meja harus berupa angka.',
            'meja.min' => 'Nomor meja minimal 1.',
            'meja.max' => "Nomor meja maksimal {$max}.",
        ], ['meja' => 'nomor meja']);

        session([self::SESSION_KEY => (int) $data['meja']]);

        return redirect()->route('customer.menu');
    }

    /** /meja/{nomor} — target QR code di meja. */
    public function table(int $table): RedirectResponse
    {
        if ($table < 1 || $table > $this->maxTables()) {
            return redirect()->route('customer.chooseTable')->with('error', 'Nomor meja tidak valid.');
        }

        session([self::SESSION_KEY => $table]);

        return redirect()->route('customer.menu');
    }

    /** Ganti meja: lepas kunci meja di session lalu kembali ke halaman pilih meja. */
    public function changeTable(): RedirectResponse
    {
        session()->forget(self::SESSION_KEY);

        return redirect()->route('customer.chooseTable');
    }

    public function menu(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        $table = session(self::SESSION_KEY);
        if (! $table) {
            return redirect()->route('customer.chooseTable')->with('error', 'Pilih nomor meja terlebih dahulu sebelum memesan.');
        }

        $products = Product::active()->with('category')->orderBy('name')->get();

        $categories = Category::withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')->orderBy('name')->get()
            ->filter(fn (Category $c) => $c->products_count > 0)->values();

        return view('customer.menu', [
            'table' => (int) $table,
            'products' => $products,
            'categories' => $categories,
            'paymentMethods' => config('kasirku.customer_payment_methods'),
            'store' => config('kasirku.store'),
        ]);
    }

    /** Checkout pesanan mandiri. Harga & stok selalu dihitung ulang di server. */
    public function checkout(Request $request): JsonResponse
    {
        $table = session(self::SESSION_KEY);
        if (! $table) {
            return response()->json(['message' => 'Nomor meja tidak ditemukan. Silakan scan ulang QR meja Anda.'], 422);
        }

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
            'payment_method' => ['required', Rule::in(array_keys(config('kasirku.customer_payment_methods')))],
            'customer_name' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'items.required' => 'Keranjang masih kosong. Pilih menu dulu, ya.',
            'payment_method.required' => 'Pilih metode pembayaran.',
        ]);

        try {
            $trx = DB::transaction(function () use ($data, $table) {
                $qtyById = collect($data['items'])->groupBy('id')->map(fn ($rows) => (int) $rows->sum('qty'));

                $products = Product::active()->whereIn('id', $qtyById->keys())->lockForUpdate()->get()->keyBy('id');
                if ($products->count() !== $qtyById->count()) {
                    throw new CheckoutException('Ada menu yang sudah tidak tersedia. Silakan muat ulang halaman menu.');
                }

                $subtotal = 0;
                $cost = 0;
                foreach ($qtyById as $id => $qty) {
                    $p = $products[$id];
                    if ($p->stock < $qty) {
                        throw new CheckoutException("Stok \"{$p->name}\" tidak cukup (sisa {$p->stock}).");
                    }
                    $subtotal += $p->price * $qty;
                    $cost += $p->cost_price * $qty;
                }

                $trx = Transaction::create([
                    'invoice_no' => Transaction::nextInvoiceNo(),
                    'user_id' => null,
                    'subtotal' => $subtotal,
                    'discount' => 0,
                    'total' => $subtotal,
                    'profit' => $subtotal - $cost,
                    'payment_method' => $data['payment_method'],
                    'paid' => 0,
                    'change_amount' => 0,
                    'status' => 'pending',
                    'table_number' => (string) $table,
                    'customer_name' => $data['customer_name'] ?? null,
                    'order_notes' => $data['notes'] ?? null,
                    'order_type' => 'self',
                    'order_status' => 'pending',
                ]);

                foreach ($qtyById as $id => $qty) {
                    $p = $products[$id];

                    TransactionItem::create([
                        'transaction_id' => $trx->id,
                        'product_id' => $p->id,
                        'name' => $p->name,
                        'sku' => $p->sku,
                        'qty' => $qty,
                        'cost_price' => $p->cost_price,
                        'price' => $p->price,
                        'subtotal' => $p->price * $qty,
                    ]);

                    $p->decrement('stock', $qty);
                    StockMovement::record($p->refresh(), 'sale', -$qty, $trx->invoice_no);
                }

                ActivityLog::record('ORDER_NEW', "Meja {$table} • {$trx->invoice_no} • ".rupiah($subtotal));

                return $trx;
            });
        } catch (CheckoutException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'stocks' => $this->stocks(),
            ], 422);
        }

        return response()->json([
            'message' => 'Pesanan berhasil dibuat.',
            'invoice' => $trx->invoice_no,
            'redirect_url' => route('customer.status', ['transaction' => $trx->invoice_no]),
            'stocks' => $this->stocks(),
        ]);
    }

    /** Halaman struk / status pesanan real-time untuk pelanggan. */
    public function status(Transaction $transaction): Response
    {
        $transaction->load('items');

        return response()->view('customer.status', [
            'trx' => $transaction,
            'store' => config('kasirku.store'),
            'paymentMethods' => config('kasirku.customer_payment_methods'),
        ])->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** Endpoint polling status pesanan (JSON). */
    public function statusJson(Transaction $transaction): JsonResponse
    {
        return response()->json([
            'invoice_no' => $transaction->invoice_no,
            'order_status' => $transaction->order_status,
            'order_status_label' => $transaction->order_status_label,
            'order_status_badge' => $transaction->order_status_badge,
            'payment_status' => $transaction->status,
            'payment_status_label' => $transaction->payment_status_label,
            'confirmed_at' => $transaction->confirmed_at?->toIso8601String(),
            'completed_at' => $transaction->completed_at?->toIso8601String(),
            'updated_at' => $transaction->updated_at?->toIso8601String(),
        ])->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** Form lacak pesanan berdasarkan nomor nota. */
    public function track(Request $request): RedirectResponse
    {
        $invoice = strtoupper(trim((string) $request->query('invoice', '')));
        if ($invoice === '') {
            return redirect()->route('customer.chooseTable')->with('error', 'Masukkan nomor pesanan / nota untuk dilacak.');
        }

        if (! preg_match('/^[A-Z0-9-]{1,40}$/', $invoice)) {
            return redirect()->route('customer.chooseTable')->with('error', 'Format nomor pesanan tidak valid.');
        }

        $trx = Transaction::where('invoice_no', $invoice)->first();
        if (! $trx) {
            return redirect()->route('customer.chooseTable')->with('error', "Pesanan dengan nomor {$invoice} tidak ditemukan.");
        }

        return redirect()->route('customer.status', ['transaction' => $trx->invoice_no]);
    }

    private function maxTables(): int
    {
        return max(1, (int) config('kasirku.max_tables', 20));
    }

    /** @return array<int,int> id produk => stok terbaru */
    private function stocks(): array
    {
        return Product::active()->pluck('stock', 'id')->all();
    }
}
