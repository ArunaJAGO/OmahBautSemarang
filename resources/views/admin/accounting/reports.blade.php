@extends('layouts.admin')

@section('title', 'Laporan Keuangan')
@section('heading', 'Dashboard Laporan Keuangan')

@section('content')
<div class="space-y-6">

    <!-- Ringkasan Harian vs Bulanan vs Filter -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Harian -->
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <div class="flex items-center justify-between border-b border-stone-100 pb-2.5 mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-maroon">Hari Ini</span>
                <span class="text-[11px] text-stone-500">{{ $dailyStats['transactions'] }} transaksi</span>
            </div>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-stone-600">Omzet:</span><strong class="text-charcoal tabular-nums">Rp {{ number_format($dailyStats['omzet'], 0, ',', '.') }}</strong></div>
                <div class="flex justify-between"><span class="text-stone-600">Modal:</span><strong class="text-stone-700 tabular-nums">Rp {{ number_format($dailyStats['modal'], 0, ',', '.') }}</strong></div>
                <div class="flex justify-between pt-2 border-t border-stone-100"><span class="font-bold text-charcoal">Laba Kotor:</span><strong class="font-oswald text-lg {{ $dailyStats['profit'] >= 0 ? 'text-emerald-700' : 'text-maroon' }} tabular-nums">Rp {{ number_format($dailyStats['profit'], 0, ',', '.') }}</strong></div>
                <div class="flex justify-between"><span class="text-stone-600">Biaya Operasional:</span><strong class="text-stone-700 tabular-nums">Rp {{ number_format($dailyStats['expenses'], 0, ',', '.') }}</strong></div>
                <div class="flex justify-between pt-2 border-t border-stone-100"><span class="font-bold text-charcoal">Laba Bersih:</span><strong class="font-oswald text-lg {{ $dailyStats['net'] >= 0 ? 'text-emerald-700' : 'text-maroon' }} tabular-nums">Rp {{ number_format($dailyStats['net'], 0, ',', '.') }}</strong></div>
            </div>
        </div>

        <!-- Bulanan -->
        <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
            <div class="flex items-center justify-between border-b border-stone-100 pb-2.5 mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-maroon">Bulan Ini</span>
                <span class="text-[11px] text-stone-500">{{ $monthlyStats['transactions'] }} transaksi</span>
            </div>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-stone-600">Omzet:</span><strong class="text-charcoal tabular-nums">Rp {{ number_format($monthlyStats['omzet'], 0, ',', '.') }}</strong></div>
                <div class="flex justify-between"><span class="text-stone-600">Modal:</span><strong class="text-stone-700 tabular-nums">Rp {{ number_format($monthlyStats['modal'], 0, ',', '.') }}</strong></div>
                <div class="flex justify-between pt-2 border-t border-stone-100"><span class="font-bold text-charcoal">Laba Kotor:</span><strong class="font-oswald text-lg {{ $monthlyStats['profit'] >= 0 ? 'text-emerald-700' : 'text-maroon' }} tabular-nums">Rp {{ number_format($monthlyStats['profit'], 0, ',', '.') }}</strong></div>
                <div class="flex justify-between"><span class="text-stone-600">Biaya Operasional:</span><strong class="text-stone-700 tabular-nums">Rp {{ number_format($monthlyStats['expenses'], 0, ',', '.') }}</strong></div>
                <div class="flex justify-between pt-2 border-t border-stone-100"><span class="font-bold text-charcoal">Laba Bersih:</span><strong class="font-oswald text-lg {{ $monthlyStats['net'] >= 0 ? 'text-emerald-700' : 'text-maroon' }} tabular-nums">Rp {{ number_format($monthlyStats['net'], 0, ',', '.') }}</strong></div>
            </div>
        </div>

        <!-- Periode Terpilih -->
        <div class="bg-cream rounded-2xl border-2 border-charcoal p-5 shadow-hard">
            <div class="flex items-center justify-between border-b border-stone-300 pb-2.5 mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-maroon">Periode: {{ $periodLabel }}</span>
                <span class="text-[11px] font-bold text-charcoal">{{ $filteredStats['transactions'] }} transaksi</span>
            </div>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-stone-700">Omzet:</span><strong class="text-charcoal tabular-nums">Rp {{ number_format($filteredStats['omzet'], 0, ',', '.') }}</strong></div>
                <div class="flex justify-between"><span class="text-stone-700">Modal:</span><strong class="text-stone-700 tabular-nums">Rp {{ number_format($filteredStats['modal'], 0, ',', '.') }}</strong></div>
                <div class="flex justify-between pt-2 border-t border-stone-300"><span class="font-bold text-charcoal">Laba Kotor:</span><strong class="font-oswald text-xl {{ $filteredStats['profit'] >= 0 ? 'text-emerald-700' : 'text-maroon' }} tabular-nums">Rp {{ number_format($filteredStats['profit'], 0, ',', '.') }}</strong></div>
                <div class="flex justify-between"><span class="text-stone-700">Biaya Operasional:</span><strong class="text-stone-700 tabular-nums">Rp {{ number_format($filteredStats['expenses'], 0, ',', '.') }}</strong></div>
                <div class="flex justify-between pt-2 border-t border-stone-300"><span class="font-bold text-charcoal">Laba Bersih:</span><strong class="font-oswald text-xl {{ $filteredStats['net'] >= 0 ? 'text-emerald-700' : 'text-maroon' }} tabular-nums">Rp {{ number_format($filteredStats['net'], 0, ',', '.') }}</strong></div>
            </div>
        </div>
    </div>

    <!-- Filter Periode & Ekspor CSV -->
    <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden"
         x-data="{ period: '{{ $period }}' }">
        <div class="px-5 py-4 bg-cream border-b border-stone-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">
                Filter Laporan (Harian, Bulanan, Rentang Bebas)
            </h2>
            <a href="{{ route('admin.accounting.reports.export', request()->query()) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold uppercase tracking-wider shadow transition w-fit">
                Ekspor CSV
            </a>
        </div>

        <form method="GET" action="{{ route('admin.accounting.reports.index') }}" class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 text-sm items-end">
            <div>
                <label for="period" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Mode Periode</label>
                <select id="period" name="period" x-model="period"
                        class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2.5 focus:border-maroon focus:outline-none">
                    <option value="daily">Harian</option>
                    <option value="monthly">Bulanan</option>
                    <option value="custom">Rentang Tanggal Bebas</option>
                </select>
            </div>

            <div x-show="period === 'daily'">
                <label for="date" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Pilih Tanggal</label>
                <input id="date" type="date" name="date" value="{{ $selectedDate }}"
                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
            </div>

            <div x-show="period === 'monthly'">
                <label for="month" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Pilih Bulan</label>
                <input id="month" type="month" name="month" value="{{ $selectedMonth }}"
                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
            </div>

            <div x-show="period === 'custom'">
                <label for="date_from" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Dari Tanggal</label>
                <input id="date_from" type="date" name="date_from" value="{{ $dateFrom }}"
                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
            </div>

            <div x-show="period === 'custom'">
                <label for="date_to" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Sampai Tanggal</label>
                <input id="date_to" type="date" name="date_to" value="{{ $dateTo }}"
                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit"
                        class="flex-1 px-4 py-2.5 rounded-xl bg-maroon hover:bg-maroon-dark text-white font-oswald uppercase tracking-wider font-bold shadow transition">
                    Tampilkan
                </button>
            </div>
        </form>
    </div>

    <!-- Produk Terlaris & Stok Menipis -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Produk Terlaris -->
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 bg-stone-50 border-b border-stone-200">
                <h2 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">
                    Produk Terlaris ({{ $periodLabel }})
                </h2>
            </div>
            @if(count($topProducts) > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead class="bg-stone-50 text-[11px] font-bold uppercase text-stone-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Produk</th>
                                <th class="px-4 py-3 text-right">Terjual</th>
                                <th class="px-4 py-3 text-right">Omzet</th>
                                <th class="px-4 py-3 text-right">Profit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            @foreach($topProducts as $tp)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-charcoal">{{ $tp['name'] }}</div>
                                        <div class="text-[11px] text-stone-500">{{ $tp['brand'] }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold tabular-nums">
                                        {{ rtrim(rtrim(number_format($tp['qty'], 2, '.', ''), '0'), '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums">
                                        Rp {{ number_format($tp['omzet'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold text-emerald-700 tabular-nums">
                                        Rp {{ number_format($tp['profit'], 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-6 text-center text-xs sm:text-sm text-stone-500">
                    Belum ada penjualan pada periode ini.
                </div>
            @endif
        </div>

        <!-- Daftar Produk Stok Menipis -->
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 bg-amber-50 border-b border-amber-200 flex items-center justify-between">
                <h2 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">
                    Daftar Produk Stok Menipis / Habis
                </h2>
                <span class="text-xs font-bold text-amber-800">{{ $lowStockProducts->count() }} produk</span>
            </div>
            @if($lowStockProducts->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead class="bg-stone-50 text-[11px] font-bold uppercase text-stone-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Produk</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-right">Sisa Stok</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            @foreach($lowStockProducts as $lp)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-charcoal">{{ $lp->name }}</div>
                                        <div class="text-[11px] text-stone-500">{{ $lp->brand }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if($lp->stock_status === 'habis' || $lp->current_stock <= 0)
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold bg-red-100 text-maroon border border-red-300">
                                                {{ $lp->stock_status === 'habis' ? 'SOLD OUT' : 'Stok 0' }}
                                            </span>
                                        @else
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                                Menipis
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-oswald text-lg font-bold {{ $lp->current_stock <= 0 ? 'text-maroon' : 'text-amber-600' }} tabular-nums">
                                        {{ rtrim(rtrim(number_format($lp->current_stock, 2, '.', ''), '0'), '.') ?: '0' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-6 text-center text-xs sm:text-sm text-emerald-700 font-semibold">
                    Semua produk dalam kondisi stok aman.
                </div>
            @endif
        </div>

    </div>

    <!-- Biaya, Metode Bayar & Nilai Persediaan -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Rincian Biaya Operasional -->
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 bg-stone-50 border-b border-stone-200 flex items-center justify-between gap-2">
                <h2 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">Biaya Operasional</h2>
                <a href="{{ route('admin.accounting.expenses.index') }}" class="text-xs font-bold text-maroon hover:underline">Kelola &rarr;</a>
            </div>
            @if($expenseByCategory->isNotEmpty())
                <ul class="divide-y divide-stone-100 text-sm">
                    @foreach($expenseByCategory as $cat => $row)
                        <li class="px-5 py-2.5 flex items-center justify-between gap-3">
                            <span class="text-stone-700">{{ $cat }} <span class="text-[11px] text-stone-400">({{ $row['count'] }}x)</span></span>
                            <strong class="tabular-nums text-charcoal">Rp {{ number_format($row['total'], 0, ',', '.') }}</strong>
                        </li>
                    @endforeach
                    <li class="px-5 py-3 flex items-center justify-between bg-stone-50">
                        <span class="font-bold text-charcoal">Total</span>
                        <strong class="font-oswald text-lg text-maroon tabular-nums">Rp {{ number_format($filteredStats['expenses'], 0, ',', '.') }}</strong>
                    </li>
                </ul>
            @else
                <div class="p-6 text-center text-xs sm:text-sm text-stone-500">Belum ada biaya operasional pada periode ini.</div>
            @endif
        </div>

        <!-- Metode Pembayaran -->
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 bg-stone-50 border-b border-stone-200">
                <h2 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">Omzet per Metode Bayar</h2>
            </div>
            @if($paymentBreakdown->isNotEmpty())
                <ul class="divide-y divide-stone-100 text-sm">
                    @foreach($paymentBreakdown as $method => $row)
                        <li class="px-5 py-2.5 flex items-center justify-between gap-3">
                            <span class="text-stone-700">{{ $method }} <span class="text-[11px] text-stone-400">({{ $row['count'] }} transaksi)</span></span>
                            <strong class="tabular-nums text-charcoal">Rp {{ number_format($row['omzet'], 0, ',', '.') }}</strong>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="p-6 text-center text-xs sm:text-sm text-stone-500">Belum ada penjualan pada periode ini.</div>
            @endif
        </div>

        <!-- Nilai Persediaan -->
        <div class="bg-cream rounded-2xl border-2 border-charcoal p-5 shadow-hard flex flex-col justify-center">
            <span class="text-xs font-bold uppercase tracking-wider text-maroon">Nilai Persediaan Saat Ini</span>
            <strong class="font-oswald text-3xl text-charcoal mt-2 tabular-nums">Rp {{ number_format($inventoryValue, 0, ',', '.') }}</strong>
            <p class="text-[11px] text-stone-600 mt-2">Total stok tersisa &times; harga modal rata-rata tiap produk.</p>
        </div>
    </div>

    <!-- Detail Transaksi Periode -->
    <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
        <div class="px-5 py-4 bg-stone-50 border-b border-stone-200">
            <h2 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">
                Detail Penjualan ({{ $periodLabel }})
            </h2>
        </div>

        @if($sales->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50 text-[11px] font-bold uppercase text-stone-600">
                        <tr>
                            <th class="px-4 py-3 text-left">Kwitansi</th>
                            <th class="px-4 py-3 text-left">Tanggal</th>
                            <th class="px-4 py-3 text-left">Pelanggan</th>
                            <th class="px-4 py-3 text-right">Omzet</th>
                            <th class="px-4 py-3 text-right">Modal</th>
                            <th class="px-4 py-3 text-right">Profit</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        @foreach($sales as $sale)
                            <tr class="hover:bg-cream-light/40">
                                <td class="px-4 py-3 font-mono font-bold text-xs text-maroon">{{ $sale->receipt_number }}</td>
                                <td class="px-4 py-3 text-xs text-stone-600">{{ optional($sale->sale_date)->format('d M Y') }}</td>
                                <td class="px-4 py-3 font-semibold text-charcoal">{{ $sale->customer_name }}</td>
                                <td class="px-4 py-3 text-right font-bold tabular-nums">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-stone-600 tabular-nums">Rp {{ number_format($sale->total_cost, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right font-bold text-emerald-700 tabular-nums">Rp {{ number_format($sale->total_profit, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.accounting.sales.receipt', $sale) }}"
                                       class="px-2.5 py-1 rounded-lg bg-charcoal hover:bg-maroon text-white text-xs font-bold transition">
                                        Kwitansi
                                    </a>
                                    <a href="{{ route('admin.accounting.sales.pdf', $sale) }}"
                                       class="px-2.5 py-1 rounded-lg border border-maroon text-maroon hover:bg-maroon hover:text-white text-xs font-bold transition ml-1">
                                        PDF
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-8 text-center text-sm text-stone-500">
                Tidak ada transaksi penjualan pada rentang tanggal yang dipilih.
            </div>
        @endif
    </div>

</div>
@endsection
