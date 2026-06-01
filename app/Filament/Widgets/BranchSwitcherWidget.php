<?php

namespace App\Filament\Widgets;

use App\Models\Branch;
use Filament\Widgets\Widget;

class BranchSwitcherWidget extends Widget
{
    protected static string $view = 'filament.widgets.branch-switcher-widget';
    protected static ?int $sort = 0; // Top of dashboard!
    protected int | string | array $columnSpan = 'full';

    public ?string $activeBranchId = 'all';

    public function mount(): void
    {
        $this->activeBranchId = (string) (session('active_branch_id') ?? 'all');
    }

    public function updatedActiveBranchId($value): void
    {
        session(['active_branch_id' => $value]);
        
        // Redirect back to refresh the dashboard and all widgets
        $this->redirect(request()->header('Referer') ?? '/admin');
    }

    public function getBranches(): array
    {
        return Branch::where('is_active', true)->orderBy('name')->pluck('name', 'id')->toArray();
    }

    public static function canView(): bool
    {
        $user = auth()->user();
        return $user && $user->hasAnyRole(['super_admin', 'owner']);
    }
}
