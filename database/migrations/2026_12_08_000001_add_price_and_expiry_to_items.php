<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            // Harga beli terakhir per satuan, dipakai untuk menghitung nilai persediaan.
            $table->decimal('unit_price', 14, 2)->nullable()->after('min_stock');
            // Kedaluwarsa terdekat dari stok yang ada (barang habis pakai).
            $table->date('expires_at')->nullable()->after('unit_price')->index();
        });

        Schema::table('movements', function (Blueprint $table) {
            $table->decimal('unit_price', 14, 2)->nullable()->after('stock_after');
        });
    }

    public function down(): void
    {
        Schema::table('movements', fn (Blueprint $table) => $table->dropColumn('unit_price'));
        Schema::table('items', function (Blueprint $table) {
            $table->dropIndex(['expires_at']);
            $table->dropColumn(['unit_price', 'expires_at']);
        });
    }
};
