<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutException;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Support\DateRange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$filters, $from, $to] = $this->filters($request);

        $summary = $this->query($filters, $from, $to)->paid()
            ->selectRaw('COUNT(*) AS trx, COALESCE(SUM(total), 0) AS omzet, COALESCE(SUM(profit), 0) AS laba, COALESCE(SUM(discount), 0) AS diskon')
            ->first();

        $voidCount = $this->query($filters, $from, $to)->where('status', 'void')->count();
        $pendingCount = $this->query($filters, $from, $to)->where('status', 'pending')->count();

        $transactions = $this->query($filters, $from, $to)
            ->when($filters['status'], fn ($q, $s) => $q->where('status', $s))
            ->with(['user', 'items'])
            ->latest()->latest('id')
            ->paginate(15)->withQueryString();

        return view('reports.index', [
            'transactions' => $transactions,
            'filters' => $filters + ['from' => $from, 'to' => $to],
            'summary' => $summary,
            'voidCount' => $voidCount,
            'pendingCount' => $pendingCount,
            'methods' => config('kasirku.payment_methods'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$filters, $from, $to] = $this->filters($request);
        $showProfit = $request->user()->isAdmin();
        $filename = 'laporan-penjualan-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters, $from, $to, $showProfit) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8

            $head = ['No. Nota', 'Waktu', 'Meja', 'Pelanggan', 'Tipe', 'Kasir', 'Jumlah Item', 'Subtotal', 'Diskon', 'Total'];
            if ($showProfit) {
                $head[] = 'Laba';
            }
            array_push($head, 'Metode', 'Status Bayar', 'Status Pesanan');
            fputcsv($out, $head, ';');

            $this->query($filters, $from, $to)
                ->when($filters['status'], fn ($q, $s) => $q->where('status', $s))
                ->with(['user', 'items'])
                ->chunkById(200, function ($rows) use ($out, $showProfit) {
                    foreach ($rows as $t) {
                        $line = [
                            $t->invoice_no, $t->created_at->format('Y-m-d H:i'),
                            $t->table_number ?: '-', $t->customer_name ?: '-',
                            $t->is_self_order ? 'Self Order' : 'Kasir',
                            $t->user?->name ?? '-',
                            $t->items->sum('qty'), $t->subtotal, $t->discount, $t->total,
                        ];
                        if ($showProfit) {
                            $line[] = $t->profit;
                        }
                        array_push($line, $t->method_label, $t->payment_status_label, $t->order_status_label);
                        // Cegah CSV/formula injection saat file dibuka di Excel/Spreadsheet.
                        $line = array_map(fn ($value) => $this->csvSafe($value), $line);
                        fputcsv($out, $line, ';');
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Netralkan sel teks yang bisa ditafsirkan sebagai formula oleh aplikasi spreadsheet. */
    private function csvSafe(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        $trimmed = ltrim($value);
        $dangerous = ['=', '+', '-', '@'];

        if (in_array($trimmed[0] ?? '', $dangerous, true) || in_array($value[0], ["\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /** Detail nota. ?partial=1 hanya mengembalikan potongan HTML untuk modal. */
    public function show(Request $request, Transaction $transaction): View
    {
        $transaction->load(['items', 'user', 'voidedBy', 'confirmedBy']);

        return $request->boolean('partial')
            ? view('partials.receipt', ['trx' => $transaction])
            : view('reports.nota', ['trx' => $transaction]);
    }

    /** Batalkan transaksi dan kembalikan stok (admin). */
    public function void(Request $request, Transaction $transaction): RedirectResponse
    {
        $validator = Validator::make(
            $request->all(),
            ['reason' => ['required', 'string', 'max:200']],
            [],
            ['reason' => 'alasan pembatalan']
        );

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first());
        }

        $data = $validator->validated();

        try {
            DB::transaction(function () use ($transaction, $data, $request) {
                $trx = Transaction::lockForUpdate()->with('items')->findOrFail($transaction->id);

                if ($trx->is_void) {
                    throw new CheckoutException('Transaksi ini sudah dibatalkan.');
                }

                foreach ($trx->items as $item) {
                    $product = $item->product_id ? Product::withTrashed()->lockForUpdate()->find($item->product_id) : null;
                    if ($product) {
                        $product->update(['stock' => $product->stock + $item->qty]);
                        StockMovement::record($product, 'void', $item->qty, 'Batal '.$trx->invoice_no);
                    }
                }

                $trx->update([
                    'status' => 'void',
                    'order_status' => 'cancelled',
                    'voided_at' => now(),
                    'voided_by' => $request->user()->id,
                    'void_reason' => $data['reason'],
                ]);

                ActivityLog::record('SALE_VOID', $trx->invoice_no.' — '.$data['reason']);
            });
        } catch (CheckoutException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Transaksi {$transaction->invoice_no} dibatalkan, stok dikembalikan.");
    }

    /** @return array{0: array, 1: ?string, 2: ?string} */
    private function filters(Request $request): array
    {
        $str = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';

        $period = $str('period');
        $from = $str('from') ?: null;
        $to = $str('to') ?: null;

        if (! $from && ! $to && ! array_key_exists($period, DateRange::LABELS)) {
            $period = 'today';
        }

        [$from, $to] = DateRange::resolve($period, $from, $to);

        $method = $str('method');
        $status = $str('status');
        $table = $str('table');

        return [[
            'period' => ($request->query('from') || $request->query('to')) ? '' : $period,
            'method' => array_key_exists($method, config('kasirku.payment_methods')) ? $method : '',
            'status' => in_array($status, ['paid', 'void', 'pending'], true) ? $status : '',
            'table' => ctype_digit($table) ? $table : '',
            'q' => $str('q'),
        ], $from, $to];
    }

    private function query(array $filters, ?string $from, ?string $to): Builder
    {
        return Transaction::query()
            ->betweenDates($from, $to)
            ->when($filters['method'], fn ($q, $m) => $q->where('payment_method', $m))
            ->when($filters['table'] !== '', fn ($q) => $q->where('table_number', $filters['table']))
            ->when($filters['q'], fn ($q, $s) => $q->where(function ($w) use ($s) {
                $w->where('invoice_no', 'like', '%'.$s.'%')
                    ->orWhere('table_number', 'like', '%'.$s.'%')
                    ->orWhere('customer_name', 'like', '%'.$s.'%');
            }));
    }
}
