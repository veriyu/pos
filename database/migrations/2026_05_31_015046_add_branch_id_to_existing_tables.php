<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
        });
        Schema::table('cash_registers', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
        });

        // Create default branch if none exists
        $defaultBranchId = DB::table('branches')->insertGetId([
            'name' => 'KOPI KOPERASI SYARIAH',
            'code' => 'KKS',
            'address' => 'Kantor Pusat Koperasi, Lantai 1',
            'phone' => '021-1234567',
            'payment_methods' => json_encode(['cash', 'qris', 'card']),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Update all existing records to the default branch
        DB::table('users')->update(['branch_id' => $defaultBranchId]);
        DB::table('cash_registers')->update(['branch_id' => $defaultBranchId]);
        DB::table('transactions')->update(['branch_id' => $defaultBranchId]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropColumn('branch_id');
        });
        Schema::table('cash_registers', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropColumn('branch_id');
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropColumn('branch_id');
        });
    }
};
