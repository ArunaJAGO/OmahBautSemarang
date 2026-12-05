@extends('layouts.admin')

@section('title', 'Galeri Kami')
@section('heading', 'Manajemen Galeri Foto')

@section('content')
<div class="space-y-6">

    <!-- Upload Form Card -->
    <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
        <div class="px-5 py-4 bg-cream border-b border-stone-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-oswald text-lg sm:text-xl font-bold uppercase text-charcoal tracking-tight">
                    Unggah Foto Galeri Baru
                </h2>
                <p class="text-xs text-stone-600">
                    Gambar otomatis diunggah ke cloud storage sesuai konfigurasi <code class="px-1.5 py-0.5 rounded bg-white border border-stone-300">.env</code>.
                </p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full bg-white border border-stone-300 text-[11px] font-bold uppercase tracking-wider text-maroon w-fit">
                Cloud Disk: {{ strtoupper($cloudDisk) }}
            </span>
        </div>

        <form method="POST" action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data" class="p-5 sm:p-6 space-y-4 text-sm">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-5">
                    <label for="title" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">
                        Judul Foto
                    </label>
                    <input id="title"
                           name="title"
                           type="text"
                           value="{{ old('title') }}"
                           required
                           maxlength="255"
                           placeholder="Contoh: Stok Dus Screw NAGA BOLT"
                           class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 focus:border-maroon focus:bg-white focus:outline-none">
                </div>

                <div class="md:col-span-5">
                    <label for="caption" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">
                        Caption / Deskripsi Alt (Opsional)
                    </label>
                    <input id="caption"
                           name="caption"
                           type="text"
                           value="{{ old('caption') }}"
                           maxlength="500"
                           placeholder="Keterangan singkat yang juga dipakai sebagai alt text"
                           class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 focus:border-maroon focus:bg-white focus:outline-none">
                </div>

                <div class="md:col-span-2">
                    <label for="sort_order" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">
                        Urutan
                    </label>
                    <input id="sort_order"
                           name="sort_order"
                           type="number"
                           min="0"
                           value="{{ old('sort_order', ($items->max('sort_order') ?? 0) + 1) }}"
                           class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 focus:border-maroon focus:bg-white focus:outline-none">
                </div>

                <div class="md:col-span-8">
                    <label for="image" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">
                        File Gambar (JPG, PNG, WEBP — Maks 5 MB)
                    </label>
                    <input id="image"
                           name="image"
                           type="file"
                           accept="image/jpeg,image/png,image/webp"
                           required
                           class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-charcoal file:text-white hover:file:bg-maroon cursor-pointer">
                </div>

                <div class="md:col-span-4 flex items-end justify-between gap-4">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-charcoal cursor-pointer py-2.5">
                        <input type="checkbox" name="is_visible" value="1" checked class="rounded border-stone-300 text-maroon focus:ring-maroon">
                        <span>Tampilkan di Beranda</span>
                    </label>

                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-maroon hover:bg-maroon-dark text-white font-oswald text-sm uppercase tracking-wider font-bold shadow transition shrink-0">
                        Unggah Foto
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Gallery Items Table -->
    <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
        <div class="px-5 py-4 bg-stone-50 border-b border-stone-200 flex items-center justify-between">
            <h2 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">
                Daftar Foto Galeri ({{ $items->count() }})
            </h2>
        </div>

        @if($items->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50">
                        <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-stone-600">
                            <th class="px-4 py-3.5 w-28">Preview</th>
                            <th class="px-4 py-3.5">Judul &amp; Caption</th>
                            <th class="px-4 py-3.5 hidden lg:table-cell">Path Cloud</th>
                            <th class="px-4 py-3.5 w-36">Urutan</th>
                            <th class="px-4 py-3.5 w-40">Status Tampil</th>
                            <th class="px-4 py-3.5 text-right w-28">Hapus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200 bg-white">
                        @foreach($items as $item)
                            <tr class="{{ $item->is_visible ? 'hover:bg-cream-light/40' : 'bg-stone-100/80 opacity-75' }} transition-colors">
                                <td class="px-4 py-3">
                                    <div class="w-24 h-16 rounded-lg overflow-hidden border border-stone-300 bg-stone-100">
                                        <img src="{{ $item->image_url }}"
                                             alt="{{ $item->alt_text }}"
                                             class="w-full h-full object-cover">
                                    </div>
                                </td>

                                <td class="px-4 py-3">
                                    <div class="font-bold text-charcoal">{{ $item->title }}</div>
                                    @if($item->caption)
                                        <div class="text-xs text-stone-600 mt-0.5">{{ $item->caption }}</div>
                                    @endif
                                </td>

                                <td class="px-4 py-3 hidden lg:table-cell text-xs text-stone-500 font-mono break-all max-w-xs">
                                    {{ $item->image_path }}
                                </td>

                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('admin.gallery.update', $item) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number"
                                               name="sort_order"
                                               min="0"
                                               value="{{ $item->sort_order }}"
                                               class="w-16 rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs font-bold text-charcoal focus:border-maroon focus:outline-none">
                                        <button type="submit"
                                                class="px-2.5 py-1.5 rounded-lg bg-stone-200 hover:bg-charcoal hover:text-white text-[11px] font-bold transition">
                                            Simpan
                                        </button>
                                    </form>
                                </td>

                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('admin.gallery.update', $item) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_visible" value="{{ $item->is_visible ? '0' : '1' }}">
                                        <button type="submit"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-bold transition {{ $item->is_visible ? 'bg-emerald-50 border-emerald-300 text-emerald-800 hover:bg-amber-50 hover:border-amber-300 hover:text-amber-800' : 'bg-stone-200 border-stone-300 text-stone-700 hover:bg-emerald-50 hover:border-emerald-300 hover:text-emerald-800' }}">
                                            {{ $item->is_visible ? 'Tampil (Klik Sembunyikan)' : 'Tersembunyi (Tampilkan)' }}
                                        </button>
                                    </form>
                                </td>

                                <td class="px-4 py-3 text-right">
                                    <form method="POST"
                                          action="{{ route('admin.gallery.destroy', $item) }}"
                                          onsubmit="return confirm('Hapus foto galeri ini dari cloud storage dan database?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg border border-red-300 bg-red-50 hover:bg-maroon text-maroon hover:text-white text-xs font-bold transition">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-8 text-center text-sm text-stone-500">
                Belum ada foto di galeri. Gunakan formulir di atas untuk mengunggah foto pertama.
            </div>
        @endif
    </div>

</div>
@endsection
