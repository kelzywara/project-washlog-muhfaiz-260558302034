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
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->unique()->after('name');
            $table->enum('role', ['owner', 'kasir', 'pelanggan'])->default('pelanggan')->after('password');
            $table->softDeletes();
            $table->string('email')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
            $table->dropSoftDeletes();
            $table->dropColumn('role');
            $table->dropUnique('users_phone_unique');
            $table->dropColumn('phone');
        });
    }
};
