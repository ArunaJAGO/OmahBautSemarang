@extends('layouts.admin')

@section('title', 'Penjualan & Kwitansi')
@section('heading', 'Penjualan & Kwitansi PDF')

@php
    $productMeta = $products->mapWithKeys(fn ($p) => [
        $p->id => [
            'name' => $p->name,
            'stock' => (float) $p->current_stock,
            'avg_cost' => (float) $p->avg_cost_price,
        ],
    ]);
@endphp

@section('content')
<div class="space-y-6"
     x-data="{
         catalog: @js($productMeta),
         rows: [{ product_id: '{{ $products->first()?->id ?? '' }}', quantity: 1, selling_price: 0 }],
         addRow() {
             this.rows.push({ product_id: '{{ $products->first()?->id ?? '' }}', quantity: 1, selling_price: 0 });
         },
         removeRow(idx) {
             if (this.rows.length > 1) this.rows.splice(idx, 1);
         },
         stockOf(pid) {
             return this.catalog[pid] ? Number(this.catalog[pid].stock) : 0;
         },
         costOf(pid) {
             return this.catalog[pid] ? Number(this.catalog[pid].avg_cost) : 0;
         },
         rowProfit(row) {
             return ((Number(row.selling_price) || 0) - this.costOf(row.product_id)) * (Number(row.quantity) || 0);
         },
         totalOmzet() {
             return this.rows.reduce((sum, r) => sum + ((Number(r.quantity) || 0) * (Number(r.selling_price) || 0)), 0);
         },
         totalProfit() {
             return this.rows.reduce((sum, r) => sum + this.rowProfit(r), 0);
         },
         formatRp(val) {
             return 'Rp ' + Math.round(val).toLocaleString('id-ID');
         }
     }">

    @if(session('created_sale_id'))
        <div class="rounded-2xl border-2 border-emerald-500 bg-emerald-50 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 block">Kwitansi Siap Dicetak</span>
                <p class="text-sm font-bold text-charcoal mt-0.5">{{ session('status') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('admin.accounting.sales.receipt', session('created_sale_id')) }}"
                   class="px-4 py-2 rounded-xl bg-charcoal hover:bg-maroon text-white text-xs font-bold uppercase tracking-wider transition">
                    Lihat &amp; Cetak Kwitansi
                </a>
                <a href="{{ route('admin.accounting.sales.pdf', session('created_sale_id')) }}"
                   class="px-4 py-2 rounded-xl bg-maroon hover:bg-maroon-dark text-white text-xs font-bold uppercase tracking-wider transition">
                    Unduh PDF
                </a>
            </div>
        </div>
    @endif

    <!-- Form Penjualan Multi-Baris -->
    <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
        <div class="px-5 py-4 bg-cream border-b border-stone-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-oswald text-lg sm:text-xl font-bold uppercase text-charcoal tracking-tight">
                    Catat Penjualan Baru (Kwitansi Otomatis KW-YYYYMMDD-NNN)
                </h2>
                <p class="text-xs text-stone-600">
                    Modal rata-rata saat transaksi otomatis disimpan sebagai snapshot. Penjualan ditolak jika stok akan menjadi negatif.
                </p>
            </div>
            <button type="button"
                    @click="addRow()"
                    class="inline-flex items-center px-4 py-2 rounded-xl bg-charcoal hover:bg-maroon text-white text-xs font-bold uppercase tracking-wider transition w-fit">
                + Tambah Baris
            </button>
        </div>

        <form method="POST" action="{{ route('admin.accounting.sales.store') }}" class="p-5 sm:p-6 space-y-5 text-sm">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label for="customer_name" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">
                        Nama Pelanggan / Proyek
                    </label>
                    <input id="customer_name"
                           type="text"
                           name="customer_name"
                           value="{{ old('customer_name') }}"
                           required
                           placeholder="Contoh: Pak Budi / CV Karya Mandiri"
                           class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 focus:border-maroon focus:bg-white focus:outline-none">
                </div>

                <div>
                    <label for="sale_date" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">
                        Tanggal Penjualan
                    </label>
                    <input id="sale_date"
                           type="date"
                           name="sale_date"
                           value="{{ old('sale_date', date('Y-m-d')) }}"
                           required
                           class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 focus:border-maroon focus:bg-white focus:outline-none">
                </div>

                <div>
                    <label for="payment_method" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">
                        Metode Bayar
                    </label>
                    <select id="payment_method"
                            name="payment_method"
                            class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 focus:border-maroon focus:bg-white focus:outline-none">
                        @foreach(['Tunai', 'Transfer BCA', 'Transfer BRI', 'QRIS', 'Tempo / Proyek'] as $method)
                            <option value="{{ $method }}" @selected(old('payment_method', 'Tunai') === $method)>{{ $method }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="sale_notes" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">
                        Catatan (Opsional)
                    </label>
                    <input id="sale_notes"
                           type="text"
                           name="notes"
                           value="{{ old('notes') }}"
                           placeholder="Keterangan kirim / ambil di toko"
                           class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 focus:border-maroon focus:bg-white focus:outline-none">
                </div>
            </div>

            <!-- Dynamic Sale Items -->
            <div class="space-y-3">
                <div class="hidden lg:grid lg:grid-cols-12 gap-3 text-[11px] font-bold uppercase tracking-wider text-stone-500 px-1">
                    <div class="col-span-4">Produk (Stok &amp; Modal Snapshot)</div>
                    <div class="col-span-2">Jumlah</div>
                    <div class="col-span-2">Harga Jual / Satuan</div>
                    <div class="col-span-2 text-right">Estimasi Profit</div>
                    <div class="col-span-2 text-right">Subtotal / Aksi</div>
                </div>

                <template x-for="(row, idx) in rows" :key="idx">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 p-3.5 rounded-xl border border-stone-200 bg-stone-50/70 items-center">
                        <div class="lg:col-span-4">
                            <label class="lg:hidden block text-[11px] font-bold uppercase text-stone-500 mb-1">Produk</label>
                            <select :name="`items[${idx}][product_id]`" x-model="row.product_id" required
                                    class="w-full rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-maroon focus:outline-none">
                                @foreach($products as $prod)
                                    <option value="{{ $prod->id }}">
                                        {{ $prod->name }} (Stok: {{ rtrim(rtrim(number_format($prod->current_stock, 2, '.', ''), '0'), '.') ?: '0' }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="text-[11px] mt-1 flex items-center justify-between">
                                <span :class="stockOf(row.product_id) <= 0 ? 'text-maroon font-bold' : 'text-stone-500'">
                                    Tersedia: <strong x-text="stockOf(row.product_id)"></strong>
                                </span>
                                <span class="text-stone-500">
                                    Modal: <strong x-text="formatRp(costOf(row.product_id))"></strong>
                                </span>
                            </div>
                        </div>

                        <div class="lg:col-span-2">
                            <label class="lg:hidden block text-[11px] font-bold uppercase text-stone-500 mb-1">Jumlah</label>
                            <input type="number" step="0.01" min="0.01" :name="`items[${idx}][quantity]`" x-model="row.quantity" required
                                   :class="Number(row.quantity) > stockOf(row.product_id) ? 'border-red-500 bg-red-50' : 'border-stone-300 bg-white'"
                                   class="w-full rounded-xl border px-3 py-2 text-xs sm:text-sm focus:border-maroon focus:outline-none">
                            <span x-show="Number(row.quantity) > stockOf(row.product_id)"
                                  class="text-[10px] font-bold text-maroon block mt-0.5">
                                Melebihi stok!
                            </span>
                        </div>

                        <div class="lg:col-span-2">
                            <label class="lg:hidden block text-[11px] font-bold uppercase text-stone-500 mb-1">Harga Jual (Rp)</label>
                            <input type="number" step="0.01" min="0" :name="`items[${idx}][selling_price]`" x-model="row.selling_price" required
                                   class="w-full rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-maroon focus:outline-none">
                        </div>

                        <div class="lg:col-span-2 lg:text-right">
                            <label class="lg:hidden block text-[11px] font-bold uppercase text-stone-500 mb-1">Profit Baris</label>
                            <span class="text-xs font-bold tabular-nums"
                                  :class="rowProfit(row) >= 0 ? 'text-emerald-700' : 'text-maroon'"
                                  x-text="formatRp(rowProfit(row))"></span>
                        </div>

                        <div class="lg:col-span-2 flex items-center justify-between lg:justify-end gap-2">
                            <span class="font-bold text-xs text-charcoal tabular-nums"
                                  x-text="formatRp((Number(row.quantity) || 0) * (Number(row.selling_price) || 0))"></span>
                            <button type="button"
                                    @click="removeRow(idx)"
                                    x-show="rows.length > 1"
                                    class="px-2.5 py-1.5 rounded-lg border border-red-300 bg-red-50 hover:bg-maroon text-maroon hover:text-white text-xs font-bold transition">
                                Hapus
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="pt-4 border-t border-stone-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-6 text-sm">
                    <div>
                        <span class="text-stone-600">Total Omzet:</span>
                        <strong class="font-oswald text-2xl text-charcoal ml-1" x-text="formatRp(totalOmzet())"></strong>
                    </div>
                    <div>
                        <span class="text-stone-600">Estimasi Profit:</span>
                        <strong class="font-oswald text-2xl ml-1"
                                :class="totalProfit() >= 0 ? 'text-emerald-700' : 'text-maroon'"
                                x-text="formatRp(totalProfit())"></strong>
                    </div>
                </div>
                <button type="submit"
                        class="px-6 py-3 rounded-xl bg-maroon hover:bg-maroon-dark text-white font-oswald text-base uppercase tracking-wider font-bold shadow transition">
                    Simpan Penjualan &amp; Buat Kwitansi
                </button>
            </div>
        </form>
    </div>

    <!-- Daftar Penjualan & Kwitansi -->
    <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden"
         x-data="{ edit: null }">
        <div class="px-5 py-4 bg-stone-50 border-b border-stone-200">
            <h2 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">
                Riwayat Penjualan &amp; Kwitansi Terbaru
            </h2>
        </div>

        @if($sales->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50">
                        <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-stone-600">
                            <th class="px-4 py-3">No. Kwitansi</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Pelanggan</th>
                            <th class="px-4 py-3">Metode</th>
                            <th class="px-4 py-3 text-right">Omzet</th>
                            <th class="px-4 py-3 text-right">Modal</th>
                            <th class="px-4 py-3 text-right">Profit</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200 bg-white">
                        @foreach($sales as $sale)
                            <tr class="hover:bg-cream-light/40">
                                <td class="px-4 py-3 font-mono font-bold text-xs text-maroon whitespace-nowrap">
                                    {{ $sale->receipt_number }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-stone-600">
                                    {{ optional($sale->sale_date)->format('d M Y') }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-charcoal">{{ $sale->customer_name }}</div>
                                    <div class="text-[11px] text-stone-500">{{ $sale->items->count() }} item barang</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-stone-600 whitespace-nowrap">
                                    {{ $sale->payment_method }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-bold text-charcoal tabular-nums">
                                    Rp {{ number_format($sale->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap text-stone-600 tabular-nums">
                                    Rp {{ number_format($sale->total_cost, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-bold {{ $sale->total_profit >= 0 ? 'text-emerald-700' : 'text-maroon' }} tabular-nums">
                                    Rp {{ number_format($sale->total_profit, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.accounting.sales.receipt', $sale) }}"
                                           class="px-2.5 py-1.5 rounded-lg bg-charcoal hover:bg-maroon text-white text-xs font-bold transition">
                                            Cetak
                                        </a>
                                        <a href="{{ route('admin.accounting.sales.pdf', $sale) }}"
                                           class="px-2.5 py-1.5 rounded-lg border border-maroon text-maroon hover:bg-maroon hover:text-white text-xs font-bold transition">
                                            PDF
                                        </a>
                                        <button type="button"
                                                @click="edit = @js([
                                                    'id' => $sale->id,
                                                    'receipt_number' => $sale->receipt_number,
                                                    'customer_name' => $sale->customer_name,
                                                    'sale_date' => optional($sale->sale_date)->format('Y-m-d'),
                                                    'payment_method' => $sale->payment_method,
                                                    'notes' => $sale->notes,
                                                ])"
                                                class="px-2.5 py-1.5 rounded-lg border border-stone-400 text-stone-700 hover:bg-stone-800 hover:text-white text-xs font-bold transition">
                                            Edit
                                        </button>
                                        <form method="POST"
                                              action="{{ route('admin.accounting.sales.destroy', $sale) }}"
                                              onsubmit="return confirm('Hapus penjualan {{ $sale->receipt_number }}? Stok barang akan kembali dan omzet laporan berkurang. Tindakan ini tidak bisa dibatalkan.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-2.5 py-1.5 rounded-lg border border-red-300 bg-red-50 hover:bg-maroon text-maroon hover:text-white text-xs font-bold transition">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-8 text-center text-sm text-stone-500">
                Belum ada transaksi penjualan tercatat. Pastikan stok masuk sudah diisi sebelum mencatat penjualan.
            </div>
        @endif
        <!-- Modal Edit Data Kwitansi -->
        <div x-show="edit" x-cloak
             class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-charcoal/70"
             @click.self="edit = null"
             @keydown.escape.window="edit = null">
            <template x-if="edit">
                <div class="w-full max-w-lg bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
                    <div class="px-5 py-4 bg-cream border-b border-stone-200">
                        <h3 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">Edit Data Kwitansi</h3>
                        <p class="text-xs font-mono text-maroon" x-text="edit.receipt_number"></p>
                    </div>
                    <form method="POST"
                          :action="'{{ route('admin.accounting.sales.index') }}/' + edit.id"
                          class="p-5 space-y-4 text-sm">
                        @csrf
                        @method('PATCH')
                        <div class="grid grid-cols-2 gap-3">
                            <div class="col-span-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Nama Pelanggan</label>
                                <input type="text" name="customer_name" x-model="edit.customer_name" required
                                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Tanggal</label>
                                <input type="date" name="sale_date" x-model="edit.sale_date" required
                                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Metode Bayar</label>
                                <select name="payment_method" x-model="edit.payment_method" required
                                        class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
                                    @foreach(['Tunai', 'Transfer BCA', 'Transfer BRI', 'QRIS', 'Tempo / Proyek'] as $method)
                                        <option value="{{ $method }}">{{ $method }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Catatan</label>
                                <input type="text" name="notes" x-model="edit.notes"
                                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
                            </div>
                        </div>
                        <p class="text-[11px] text-stone-500">Barang, jumlah, dan harga tidak bisa diubah di sini. Bila item salah, hapus penjualan lalu input ulang.</p>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="edit = null"
                                    class="px-4 py-2 rounded-xl border border-stone-300 text-stone-700 hover:bg-stone-100 text-xs font-bold uppercase tracking-wider transition">
                                Batal
                            </button>
                            <button type="submit"
                                    class="px-5 py-2 rounded-xl bg-maroon hover:bg-maroon-dark text-white text-xs font-bold uppercase tracking-wider shadow transition">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </template>
        </div>
    </div>

</div>
@endsection
