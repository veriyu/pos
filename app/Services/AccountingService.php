<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryItem;
use App\Models\CashRegister;
use App\Models\Transaction;
use App\Models\TransactionItem;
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

        // Retrieve COA accounts
        $kasAccount = Account::where('code', '1101')->first();
        $qrisAccount = Account::where('code', '1102')->first();
        $cardAccount = Account::where('code', '1103')->first();
        $persediaanAccount = Account::where('code', '1201')->first();
        $ppnAccount = Account::where('code', '2101')->first();
        $penjualanAccount = Account::where('code', '4101')->first();
        $hppAccount = Account::where('code', '5101')->first();
        $bebanSelisihAccount = Account::where('code', '5201')->first();
        $pendapatanSelisihAccount = Account::where('code', '6101')->first();

        if (!$kasAccount || !$penjualanAccount || !$hppAccount || !$persediaanAccount) {
            // Self-healing: Seed the accounts automatically if they are missing
            (new \Database\Seeders\AccountSeeder())->run();
            
            $kasAccount = Account::where('code', '1101')->first();
            $qrisAccount = Account::where('code', '1102')->first();
            $cardAccount = Account::where('code', '1103')->first();
            $persediaanAccount = Account::where('code', '1201')->first();
            $ppnAccount = Account::where('code', '2101')->first();
            $penjualanAccount = Account::where('code', '4101')->first();
            $hppAccount = Account::where('code', '5101')->first();
            $bebanSelisihAccount = Account::where('code', '5201')->first();
            $pendapatanSelisihAccount = Account::where('code', '6101')->first();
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
                'account_id' => $kasAccount->id,
                'debit' => $netCashDebit,
                'credit' => 0,
            ]);
        } elseif ($netCashDebit < 0) {
            // CREDIT: Kas Di Tangan (if net decrease)
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $kasAccount->id,
                'debit' => 0,
                'credit' => abs($netCashDebit),
            ]);
        }

        // DEBIT: Bank QRIS
        if ($qrisPayments > 0) {
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $qrisAccount->id,
                'debit' => $qrisPayments,
                'credit' => 0,
            ]);
        }

        // DEBIT: Piutang Kartu
        if ($cardPayments > 0) {
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $cardAccount->id,
                'debit' => $cardPayments,
                'credit' => 0,
            ]);
        }

        // DEBIT/CREDIT: Cash Variance
        if ($cashDifference < 0) {
            // DEBIT: Beban Selisih Kas (kasir tekor)
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $bebanSelisihAccount->id,
                'debit' => abs($cashDifference),
                'credit' => 0,
            ]);
        } elseif ($cashDifference > 0) {
            // CREDIT: Pendapatan Selisih Kas (kasir lebih)
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $pendapatanSelisihAccount->id,
                'debit' => 0,
                'credit' => $cashDifference,
            ]);
        }

        // CREDIT: Pendapatan Penjualan POS (Net Sales)
        $netSales = $subtotal - $discount;
        if ($netSales > 0) {
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $penjualanAccount->id,
                'debit' => 0,
                'credit' => $netSales,
            ]);
        }

        // CREDIT: Utang PPN / Pajak
        if ($tax > 0) {
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $ppnAccount->id,
                'debit' => 0,
                'credit' => $tax,
            ]);
        }

        // DEBIT: HPP & CREDIT: Persediaan Barang Dagang
        if ($hppTotal > 0) {
            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $hppAccount->id,
                'debit' => $hppTotal,
                'credit' => 0,
            ]);

            JournalEntryItem::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $persediaanAccount->id,
                'debit' => 0,
                'credit' => $hppTotal,
            ]);
        }

        return $journal;
    }
}
