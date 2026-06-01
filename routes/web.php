<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin'); // Redirect to POS admin by default
});

Route::get('/pos/receipt/{transaction}', function (\App\Models\Transaction $transaction) {
    if (!auth()->check()) abort(403);
    return view('pos.receipt', ['transaction' => $transaction->load('items', 'payments', 'cashRegister.user')]);
})->name('pos.receipt')->middleware('web');

Route::get('/pos/kitchen/{transaction}', function (\App\Models\Transaction $transaction) {
    if (!auth()->check()) abort(403);
    return view('pos.kitchen', ['transaction' => $transaction->load('items')]);
})->name('pos.kitchen')->middleware('web');

Route::get('/pos/checker/{transaction}', function (\App\Models\Transaction $transaction) {
    if (!auth()->check()) abort(403);
    return view('pos.checker', ['transaction' => $transaction->load('items')]);
})->name('pos.checker')->middleware('web');

Route::get('/stock/opname/print/{branch}', function (\App\Models\Branch $branch) {
    if (!auth()->check()) abort(403);
    if (!auth()->user()->hasAnyRole(['super_admin', 'owner', 'supervisor'])) abort(403);

    $materials = \Illuminate\Support\Facades\DB::table('raw_materials')
        ->join('units', 'units.id', '=', 'raw_materials.unit_id')
        ->leftJoin('branch_raw_material as brm', function ($join) use ($branch) {
            $join->on('brm.raw_material_id', '=', 'raw_materials.id')
                 ->where('brm.branch_id', '=', $branch->id);
        })
        ->where('raw_materials.is_active', true)
        ->whereNull('raw_materials.deleted_at')
        ->select([
            'raw_materials.id',
            'raw_materials.name',
            'units.name as unit_name',
            'units.abbreviation as unit_abbreviation',
            \Illuminate\Support\Facades\DB::raw('COALESCE(brm.stock_qty, 0) as stock_qty'),
            \Illuminate\Support\Facades\DB::raw('COALESCE(brm.min_stock_qty, 0) as min_stock_qty'),
        ])
        ->orderBy('raw_materials.name')
        ->get();

    return view('stock.opname-print', [
        'branch'    => $branch,
        'materials' => $materials,
        'date'      => now()->translatedFormat('d F Y'),
        'printedBy' => auth()->user()->name,
        'printedAt' => now()->format('d/m/Y H:i'),
    ]);
})->name('stock.opname.print')->middleware(['web', 'auth']);

