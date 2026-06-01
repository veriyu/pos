<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Stock Opname - {{ $branch->name }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
            background: #fff;
            margin: 0;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 18px;
            text-transform: uppercase;
        }
        .header p {
            margin: 5px 0 0;
            font-size: 12px;
        }
        .info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .info div {
            flex: 1;
        }
        .info div.right {
            text-align: right;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #000;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .center {
            text-align: center;
        }
        .right {
            text-align: right;
        }
        .signature-box {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
        }
        .signature-box div {
            width: 30%;
            text-align: center;
        }
        .signature-line {
            border-bottom: 1px solid #000;
            margin-top: 50px;
            height: 20px;
        }
        .btn-print {
            display: block;
            width: 150px;
            padding: 10px;
            margin: 20px auto;
            background: #000;
            color: #fff;
            text-align: center;
            text-decoration: none;
            border: none;
            cursor: pointer;
            border-radius: 4px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Form Stock Opname</h1>
        <p>{{ $branch->name }}</p>
    </div>

    <div class="info">
        <div>
            <strong>Tanggal:</strong> {{ $date }}<br>
            <strong>Waktu Cetak:</strong> {{ $printedAt }}
        </div>
        <div class="right">
            <strong>Dicetak Oleh:</strong> {{ $printedBy }}<br>
            <strong>Halaman:</strong> 1 dari 1
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th width="5%" class="center">No</th>
                <th width="35%">Nama Bahan Baku</th>
                <th width="10%" class="center">Satuan</th>
                <th width="15%" class="right">Stok Sistem</th>
                <th width="15%" class="center">Stok Fisik (Hitung)</th>
                <th width="20%">Keterangan / Selisih</th>
            </tr>
        </thead>
        <tbody>
            @forelse($materials as $index => $item)
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td>{{ $item->name }}</td>
                <td class="center">{{ $item->unit_name }}</td>
                <td class="right">{{ number_format($item->stock_qty, 2, ',', '.') }}</td>
                <td></td>
                <td></td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="center">Tidak ada bahan baku.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="signature-box">
        <div>
            <p><strong>Dihitung Oleh (SPV)</strong></p>
            <div class="signature-line"></div>
            <p>( ........................................ )</p>
        </div>
        <div>
            <p><strong>Diperiksa Oleh</strong></p>
            <div class="signature-line"></div>
            <p>( ........................................ )</p>
        </div>
    </div>

    <button class="no-print btn-print" onclick="window.print()">Cetak Halaman</button>
</body>
</html>
