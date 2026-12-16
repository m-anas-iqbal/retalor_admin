<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->date('start_date')->nullable()->after('sale_date');
            $table->date('end_date')->nullable()->after('start_date');
        });

        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('address')->nullable();
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->decimal('current_balance', 12, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['shop_id', 'status']);
        });

        Schema::create('purchases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('start_time', 8)->default('09:00');
            $table->string('end_time', 8)->default('21:00');
            $table->decimal('amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('payment_status', 20)->default('cash');
            $table->text('description')->nullable();
            $table->string('slip_path')->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'start_date']);
            $table->index(['shop_id', 'supplier_id']);
        });

        Schema::create('supplier_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->foreignId('purchase_id')->nullable()->constrained('purchases')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20);
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_after', 12, 2);
            $table->date('transaction_date');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'supplier_id', 'transaction_date'], 'supplier_tx_shop_supplier_date_idx');
        });

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 40)->nullable();
            $table->string('address')->nullable();
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->decimal('current_balance', 12, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['shop_id', 'status']);
        });

        Schema::create('customer_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20);
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_after', 12, 2);
            $table->date('transaction_date');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'customer_id', 'transaction_date'], 'customer_tx_shop_customer_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_transactions');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('supplier_transactions');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('suppliers');

        Schema::table('sales', function (Blueprint $table): void {
            $table->dropColumn(['start_date', 'end_date']);
        });
    }
};
