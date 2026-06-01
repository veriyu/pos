<?php

namespace App\Filament\Resources\CashRegisterResource\Pages;

use App\Filament\Resources\CashRegisterResource;
use App\Models\CashRegister;
use App\Services\CashRegisterService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateCashRegister extends CreateRecord
{
    protected static string $resource = CashRegisterResource::class;

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        try {
            return app(CashRegisterService::class)->open(
                user: auth()->user(),
                openingCash: $data['opening_cash'],
                notes: $data['notes'] ?? null
            );
        } catch (\RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            $this->halt();
            
            // Filament expects an Eloquent model returned even if halt() is called 
            // because halt() throws an exception internally (Halt exception) 
            // that is caught by Filament. But PHP still expects a valid return type 
            // if we happen to reach here (we shouldn't, but static analysis requires it).
            return new CashRegister();
        }
    }
}
