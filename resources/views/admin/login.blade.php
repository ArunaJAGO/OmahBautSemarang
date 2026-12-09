<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Login Admin | OMAH BAUT SEMARANG</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="/images/favicon-32x32.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/images/apple-touch-icon.png">

    <link rel="preload" href="/fonts/oswald-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/plus-jakarta-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/css/app.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.17.6/dist/cdn.min.js"
            integrity="sha384-xIMl+lkjsDN8G/RIDBscY4bn6EwDgUiYfxXAt02gtaARqjJCvekwd9j1fMnY6n5x"
            crossorigin="anonymous"></script>
    <script defer src="/js/site.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        .pattern-grid {
            background-image: radial-gradient(rgba(28, 28, 28, 0.08) 1px, transparent 0);
            background-size: 20px 20px;
        }
    </style>
</head>
<body class="min-h-screen font-sans text-charcoal bg-gradient-to-br from-cream via-cream-light to-stone-100 pattern-grid flex flex-col justify-center py-10 px-4 sm:px-6 lg:px-8 antialiased">

    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white rounded-2xl border-2 border-charcoal shadow-hard overflow-hidden">
            <!-- Top Maroon Accent Header -->
            <div class="bg-charcoal px-6 py-5 border-b-4 border-maroon flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="bg-white p-1.5 rounded-xl border border-stone-200 shadow-sm shrink-0">
                        <x-logo class="h-10 w-auto" />
                    </div>
                    <div>
                        <span class="font-oswald text-xl font-bold tracking-tight text-white block leading-none">
                            OMAH BAUT <span class="text-brandyellow">SEMARANG</span>
                        </span>
                        <span class="text-[11px] text-stone-300 font-semibold uppercase tracking-wider mt-1 block">
                            Panel Admin &amp; Manajemen Stok
                        </span>
                    </div>
                </div>
            </div>

            <!-- Form Body -->
            <div class="p-6 sm:p-8" x-data="{ showPassword: false }">
                <div class="mb-6">
                    <h1 class="font-oswald text-2xl font-bold uppercase text-charcoal tracking-tight">
                        Masuk ke Panel Admin
                    </h1>
                    <p class="text-xs sm:text-sm text-stone-600 mt-1">
                        Kelola ketersediaan stok katalog produk Omah Baut Semarang secara langsung.
                    </p>
                </div>

                @if (session('status'))
                    <div class="mb-5 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-xs sm:text-sm text-emerald-800 font-medium">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-xs sm:text-sm text-maroon font-medium">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">
                            Email Admin
                        </label>
                        <input id="email"
                               name="email"
                               type="email"
                               value="{{ old('email') }}"
                               required
                               autofocus
                               autocomplete="username"
                               placeholder=""
                               class="w-full rounded-xl border border-stone-300 bg-stone-50 px-4 py-3 text-sm text-charcoal placeholder-stone-400 focus:border-maroon focus:bg-white focus:outline-none focus:ring-2 focus:ring-maroon/20 transition">
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-bold uppercase tracking-wider text-charcoal mb-1.5">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <input id="password"
                                   name="password"
                                   :type="showPassword ? 'text' : 'password'"
                                   required
                                   autocomplete="current-password"
                                   placeholder="••••••••"
                                   class="w-full rounded-xl border border-stone-300 bg-stone-50 px-4 py-3 pr-12 text-sm text-charcoal placeholder-stone-400 focus:border-maroon focus:bg-white focus:outline-none focus:ring-2 focus:ring-maroon/20 transition">
                            <button type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 px-3.5 flex items-center text-xs font-semibold text-stone-500 hover:text-maroon focus:outline-none"
                                    x-text="showPassword ? 'Sembunyi' : 'Lihat'">
                                Lihat
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="inline-flex items-center gap-2 text-xs text-stone-600 cursor-pointer select-none">
                            <input type="checkbox"
                                   name="remember"
                                   value="1"
                                   class="rounded border-stone-300 text-maroon focus:ring-maroon">
                            <span>Ingat sesi login ini</span>
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full py-3.5 px-5 rounded-xl bg-maroon hover:bg-maroon-dark text-white font-oswald text-base uppercase tracking-wider font-bold shadow-md hover:shadow-lg active:scale-[0.99] transition">
                        Masuk ke Admin
                    </button>
                </form>

                <div class="mt-6 pt-5 border-t border-stone-200 flex items-center justify-between text-xs text-stone-500">
                    <a href="{{ route('home') }}" class="font-semibold text-charcoal hover:text-maroon transition">
                        ← Kembali ke Beranda
                    </a>
                    <span>Akses Terbatas Admin</span>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
