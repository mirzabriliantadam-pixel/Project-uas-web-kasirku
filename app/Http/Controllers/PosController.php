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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(): View
    {
        $products = Product::active()->with('category')->orderBy('name')->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'sku' => $p->sku,
                'name' => $p->name,
                'price' => $p->price,
                'stock' => $p->stock,
                'min' => $p->min_stock,
                'unit' => $p->unit,
                'category_id' => $p->category_id,
                'category' => $p->category?->name ?? 'Lainnya',
            ])->values();

        return view('pos.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Proses pembayaran di kasir. Semua harga & stok dihitung ulang di server (klien tidak dipercaya). */
    public function checkout(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:9999'],
            'discount_type' => ['nullable', 'in:nominal,percent'],
            'discount_value' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'payment_method' => ['required', 'in:cash,qris,transfer,ewallet'],
            'paid' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ]);

        try {
            $trx = DB::transaction(function () use ($data) {
                $qtyById = collect($data['items'])->groupBy('id')->map(fn ($rows) => (int) $rows->sum('qty'));

                $products = Product::active()->whereIn('id', $qtyById->keys())->lockForUpdate()->get()->keyBy('id');
                if ($products->count() !== $qtyById->count()) {
                    throw new CheckoutException('Ada produk yang sudah tidak tersedia. Muat ulang halaman kasir.');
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

                $value = (int) ($data['discount_value'] ?? 0);
                $discount = match ($data['discount_type'] ?? null) {
                    'percent' => (int) round($subtotal * min(100, $value) / 100),
                    'nominal' => min($subtotal, $value),
                    default => 0,
                };
                $total = $subtotal - $discount;

                if ($data['payment_method'] === 'cash') {
                    $paid = (int) ($data['paid'] ?? 0);
                    if ($paid < $total) {
                        throw new CheckoutException('Uang yang diterima kurang dari total belanja.');
                    }
                } else {
                    $paid = $total; // QRIS / transfer / e-wallet dibayar pas
                }

                $trx = Transaction::create([
                    'invoice_no' => Transaction::nextInvoiceNo(),
                    'user_id' => auth()->id(),
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'total' => $total,
                    'profit' => $total - $cost,
                    'payment_method' => $data['payment_method'],
                    'paid' => $paid,
                    'change_amount' => $paid - $total,
                    'status' => 'paid',
                    'order_type' => 'kasir',
                    'order_status' => 'done',
                    'confirmed_at' => now(),
                    'confirmed_by' => auth()->id(),
                    'completed_at' => now(),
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

                ActivityLog::record('SALE', $trx->invoice_no.' — '.rupiah($total));

                return $trx;
            });
        } catch (CheckoutException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'stocks' => $this->stocks(),
            ], 422);
        }

        $trx->load(['items', 'user']);

        return response()->json([
            'message' => 'Transaksi berhasil.',
            'invoice' => $trx->invoice_no,
            'receipt_html' => view('partials.receipt', ['trx' => $trx])->render(),
            'stocks' => $this->stocks(),
        ]);
    }

    /** @return array<int,int> id produk => stok terbaru */
    private function stocks(): array
    {
        return Product::active()->pluck('stock', 'id')->all();
    }
}
