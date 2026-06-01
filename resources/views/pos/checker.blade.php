<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tiket Checker - {{ $transaction->invoice_number }}</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 13px;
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
            border-bottom: 2px dashed #000;
            margin-bottom: 10px;
            padding-bottom: 10px;
        }
        .flex {
            display: flex;
            justify-content: space-between;
        }
        .items table {
            width: 100%;
            border-collapse: collapse;
        }
        .items th, .items td {
            text-align: left;
            padding: 4px 0;
            vertical-align: top;
        }
        .items td.qty {
            width: 40px;
            font-weight: bold;
        }
        .checkbox {
            width: 15px;
            height: 15px;
            border: 1px solid #000;
            display: inline-block;
            margin-right: 5px;
            position: relative;
            top: 2px;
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
        <a class="btn" href="{{ route('pos.receipt', $transaction->id) }}">Struk</a>
        <a class="btn" href="{{ route('pos.kitchen', $transaction->id) }}">Dapur</a>
        <button class="btn" onclick="window.print()">Checker</button>
    </div>

    <div class="receipt">
        <div class="center border-bottom">
            <h1 style="margin:0">CHECKER</h1>
        </div>

        <div class="border-bottom">
            <div class="flex">
                <span>No.</span>
                <span class="bold">{{ $transaction->invoice_number }}</span>
            </div>
            <div class="flex">
                <span>Tgl.</span>
                <span>{{ $transaction->created_at->format('d/m H:i') }}</span>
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
                    <td class="qty">{{ (int)$item->qty }}x</td>
                    <td>
                        <span class="checkbox"></span>
                        {{ $item->product_name }}
                    </td>
                </tr>
                @endforeach
            </table>
        </div>

        <div class="center mt-10">
            <p>--- PASTIKAN PESANAN LENGKAP ---</p>
        </div>
    </div>
</body>
</html>
