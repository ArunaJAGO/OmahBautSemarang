<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi {{ $sale->receipt_number }} - OMAH BAUT SEMARANG</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1C1C1C;
            margin: 0;
            padding: 20px;
        }
        .header-table {
            width: 100%;
            border-bottom: 3px solid #8B1A1A;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .store-title {
            font-size: 20px;
            font-weight: bold;
            color: #1C1C1C;
            margin: 0 0 4px 0;
        }
        .store-title span {
            color: #8B1A1A;
        }
        .store-info {
            font-size: 10px;
            color: #444444;
            line-height: 1.45;
            margin: 0;
        }
        .receipt-badge {
            background-color: #8B1A1A;
            color: #FFFFFF;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: bold;
            display: inline-block;
            border-radius: 4px;
        }
        .receipt-num {
            font-size: 12px;
            font-weight: bold;
            margin-top: 6px;
            color: #1C1C1C;
        }
        .meta-box {
            width: 100%;
            background-color: #FFFBE6;
            border: 1px solid #D6D3D1;
            margin-bottom: 16px;
            border-collapse: collapse;
        }
        .meta-box td {
            padding: 8px 10px;
            vertical-align: top;
            width: 33.33%;
        }
        .meta-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #57534E;
            font-weight: bold;
            display: block;
            margin-bottom: 2px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .items-table th {
            background-color: #1C1C1C;
            color: #FFFFFF;
            padding: 8px 8px;
            font-size: 10px;
            text-transform: uppercase;
            border: 1px solid #1C1C1C;
        }
        .items-table td {
            padding: 7px 8px;
            border: 1px solid #D6D3D1;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .total-row td {
            background-color: #F5F5F4;
            font-weight: bold;
            border-top: 2px solid #1C1C1C;
        }
        .total-amount {
            font-size: 14px;
            color: #8B1A1A;
        }
        .terbilang-box {
            background-color: #FDF8D8;
            border: 1px solid #D6D3D1;
            padding: 9px 12px;
            margin-bottom: 16px;
        }
        .terbilang-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #57534E;
        }
        .terbilang-text {
            font-style: italic;
            font-weight: bold;
            font-size: 11px;
            margin-top: 3px;
        }
        .footer-table {
            width: 100%;
            margin-top: 24px;
            border-top: 1px solid #E7E5E4;
            padding-top: 12px;
        }
        .sig-box {
            text-align: center;
            width: 170px;
        }
        .sig-line {
            margin-top: 44px;
            border-top: 1px solid #78716C;
            padding-top: 4px;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <table class="header-table">
        <tr>
            <td style="vertical-align: top;">
                <div class="store-title">OMAH BAUT <span>SEMARANG</span></div>
                <p class="store-info">
                    Jl. Tlogo Mukti Raya No.925, Tlogosari Kulon, Kec. Pedurungan,<br>
                    Kota Semarang, Jawa Tengah 50196<br>
                    <strong>WhatsApp Admin: 0813-6795-4763</strong>
                </p>
            </td>
            <td style="text-align: right; vertical-align: top;">
                <span class="receipt-badge">KWITANSI PENJUALAN</span>
                <div class="receipt-num">{{ $sale->receipt_number }}</div>
            </td>
        </tr>
    </table>

    <table class="meta-box">
        <tr>
            <td>
                <span class="meta-label">Pelanggan</span>
                <strong>{{ $sale->customer_name }}</strong>
            </td>
            <td>
                <span class="meta-label">Tanggal</span>
                <strong>{{ optional($sale->sale_date)->format('d M Y') }}</strong>
            </td>
            <td>
                <span class="meta-label">Metode Pembayaran</span>
                <strong>{{ $sale->payment_method }}</strong>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th style="text-align: left;">Nama Barang</th>
                <th class="text-right" style="width: 65px;">Jumlah</th>
                <th class="text-right" style="width: 110px;">Harga Satuan</th>
                <th class="text-right" style="width: 120px;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $item->product?->name ?? 'Produk #' . $item->product_id }}</td>
                    <td class="text-right">{{ rtrim(rtrim(number_format($item->quantity, 2, '.', ''), '0'), '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item->selling_price, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="4" class="text-right">TOTAL PEMBAYARAN</td>
                <td class="text-right total-amount">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="terbilang-box">
        <div class="terbilang-label">Terbilang:</div>
        <div class="terbilang-text">{{ $sale->terbilang }}</div>
    </div>

    @if($sale->notes)
        <p style="font-size: 10px; color: #57534E;"><strong>Catatan:</strong> {{ $sale->notes }}</p>
    @endif

    <table class="footer-table">
        <tr>
            <td style="vertical-align: bottom; font-size: 10px; color: #57534E;">
                Terima kasih atas kepercayaan Anda berbelanja di <strong>Omah Baut Semarang</strong>.<br>
                Dokumen ini dicetak secara elektronik dan sah sebagai bukti transaksi.
            </td>
            <td class="sig-box" style="vertical-align: top;">
                <div>Semarang, {{ optional($sale->sale_date)->format('d M Y') }}</div>
                <div class="sig-line">Admin Omah Baut Semarang</div>
            </td>
        </tr>
    </table>

</body>
</html>
