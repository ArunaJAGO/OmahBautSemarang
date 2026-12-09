@extends('layouts.admin')

@section('title', 'Log & Reporting Service')
@section('heading', 'Error Log & Reporting Service')

@section('content')
<div x-data="{
        activeTab: 'app',
        traceModal: null,
        openTrace(item) {
            this.traceModal = item;
        },
        closeTrace() {
            this.traceModal = null;
        }
    }"
    class="space-y-6">

    <!-- Top Action & JSON Service Endpoint Banner -->
    <div class="bg-white rounded-2xl border-2 border-charcoal p-5 shadow-hard flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-widest text-maroon block">Application &amp; Database Monitoring</span>
            <h2 class="font-oswald text-xl font-bold uppercase text-charcoal tracking-tight">
                Pusat Pemantauan Error Log &amp; Ringkasan Operasional Toko
            </h2>
            <p class="text-xs text-stone-600 mt-0.5">
                Mencatat exception aplikasi secara otomatis ke <code class="px-1.5 py-0.5 rounded bg-stone-100 border border-stone-200">{{ $report['error_telemetry']['log_file_path'] }}</code> dan tabel <code class="px-1.5 py-0.5 rounded bg-stone-100 border border-stone-200">ob_app_error_logs</code>, serta anomali trigger database pada <code class="px-1.5 py-0.5 rounded bg-stone-100 border border-stone-200">db_error_logs</code>.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.logs.json') }}"
               target="_blank"
               rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-stone-300 bg-cream hover:bg-stone-200 text-charcoal text-xs font-bold uppercase tracking-wider transition">
                <span>JSON Report API</span>
            </a>

            <form method="POST" action="{{ route('admin.logs.simulate') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-charcoal hover:bg-maroon text-white text-xs font-bold uppercase tracking-wider shadow-sm transition">
                    <span>+ Uji Simulasi Error</span>
                </button>
            </form>

            @if($report['error_telemetry']['app_errors_total'] > 0 || $report['error_telemetry']['log_file_entries_loaded'] > 0)
                <form method="POST"
                      action="{{ route('admin.logs.clear') }}"
                      data-confirm="Bersihkan seluruh riwayat Application Error Log dari database dan file log?">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center px-3.5 py-2 rounded-xl border border-red-300 bg-red-50 hover:bg-maroon text-maroon hover:text-white text-xs font-bold uppercase tracking-wider transition">
                        Bersihkan Log
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Operational & Error KPI Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-stone-200 p-4 sm:p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-stone-500 block">Stok Produk Ready</span>
            <span class="font-oswald text-3xl font-bold text-emerald-700 mt-1 block">
                {{ $report['catalog_report']['ready_count'] }} / {{ $report['catalog_report']['total_products'] }}
            </span>
            <span class="text-xs text-stone-500 mt-1 block">
                Menipis: {{ $report['catalog_report']['low_stock_count'] }} &bull; Habis: {{ $report['catalog_report']['sold_out_count'] }}
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 p-4 sm:p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-stone-500 block">Review &amp; Galeri Publik</span>
            <span class="font-oswald text-3xl font-bold text-charcoal mt-1 block">
                {{ number_format($report['engagement_report']['average_rating'], 1) }} ★
            </span>
            <span class="text-xs text-stone-500 mt-1 block">
                {{ $report['engagement_report']['reviews_approved'] }} tampil ({{ $report['engagement_report']['reviews_pending'] }} pending) &bull; {{ $report['engagement_report']['gallery_visible'] }} foto
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-red-200 p-4 sm:p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-maroon block">Application Error Log</span>
            <span class="font-oswald text-3xl font-bold text-maroon mt-1 block">
                {{ $report['error_telemetry']['app_errors_total'] }}
            </span>
            <span class="text-xs text-stone-500 mt-1 block">
                24 jam terakhir: {{ $report['error_telemetry']['app_errors_last_24h'] }} kejadian
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-amber-200 p-4 sm:p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700 block">DB Trigger Anomaly Log</span>
            <span class="font-oswald text-3xl font-bold text-amber-700 mt-1 block">
                {{ $report['error_telemetry']['db_trigger_logs_total'] }}
            </span>
            <span class="text-xs text-stone-500 mt-1 block">
                Tabel: <code>db_error_logs</code>
            </span>
        </div>
    </div>

    <!-- Stock Alert Strip (If any product is Low Stock or Sold Out) -->
    @if(!empty($report['catalog_report']['attention_products']))
        <div class="bg-amber-50 rounded-2xl border border-amber-300 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-amber-800 block">Peringatan Ketersediaan Stok Katalog</span>
                <p class="text-xs text-amber-900 mt-0.5">
                    Produk perlu perhatian stok:
                    @foreach($report['catalog_report']['attention_products'] as $att)
                        <strong class="underline">{{ $att['name'] }} ({{ $att['stock_label'] }})</strong>@if(!$loop->last), @endif
                    @endforeach
                </p>
            </div>
            <a href="{{ route('admin.products.index') }}"
               class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold uppercase tracking-wider shrink-0 w-fit transition">
                Kelola Stok
            </a>
        </div>
    @endif

    <!-- Tabs: Application Error Logs vs Database Trigger Logs vs File Logs -->
    <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
        <div class="px-5 py-3.5 bg-cream border-b border-stone-200 flex flex-wrap items-center gap-2">
            <button type="button"
                    @click="activeTab = 'app'"
                    :class="activeTab === 'app' ? 'bg-maroon text-white border-maroon' : 'bg-white text-charcoal border-stone-300 hover:border-maroon'"
                    class="px-4 py-2 rounded-xl border text-xs font-oswald uppercase tracking-wider font-bold transition">
                Application Error Log ({{ count($report['app_logs']) }})
            </button>

            <button type="button"
                    @click="activeTab = 'db'"
                    :class="activeTab === 'db' ? 'bg-maroon text-white border-maroon' : 'bg-white text-charcoal border-stone-300 hover:border-maroon'"
                    class="px-4 py-2 rounded-xl border text-xs font-oswald uppercase tracking-wider font-bold transition">
                Database Trigger Log ({{ count($report['db_logs']) }})
            </button>

            <button type="button"
                    @click="activeTab = 'file'"
                    :class="activeTab === 'file' ? 'bg-maroon text-white border-maroon' : 'bg-white text-charcoal border-stone-300 hover:border-maroon'"
                    class="px-4 py-2 rounded-xl border text-xs font-oswald uppercase tracking-wider font-bold transition">
                File .log Terbaru ({{ count($report['file_logs']) }})
            </button>
        </div>

        <!-- TAB 1: Application Error Logs (Database) -->
        <div x-show="activeTab === 'app'">
            @if(count($report['app_logs']) > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead class="bg-stone-50">
                            <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-stone-600">
                                <th class="px-4 py-3 whitespace-nowrap">Waktu</th>
                                <th class="px-4 py-3 whitespace-nowrap">Level / HTTP</th>
                                <th class="px-4 py-3">Endpoint</th>
                                <th class="px-4 py-3">Exception &amp; Pesan Error</th>
                                <th class="px-4 py-3 text-right whitespace-nowrap">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200 bg-white">
                            @foreach($report['app_logs'] as $log)
                                <tr class="hover:bg-cream-light/40 transition-colors">
                                    <td class="px-4 py-3.5 whitespace-nowrap text-xs text-stone-600">
                                        {{ optional($log->logged_at)->format('d M Y H:i:s') }}
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $log->level === 'warning' ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-red-100 text-maroon border border-red-300' }}">
                                            {{ $log->level }} &bull; {{ $log->status_code }}
                                        </span>
                                        <span class="block text-[11px] font-mono text-stone-500 mt-0.5">{{ $log->http_method ?? 'CLI' }}</span>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs font-mono text-stone-700 break-all max-w-xs">
                                        {{ $log->endpoint }}
                                    </td>
                                    <td class="px-4 py-3.5 max-w-md">
                                        <div class="text-xs font-bold text-charcoal">{{ $log->exception_class }}</div>
                                        <p class="text-xs text-stone-700 mt-0.5 leading-relaxed">{{ $log->message }}</p>
                                        @if($log->file_path)
                                            <span class="block text-[11px] font-mono text-stone-500 mt-1">{{ $log->file_path }}:{{ $log->line_number }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                        <button type="button"
                                                @click="openTrace({
                                                    title: @js($log->exception_class ?? 'Error Detail'),
                                                    message: @js($log->message),
                                                    endpoint: @js(($log->http_method ?? 'GET') . ' ' . $log->endpoint),
                                                    location: @js(($log->file_path ?? '-') . ':' . ($log->line_number ?? '-')),
                                                    trace: @js($log->stack_trace ?? 'Tidak ada stack trace untuk event ini.')
                                                })"
                                                class="px-3 py-1.5 rounded-lg border border-stone-300 bg-white hover:bg-charcoal hover:text-white text-xs font-semibold text-charcoal transition">
                                            Stack Trace
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-8 text-center text-sm text-stone-500">
                    Belum ada Application Error yang tercatat di tabel <code>ob_app_error_logs</code>. Klik tombol <strong>+ Uji Simulasi Error</strong> di atas untuk menguji pencatatan error.
                </div>
            @endif
        </div>

        <!-- TAB 2: Database Trigger Anomaly Logs -->
        <div x-cloak x-show="activeTab === 'db'">
            @if(count($report['db_logs']) > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead class="bg-stone-50">
                            <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-stone-600">
                                <th class="px-4 py-3 whitespace-nowrap">Waktu</th>
                                <th class="px-4 py-3 whitespace-nowrap">Severity / Kode</th>
                                <th class="px-4 py-3 whitespace-nowrap">Trigger &amp; Tabel</th>
                                <th class="px-4 py-3">Pesan Anomali Database</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200 bg-white">
                            @foreach($report['db_logs'] as $dblog)
                                <tr class="hover:bg-cream-light/40 transition-colors">
                                    <td class="px-4 py-3.5 whitespace-nowrap text-xs text-stone-600">
                                        {{ optional($dblog->created_at)->format('d M Y H:i:s') }}
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $dblog->severity === 'WARNING' ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-red-100 text-maroon border border-red-300' }}">
                                            {{ $dblog->severity }}
                                        </span>
                                        <span class="block text-[11px] font-mono text-charcoal font-bold mt-0.5">{{ $dblog->error_code }}</span>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                        <div class="font-mono font-semibold text-charcoal">{{ $dblog->trigger_name }}</div>
                                        <div class="text-stone-500">{{ $dblog->operation }} on <code>{{ $dblog->table_name }}</code> (ID: {{ $dblog->record_id ?? '-' }})</div>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs text-stone-700 leading-relaxed max-w-lg">
                                        <div>{{ $dblog->error_message }}</div>
                                        @if($dblog->old_payload || $dblog->new_payload)
                                            <div class="mt-1 font-mono text-[11px] text-stone-500 break-all">
                                                @if($dblog->old_payload) <span>OLD: {{ $dblog->old_payload }}</span> @endif
                                                @if($dblog->new_payload) <span class="block">NEW: {{ $dblog->new_payload }}</span> @endif
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-8 text-center text-sm text-stone-500">
                    Belum ada anomali level database di tabel <code>db_error_logs</code>. Trigger SQL akan otomatis mencatat jika terjadi input harga modal negatif, perubahan stok habis, atau penghapusan master produk.
                </div>
            @endif
        </div>

        <!-- TAB 3: File .log Entries -->
        <div x-cloak x-show="activeTab === 'file'">
            @if(count($report['file_logs']) > 0)
                <div class="p-5 space-y-3 bg-stone-900 text-stone-100 font-mono text-xs overflow-x-auto">
                    @foreach($report['file_logs'] as $flog)
                        <div class="p-3 rounded-xl bg-stone-800 border border-stone-700">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-brandyellow font-bold">
                                <span>[{{ strtoupper($flog['level'] ?? 'ERROR') }}] {{ $flog['exception_class'] ?? 'Event' }} (HTTP {{ $flog['status_code'] ?? 500 }})</span>
                                <span class="text-stone-400 font-normal">{{ $flog['logged_at'] ?? '' }}</span>
                            </div>
                            <div class="mt-1 text-white">{{ $flog['message'] ?? '' }}</div>
                            <div class="mt-1 text-stone-400">{{ $flog['http_method'] ?? 'CLI' }} {{ $flog['endpoint'] ?? '' }}</div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-8 text-center text-sm text-stone-500">
                    File <code>{{ $report['error_telemetry']['log_file_path'] }}</code> saat ini masih kosong.
                </div>
            @endif
        </div>
    </div>

    <!-- Stack Trace Modal -->
    <div x-cloak
         x-show="traceModal"
         @keydown.escape.window="closeTrace()"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm"
         role="dialog"
         aria-modal="true">
        <div @click.away="closeTrace()"
             class="w-full max-w-3xl bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden max-h-[88vh] flex flex-col">
            <div class="px-6 py-4 bg-charcoal text-white flex items-center justify-between border-b-4 border-maroon">
                <h3 class="font-oswald text-lg font-bold uppercase tracking-wide" x-text="traceModal ? traceModal.title : ''"></h3>
                <button type="button" @click="closeTrace()" class="text-stone-300 hover:text-white text-xl leading-none">&times;</button>
            </div>

            <template x-if="traceModal">
                <div class="p-6 overflow-y-auto space-y-3 text-xs">
                    <div>
                        <span class="font-bold uppercase text-stone-500 block">Pesan Error:</span>
                        <p class="text-sm font-semibold text-maroon mt-0.5" x-text="traceModal.message"></p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-stone-50 p-3 rounded-xl border border-stone-200 font-mono">
                        <div>
                            <span class="font-sans font-bold uppercase text-stone-500 block text-[10px]">Endpoint:</span>
                            <span class="break-all" x-text="traceModal.endpoint"></span>
                        </div>
                        <div>
                            <span class="font-sans font-bold uppercase text-stone-500 block text-[10px]">Lokasi File:</span>
                            <span class="break-all" x-text="traceModal.location"></span>
                        </div>
                    </div>
                    <div>
                        <span class="font-bold uppercase text-stone-500 block mb-1">Stack Trace:</span>
                        <pre class="p-4 rounded-xl bg-charcoal text-stone-100 font-mono text-[11px] leading-relaxed overflow-x-auto whitespace-pre-wrap" x-text="traceModal.trace"></pre>
                    </div>
                </div>
            </template>
        </div>
    </div>

</div>
@endsection
