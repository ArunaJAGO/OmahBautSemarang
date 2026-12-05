@extends('layouts.admin')

@section('title', 'Stok Masuk')
@section('heading', 'Stok Masuk & Modal Rata-Rata')

@section('content')
<div class="space-y-6"
     x-data="{
         rows: [{ product_id: '{{ $products->first()?->id ?? '' }}', quantity: 1, unit: 'dus', unit_cost: 0, notes: '' }],
         addRow() {
             this.rows.push({ product_id: '{{ $products->first()?->id ?? '' }}', quantity: 1, unit: 'dus', unit_cost: 0, notes: '' });
         },
         removeRow(idx) {
             if (this.rows.length > 1) this.rows.splice(idx, 1);
         },
         totalBatchCost() {
             return this.rows.reduce((sum, r) => sum + ((Number(r.quantity) || 0) * (Number(r.unit_cost) || 0)), 0);
         },
         formatRp(val) {
             return 'Rp ' + Math.round(val).toLocaleString('id-ID');
         }
     }">

    <!-- Ringkasan Stok & Modal Terkini -->
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 bg-stone-50 border-b border-stone-200 flex items-center justify-between">
            <h2 class="font-oswald text-base sm:text-lg font-bold uppercase text-charcoal tracking-tight">
                Ringkasan Stok &amp; Modal Rata-Rata Bergerak
            </h2>
            <span class="text-xs text-stone-500">Stok = Total Masuk &minus; Total Terjual</span>
        </div>
        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($products as $prod)
                <div class="rounded-xl border border-stone-200 bg-cream-light/40 px-4 py-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-charcoal truncate">{{ $prod->name }}</div>
                        <div class="text-[11px] text-stone-600 mt-0.5">
                            Modal Avg: <strong class="text-maroon">Rp {{ number_format((float) $prod->avg_cost_price, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="font-oswald text-xl font-bold {{ $prod->current_stock <= 10 ? 'text-amber-600' : 'text-emerald-700' }}">
                            {{ rtrim(rtrim(number_format($prod->current_stock, 2, '.', ''), '0'), '.') ?: '0' }}
                        </span>
                        <span class="block text-[10px] uppercase text-stone-500 font-bold">Stok</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Form Multi-Row Stok Masuk -->
    <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
        <div class="px-5 py-4 bg-cream border-b border-stone-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-oswald text-lg sm:text-xl font-bold uppercase text-charcoal tracking-tight">
                    Input Stok Masuk (Banyak Baris)
                </h2>
                <p class="text-xs text-stone-600">
                    Menambah stok sekaligus menghitung ulang harga modal rata-rata bergerak setiap produk.
                </p>
            </div>
            <button type="button"
                    @click="addRow()"
                    class="inline-flex items-center px-4 py-2 rounded-xl bg-charcoal hover:bg-maroon text-white text-xs font-bold uppercase tracking-wider transition w-fit">
                + Tambah Baris
            </button>
        </div>

        <form method="POST" action="{{ route('admin.accounting.stock-ins.store') }}" class="p-5 sm:p-6 space-y-5 text-sm">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="stocked_at" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">
                        Tanggal Stok Masuk
                    </label>
                    <input id="stocked_at"
                           type="date"
                           name="stocked_at"
                           value="{{ old('stocked_at', date('Y-m-d')) }}"
                           required
                           class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 focus:border-maroon focus:bg-white focus:outline-none">
                </div>
                <div class="sm:col-span-2">
                    <label for="batch_notes" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">
                        Catatan Pembelian / Supplier (Opsional)
                    </label>
                    <input id="batch_notes"
                           type="text"
                           name="notes"
                           value="{{ old('notes') }}"
                           placeholder="Contoh: Nota Supplier Naga Jaya #INV-1204"
                           class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 focus:border-maroon focus:bg-white focus:outline-none">
                </div>
            </div>

            <!-- Dynamic Rows -->
            <div class="space-y-3">
                <div class="hidden lg:grid lg:grid-cols-12 gap-3 text-[11px] font-bold uppercase tracking-wider text-stone-500 px-1">
                    <div class="col-span-4">Produk</div>
                    <div class="col-span-2">Jumlah</div>
                    <div class="col-span-2">Satuan</div>
                    <div class="col-span-2">Harga Modal / Satuan</div>
                    <div class="col-span-2 text-right">Subtotal / Aksi</div>
                </div>

                <template x-for="(row, idx) in rows" :key="idx">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 p-3.5 rounded-xl border border-stone-200 bg-stone-50/70 items-center">
                        <div class="lg:col-span-4">
                            <label class="lg:hidden block text-[11px] font-bold uppercase text-stone-500 mb-1">Produk</label>
                            <select :name="`items[${idx}][product_id]`" x-model="row.product_id" required
                                    class="w-full rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-maroon focus:outline-none">
                                @foreach($products as $prod)
                                    <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="lg:col-span-2">
                            <label class="lg:hidden block text-[11px] font-bold uppercase text-stone-500 mb-1">Jumlah</label>
                            <input type="number" step="0.01" min="0.01" :name="`items[${idx}][quantity]`" x-model="row.quantity" required
                                   class="w-full rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-maroon focus:outline-none">
                        </div>

                        <div class="lg:col-span-2">
                            <label class="lg:hidden block text-[11px] font-bold uppercase text-stone-500 mb-1">Satuan</label>
                            <input type="text" :name="`items[${idx}][unit]`" x-model="row.unit" required list="unit-presets"
                                   placeholder="dus / roll / pcs"
                                   class="w-full rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-maroon focus:outline-none">
                        </div>

                        <div class="lg:col-span-2">
                            <label class="lg:hidden block text-[11px] font-bold uppercase text-stone-500 mb-1">Modal / Satuan (Rp)</label>
                            <input type="number" step="0.01" min="0" :name="`items[${idx}][unit_cost]`" x-model="row.unit_cost" required
                                   class="w-full rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs sm:text-sm focus:border-maroon focus:outline-none">
                        </div>

                        <div class="lg:col-span-2 flex items-center justify-between lg:justify-end gap-2">
                            <span class="font-bold text-xs text-charcoal tabular-nums"
                                  x-text="formatRp((Number(row.quantity) || 0) * (Number(row.unit_cost) || 0))"></span>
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

            <datalist id="unit-presets">
                <option value="dus">
                <option value="pcs">
                <option value="kotak">
                <option value="roll">
                <option value="meter">
            </datalist>

            <div class="pt-4 border-t border-stone-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="text-sm">
                    <span class="text-stone-600">Total Nilai Stok Masuk:</span>
                    <strong class="font-oswald text-2xl text-maroon ml-2" x-text="formatRp(totalBatchCost())"></strong>
                </div>
                <button type="submit"
                        class="px-6 py-3 rounded-xl bg-maroon hover:bg-maroon-dark text-white font-oswald text-base uppercase tracking-wider font-bold shadow transition">
                    Simpan Stok Masuk
                </button>
            </div>
        </form>
    </div>

    <!-- Riwayat Stok Masuk -->
    <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden"
         x-data="{ edit: null }">
        <div class="px-5 py-4 bg-stone-50 border-b border-stone-200">
            <h2 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">
                Riwayat Stok Masuk Terbaru
            </h2>
        </div>

        @if($stockIns->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50">
                        <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-stone-600">
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Produk</th>
                            <th class="px-4 py-3 text-right">Jumlah</th>
                            <th class="px-4 py-3 text-right">Modal / Satuan</th>
                            <th class="px-4 py-3 text-right">Total Modal</th>
                            <th class="px-4 py-3">Catatan</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200 bg-white">
                        @foreach($stockIns as $in)
                            <tr class="hover:bg-cream-light/40">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-stone-600">
                                    {{ optional($in->stocked_at)->format('d M Y') }}
                                </td>
                                <td class="px-4 py-3 font-semibold text-charcoal">
                                    {{ $in->product?->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-bold text-emerald-700">
                                    +{{ rtrim(rtrim(number_format($in->quantity, 2, '.', ''), '0'), '.') }} {{ $in->unit }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                    Rp {{ number_format($in->unit_cost, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-semibold tabular-nums">
                                    Rp {{ number_format($in->total_cost, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-xs text-stone-500">
                                    {{ $in->notes ?: '-' }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                @click="edit = @js([
                                                    'id' => $in->id,
                                                    'product' => $in->product?->name ?? '-',
                                                    'stocked_at' => optional($in->stocked_at)->format('Y-m-d'),
                                                    'quantity' => $in->quantity,
                                                    'unit' => $in->unit,
                                                    'unit_cost' => $in->unit_cost,
                                                    'notes' => $in->notes,
                                                ])"
                                                class="px-2.5 py-1.5 rounded-lg bg-charcoal hover:bg-maroon text-white text-xs font-bold transition">
                                            Edit
                                        </button>
                                        <form method="POST"
                                              action="{{ route('admin.accounting.stock-ins.destroy', $in) }}"
                                              onsubmit="return confirm('Hapus catatan stok masuk ini? Stok dan harga modal rata-rata akan dihitung ulang.')">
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
                Belum ada catatan stok masuk. Gunakan formulir di atas untuk menambahkan stok awal barang.
            </div>
        @endif
        <!-- Modal Edit Stok Masuk -->
        <div x-show="edit" x-cloak
             class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-charcoal/70"
             @click.self="edit = null"
             @keydown.escape.window="edit = null">
            <template x-if="edit">
                <div class="w-full max-w-lg bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
                    <div class="px-5 py-4 bg-cream border-b border-stone-200">
                        <h3 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">Edit Stok Masuk</h3>
                        <p class="text-xs text-stone-600" x-text="edit.product"></p>
                    </div>
                    <form method="POST"
                          :action="'{{ route('admin.accounting.stock-ins.index') }}/' + edit.id"
                          class="p-5 space-y-4 text-sm">
                        @csrf
                        @method('PATCH')
                        <div class="grid grid-cols-2 gap-3">
                            <div class="col-span-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Tanggal</label>
                                <input type="date" name="stocked_at" x-model="edit.stocked_at" required
                                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Jumlah</label>
                                <input type="number" step="0.01" min="0.01" name="quantity" x-model="edit.quantity" required
                                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Satuan</label>
                                <input type="text" name="unit" x-model="edit.unit" required list="unit-presets"
                                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Modal / Satuan (Rp)</label>
                                <input type="number" step="0.01" min="0" name="unit_cost" x-model="edit.unit_cost" required
                                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Catatan</label>
                                <input type="text" name="notes" x-model="edit.notes"
                                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
                            </div>
                        </div>
                        <p class="text-[11px] text-stone-500">Produk tidak bisa diganti. Bila salah produk, hapus catatan ini lalu input ulang.</p>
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
