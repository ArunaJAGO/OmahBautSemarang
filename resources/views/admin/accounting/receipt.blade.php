@extends('layouts.admin')

@section('title', 'Kwitansi ' . $sale->receipt_number)
@section('heading', 'Kwitansi Penjualan')

@section('content')
<style>
    @media print {
        aside, header, .no-print { display: none !important; }
        body, main { background: #ffffff !important; padding: 0 !important; margin: 0 !important; }
        .print-card { border: 1px solid #1C1C1C !important; box-shadow: none !important; }
    }
</style>

<div class="max-w-3xl mx-auto space-y-4">

    <!-- Action Bar -->
    <div class="no-print flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.accounting.sales.index') }}"
           class="px-4 py-2 rounded-xl border border-stone-300 bg-white hover:bg-stone-100 text-xs font-bold text-charcoal transition">
            &larr; Kembali ke Penjualan
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    onclick="window.print()"
                    class="px-4 py-2 rounded-xl bg-charcoal hover:bg-stone-800 text-white text-xs font-bold uppercase tracking-wider transition">
                Cetak Kwitansi
            </button>
            <a href="{{ route('admin.accounting.sales.pdf', ['sale' => $sale, 'stream' => 1]) }}"
               target="_blank"
               class="px-4 py-2 rounded-xl border border-maroon bg-white hover:bg-red-50 text-maroon text-xs font-bold uppercase tracking-wider transition">
                Preview PDF
            </a>
            <a href="{{ route('admin.accounting.sales.pdf', $sale) }}"
               class="px-4 py-2 rounded-xl bg-maroon hover:bg-maroon-dark text-white text-xs font-bold uppercase tracking-wider shadow transition">
                Unduh PDF
            </a>
        </div>
    </div>

    <!-- Printable Kwitansi Card -->
    <div class="print-card bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden p-6 sm:p-8 space-y-6">

        <!-- Kop Toko -->
        <div class="border-b-4 border-maroon pb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <img src="/images/omah-baut-logo.png" alt="Logo OMAH BAUT SEMARANG" class="h-14 w-auto object-contain">
                <div>
                    <h2 class="font-oswald text-2xl font-bold tracking-tight text-charcoal leading-none">
                        OMAH BAUT <span class="text-maroon">SEMARANG</span>
                    </h2>
                    <p class="text-xs text-stone-600 mt-1 leading-snug">
                        Jl. Tlogo Mukti Raya No.925, Tlogosari Kulon, Kec. Pedurungan, Kota Semarang, Jawa Tengah 50196
                    </p>
                    <p class="text-xs font-bold text-charcoal mt-0.5">
                        WhatsApp: 0813-6795-4763
                    </p>
                </div>
            </div>
            <div class="sm:text-right shrink-0">
                <span class="inline-block px-3 py-1 rounded bg-maroon text-white font-oswald text-sm uppercase tracking-wider font-bold">
                    KWITANSI RESMI
                </span>
                <div class="font-mono text-sm font-bold text-charcoal mt-1.5">{{ $sale->receipt_number }}</div>
            </div>
        </div>

        <!-- Customer & Meta -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-cream-light/60 border border-stone-200 rounded-xl p-4 text-xs sm:text-sm">
            <div>
                <span class="text-stone-500 block text-[11px] font-bold uppercase">Sudah Terima Dari / Pelanggan</span>
                <strong class="text-charcoal">{{ $sale->customer_name }}</strong>
            </div>
            <div>
                <span class="text-stone-500 block text-[11px] font-bold uppercase">Tanggal Transaksi</span>
                <strong class="text-charcoal">{{ optional($sale->sale_date)->format('d M Y') }}</strong>
            </div>
            <div>
                <span class="text-stone-500 block text-[11px] font-bold uppercase">Metode Pembayaran</span>
                <strong class="text-charcoal">{{ $sale->payment_method }}</strong>
            </div>
        </div>

        <!-- Daftar Barang -->
        <div class="overflow-x-auto">
            <table class="min-w-full border border-stone-300 text-xs sm:text-sm">
                <thead class="bg-charcoal text-white">
                    <tr>
                        <th class="px-3 py-2.5 text-center w-10">No</th>
                        <th class="px-3 py-2.5 text-left">Nama Barang</th>
                        <th class="px-3 py-2.5 text-right">Jumlah</th>
                        <th class="px-3 py-2.5 text-right">Harga Satuan</th>
                        <th class="px-3 py-2.5 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @foreach($sale->items as $idx => $item)
                        <tr>
                            <td class="px-3 py-2.5 text-center text-stone-500">{{ $idx + 1 }}</td>
                            <td class="px-3 py-2.5 font-semibold text-charcoal">
                                {{ $item->product?->name ?? 'Produk #' . $item->product_id }}
                            </td>
                            <td class="px-3 py-2.5 text-right tabular-nums">
                                {{ rtrim(rtrim(number_format($item->quantity, 2, '.', ''), '0'), '.') }}
                            </td>
                            <td class="px-3 py-2.5 text-right tabular-nums">
                                Rp {{ number_format($item->selling_price, 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-2.5 text-right font-bold tabular-nums">
                                Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-stone-100 border-t-2 border-charcoal">
                        <td colspan="4" class="px-3 py-3 text-right font-oswald text-base uppercase font-bold text-charcoal">
                            Total Pembayaran
                        </td>
                        <td class="px-3 py-3 text-right font-oswald text-xl font-bold text-maroon tabular-nums">
                            Rp {{ number_format($sale->total_amount, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Terbilang -->
        <div class="bg-cream border border-stone-300 rounded-xl px-4 py-3 text-xs sm:text-sm">
            <span class="font-bold uppercase text-stone-600 text-[11px] block">Terbilang:</span>
            <p class="font-bold italic text-charcoal mt-0.5">{{ $sale->terbilang }}</p>
        </div>

        @if($sale->notes)
            <div class="text-xs text-stone-600">
                <strong>Catatan:</strong> {{ $sale->notes }}
            </div>
        @endif

        <!-- Footer Tanda Tangan -->
        <div class="pt-6 flex items-end justify-between text-xs text-stone-600 border-t border-stone-200">
            <div>
                <p>Terima kasih atas kepercayaan Anda berbelanja di <strong>Omah Baut Semarang</strong>.</p>
                <p class="text-[11px] text-stone-400 mt-0.5">Kwitansi ini sah sebagai bukti transaksi pembelian.</p>
            </div>
            <div class="text-center min-w-[140px]">
                <p>Semarang, {{ optional($sale->sale_date)->format('d M Y') }}</p>
                <div class="h-12"></div>
                <p class="font-bold text-charcoal border-t border-stone-400 pt-1">Admin Omah Baut</p>
            </div>
        </div>

    </div>
</div>
@endsection
