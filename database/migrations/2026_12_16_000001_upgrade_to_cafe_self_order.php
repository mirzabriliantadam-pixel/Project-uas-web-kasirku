<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi aditif: mengubah KasirKu menjadi sistem pemesanan cafe (self-order).
 * Tidak menghapus/mengubah data lama — semua kolom baru punya nilai default yang aman.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            if (! Schema::hasColumn('categories', 'icon')) {
                $table->string('icon', 16)->nullable();
            }
            if (! Schema::hasColumn('categories', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0);
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'image')) {
                $table->string('image')->nullable();
            }
            if (! Schema::hasColumn('products', 'description')) {
                $table->string('description', 255)->nullable();
            }
            if (! Schema::hasColumn('products', 'is_featured')) {
                $table->boolean('is_featured')->default(false);
            }
        });

        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'table_number')) {
                $table->string('table_number', 10)->nullable();
            }
            if (! Schema::hasColumn('transactions', 'customer_name')) {
                $table->string('customer_name', 60)->nullable();
            }
            if (! Schema::hasColumn('transactions', 'order_notes')) {
                $table->text('order_notes')->nullable();
            }
            if (! Schema::hasColumn('transactions', 'order_type')) {
                // kasir = transaksi POS lama, self = pesanan pelanggan via scan QR
                $table->string('order_type', 12)->default('kasir');
            }
            if (! Schema::hasColumn('transactions', 'order_status')) {
                // pending | confirmed | processing | done | cancelled
                // Data lama otomatis dianggap 'done' (sudah selesai).
                $table->string('order_status', 16)->default('done');
            }
            if (! Schema::hasColumn('transactions', 'confirmed_at')) {
                $table->timestamp('confirmed_at')->nullable();
            }
            if (! Schema::hasColumn('transactions', 'completed_at')) {
                $table->timestamp('completed_at')->nullable();
            }
            if (! Schema::hasColumn('transactions', 'confirmed_by')) {
                $table->unsignedBigInteger('confirmed_by')->nullable();
            }
        });

        // Index dibuat terpisah agar kompatibel dengan SQLite & MySQL.
        try {
            Schema::table('transactions', function (Blueprint $table) {
                $table->index(['order_status', 'created_at'], 'trx_order_status_created_idx');
            });
        } catch (\Throwable) {
            // index sudah ada
        }

        try {
            Schema::table('transactions', function (Blueprint $table) {
                $table->index('table_number', 'trx_table_number_idx');
            });
        } catch (\Throwable) {
            // index sudah ada
        }
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            foreach (['table_number', 'customer_name', 'order_notes', 'order_type', 'order_status', 'confirmed_at', 'completed_at', 'confirmed_by'] as $col) {
                if (Schema::hasColumn('transactions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('products', function (Blueprint $table) {
            foreach (['image', 'description', 'is_featured'] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('categories', function (Blueprint $table) {
            foreach (['icon', 'sort_order'] as $col) {
                if (Schema::hasColumn('categories', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
