@extends('layouts.admin')

@section('title', 'Produk & Stok')
@section('heading', 'Produk & Stok Katalog')

@section('content')
<div x-data="{
        summary: {
            total: {{ $summary['total'] }},
            ready: {{ $summary['ready'] }},
            menipis: {{ $summary['menipis'] }},
            habis: {{ $summary['habis'] }},
        },
        editingProduct: null,
        openEdit(product) {
            this.editingProduct = { ...product };
        },
        closeEdit() {
            this.editingProduct = null;
        }
    }">

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-stone-200 p-4 sm:p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-stone-500 block">Total Produk</span>
            <span class="font-oswald text-3xl font-bold text-charcoal mt-1 block" x-text="summary.total">{{ $summary['total'] }}</span>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200 p-4 sm:p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 block">Ready Stok</span>
            <span class="font-oswald text-3xl font-bold text-emerald-700 mt-1 block" x-text="summary.ready">{{ $summary['ready'] }}</span>
        </div>
        <div class="bg-white rounded-2xl border border-amber-200 p-4 sm:p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700 block">Stok Menipis</span>
            <span class="font-oswald text-3xl font-bold text-amber-600 mt-1 block" x-text="summary.menipis">{{ $summary['menipis'] }}</span>
        </div>
        <div class="bg-white rounded-2xl border border-red-200 p-4 sm:p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-maroon block">Sold Out</span>
            <span class="font-oswald text-3xl font-bold text-maroon mt-1 block" x-text="summary.habis">{{ $summary['habis'] }}</span>
        </div>
    </div>

    <!-- Products Table Card -->
    <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
        <div class="px-5 py-4 bg-cream border-b border-stone-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-oswald text-lg sm:text-xl font-bold uppercase text-charcoal tracking-tight">
                    Daftar Produk Katalog ({{ $products->count() }} Item)
                </h2>
                <p class="text-xs text-stone-600">
                    Ubah dropdown status stok untuk menyimpan langsung dan memperbarui tampilan di halaman utama.
                </p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full bg-white border border-stone-300 text-[11px] font-semibold text-stone-700 w-fit">
                Auto-Save Aktif
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200 text-sm">
                <thead class="bg-stone-50">
                    <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-stone-600">
                        <th class="px-4 py-3.5 w-14 text-center">Urut</th>
                        <th class="px-4 py-3.5">Produk &amp; Merek</th>
                        <th class="px-4 py-3.5">Kategori</th>
                        <th class="px-4 py-3.5 hidden xl:table-cell">Spesifikasi</th>
                        <th class="px-4 py-3.5 text-right whitespace-nowrap">Stok</th>
                        <th class="px-4 py-3.5 text-right whitespace-nowrap">Modal Rata-Rata</th>
                        <th class="px-4 py-3.5 w-52">Status Stok</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200 bg-white">
                    @foreach($products as $product)
                        <tr x-data="{
                                status: '{{ $product->stock_status }}',
                                saving: false,
                                async saveStock() {
                                    const prev = this.status;
                                    this.saving = true;
                                    try {
                                        const res = await fetch('{{ route('admin.products.update-stock', $product) }}', {
                                            method: 'PATCH',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'Accept': 'application/json',
                                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                                            },
                                            body: JSON.stringify({ stock_status: this.status })
                                        });
                                        if (!res.ok) throw new Error('Gagal menyimpan status');
                                        const data = await res.json();
                                        if (data.summary) {
                                            summary = data.summary;
                                        }
                                        if (window.resetAdminSessionTimer) {
                                            window.resetAdminSessionTimer();
                                        }
                                        $dispatch('admin-toast', { message: data.message, type: 'success' });
                                    } catch (e) {
                                        this.status = prev;
                                        $dispatch('admin-toast', { message: 'Gagal menyimpan perubahan stok.', type: 'error' });
                                    } finally {
                                        this.saving = false;
                                    }
                                }
                            }"
                            :class="status === 'habis' ? 'bg-stone-50/90' : 'hover:bg-cream-light/40'"
                            class="transition-colors">

                            <td class="px-4 py-4 text-center font-oswald font-bold text-base text-stone-500">
                                {{ $product->sort_order }}
                            </td>

                            <td class="px-4 py-4">
                                <div class="font-bold text-charcoal leading-snug">{{ $product->name }}</div>
                                <div class="text-xs text-maroon font-semibold mt-0.5">{{ $product->brand }}</div>
                            </td>

                            <td class="px-4 py-4 whitespace-nowrap">
                                <span class="inline-flex px-2.5 py-1 rounded-md text-xs font-bold uppercase tracking-wider {{ $product->badge_color }}">
                                    {{ $product->category }}
                                </span>
                            </td>

                            <td class="px-4 py-4 hidden xl:table-cell max-w-xs">
                                <div class="text-xs text-stone-700 truncate" title="{{ $product->sizes }}">
                                    <strong>Ukuran:</strong> {{ $product->sizes }}
                                </div>
                                <div class="text-xs text-stone-500 truncate mt-0.5" title="{{ $product->packing }}">
                                    <strong>Kemasan:</strong> {{ $product->packing }}
                                </div>
                            </td>

                            <td class="px-4 py-4 text-right whitespace-nowrap font-oswald text-lg font-bold {{ $product->current_stock <= 10 ? 'text-amber-600' : 'text-emerald-700' }} tabular-nums">
                                {{ rtrim(rtrim(number_format($product->current_stock, 2, '.', ''), '0'), '.') ?: '0' }}
                            </td>

                            <td class="px-4 py-4 text-right whitespace-nowrap font-semibold text-charcoal tabular-nums">
                                Rp {{ number_format((float) $product->avg_cost_price, 0, ',', '.') }}
                            </td>

                            <td class="px-4 py-4">
                                <form method="POST" action="{{ route('admin.products.update-stock', $product) }}" @submit.prevent="saveStock()">
                                    @csrf
                                    @method('PATCH')
                                    <div class="flex items-center gap-2">
                                        <select name="stock_status"
                                                x-model="status"
                                                @change="saveStock()"
                                                :disabled="saving"
                                                :class="{
                                                    'border-emerald-400 bg-emerald-50 text-emerald-900': status === 'ready',
                                                    'border-amber-400 bg-amber-50 text-amber-900': status === 'menipis',
                                                    'border-red-400 bg-red-50 text-maroon': status === 'habis',
                                                }"
                                                class="w-full rounded-xl border-2 px-3 py-2 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-maroon/20 transition cursor-pointer disabled:opacity-60">
                                            <option value="ready">Ready Stok</option>
                                            <option value="menipis">Stok Menipis</option>
                                            <option value="habis">SOLD OUT (Habis)</option>
                                        </select>
                                        <span x-cloak x-show="saving" class="text-[11px] font-semibold text-stone-500 shrink-0">
                                            ...
                                        </span>
                                    </div>
                                </form>
                            </td>

                            <td class="px-4 py-4 text-right whitespace-nowrap">
                                <button type="button"
                                        @click="openEdit({
                                            id: {{ $product->id }},
                                            action: '{{ route('admin.products.update', $product) }}',
                                            name: @js($product->name),
                                            category: @js($product->category),
                                            brand: @js($product->brand),
                                            brand_tag: @js($product->brand_tag),
                                            head_style: @js($product->head_style),
                                            description: @js($product->description),
                                            sizes: @js($product->sizes),
                                            packing: @js($product->packing),
                                            avg_cost_price: {{ (float) $product->avg_cost_price }},
                                            sort_order: {{ (int) $product->sort_order }},
                                            stock_status: status
                                        })"
                                        class="inline-flex items-center px-3 py-1.5 rounded-lg border border-stone-300 bg-white hover:bg-charcoal hover:text-white text-xs font-semibold text-charcoal transition">
                                    Edit
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div x-cloak
         x-show="editingProduct"
         @keydown.escape.window="closeEdit()"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm"
         role="dialog"
         aria-modal="true">
        <div @click.away="closeEdit()"
             class="w-full max-w-2xl bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 bg-charcoal text-white flex items-center justify-between border-b-4 border-maroon">
                <h3 class="font-oswald text-xl font-bold uppercase tracking-wide">
                    Edit Detail &amp; Modal Produk
                </h3>
                <button type="button" @click="closeEdit()" class="text-stone-300 hover:text-white text-xl leading-none">&times;</button>
            </div>

            <template x-if="editingProduct">
                <form method="POST" :action="editingProduct.action" class="p-6 overflow-y-auto space-y-4 text-sm">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase text-stone-600 mb-1">Nama Produk</label>
                            <input type="text" name="name" x-model="editingProduct.name" required
                                   class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 focus:border-maroon focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-stone-600 mb-1">Kategori</label>
                            <select name="category" x-model="editingProduct.category"
                                    class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 focus:border-maroon focus:outline-none">
                                <option value="screw">Screw</option>
                                <option value="dynabolt">Dynabolt</option>
                                <option value="insulation">Insulation</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-stone-600 mb-1">Merek</label>
                            <input type="text" name="brand" x-model="editingProduct.brand" required
                                   class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 focus:border-maroon focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-stone-600 mb-1">Harga Modal Rata-Rata (Rp)</label>
                            <input type="number" step="0.01" min="0" name="avg_cost_price" x-model="editingProduct.avg_cost_price" required
                                   class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 focus:border-maroon focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-stone-600 mb-1">Urutan Tampil</label>
                            <input type="number" min="0" name="sort_order" x-model="editingProduct.sort_order" required
                                   class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 focus:border-maroon focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-stone-600 mb-1">Status Stok</label>
                            <select name="stock_status" x-model="editingProduct.stock_status"
                                    class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 focus:border-maroon focus:outline-none">
                                <option value="ready">Ready Stok</option>
                                <option value="menipis">Stok Menipis</option>
                                <option value="habis">SOLD OUT (Habis)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-stone-600 mb-1">Label Merek (Badge)</label>
                            <input type="text" name="brand_tag" x-model="editingProduct.brand_tag"
                                   class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 focus:border-maroon focus:outline-none">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase text-stone-600 mb-1">Ukuran Ready</label>
                            <input type="text" name="sizes" x-model="editingProduct.sizes"
                                   class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 focus:border-maroon focus:outline-none">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase text-stone-600 mb-1">Kemasan</label>
                            <input type="text" name="packing" x-model="editingProduct.packing"
                                   class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 focus:border-maroon focus:outline-none">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase text-stone-600 mb-1">Deskripsi</label>
                            <textarea name="description" rows="3" x-model="editingProduct.description"
                                      class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 focus:border-maroon focus:outline-none"></textarea>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-stone-200 flex items-center justify-end gap-3">
                        <button type="button" @click="closeEdit()"
                                class="px-4 py-2.5 rounded-xl border border-stone-300 text-stone-700 font-semibold hover:bg-stone-100 transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-maroon hover:bg-maroon-dark text-white font-oswald uppercase tracking-wider font-bold shadow transition">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</div>
@endsection
