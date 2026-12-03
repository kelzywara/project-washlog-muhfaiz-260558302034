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
        Schema::table('customers', function (Blueprint $table): void {
            $table->foreignId('history_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('history_linked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('history_linked_at')->nullable();
        });

        Schema::table('expenses', function (Blueprint $table): void {
            $table->json('corrections')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->dropColumn('corrections');
        });

        Schema::table('customers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('history_user_id');
            $table->dropConstrainedForeignId('history_linked_by');
            $table->dropColumn('history_linked_at');
        });
    }
};
