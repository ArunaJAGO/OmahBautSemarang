@extends('layouts.admin')

@section('title', 'Biaya Operasional')
@section('heading', 'Biaya Operasional Toko')

@section('content')
<div class="space-y-6" x-data="{ edit: null }">

    <!-- Ringkasan Bulan -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="bg-cream rounded-2xl border-2 border-charcoal p-5 shadow-hard">
            <span class="text-xs font-bold uppercase tracking-wider text-maroon">Total Biaya {{ $monthLabel }}</span>
            <strong class="block font-oswald text-3xl text-charcoal mt-2 tabular-nums">Rp {{ number_format($total, 0, ',', '.') }}</strong>
            <p class="text-[11px] text-stone-600 mt-1">{{ $expenses->count() }} catatan. Total ini mengurangi laba kotor di Laporan Keuangan.</p>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 bg-stone-50 border-b border-stone-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <h2 class="font-oswald text-base sm:text-lg font-bold uppercase text-charcoal tracking-tight">Per Kategori</h2>
                <form method="GET" action="{{ route('admin.accounting.expenses.index') }}" class="flex items-center gap-2">
                    <input type="month" name="month" value="{{ $month }}"
                           class="rounded-xl border border-stone-300 bg-white px-3 py-1.5 text-sm focus:border-maroon focus:outline-none">
                    <button type="submit"
                            class="px-4 py-1.5 rounded-xl bg-maroon hover:bg-maroon-dark text-white text-xs font-bold uppercase tracking-wider transition">
                        Tampilkan
                    </button>
                </form>
            </div>
            @if($byCategory->isNotEmpty())
                <ul class="divide-y divide-stone-100 text-sm">
                    @foreach($byCategory as $cat => $amount)
                        <li class="px-5 py-2.5 flex items-center justify-between gap-3">
                            <span class="text-stone-700">{{ $cat }}</span>
                            <strong class="tabular-nums text-charcoal">Rp {{ number_format($amount, 0, ',', '.') }}</strong>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="p-6 text-center text-sm text-stone-500">Belum ada biaya pada bulan ini.</div>
            @endif
        </div>
    </div>

    <!-- Form Tambah Biaya -->
    <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
        <div class="px-5 py-4 bg-cream border-b border-stone-200">
            <h2 class="font-oswald text-lg sm:text-xl font-bold uppercase text-charcoal tracking-tight">Catat Biaya Baru</h2>
            <p class="text-xs text-stone-600">Gaji, ongkir, listrik, sewa, dan pengeluaran lain di luar pembelian barang.</p>
        </div>
        <form method="POST" action="{{ route('admin.accounting.expenses.store') }}" class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
            @csrf
            <div>
                <label for="expense_date" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">Tanggal</label>
                <input id="expense_date" type="date" name="expense_date" value="{{ old('expense_date', date('Y-m-d')) }}" required
                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 focus:border-maroon focus:bg-white focus:outline-none">
            </div>
            <div>
                <label for="category" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">Kategori</label>
                <select id="category" name="category" required
                        class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 focus:border-maroon focus:bg-white focus:outline-none">
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="description" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">Keterangan</label>
                <input id="description" type="text" name="description" value="{{ old('description') }}" required maxlength="255"
                       placeholder="Contoh: Ongkir kirim ke proyek Ungaran"
                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 focus:border-maroon focus:bg-white focus:outline-none">
            </div>
            <div>
                <label for="amount" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">Nominal (Rp)</label>
                <input id="amount" type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required
                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 focus:border-maroon focus:bg-white focus:outline-none">
            </div>
            <div class="sm:col-span-2">
                <label for="notes" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">Catatan (Opsional)</label>
                <input id="notes" type="text" name="notes" value="{{ old('notes') }}" maxlength="1000"
                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 focus:border-maroon focus:bg-white focus:outline-none">
            </div>
            <div class="flex items-end">
                <button type="submit"
                        class="w-full px-6 py-2.5 rounded-xl bg-maroon hover:bg-maroon-dark text-white font-oswald text-base uppercase tracking-wider font-bold shadow transition">
                    Simpan Biaya
                </button>
            </div>
        </form>
    </div>

    <!-- Riwayat Biaya -->
    <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
        <div class="px-5 py-4 bg-stone-50 border-b border-stone-200">
            <h2 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">Riwayat Biaya ({{ $monthLabel }})</h2>
        </div>

        @if($expenses->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50">
                        <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-stone-600">
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Keterangan</th>
                            <th class="px-4 py-3 text-right">Nominal</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200 bg-white">
                        @foreach($expenses as $exp)
                            <tr class="hover:bg-cream-light/40">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-stone-600">{{ optional($exp->expense_date)->format('d M Y') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs font-semibold text-charcoal">{{ $exp->category }}</td>
                                <td class="px-4 py-3">
                                    <div class="text-charcoal">{{ $exp->description }}</div>
                                    @if($exp->notes)
                                        <div class="text-[11px] text-stone-500">{{ $exp->notes }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-bold text-maroon tabular-nums">
                                    Rp {{ number_format($exp->amount, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                @click="edit = @js([
                                                    'id' => $exp->id,
                                                    'expense_date' => optional($exp->expense_date)->format('Y-m-d'),
                                                    'category' => $exp->category,
                                                    'description' => $exp->description,
                                                    'amount' => $exp->amount,
                                                    'notes' => $exp->notes,
                                                ])"
                                                class="px-2.5 py-1.5 rounded-lg bg-charcoal hover:bg-maroon text-white text-xs font-bold transition">
                                            Edit
                                        </button>
                                        <form method="POST"
                                              action="{{ route('admin.accounting.expenses.destroy', $exp) }}"
                                              onsubmit="return confirm('Hapus catatan biaya ini?')">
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
            <div class="p-8 text-center text-sm text-stone-500">Belum ada biaya operasional tercatat pada bulan ini.</div>
        @endif
    </div>

    <!-- Modal Edit Biaya -->
    <div x-show="edit" x-cloak
         class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-charcoal/70"
         @click.self="edit = null"
         @keydown.escape.window="edit = null">
        <template x-if="edit">
            <div class="w-full max-w-lg bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
                <div class="px-5 py-4 bg-cream border-b border-stone-200">
                    <h3 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">Edit Biaya</h3>
                </div>
                <form method="POST"
                      :action="'{{ route('admin.accounting.expenses.index') }}/' + edit.id"
                      class="p-5 space-y-4 text-sm">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Tanggal</label>
                            <input type="date" name="expense_date" x-model="edit.expense_date" required
                                   class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Kategori</label>
                            <select name="category" x-model="edit.category" required
                                    class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Keterangan</label>
                            <input type="text" name="description" x-model="edit.description" required maxlength="255"
                                   class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Nominal (Rp)</label>
                            <input type="number" step="0.01" min="0.01" name="amount" x-model="edit.amount" required
                                   class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Catatan</label>
                            <input type="text" name="notes" x-model="edit.notes" maxlength="1000"
                                   class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
                        </div>
                    </div>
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
@endsection
