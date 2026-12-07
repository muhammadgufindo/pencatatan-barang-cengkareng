<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('icon', 20)->default('box');
            $table->timestamps();
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('area', 80)->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->string('name', 120);
            $table->string('brand_model', 80)->nullable();
            $table->string('size', 40)->nullable();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->string('type', 20)->default('aset');
            $table->string('unit', 20)->default('pcs');
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('min_stock')->default(0);
            $table->string('condition', 20)->default('baik');
            $table->string('photo_path')->nullable();
            $table->text('notes')->nullable();
            // Pelacakan pinjaman: barang sedang di ruangan peminjam, harus kembali ke loan_home_location_id.
            $table->string('loan_borrower', 80)->nullable();
            $table->foreignId('loan_home_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->timestamp('loaned_at')->nullable();
            $table->date('loan_due_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'stock']);
            $table->index('condition');
            $table->index('loaned_at');
            $table->index('name');
        });

        Schema::create('movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->integer('qty_change')->default(0);
            $table->unsignedInteger('stock_after');
            $table->foreignId('from_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('to_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('condition', 20)->nullable();
            $table->string('handler', 80)->nullable();
            $table->string('note', 255)->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['item_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movements');
        Schema::dropIfExists('items');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('categories');
    }
};
