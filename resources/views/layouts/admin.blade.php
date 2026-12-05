<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel') | OMAH BAUT SEMARANG</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/app.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="font-sans bg-cream-light/50 text-charcoal antialiased"
      x-data="{
          sidebarOpen: false,
          toastMessage: '',
          toastType: 'success',
          showToast: false,
          toastTimer: null,
          notify(message, type = 'success') {
              this.toastMessage = message;
              this.toastType = type;
              this.showToast = true;
              clearTimeout(this.toastTimer);
              this.toastTimer = setTimeout(() => { this.showToast = false; }, 3500);
          }
      }"
      @admin-toast.window="notify($event.detail.message, $event.detail.type || 'success')">

    <div class="min-h-screen flex bg-stone-100">

        <!-- Mobile Sidebar Backdrop -->
        <div x-cloak
             x-show="sidebarOpen"
             @click="sidebarOpen = false"
             x-transition:enter="transition-opacity ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-40 bg-black/50 lg:hidden"></div>

        <!-- Sidebar -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 w-64 bg-charcoal text-stone-200 flex flex-col justify-between border-r-4 border-maroon transition-transform duration-200 ease-in-out lg:static lg:inset-auto shrink-0">

            <div>
                <!-- Brand -->
                <div class="px-5 py-5 border-b border-stone-800 flex items-center justify-between">
                    <a href="{{ route('admin.products.index') }}" class="flex items-center space-x-3">
                        <div class="bg-white p-1.5 rounded-xl border border-stone-200 shadow-sm shrink-0">
                            <x-logo class="h-10 w-auto" />
                        </div>
                        <div>
                            <span class="font-oswald text-lg font-bold tracking-tight text-white block leading-none">
                                OMAH BAUT
                            </span>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-brandyellow block mt-1">
                                Admin Panel
                            </span>
                        </div>
                    </a>
                    <button type="button"
                            @click="sidebarOpen = false"
                            class="lg:hidden p-1.5 rounded-lg text-stone-400 hover:text-white hover:bg-stone-800"
                            aria-label="Tutup sidebar">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Admin User Info -->
                <div class="px-5 py-4 border-b border-stone-800 bg-stone-900/60">
                    <span class="text-[10px] uppercase tracking-widest text-stone-400 font-bold block">Akun Aktif</span>
                    <div class="mt-1 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-maroon text-white font-oswald font-bold flex items-center justify-center text-sm shrink-0">
                            {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-white truncate">{{ auth()->user()->name ?? 'Admin' }}</p>
                            <p class="text-[11px] text-stone-400 truncate">{{ auth()->user()->email ?? '' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Navigation Menu -->
                <nav class="px-3 py-4 space-y-1.5" aria-label="Menu Admin">
                    <span class="px-3 text-[10px] font-bold uppercase tracking-widest text-stone-500 block mb-2">
                        Manajemen Toko
                    </span>

                    <a href="{{ route('admin.products.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.products.*') ? 'bg-maroon text-white shadow-sm' : 'text-stone-300 hover:bg-stone-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                        <span>Produk &amp; Stok</span>
                    </a>

                    <a href="{{ route('admin.gallery.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.gallery.*') ? 'bg-maroon text-white shadow-sm' : 'text-stone-300 hover:bg-stone-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>Galeri Kami</span>
                    </a>

                    <a href="{{ route('admin.reviews.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.reviews.*') ? 'bg-maroon text-white shadow-sm' : 'text-stone-300 hover:bg-stone-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                        </svg>
                        <span>Review Pelanggan</span>
                    </a>

                    <span class="px-3 pt-4 text-[10px] font-bold uppercase tracking-widest text-stone-500 block mb-2">
                        Akuntansi &amp; Kasir
                    </span>

                    <a href="{{ route('admin.accounting.stock-ins.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.accounting.stock-ins.*') ? 'bg-maroon text-white shadow-sm' : 'text-stone-300 hover:bg-stone-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Stok Masuk</span>
                    </a>

                    <a href="{{ route('admin.accounting.sales.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.accounting.sales.*') ? 'bg-maroon text-white shadow-sm' : 'text-stone-300 hover:bg-stone-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                        </svg>
                        <span>Penjualan &amp; Kwitansi</span>
                    </a>

                    <a href="{{ route('admin.accounting.expenses.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.accounting.expenses.*') ? 'bg-maroon text-white shadow-sm' : 'text-stone-300 hover:bg-stone-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span>Biaya Operasional</span>
                    </a>

                    <a href="{{ route('admin.accounting.reports.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('admin.accounting.reports.*') ? 'bg-maroon text-white shadow-sm' : 'text-stone-300 hover:bg-stone-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        <span>Laporan Keuangan</span>
                    </a>

                    <a href="{{ route('home') }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-stone-300 hover:bg-stone-800 hover:text-white transition">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                        <span>Lihat Beranda</span>
                    </a>
                </nav>
            </div>

            <!-- Sidebar Footer / Logout -->
            <div class="p-4 border-t border-stone-800 bg-stone-900/50">
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-stone-800 hover:bg-maroon text-stone-200 hover:text-white text-xs font-bold uppercase tracking-wider transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0">

            <!-- Topbar with Session Countdown -->
            <header class="sticky top-0 z-30 bg-white border-b border-stone-200 px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4 shadow-sm">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button"
                            @click="sidebarOpen = true"
                            class="lg:hidden p-2 rounded-lg border border-stone-300 text-charcoal hover:bg-stone-100"
                            aria-label="Buka sidebar">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="truncate">
                        <h1 class="font-oswald text-xl sm:text-2xl font-bold uppercase text-charcoal tracking-tight truncate">
                            @yield('heading', 'Dashboard Admin')
                        </h1>
                    </div>
                </div>

                <!-- Session Countdown Timer (SiAkad Pattern) -->
                <div x-data="{
                        totalSeconds: {{ (int) config('session.lifetime', 120) * 60 }},
                        remaining: {{ (int) config('session.lifetime', 120) * 60 }},
                        pinging: false,
                        init() {
                            window.resetAdminSessionTimer = () => {
                                this.remaining = this.totalSeconds;
                            };
                            setInterval(() => {
                                if (this.remaining > 0) {
                                    this.remaining--;
                                }
                                if (this.remaining === 0) {
                                    window.location.href = '{{ route('admin.login') }}';
                                }
                            }, 1000);
                        },
                        formatTime() {
                            const h = Math.floor(this.remaining / 3600);
                            const m = Math.floor((this.remaining % 3600) / 60);
                            const s = this.remaining % 60;
                            const pad = (n) => String(n).padStart(2, '0');
                            return h > 0 ? `${pad(h)}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
                        },
                        async extendSession() {
                            if (this.pinging) return;
                            this.pinging = true;
                            try {
                                const res = await fetch('{{ route('admin.session.ping') }}', {
                                    method: 'POST',
                                    headers: {
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                                    }
                                });
                                if (res.ok) {
                                    const data = await res.json();
                                    this.totalSeconds = data.lifetime_seconds || this.totalSeconds;
                                    this.remaining = this.totalSeconds;
                                    this.$dispatch('admin-toast', { message: 'Sesi admin berhasil diperpanjang.' });
                                }
                            } finally {
                                this.pinging = false;
                            }
                        }
                    }"
                     class="flex items-center gap-2 shrink-0">
                    <div :class="remaining <= 300 ? 'bg-red-50 border-red-300 text-maroon' : 'bg-cream border-stone-300 text-charcoal'"
                         class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-semibold shadow-sm transition-colors"
                         title="Hitung mundur sisa waktu sesi login admin">
                        <svg class="w-4 h-4 shrink-0" :class="remaining <= 300 ? 'text-maroon animate-pulse' : 'text-maroon'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="hidden sm:inline text-stone-600">Sesi:</span>
                        <span class="font-oswald text-sm font-bold tracking-wider tabular-nums" x-text="formatTime()"></span>
                        <button type="button"
                                @click="extendSession()"
                                :disabled="pinging"
                                class="ml-1 px-2 py-0.5 rounded bg-charcoal hover:bg-maroon text-white text-[10px] font-bold uppercase tracking-wider transition disabled:opacity-50"
                                title="Perpanjang waktu sesi">
                            Reset
                        </button>
                    </div>
                </div>
            </header>

            <!-- Page Body -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 bg-gradient-to-b from-cream-light/60 to-stone-100">
                @if (session('status'))
                    <div class="mb-6 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 font-medium shadow-sm">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-maroon font-medium shadow-sm">
                        {{ $errors->first() }}
                    </div>
                @endif

                @yield('content')
            </main>

        </div>
    </div>

    <!-- Admin Toast Notification -->
    <div x-cloak
         x-show="showToast"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-4"
         :class="toastType === 'error' ? 'bg-maroon border-red-300' : 'bg-charcoal border-stone-600'"
         class="fixed bottom-5 right-5 z-50 text-white px-5 py-3 rounded-xl shadow-2xl border flex items-center gap-2.5 text-sm font-semibold pointer-events-none">
        <span class="w-2 h-2 rounded-full" :class="toastType === 'error' ? 'bg-red-200' : 'bg-brandyellow'"></span>
        <span x-text="toastMessage"></span>
    </div>

</body>
</html>
