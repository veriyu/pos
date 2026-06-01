<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create pivot table for isolated multi-branch inventory stock
        Schema::create('branch_raw_material', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('raw_material_id')->constrained()->cascadeOnDelete();
            $table->decimal('stock_qty', 12, 4)->default(0);
            $table->decimal('min_stock_qty', 12, 4)->default(0);
            $table->decimal('cost_per_unit', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['branch_id', 'raw_material_id']);
        });

        // 2. Add columns to stock_movements
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('reason_category', 50)->nullable();
        });

        // 3. Clone/Seed existing global raw_materials stock data to pivot rows for all existing branches
        $branches = DB::table('branches')->get();
        $materials = DB::table('raw_materials')->get();

        foreach ($branches as $branch) {
            foreach ($materials as $material) {
                DB::table('branch_raw_material')->insert([
                    'branch_id'        => $branch->id,
                    'raw_material_id'  => $material->id,
                    'stock_qty'        => $material->stock_qty,
                    'min_stock_qty'    => $material->min_stock_qty,
                    'cost_per_unit'    => $material->cost_per_unit,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropColumn(['branch_id', 'reason_category']);
        });

        Schema::dropIfExists('branch_raw_material');
    }
};
