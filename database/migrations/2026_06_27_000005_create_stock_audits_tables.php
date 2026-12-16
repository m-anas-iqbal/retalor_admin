<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('finalized_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('frequency', 20);
            $table->date('audit_date');
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('total_items')->default(0);
            $table->unsignedInteger('matched_items')->default(0);
            $table->unsignedInteger('variance_items')->default(0);
            $table->decimal('variance_value', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'frequency', 'audit_date'], 'stock_audits_shop_freq_date_idx');
        });

        Schema::create('stock_audit_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stock_audit_id')->constrained('stock_audits')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->integer('system_quantity');
            $table->integer('counted_quantity');
            $table->integer('variance_quantity');
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->decimal('variance_value', 12, 2)->default(0);
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['stock_audit_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_audit_items');
        Schema::dropIfExists('stock_audits');
    }
};
