<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Support\DateRange;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $requested = $request->query('period');
        $period = is_string($requested) && array_key_exists($requested, DateRange::LABELS)
            ? $requested
            : 'today';
        [$from, $to] = DateRange::resolve($period);

        // KPI periode terpilih (hanya transaksi yang sudah lunas)
        $stats = Transaction::paid()->betweenDates($from, $to)
            ->selectRaw('COUNT(*) AS trx, COALESCE(SUM(total), 0) AS omzet, COALESCE(SUM(profit), 0) AS laba')
            ->first();
        $trxCount = (int) $stats->trx;
        $omzet = (int) $stats->omzet;
        $laba = (int) $stats->laba;
        $average = $trxCount > 0 ? (int) round($omzet / $trxCount) : 0;

        // Ringkasan pesanan berjalan (self-order)
        $pendingCount = Transaction::where('order_status', 'pending')->count();
        $confirmedCount = Transaction::where('order_status', 'confirmed')->count();
        $processingCount = Transaction::where('order_status', 'processing')->count();
        $activeOrderCount = $pendingCount + $confirmedCount + $processingCount;
        $todaySelfOrders = Transaction::selfOrder()->whereDate('created_at', Carbon::today())->count();

        $activeOrders = Transaction::with('items')
            ->activeOrders()
            ->orderByRaw("CASE order_status WHEN 'pending' THEN 0 WHEN 'confirmed' THEN 1 ELSE 2 END")
            ->latest()->latest('id')
            ->limit(6)->get();

        // Grafik omzet 7 hari terakhir (selalu tetap, tidak ikut filter periode)
        $start = Carbon::today()->subDays(6);
        $byDay = Transaction::paid()->where('created_at', '>=', $start->copy()->startOfDay())
            ->get(['created_at', 'total'])
            ->groupBy(fn ($t) => $t->created_at->toDateString())
            ->map->sum('total');

        $chart = collect(range(0, 6))->map(function ($i) use ($start, $byDay) {
            $day = $start->copy()->addDays($i);

            return [
                'label' => $day->translatedFormat('D'),
                'date' => $day->translatedFormat('d M'),
                'total' => (int) ($byDay[$day->toDateString()] ?? 0),
                'today' => $day->isToday(),
            ];
        });
        $chartMax = max(1, $chart->max('total'));

        // Rincian metode pembayaran pada periode terpilih
        $methods = Transaction::paid()->betweenDates($from, $to)
            ->selectRaw('payment_method, COUNT(*) AS trx, SUM(total) AS total')
            ->groupBy('payment_method')->orderByDesc('total')->get();

        // Produk terlaris
        $top = TransactionItem::query()
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->where('transactions.status', 'paid')
            ->when($from, fn ($q) => $q->where('transactions.created_at', '>=', $from.' 00:00:00'))
            ->when($to, fn ($q) => $q->where('transactions.created_at', '<=', $to.' 23:59:59'))
            ->selectRaw('transaction_items.name AS name, SUM(transaction_items.qty) AS qty, SUM(transaction_items.subtotal) AS revenue')
            ->groupBy('transaction_items.name')
            ->orderByDesc('qty')->limit(5)->get();

        $lowStockCount = Product::active()->needsRestock()->count();
        $lowStock = Product::active()->needsRestock()->orderBy('stock')->limit(6)->get();
        $recent = Transaction::with('user')->latest()->latest('id')->limit(6)->get();

        return view('dashboard.index', [
            'period' => $period,
            'periods' => DateRange::LABELS,
            'omzet' => $omzet,
            'laba' => $laba,
            'trxCount' => $trxCount,
            'average' => $average,
            'chart' => $chart,
            'chartMax' => $chartMax,
            'methods' => $methods,
            'top' => $top,
            'topMax' => max(1, (int) $top->max('qty')),
            'lowStock' => $lowStock,
            'lowStockCount' => $lowStockCount,
            'recent' => $recent,
            'activeOrders' => $activeOrders,
            'activeOrderCount' => $activeOrderCount,
            'pendingCount' => $pendingCount,
            'confirmedCount' => $confirmedCount,
            'processingCount' => $processingCount,
            'todaySelfOrders' => $todaySelfOrders,
        ]);
    }
}
