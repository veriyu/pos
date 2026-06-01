<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\CashRegister;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\TransactionPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    public function __construct(
        private readonly StockDeductionService $stockDeductionService,
        private readonly CashRegisterService $cashRegisterService,
    ) {}

    /**
     * Create a completed transaction.
     *
     * @param  User  $cashier
     * @param  array{
     *     items: array<array{product_id: int, qty: float|string, discount_amount?: float|string}>,
     *     payment_method: string,
     *     payments: array<array{payment_method: string, amount: float|string, reference?: string}>,
     *     discount_amount?: float|string,
     *     tax_amount?: float|string,
     *     notes?: string,
     * } $data
     *
     * @throws \RuntimeException
     */
    public function create(User $cashier, array $data): Transaction
    {
        return DB::transaction(function () use ($cashier, $data) {
            // 1. Ensure cashier has an open register
            $register = $this->cashRegisterService->getActiveRegister($cashier);
            if (!$register) {
                throw new \RuntimeException('You do not have an open cash register. Please open one first.');
            }

            // 1b. Ensure register is not from a previous day
            if ($register->isExpired()) {
                throw new \RuntimeException('Register kasir aktif Anda dibuka pada hari sebelumnya. Silakan tutup dan buka register baru.');
            }

            // 2. Build items with snapshots
            $items = $this->buildItems($data['items']);

            // 3. Calculate totals
            $subtotal       = array_reduce($items, fn ($carry, $i) => bcadd($carry, $i['line_total'], 2), '0.00');
            $discountAmount = $data['discount_amount'] ?? '0.00';
            $taxAmount      = $data['tax_amount'] ?? '0.00';
            $grandTotal     = bcsub(bcadd($subtotal, $taxAmount, 2), $discountAmount, 2);

            // 4. Validate payment
            $payments    = $data['payments'];
            $paidAmount  = array_reduce($payments, fn ($carry, $p) => bcadd($carry, (string) $p['amount'], 2), '0.00');
            $changeAmount = bcsub($paidAmount, $grandTotal, 2);

            if (bccomp($paidAmount, $grandTotal, 2) < 0) {
                throw new \RuntimeException(
                    "Total payment ({$paidAmount}) is less than grand total ({$grandTotal})."
                );
            }

            // 5. Create Transaction
            $paymentMethod = count($payments) > 1
                ? PaymentMethod::Mixed
                : PaymentMethod::from($payments[0]['payment_method']);

            $branchCode = $cashier->branch?->code ?? 'KP';
            $invoiceNumber = $this->generateInvoiceNumber($branchCode);

            /** @var Transaction $transaction */
            $transaction = Transaction::create([
                'invoice_number'   => $invoiceNumber,
                'cash_register_id' => $register->id,
                'user_id'          => $cashier->id,
                'branch_id'        => $cashier->branch_id,
                'subtotal'         => $subtotal,
                'discount_amount'  => $discountAmount,
                'tax_amount'       => $taxAmount,
                'grand_total'      => $grandTotal,
                'paid_amount'      => $paidAmount,
                'change_amount'    => $changeAmount,
                'payment_method'   => $paymentMethod,
                'status'           => TransactionStatus::Completed,
                'notes'            => $data['notes'] ?? null,
            ]);

            // 6. Create items
            foreach ($items as $item) {
                TransactionItem::create(array_merge($item, ['transaction_id' => $transaction->id]));
            }

            // 7. Create payment lines
            foreach ($payments as $payment) {
                TransactionPayment::create([
                    'transaction_id' => $transaction->id,
                    'payment_method' => $payment['payment_method'],
                    'amount'         => $payment['amount'],
                    'reference'      => $payment['reference'] ?? null,
                ]);
            }

            // 8. Deduct stock (throws if insufficient)
            $this->stockDeductionService->deductForTransaction($transaction, $cashier->id);

            return $transaction->fresh(['items', 'payments']);
        });
    }

    /**
     * Void a completed transaction. Stock is restored.
     *
     * @throws \RuntimeException
     */
    public function void(Transaction $transaction, User $actor, string $reason): Transaction
    {
        return DB::transaction(function () use ($transaction, $actor, $reason) {
            $transaction = Transaction::lockForUpdate()->findOrFail($transaction->id);

            if ($transaction->isVoided()) {
                throw new \RuntimeException('Transaction is already voided.');
            }

            if (!$transaction->isCompleted()) {
                throw new \RuntimeException('Only completed transactions can be voided.');
            }

            if ($transaction->cashRegister && !$transaction->cashRegister->isOpen()) {
                throw new \RuntimeException('Transaksi tidak dapat di-void karena shift/register kasir saat transaksi ini terjadi sudah ditutup.');
            }

            $transaction->update([
                'status'      => TransactionStatus::Voided,
                'voided_at'   => now(),
                'voided_by'   => $actor->id,
                'void_reason' => $reason,
            ]);

            $this->stockDeductionService->restoreForVoidedTransaction($transaction, $actor->id);

            return $transaction->fresh();
        });
    }

    /**
     * Generate a date-scoped sequential invoice number, race-condition safe.
     * Format: INV/{BRANCH_CODE}/{YYYYMMDD}/{seq:04d}
     */
    private function generateInvoiceNumber(string $branchCode): string
    {
        $date   = now()->format('Ymd');
        $prefix = "INV/{$branchCode}/{$date}/";

        // Use SELECT ... FOR UPDATE to prevent duplicates under concurrency
        $last = Transaction::where('invoice_number', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Build item rows with product snapshot and computed line_total.
     */
    private function buildItems(array $rawItems): array
    {
        $built = [];

        foreach ($rawItems as $raw) {
            $product        = \App\Models\Product::with('recipeItems')->findOrFail($raw['product_id']);
            $unitPrice      = (string) $product->sell_price;
            $qty            = (string) $raw['qty'];
            $discountAmount = (string) ($raw['discount_amount'] ?? '0.00');

            // line_total = (unit_price - discount) * qty
            $lineTotal = bcmul(
                bcsub($unitPrice, $discountAmount, 2),
                $qty,
                2
            );

            $built[] = [
                'product_id'      => $product->id,
                'product_name'    => $product->name,
                'product_sku'     => $product->sku,
                'unit_price'      => $unitPrice,
                'qty'             => $qty,
                'discount_amount' => $discountAmount,
                'line_total'      => $lineTotal,
            ];
        }

        return $built;
    }
}
