<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran - {{ $transaction->invoice_number }}</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 20px;
        }
        .receipt {
            max-width: 300px;
            margin: 0 auto;
        }
        .center {
            text-align: center;
        }
        .bold {
            font-weight: bold;
        }
        .border-bottom {
            border-bottom: 1px dashed #000;
            margin-bottom: 10px;
            padding-bottom: 10px;
        }
        .flex {
            display: flex;
            justify-content: space-between;
        }
        .mt-10 {
            margin-top: 10px;
        }
        .items table {
            width: 100%;
            border-collapse: collapse;
        }
        .items th, .items td {
            text-align: left;
            padding: 2px 0;
            vertical-align: top;
        }
        .items td.right {
            text-align: right;
        }
        .btn-print {
            display: block;
            width: 100%;
            padding: 10px;
            margin-top: 20px;
            background: #000;
            color: #fff;
            text-align: center;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                padding: 0;
            }
        }
        .action-bar {
            display: flex;
            gap: 5px;
            margin-bottom: 20px;
            justify-content: center;
        }
        .btn {
            padding: 8px 12px;
            background: #eee;
            border: 1px solid #ccc;
            text-decoration: none;
            color: #333;
            font-size: 11px;
            cursor: pointer;
        }
        .btn:hover { background: #ddd; }
    </style>
</head>
<body>
    <div class="no-print action-bar">
        <button class="btn" onclick="window.print()">Struk</button>
        <a class="btn" href="{{ route('pos.kitchen', $transaction->id) }}">Dapur</a>
        <a class="btn" href="{{ route('pos.checker', $transaction->id) }}">Checker</a>
    </div>

    <div class="receipt">
        <div class="center border-bottom">
            <h2 style="margin:0">F&B POS</h2>
            <p style="margin:5px 0">Outlet Pusat</p>
        </div>

        <div class="border-bottom">
            <div class="flex">
                <span>No.</span>
                <span>{{ $transaction->invoice_number }}</span>
            </div>
            <div class="flex">
                <span>Tgl.</span>
                <span>{{ $transaction->created_at->format('d/m/Y H:i') }}</span>
            </div>
            <div class="flex">
                <span>Kasir</span>
                <span>{{ $transaction->cashRegister->user->name ?? 'Kasir' }}</span>
            </div>
        </div>

        <div class="items border-bottom">
            <table>
                @foreach($transaction->items as $item)
                <tr>
                    <td colspan="3">{{ $item->product_name }}</td>
                </tr>
                <tr>
                    <td>{{ (int)$item->qty }}x</td>
                    <td>@ {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="right">{{ number_format($item->line_total, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </table>
        </div>

        <div class="border-bottom">
            <div class="flex">
                <span>Subtotal</span>
                <span>{{ number_format($transaction->subtotal, 0, ',', '.') }}</span>
            </div>
            @if($transaction->discount_amount > 0)
            <div class="flex">
                <span>Diskon</span>
                <span>-{{ number_format($transaction->discount_amount, 0, ',', '.') }}</span>
            </div>
            @endif
            @if($transaction->tax_amount > 0)
            <div class="flex">
                <span>Pajak</span>
                <span>{{ number_format($transaction->tax_amount, 0, ',', '.') }}</span>
            </div>
            @endif
            <div class="flex bold mt-10">
                <span>TOTAL</span>
                <span>{{ number_format($transaction->grand_total, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="border-bottom">
            @foreach($transaction->payments as $payment)
            <div class="flex">
                <span>Bayar ({{ strtoupper($payment->payment_method->value) }})</span>
                <span>{{ number_format($payment->amount, 0, ',', '.') }}</span>
            </div>
            @endforeach
            <div class="flex mt-10">
                <span>Kembali</span>
                <span>{{ number_format($transaction->change_amount, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="center mt-10">
            <p>Terima Kasih!</p>
            <p>Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.</p>
        </div>

        <button class="btn-print" onclick="window.print()">Cetak Struk</button>
    </div>
</body>
</html>
