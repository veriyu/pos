<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tiket Dapur - {{ $transaction->invoice_number }}</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 14px; /* Larger for kitchen */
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
            border-bottom: 2px solid #000;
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
            padding: 5px 0;
            vertical-align: top;
            font-size: 16px; /* Larger for kitchen */
            font-weight: bold;
        }
        .items td.qty {
            width: 40px;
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
        <button class="btn" onclick="window.print()">Dapur</button>
        <a class="btn" href="{{ route('pos.checker', $transaction->id) }}">Checker</a>
    </div>

    <div class="receipt">
        <div class="center border-bottom">
            <h1 style="margin:0">DAPUR</h1>
        </div>

        <div class="border-bottom">
            <div class="flex">
                <span>No.</span>
                <span class="bold">{{ $transaction->invoice_number }}</span>
            </div>
            <div class="flex">
                <span>Tgl.</span>
                <span>{{ $transaction->created_at->format('H:i') }}</span>
            </div>
        </div>

        <div class="items border-bottom">
            <table>
                @foreach($transaction->items as $item)
                <tr>
                    <td class="qty">{{ (int)$item->qty }}x</td>
                    <td>{{ $item->product_name }}</td>
                </tr>
                @endforeach
            </table>
        </div>

        <div class="center">
            <p>--- AKHIR PESANAN ---</p>
        </div>
    </div>
    
    <script>
        // Optional: auto print when opening specific views
        // window.onload = function() { window.print(); }
    </script>
</body>
</html>
