<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryItem;
use App\Models\CashRegister;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Setting;
use App\Enums\TransactionStatus;
use Illuminate\Support\Facades\DB;
use Exception;

class AccountingService
{
    /**
     * Generate journal entry for a closed Cash Register shift.
     * Must be called within a database transaction for safety.
     * 
     * @param CashRegister $register
     * @return JournalEntry
     * @throws Exception
     */
    public function generateJournalForRegister(CashRegister $register): JournalEntry
    {
        if ($register->isOpen()) {
            throw new Exception("Cannot generate journal for an open cash register.");
        }

        // 1. Fetch all completed transactions for this register
        $transactions = Transaction::where('cash_register_id', $register->id)
            ->where('status', TransactionStatus::Completed)
            ->with(['items', 'payments'])
            ->get();

        // 2. Calculate totals
        $subtotal = 0;
        $discount = 0;
        $tax = 0;
        $grandTotal = 0;
        $hppTotal = 0;

        $qrisPayments = 0;
        $cardPayments = 0;
        $cashPayments = 0;

        foreach ($transactions as $tx) {
            $subtotal += $tx->subtotal;
            $discount += $tx->discount_amount;
            $tax += $tx->tax_amount;
            $grandTotal += $tx->grand_total;

            // Calculate HPP based on transaction items cost price
            foreach ($tx->items as $item) {
                // If transaction item cost price is 0, fall back to current product cost price
                $cost = $item->cost_price > 0 ? $item->cost_price : ($item->product->cost_price ?? 0);
                $hppTotal += $cost * $item->qty;
            }

            // Calculate payments breakdown
            foreach ($tx->payments as $payment) {
                $methodVal = $payment->payment_method instanceof \BackedEnum
                    ? $payment->payment_method->value
                    : (string) $payment->payment_method;
                $method = strtolower($methodVal);
                
                if ($method === 'qris') {
                    $qrisPayments += $payment->amount;
                } elseif ($method === 'card' || $method === 'debit' || $method === 'credit') {
                    $cardPayments += $payment->amount;
                } else {
                    $cashPayments += $payment->amount;
                }
            }
        }

        // Retrieve COA accounts dynamically from Settings
        $kasAccountId = Setting::getValue('coa_cash');
        $qrisAccountId = Setting::getValue('coa_qris');
        $cardAccountId = Setting::getValue('coa_card');
        $persediaanAccountId = Setting::getValue('coa_inventory');
        $ppnAccountId = Setting::getValue('coa_tax');
        $penjualanAccountId = Setting::getValue('coa_revenue');
        $hppAccountId = Setting::getValue('coa_cogs');
        $bebanSelisihAccountId = Setting::getValue('coa_variance_loss');
        $pendapatanSelisihAccountId = Setting::getValue('coa_variance_gain');

        if (!$kasAccountId || !$penjualanAccountId || !$hppAccountId || !$persediaanAccountId) {
            throw new Exception("Master COA Mapping belum disetting sepenuhnya. Harap atur di menu Mapping COA.");
        }

        // 3. Create the journal entry header
        $journal = JournalEntry::create([
            'reference_number' => 'JV-REG-' . $register->id . '-' . date('YmdHis'),
            'entry_date' => $register->closed_at ?? now(),
            'description' => 'Jurnal Penutupan Kasir Shift: ' . $register->register_code,
            'sourceable_id' => $register->id,
            'sourceable_type' => CashRegister::class,
            'user_id' => $register->user_id,
            'branch_id' => $register->branch_id,
        ]);

        // 4. Calculate Net Cash from Sales & Variance
        $openingCash = $register->opening_cash ?: 0;
        $closingCash = $register->closing_cash ?: 0;
        $cashDifference = $register->cash_difference ?: 0;
        
        // Net Cash Debit to Kas Besar/Laci Kasir
        $netCashDebit = $closingCash - $openingCash;

        // 5. Add Journal Items

        // DEBIT: Kas Di Tangan (if positive increase)
        if ($netCashDebit > 0) {
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $kasAccountId,
                'debit' => $netCashDebit,
                'credit' => 0,
            ]);
        } elseif ($netCashDebit < 0) {
            // CREDIT: Kas Di Tangan (if net decrease)
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $kasAccountId,
                'debit' => 0,
                'credit' => abs($netCashDebit),
            ]);
        }

        // DEBIT: Bank QRIS
        if ($qrisPayments > 0) {
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $qrisAccountId,
                'debit' => $qrisPayments,
                'credit' => 0,
            ]);
        }

        // DEBIT: Piutang Kartu
        if ($cardPayments > 0) {
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $cardAccountId,
                'debit' => $cardPayments,
                'credit' => 0,
            ]);
        }

        // DEBIT/CREDIT: Cash Variance
        if ($cashDifference < 0) {
            // DEBIT: Beban Selisih Kas (kasir tekor)
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $bebanSelisihAccountId,
                'debit' => abs($cashDifference),
                'credit' => 0,
            ]);
        } elseif ($cashDifference > 0) {
            // CREDIT: Pendapatan Selisih Kas (kasir lebih)
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $pendapatanSelisihAccountId,
                'debit' => 0,
                'credit' => $cashDifference,
            ]);
        }

        // CREDIT: Pendapatan Penjualan POS (Net Sales)
        $netSales = $subtotal - $discount;
        if ($netSales > 0) {
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $penjualanAccountId,
                'debit' => 0,
                'credit' => $netSales,
            ]);
        }

        // CREDIT: Utang PPN / Pajak
        if ($tax > 0) {
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $ppnAccountId,
                'debit' => 0,
                'credit' => $tax,
            ]);
        }

        // DEBIT: HPP & CREDIT: Persediaan Barang Dagang
        if ($hppTotal > 0) {
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $hppAccountId,
                'debit' => $hppTotal,
                'credit' => 0,
            ]);

            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $persediaanAccountId,
                'debit' => 0,
                'credit' => $hppTotal,
            ]);
        }

        return $journal;
    }

    /**
     * Generate journal entry for a Purchase.
     * 
     * @param \App\Models\Purchase $purchase
     * @return JournalEntry
     */
    public function generateJournalForPurchase(\App\Models\Purchase $purchase): JournalEntry
    {
        // Calculate total purchase value
        $totalValue = 0;
        foreach ($purchase->items as $item) {
            $totalValue += $item->qty * $item->cost_per_unit;
        }

        if ($totalValue <= 0) {
            throw new Exception("Purchase total value cannot be zero.");
        }

        $kasAccountId = Setting::getValue('coa_cash');
        $persediaanAccountId = Setting::getValue('coa_inventory');

        if (!$kasAccountId || !$persediaanAccountId) {
            throw new Exception("Master COA Mapping belum disetting sepenuhnya (Kas / Persediaan).");
        }

        $journal = JournalEntry::create([
            'reference_number' => 'JV-PUR-' . $purchase->id . '-' . date('YmdHis'),
            'entry_date' => $purchase->created_at ?? now(),
            'description' => 'Pembelian Bahan Baku dari ' . ($purchase->supplier->name ?? 'Supplier'),
            'sourceable_id' => $purchase->id,
            'sourceable_type' => \App\Models\Purchase::class,
            'user_id' => $purchase->user_id,
            'branch_id' => $purchase->branch_id,
        ]);

        // DEBIT: Persediaan Barang Dagang
        JournalEntryItem::create([
            'journal_entry_id' => $journal->id,
            'account_id' => $persediaanAccountId,
            'debit' => $totalValue,
            'credit' => 0,
        ]);

        // CREDIT: Kas Besar
        JournalEntryItem::create([
            'journal_entry_id' => $journal->id,
            'account_id' => $kasAccountId,
            'debit' => 0,
            'credit' => $totalValue,
        ]);

        return $journal;
    }

    /**
     * Generate journal entry for a Purchase Return.
     * 
     * @param \App\Models\PurchaseReturn $return
     * @return JournalEntry
     */
    public function generateJournalForPurchaseReturn(\App\Models\PurchaseReturn $return): JournalEntry
    {
        // Calculate total return value
        $totalValue = 0;
        foreach ($return->items as $item) {
            $totalValue += $item->qty * $item->cost_per_unit;
        }

        if ($totalValue <= 0) {
            throw new Exception("Purchase return total value cannot be zero.");
        }

        $kasAccountId = Setting::getValue('coa_cash');
        $persediaanAccountId = Setting::getValue('coa_inventory');

        if (!$kasAccountId || !$persediaanAccountId) {
            throw new Exception("Master COA Mapping belum disetting sepenuhnya (Kas / Persediaan).");
        }

        $journal = JournalEntry::create([
            'reference_number' => 'JV-PRT-' . $return->id . '-' . date('YmdHis'),
            'entry_date' => $return->created_at ?? now(),
            'description' => 'Retur Pembelian ke ' . ($return->supplier->name ?? 'Supplier'),
            'sourceable_id' => $return->id,
            'sourceable_type' => \App\Models\PurchaseReturn::class,
            'user_id' => $return->user_id,
            'branch_id' => $return->branch_id,
        ]);

        // DEBIT: Kas Besar (Refund)
        JournalEntryItem::create([
            'journal_entry_id' => $journal->id,
            'account_id' => $kasAccountId,
            'debit' => $totalValue,
            'credit' => 0,
        ]);

        // CREDIT: Persediaan Barang Dagang
        JournalEntryItem::create([
            'journal_entry_id' => $journal->id,
            'account_id' => $persediaanAccountId,
            'debit' => 0,
            'credit' => $totalValue,
        ]);

        return $journal;
    }
    /**
     * Create a manual journal entry with mandatory fields and optional linked Purchase or PurchaseReturn.
     *
     * @param array $data Must contain 'entry_date', 'description', 'items' (array of ['account_id','debit','credit']).
     *                     Optional 'purchase_id' or 'purchase_return_id' to link sourceable.
     * @return \App\Models\JournalEntry
     */
    public function createJournalEntry(array $data): JournalEntry
    {
        // Determine sourceable relationship
        $sourceableId = $data['purchase_id'] ?? $data['purchase_return_id'] ?? null;
        $sourceableType = null;
        if (!empty($data['purchase_id'])) {
            $sourceableType = Purchase::class;
        } elseif (!empty($data['purchase_return_id'])) {
            $sourceableType = PurchaseReturn::class;
        }

        $journal = JournalEntry::create([
            'reference_number' => 'JV-MANUAL-' . date('YmdHis'),
            'entry_date'       => $data['entry_date'],
            'description'      => $data['description'],
            'sourceable_id'    => $sourceableId,
            'sourceable_type'  => $sourceableType,
            'user_id'          => auth()->id() ?? null,
            'branch_id'        => null,
        ]);

        foreach ($data['items'] as $item) {
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id'      => $item['account_id'],
                'debit'           => $item['debit'] ?? 0,
                'credit'          => $item['credit'] ?? 0,
            ]);
        }

        return $journal;
    }

}
