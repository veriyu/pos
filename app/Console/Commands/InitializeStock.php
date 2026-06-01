<?php

namespace App\Console\Commands;

use App\Enums\MovementType;
use App\Models\Branch;
use App\Models\RawMaterial;
use App\Models\StockMovement;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\User;

/**
 * Artisan command to initialize (or reset) stock for all raw materials per branch.
 *
 * Usage examples:
 *   php artisan stock:initialize                // all branches, qty = 0
 *   php artisan stock:initialize --qty=100    // all branches, qty = 100
 *   php artisan stock:initialize --branch=2   // only branch id 2, qty = 0
 */
class InitializeStock extends Command
{
    /**
     * The name and signature of the console command.
     *
     * --branch : optional branch id to limit the operation.
     * --qty    : quantity to set for each raw material (default 0).
     */
    protected $signature = 'stock:initialize
                            {--branch= : ID of the branch (default: all branches)}
                            {--qty=0 : Quantity to set for each raw material}';

    protected $description = 'Initialize (or reset) stock for all raw materials per branch using StockMovement records.';

    public function handle(): int
    {
        $branchOption = $this->option('branch');
        $qty = (int) $this->option('qty');

        $branches = $branchOption
            ? Branch::where('id', $branchOption)->get()
            : Branch::all();

        if ($branches->isEmpty()) {
            $this->error('No branches found.');
            return 1;
        }

        $rawMaterials = RawMaterial::all();
        // Determine a valid user ID for the created_by foreign key
        $createdBy = User::first()?->id;
        if (is_null($createdBy)) {
            $this->error('No user found to assign as created_by. Create at least one user first.');
            return 1;
        }

        DB::transaction(function () use ($branches, $rawMaterials, $qty, $createdBy) {
            foreach ($branches as $branch) {
                foreach ($rawMaterials as $raw) {
                    // Update or insert the pivot row for this branch/raw material pair.
                    DB::table('branch_raw_material')->updateOrInsert(
                        [
                            'branch_id'       => $branch->id,
                            'raw_material_id' => $raw->id,
                        ],
                        [
                            'stock_qty'       => $qty,
                            'min_stock_qty'   => 0,
                            'cost_per_unit'   => 0,
                            'updated_at'      => now(),
                        ]
                    );

                    // Record a stock movement of type "in" so that the audit trail stays complete.
                    StockMovement::create([
                        'raw_material_id' => $raw->id,
                        'branch_id'       => $branch->id,
                        'reference_type'  => null,
                        'reference_id'    => null,
                        'movement_type'   => MovementType::In,
                        'qty'             => $qty,
                        'qty_before'      => 0,
                        'qty_after'       => $qty,
                        'reason_category' => 'initial_stock',
                        'notes'           => 'Initial stock set via stock:initialize command',
                        'created_by'      => $createdBy,
                    ]);
                }
            }
        });

        $this->info('Stock initialized for '.$branches->count().' branch(es) and '.$rawMaterials->count().' raw material(s).');
        return 0;
    }
}
