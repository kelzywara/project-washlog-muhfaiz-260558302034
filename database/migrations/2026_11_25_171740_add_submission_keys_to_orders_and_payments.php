<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->uuid('submission_key')->nullable();
            $table->string('submission_hash', 64)->nullable();
            $table->unique(['submission_key', 'created_by']);
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->uuid('submission_key')->nullable();
            $table->string('submission_hash', 64)->nullable();
            $table->unique(['submission_key', 'order_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique(['submission_key', 'order_id']);
            $table->dropColumn(['submission_key', 'submission_hash']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique(['submission_key', 'created_by']);
            $table->dropColumn(['submission_key', 'submission_hash']);
        });
    }
};
