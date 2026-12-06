@extends('layouts.admin')

@section('title', 'Review Pelanggan')
@section('heading', 'Moderasi Review Pelanggan')

@section('content')
<div class="space-y-6">

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-stone-200 p-4 sm:p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-stone-500 block">Total Review</span>
            <span class="font-oswald text-3xl font-bold text-charcoal mt-1 block">{{ $summary['total'] }}</span>
        </div>
        <div class="bg-white rounded-2xl border border-amber-200 p-4 sm:p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700 block">Menunggu (Pending)</span>
            <span class="font-oswald text-3xl font-bold text-amber-600 mt-1 block">{{ $summary['pending'] }}</span>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200 p-4 sm:p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 block">Disetujui (Tampil)</span>
            <span class="font-oswald text-3xl font-bold text-emerald-700 mt-1 block">{{ $summary['approved'] }}</span>
        </div>
        <div class="bg-white rounded-2xl border border-stone-300 p-4 sm:p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-stone-600 block">Disembunyikan</span>
            <span class="font-oswald text-3xl font-bold text-stone-600 mt-1 block">{{ $summary['hidden'] }}</span>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
        <div class="px-5 py-4 bg-cream border-b border-stone-200">
            <h2 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">
                Filter Ulasan
            </h2>
        </div>

        <form method="GET" action="{{ route('admin.reviews.index') }}" class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 text-sm items-end">
            <div>
                <label for="filter_status" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Status</label>
                <select id="filter_status" name="status" class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2.5 focus:border-maroon focus:outline-none">
                    <option value="all" @selected($filters['status'] === 'all')>Semua Status</option>
                    <option value="pending" @selected($filters['status'] === 'pending')>Pending (Menunggu)</option>
                    <option value="approved" @selected($filters['status'] === 'approved')>Approved (Disetujui)</option>
                    <option value="hidden" @selected($filters['status'] === 'hidden')>Hidden (Disembunyikan)</option>
                </select>
            </div>

            <div>
                <label for="filter_rating" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Bintang</label>
                <select id="filter_rating" name="rating" class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2.5 focus:border-maroon focus:outline-none">
                    <option value="all" @selected($filters['rating'] === 'all')>Semua Bintang</option>
                    @for($r = 5; $r >= 1; $r--)
                        <option value="{{ $r }}" @selected($filters['rating'] === (string) $r)>{{ $r }} Bintang</option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="date_from" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Dari Tanggal</label>
                <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}"
                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
            </div>

            <div>
                <label for="date_to" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1">Sampai Tanggal</label>
                <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}"
                       class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 focus:border-maroon focus:outline-none">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit"
                        class="flex-1 px-4 py-2.5 rounded-xl bg-maroon hover:bg-maroon-dark text-white font-oswald uppercase tracking-wider font-bold shadow transition">
                    Filter
                </button>
                <a href="{{ route('admin.reviews.index') }}"
                   class="px-4 py-2.5 rounded-xl border border-stone-300 bg-white hover:bg-stone-100 text-charcoal font-semibold transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Reviews Table -->
    <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
        <div class="px-5 py-4 bg-stone-50 border-b border-stone-200 flex items-center justify-between">
            <h2 class="font-oswald text-lg font-bold uppercase text-charcoal tracking-tight">
                Daftar Review ({{ $reviews->count() }})
            </h2>
        </div>

        @if($reviews->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50">
                        <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-stone-600">
                            <th class="px-4 py-3.5 whitespace-nowrap">Tanggal</th>
                            <th class="px-4 py-3.5">Pelanggan &amp; Sumber</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Bintang</th>
                            <th class="px-4 py-3.5">Komentar</th>
                            <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
                            <th class="px-4 py-3.5 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200 bg-white">
                        @foreach($reviews as $rev)
                            <tr class="hover:bg-cream-light/40 transition-colors">
                                <td class="px-4 py-4 whitespace-nowrap text-xs text-stone-600">
                                    {{ optional($rev->reviewed_at)->format('d M Y') }}
                                </td>

                                <td class="px-4 py-4">
                                    <div class="font-bold text-charcoal">{{ $rev->name }}</div>
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded bg-stone-100 border border-stone-200 text-[10px] font-bold uppercase tracking-wider text-stone-600">
                                        {{ $rev->source ?: 'website' }}
                                    </span>
                                </td>

                                <td class="px-4 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-0.5" title="{{ $rev->rating }} / 5">
                                        @for($s = 1; $s <= 5; $s++)
                                            <svg class="w-4 h-4 fill-current {{ $s <= $rev->rating ? 'text-amber-400' : 'text-stone-200' }}" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                        @endfor
                                    </div>
                                </td>

                                <td class="px-4 py-4 max-w-md">
                                    <p class="text-xs sm:text-sm text-stone-700 leading-relaxed">{{ $rev->comment }}</p>
                                </td>

                                <td class="px-4 py-4 whitespace-nowrap">
                                    @if($rev->status === 'approved')
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                            Disetujui
                                        </span>
                                    @elseif($rev->status === 'pending')
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                            Pending
                                        </span>
                                    @else
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-bold bg-stone-200 text-stone-700 border border-stone-300">
                                            Disembunyikan
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if($rev->status !== 'approved')
                                            <form method="POST" action="{{ route('admin.reviews.update-status', $rev) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="approved">
                                                <button type="submit"
                                                        class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                                                    Setujui
                                                </button>
                                            </form>
                                        @endif

                                        @if($rev->status !== 'hidden')
                                            <form method="POST" action="{{ route('admin.reviews.update-status', $rev) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="hidden">
                                                <button type="submit"
                                                        class="px-2.5 py-1.5 rounded-lg bg-stone-600 hover:bg-stone-700 text-white text-xs font-bold transition">
                                                    Sembunyikan
                                                </button>
                                            </form>
                                        @endif

                                        <form method="POST"
                                              action="{{ route('admin.reviews.destroy', $rev) }}"
                                              onsubmit="return confirm('Hapus review dari ' + {{ Js::from($rev->name) }} + '?')">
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
                Tidak ada review yang sesuai dengan filter saat ini.
            </div>
        @endif
    </div>

</div>
@endsection
