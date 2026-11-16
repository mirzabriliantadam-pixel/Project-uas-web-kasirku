<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Model::unguard();
        mt_srand(2026); // data demo selalu sama setiap di-seed

        /* ---------- Akun ---------- */
        $admin = User::create(['name' => 'Administrator', 'username' => 'admin', 'password' => 'admin12345', 'role' => 'admin']);
        $kasir = User::create(['name' => 'Budi Santoso', 'username' => 'kasir', 'password' => 'kasir12345', 'role' => 'kasir']);
        ActivityLog::record('ADMIN_BOOTSTRAP', 'admin', $admin->id);

        /* ---------- Kategori ---------- */
        $cat = [];
        foreach (['Makanan', 'Minuman', 'Snack', 'Lainnya'] as $name) {
            $cat[$name] = Category::create(['name' => $name])->id;
        }

        /* ---------- Produk: [sku, nama, kategori, modal, jual, stok akhir, min] ---------- */
        $rows = [
            ['MKN-001', 'Nasi Goreng Spesial', 'Makanan', 12000, 20000, 25, 5],
            ['MKN-002', 'Mie Ayam', 'Makanan', 9000, 15000, 20, 5],
            ['MKN-003', 'Ayam Geprek', 'Makanan', 11000, 18000, 3, 5],
            ['MKN-004', 'Roti Bakar Coklat', 'Makanan', 6000, 12000, 14, 5],
            ['MNM-001', 'Es Teh Manis', 'Minuman', 1500, 5000, 40, 10],
            ['MNM-002', 'Kopi Susu', 'Minuman', 5000, 12000, 30, 8],
            ['MNM-003', 'Jus Jeruk', 'Minuman', 4000, 10000, 4, 5],
            ['MNM-004', 'Matcha Latte', 'Minuman', 8000, 16000, 0, 5],
            ['MNM-005', 'Air Mineral 600ml', 'Minuman', 2000, 4000, 48, 12],
            ['SNK-001', 'Keripik Singkong', 'Snack', 4000, 8000, 18, 5],
            ['SNK-002', 'Pisang Goreng', 'Snack', 3000, 7000, 12, 5],
            ['SNK-003', 'Sosis Bakar', 'Snack', 4500, 9000, 16, 5],
        ];

        $products = [];
        foreach ($rows as [$sku, $name, $c, $cost, $price, $stock, $min]) {
            $products[] = Product::create([
                'category_id' => $cat[$c], 'sku' => $sku, 'name' => $name,
                'cost_price' => $cost, 'price' => $price, 'stock' => $stock,
                'min_stock' => $min, 'unit' => 'pcs', 'is_active' => true,
            ]);
        }

        /* ---------- Rencana penjualan 14 hari terakhir ---------- */
        $now = Carbon::now();
        $plan = [];
        for ($d = 13; $d >= 0; $d--) {
            $count = $d === 0 ? mt_rand(3, 5) : mt_rand(5, 11);
            for ($i = 0; $i < $count; $i++) {
                $time = Carbon::today()->subDays($d)->setTime(mt_rand(8, 20), mt_rand(0, 59), mt_rand(0, 59));
                if ($time->greaterThan($now)) {
                    $time = $now->copy()->subMinutes(($i + 1) * mt_rand(7, 25));
                }
                $picked = $products;
                shuffle($picked);
                $picked = array_slice($picked, 0, mt_rand(1, 4));
                $items = array_map(fn ($p) => ['p' => $p, 'qty' => mt_rand(1, 3)], $picked);
                $method = ['cash', 'cash', 'cash', 'cash', 'cash', 'cash', 'qris', 'qris', 'qris', 'transfer'][mt_rand(0, 9)];
                $plan[] = ['time' => $time, 'items' => $items, 'method' => $method, 'void' => false];
            }
        }
        usort($plan, fn ($a, $b) => $a['time']->timestamp <=> $b['time']->timestamp);
        $plan[count($plan) - 20]['void'] = true; // satu nota dibatalkan sebagai contoh

        /* ---------- Stok awal = stok akhir + total terjual (yang tidak dibatalkan) ---------- */
        $sold = [];
        foreach ($plan as $t) {
            if ($t['void']) {
                continue;
            }
            foreach ($t['items'] as $it) {
                $sold[$it['p']->id] = ($sold[$it['p']->id] ?? 0) + $it['qty'];
            }
        }
        $running = [];
        $start = Carbon::today()->subDays(14)->setTime(7, 0);
        foreach ($products as $p) {
            $initial = $p->stock + ($sold[$p->id] ?? 0);
            $running[$p->id] = $initial;
            StockMovement::create([
                'product_id' => $p->id, 'user_id' => $admin->id, 'type' => 'in', 'qty' => $initial,
                'stock_after' => $initial, 'note' => 'Stok awal', 'created_at' => $start, 'updated_at' => $start,
            ]);
        }

        /* ---------- Buat transaksi ---------- */
        $seq = [];
        foreach ($plan as $t) {
            $day = $t['time']->format('Ymd');
            $seq[$day] = ($seq[$day] ?? 0) + 1;

            $subtotal = 0;
            $cost = 0;
            foreach ($t['items'] as $it) {
                $subtotal += $it['p']->price * $it['qty'];
                $cost += $it['p']->cost_price * $it['qty'];
            }
            $discount = mt_rand(1, 100) <= 8 ? (int) (round($subtotal * 0.05 / 500) * 500) : 0;
            $total = $subtotal - $discount;
            $paid = $t['method'] === 'cash' ? (int) (ceil($total / 5000) * 5000) : $total;

            $trx = Transaction::create([
                'invoice_no' => 'INV-'.$day.'-'.str_pad((string) $seq[$day], 4, '0', STR_PAD_LEFT),
                'user_id' => mt_rand(0, 2) ? $kasir->id : $admin->id,
                'subtotal' => $subtotal, 'discount' => $discount, 'total' => $total,
                'profit' => $total - $cost, 'payment_method' => $t['method'],
                'paid' => $paid, 'change_amount' => $paid - $total,
                'status' => $t['void'] ? 'void' : 'paid',
                'voided_at' => $t['void'] ? $t['time']->copy()->addMinutes(5) : null,
                'voided_by' => $t['void'] ? $admin->id : null,
                'void_reason' => $t['void'] ? 'Pelanggan membatalkan pesanan' : null,
                'created_at' => $t['time'], 'updated_at' => $t['time'],
            ]);

            foreach ($t['items'] as $it) {
                $p = $it['p'];
                TransactionItem::create([
                    'transaction_id' => $trx->id, 'product_id' => $p->id, 'name' => $p->name, 'sku' => $p->sku,
                    'qty' => $it['qty'], 'cost_price' => $p->cost_price, 'price' => $p->price,
                    'subtotal' => $p->price * $it['qty'], 'created_at' => $t['time'], 'updated_at' => $t['time'],
                ]);

                $running[$p->id] -= $it['qty'];
                StockMovement::create([
                    'product_id' => $p->id, 'user_id' => $trx->user_id, 'type' => 'sale', 'qty' => -$it['qty'],
                    'stock_after' => $running[$p->id], 'note' => $trx->invoice_no,
                    'created_at' => $t['time'], 'updated_at' => $t['time'],
                ]);

                if ($t['void']) {
                    $running[$p->id] += $it['qty'];
                    $at = $t['time']->copy()->addMinutes(5);
                    StockMovement::create([
                        'product_id' => $p->id, 'user_id' => $admin->id, 'type' => 'void', 'qty' => $it['qty'],
                        'stock_after' => $running[$p->id], 'note' => 'Batal '.$trx->invoice_no,
                        'created_at' => $at, 'updated_at' => $at,
                    ]);
                }
            }
        }

        Model::reguard();
    }
}
