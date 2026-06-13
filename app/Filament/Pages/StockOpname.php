<?php

namespace App\Filament\Pages;

use App\Actions\AdjustStockAction;
use App\Enums\MovementType;
use App\Helpers\BranchSessionHelper;
use App\Models\Branch;
use App\Models\RawMaterial;
use Filament\Forms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class StockOpname extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon  = 'heroicon-o-clipboard-document-check';
    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.bahan_baku');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.stock_opname');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.stock_opname');
    }
    protected static string  $view = 'filament.pages.stock-opname';

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('print')
                ->label('Cetak Form Opname')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(fn () => $this->branchId ? route('stock.opname.print', ['branch' => $this->branchId]) : '#')
                ->openUrlInNewTab()
                ->disabled(fn () => empty($this->branchId)),
        ];
    }


    public ?int    $branchId       = null;
    public array   $items          = [];
    public string  $opnameDate     = '';
    public ?string $generalNotes   = null;

    public function mount(): void
    {
        $this->opnameDate = today()->toDateString();
        $this->branchId   = BranchSessionHelper::getActiveBranchId()
            ?? optional(Branch::first())->id;

        $this->loadItems();
    }

    public function loadItems(): void
    {
        if (!$this->branchId) {
            $this->items = [];
            return;
        }

        $materials = DB::table('raw_materials')
            ->join('branch_raw_material as brm', function ($join) {
                $join->on('brm.raw_material_id', '=', 'raw_materials.id')
                     ->where('brm.branch_id', '=', $this->branchId);
            })
            ->join('units', 'units.id', '=', 'raw_materials.unit_id')
            ->where('raw_materials.is_active', true)
            ->whereNull('raw_materials.deleted_at')
            ->select([
                'raw_materials.id',
                'raw_materials.name',
                'units.name as unit_name',
                'brm.stock_qty as system_qty',
                'brm.min_stock_qty',
            ])
            ->orderBy('raw_materials.name')
            ->get();

        $this->items = $materials->map(fn ($m) => [
            'raw_material_id'  => $m->id,
            'name'             => $m->name,
            'unit_name'        => $m->unit_name,
            'system_qty'       => (float) $m->system_qty,
            'min_stock_qty'    => (float) $m->min_stock_qty,
            'physical_qty'     => (float) $m->system_qty, // pre-filled with system qty
            'variance'         => 0,
            'reason_category'  => null,
            'notes'            => null,
        ])->toArray();
    }

    /**
     * Livewire v3 lifecycle hook — called automatically when any nested key inside
     * the `$items` array changes via wire:model.
     *
     * The $key format from Livewire is: "{index}.{field}"
     * e.g. "0.physical_qty" when items.0.physical_qty changes.
     */
    public function updatedItems(mixed $value, string $key): void
    {
        // Only react to physical_qty changes
        if (!str_ends_with($key, '.physical_qty')) {
            return;
        }

        // Extract index from "{index}.physical_qty"
        $parts = explode('.', $key);
        $index = (int) $parts[0];

        if (!isset($this->items[$index])) {
            return;
        }

        $physicalQty = (float) $value;
        $systemQty   = (float) $this->items[$index]['system_qty'];
        $variance    = round($physicalQty - $systemQty, 4);

        $this->items[$index]['physical_qty'] = $physicalQty;
        $this->items[$index]['variance']     = $variance;

        // Auto-clear reason/notes when variance is resolved
        if ($variance == 0) {
            $this->items[$index]['reason_category'] = null;
            $this->items[$index]['notes']           = null;
        }
    }

    /**
     * Submit the stock opname, applying all adjustments with strict audit trail.
     */
    public function submit(): void
    {
        if (!$this->branchId) {
            Notification::make()
                ->title('Cabang belum dipilih')
                ->body('Silakan pilih cabang aktif terlebih dahulu.')
                ->warning()
                ->send();
            return;
        }

        // Validate all items with variance have reason + notes
        foreach ($this->items as $index => $item) {
            if ((float) $item['variance'] != 0) {
                if (empty($item['reason_category'])) {
                    Notification::make()
                        ->title('Kategori Alasan Wajib')
                        ->body("Bahan baku \"{$item['name']}\" memiliki selisih. Kategori alasan wajib dipilih.")
                        ->danger()
                        ->send();
                    return;
                }
                if (empty(trim((string) $item['notes']))) {
                    Notification::make()
                        ->title('Catatan Wajib')
                        ->body("Bahan baku \"{$item['name']}\" memiliki selisih. Penjelasan catatan wajib diisi.")
                        ->danger()
                        ->send();
                    return;
                }
            }
        }

        $action  = app(AdjustStockAction::class);
        $branch  = Branch::findOrFail($this->branchId);
        $actor   = auth()->user();
        $saved   = 0;

        foreach ($this->items as $item) {
            // Only process items that actually have a variance (skip unchanged)
            if ((float) $item['variance'] === 0.0) {
                continue;
            }

            $material = RawMaterial::findOrFail($item['raw_material_id']);

            $action->execute(
                material:        $material,
                branch:          $branch,
                qty:             (string) (float) $item['physical_qty'],
                type:            MovementType::Opname,
                actor:           $actor,
                reasonCategory:  $item['reason_category'],
                notes:           trim($item['notes'] . ($this->generalNotes ? " | Catatan Umum: {$this->generalNotes}" : '')),
            );

            $saved++;
        }

        if ($saved === 0) {
            Notification::make()
                ->title('Tidak Ada Selisih')
                ->body('Semua stok sesuai. Tidak ada penyesuaian yang perlu dilakukan.')
                ->info()
                ->send();
        } else {
            Notification::make()
                ->title('Stock Opname Berhasil')
                ->body("Berhasil menyimpan {$saved} penyesuaian stok dengan audit trail lengkap.")
                ->success()
                ->send();
        }

        // Refresh items after saving
        $this->loadItems();
        $this->generalNotes = null;
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'owner', 'supervisor']) ?? false;
    }
}
