<?php

namespace App\Providers;

use App\Models\CashRegister;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Policies\CashRegisterPolicy;
use App\Policies\ProductPolicy;
use App\Policies\RawMaterialPolicy;
use App\Policies\StockMovementPolicy;
use App\Policies\TransactionPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        RawMaterial::class  => RawMaterialPolicy::class,
        Product::class      => ProductPolicy::class,
        CashRegister::class => CashRegisterPolicy::class,
        Transaction::class  => TransactionPolicy::class,
        StockMovement::class => StockMovementPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();
    }
}
