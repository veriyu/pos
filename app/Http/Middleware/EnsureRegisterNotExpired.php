<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\CashRegister;
use App\Filament\Resources\CashRegisterResource;
use Filament\Notifications\Notification;
use App\Helpers\BranchSessionHelper;

class EnsureRegisterNotExpired
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        
        if ($user) {
            $branchId = BranchSessionHelper::getActiveBranchId();
            
            $register = CashRegister::where('user_id', $user->id)
                ->where('status', \App\Enums\RegisterStatus::Open)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->latest('opened_at')
                ->first();

            if ($register && $register->isExpired()) {
                Notification::make()
                    ->title('Register Kadaluarsa (Lewat Hari)')
                    ->body('Transaksi POS Terminal dikunci. Silakan periksa ringkasan shift Anda dan lakukan penutupan register di halaman ini.')
                    ->danger()
                    ->send();
                
                return redirect()->to(\App\Filament\Pages\CloseRegister::getUrl());
            }
        }

        return $next($request);
    }
}
