<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->string('duration_label', 60)->nullable()->after('duration_days');
            $table->boolean('is_trial')->default(false)->after('is_active');
            $table->boolean('is_one_time')->default(false)->after('is_trial');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn(['duration_label', 'is_trial', 'is_one_time']);
        });
    }
};
