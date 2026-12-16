<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('global_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_type_id')->constrained('shop_types')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['shop_type_id', 'slug']);
        });

        Schema::create('global_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_type_id')->constrained('shop_types')->cascadeOnDelete();
            $table->foreignId('global_category_id')->nullable()->constrained('global_categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('sku')->nullable();
            $table->text('description')->nullable();
            $table->decimal('default_purchase_price', 12, 2)->default(0);
            $table->decimal('default_sale_price', 12, 2)->default(0);
            $table->string('unit', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['shop_type_id', 'slug']);
            $table->index(['shop_type_id', 'is_active']);
        });

        Schema::table('shops', function (Blueprint $table): void {
            $table->foreignId('shop_type_id')->nullable()->after('owner_user_id')->constrained('shop_types')->nullOnDelete();
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->foreignId('global_category_id')->nullable()->after('shop_id')->constrained('global_categories')->nullOnDelete();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->foreignId('global_product_id')->nullable()->after('category_id')->constrained('global_products')->nullOnDelete();
            $table->foreignId('source_product_id')->nullable()->after('global_product_id')->constrained('products')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('source_product_id');
            $table->dropConstrainedForeignId('global_product_id');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('global_category_id');
        });

        Schema::table('shops', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('shop_type_id');
        });

        Schema::dropIfExists('global_products');
        Schema::dropIfExists('global_categories');
        Schema::dropIfExists('shop_types');
    }
};
