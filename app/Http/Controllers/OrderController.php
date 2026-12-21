<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutException;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Manajemen pesanan masuk untuk admin & kasir.
 * Alur: pending (Menunggu Pembayaran) -> confirmed (Konfirmasi Bayar)
 *       -> processing (Dimasak/Dibuat) -> done (Selesai), atau cancelled.
 */
class OrderController extends Controller
{
    private const TABS = [
        'active' => 'Aktif',
        'pending' => 'Menunggu Bayar',
        'confirmed' => 'Dikonfirmasi',
        'processing' => 'Diproses',
        'done' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'all' => 'Semua',
    ];

    public function index(Request $request): View
    {
        $status = is_string($request->query('status')) && array_key_exists($request->query('status'), self::TABS)
            ? $request->query('status')
            : 'active';
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';

        $orders = Transaction::with(['items', 'user', 'confirmedBy'])
            ->when($status === 'active', fn ($query) => $query->activeOrders())
            ->when(! in_array($status, ['active', 'all'], true), fn ($query) => $query->where('order_status', $status))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('invoice_no', 'like', "%{$q}%")
                    ->orWhere('table_number', 'like', "%{$q}%")
                    ->orWhere('customer_name', 'like', "%{$q}%");
            }))
            ->orderByRaw("CASE order_status WHEN 'pending' THEN 0 WHEN 'confirmed' THEN 1 WHEN 'processing' THEN 2 ELSE 3 END")
            ->latest()->latest('id')
            ->paginate(12)->withQueryString();

        $counts = [
            'active' => Transaction::activeOrders()->count(),
            'pending' => Transaction::where('order_status', 'pending')->count(),
            'confirmed' => Transaction::where('order_status', 'confirmed')->count(),
            'processing' => Transaction::where('order_status', 'processing')->count(),
            'done' => Transaction::where('order_status', 'done')->count(),
            'cancelled' => Transaction::where('order_status', 'cancelled')->count(),
            'all' => Transaction::count(),
        ];

        return view('orders.index', [
            'orders' => $orders,
            'tabs' => self::TABS,
            'status' => $status,
            'counts' => $counts,
            'q' => $q,
            'isAdmin' => $request->user()->isAdmin(),
        ]);
    }

    /** Ubah status pesanan: confirm | process | done | cancel. */
    public function updateStatus(Request $request, Transaction $transaction): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:confirm,process,done,cancel'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            DB::transaction(function () use ($transaction, $data, $request) {
                $trx = Transaction::lockForUpdate()->with('items')->findOrFail($transaction->id);
                $action = $data['action'];

                if ($action === 'confirm') {
                    if ($trx->order_status !== 'pending') {
                        throw new CheckoutException('Pesanan ini tidak sedang menunggu pembayaran.');
                    }
                    $trx->update([
                        'order_status' => 'confirmed',
                        'status' => 'paid',
                        'paid' => $trx->total,
                        'change_amount' => 0,
                        'confirmed_at' => now(),
                        'confirmed_by' => $request->user()->id,
                    ]);
                    ActivityLog::record('ORDER_CONFIRM', "{$trx->invoice_no} ({$trx->table_label}) • ".rupiah($trx->total));
                    $msg = "Pembayaran pesanan {$trx->invoice_no} dikonfirmasi.";
                } elseif ($action === 'process') {
                    if ($trx->order_status !== 'confirmed') {
                        throw new CheckoutException('Hanya pesanan yang sudah dikonfirmasi pembayarannya yang bisa diproses.');
                    }
                    $trx->update(['order_status' => 'processing']);
                    ActivityLog::record('ORDER_PROCESS', "{$trx->invoice_no} ({$trx->table_label}) mulai diproses");
                    $msg = "Pesanan {$trx->invoice_no} mulai diproses.";
                } elseif ($action === 'done') {
                    if ($trx->order_status !== 'processing') {
                        throw new CheckoutException('Hanya pesanan yang sedang diproses yang bisa ditandai selesai.');
                    }
                    $trx->update(['order_status' => 'done', 'completed_at' => now()]);
                    ActivityLog::record('ORDER_DONE', "{$trx->invoice_no} ({$trx->table_label}) selesai");
                    $msg = "Pesanan {$trx->invoice_no} selesai.";
                } else { // cancel
                    if (! in_array($trx->order_status, ['pending', 'confirmed', 'processing'], true)) {
                        throw new CheckoutException('Pesanan ini sudah selesai atau sudah dibatalkan.');
                    }
                    $reason = trim((string) ($data['reason'] ?? '')) ?: 'Dibatalkan oleh staf';

                    foreach ($trx->items as $item) {
                        $product = $item->product_id
                            ? Product::withTrashed()->lockForUpdate()->find($item->product_id)
                            : null;
                        if ($product) {
                            $product->update(['stock' => $product->stock + $item->qty]);
                            StockMovement::record($product, 'void', $item->qty, 'Batal '.$trx->invoice_no);
                        }
                    }

                    $trx->update([
                        'order_status' => 'cancelled',
                        'status' => 'void',
                        'voided_at' => now(),
                        'voided_by' => $request->user()->id,
                        'void_reason' => $reason,
                    ]);
                    ActivityLog::record('ORDER_CANCEL', "{$trx->invoice_no} ({$trx->table_label}) — {$reason}");
                    $msg = "Pesanan {$trx->invoice_no} dibatalkan, stok dikembalikan.";
                }
            });
        } catch (CheckoutException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $msg ?? 'Status pesanan diperbarui.');
    }
}
