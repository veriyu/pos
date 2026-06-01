<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Enums\AccountType;
use Illuminate\Database\Seeder;

class AccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'code' => '1101',
                'name' => 'Kas Besar / Laci Kasir',
                'type' => AccountType::Asset,
                'is_active' => true,
            ],
            [
                'code' => '1102',
                'name' => 'Bank QRIS',
                'type' => AccountType::Asset,
                'is_active' => true,
            ],
            [
                'code' => '1103',
                'name' => 'Piutang Kartu Debit/Kredit',
                'type' => AccountType::Asset,
                'is_active' => true,
            ],
            [
                'code' => '1201',
                'name' => 'Persediaan Barang Dagang',
                'type' => AccountType::Asset,
                'is_active' => true,
            ],
            [
                'code' => '2101',
                'name' => 'Utang PPN / Pajak Penjualan',
                'type' => AccountType::Liability,
                'is_active' => true,
            ],
            [
                'code' => '4101',
                'name' => 'Pendapatan Penjualan POS',
                'type' => AccountType::Revenue,
                'is_active' => true,
            ],
            [
                'code' => '5101',
                'name' => 'Harga Pokok Penjualan (HPP)',
                'type' => AccountType::Expense,
                'is_active' => true,
            ],
            [
                'code' => '5201',
                'name' => 'Beban Selisih Kas Kasir',
                'type' => AccountType::Expense,
                'is_active' => true,
            ],
            [
                'code' => '6101',
                'name' => 'Pendapatan Selisih Kas Kasir',
                'type' => AccountType::Revenue,
                'is_active' => true,
            ],
        ];

        foreach ($accounts as $acc) {
            Account::updateOrCreate(['code' => $acc['code']], $acc);
        }
    }
}
