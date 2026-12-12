<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Panel Goguma Hub')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        cream: '#FFFDF8',
                        latte: '#F4EFE6',
                        goguma: '#D96B27',
                        gogumaDark: '#B45318',
                        roast: '#7C3A2D',
                        sage: '#2F6F4E',
                    }
                }
            }
        }
    </script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
        }
    </style>
</head>
<body class="bg-cream text-roast antialiased min-h-screen">
    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Sidebar --}}
        <aside class="no-print lg:w-64 lg:shrink-0 lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto bg-latte border-b lg:border-b-0 lg:border-r border-roast/10 p-4 lg:p-6 flex flex-col justify-between gap-3 lg:gap-6">
            <div>
                <div class="flex items-center justify-between lg:justify-start gap-2.5 mb-3 lg:mb-6">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-goguma text-white font-bold flex items-center justify-center">GH</span>
                        <div>
                            <p class="font-bold text-sm leading-tight">Goguma Hub</p>
                            <p class="text-[11px] uppercase tracking-wider text-goguma font-bold">{{ auth()->user()->role ?? 'Panel' }}</p>
                        </div>
                    </div>
                    <a href="{{ url('/') }}" class="lg:hidden text-xs underline text-roast/70">Katalog</a>
                </div>

                @php
                    // Menu hanya tampil kalau route fiturnya sudah ada (sudah di-commit anggota terkait).
                    $menus = [
                        'staf' => [
                            'staff.dashboard' => 'Dashboard',
                            'staff.orders' => 'Status Pesanan',
                            'staff.payments' => 'Pembayaran',
                            'staff.batches' => 'Batch PO',
                            'staff.production' => 'Rekap Produksi',
                            'staff.ingredients' => 'Bahan & Resep',
                            'staff.products' => 'Produk',
                            'staff.delivery-areas' => 'Area & Ongkir',
                        ],
                        'pemilik' => [
                            'owner.dashboard' => 'Dashboard Penjualan',
                            'owner.customers' => 'Data Pelanggan',
                            'owner.reviews' => 'Ulasan Pelanggan',
                        ],
                    ];
                    $currentMenu = $menus[auth()->user()->role ?? ''] ?? [];
                @endphp
                <nav class="flex flex-wrap lg:flex-col gap-1.5 text-sm font-medium">
                    @foreach ($currentMenu as $routeName => $label)
                        @if (Route::has($routeName))
                            <a href="{{ route($routeName) }}" class="whitespace-nowrap rounded-xl px-3 py-1.5 lg:px-3.5 lg:py-2 {{ request()->routeIs($routeName) ? 'bg-goguma text-white font-semibold' : 'hover:bg-cream/80' }}">{{ $label }}</a>
                        @endif
                    @endforeach
                </nav>
            </div>

            <div class="pt-3 lg:pt-4 border-t border-roast/10 text-xs flex flex-wrap items-center gap-x-4 gap-y-1 lg:block lg:space-y-2">
                <p class="font-semibold truncate">{{ auth()->user()->name ?? '' }}</p>
                <a href="{{ url('/') }}" class="block text-roast/75 hover:text-goguma">Lihat Halaman Pelanggan</a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="lg:w-full text-left text-red-600 font-semibold hover:underline lg:pt-1">Keluar (Logout)</button>
                </form>
            </div>
        </aside>

        {{-- Konten Utama --}}
        <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 max-w-6xl w-full mx-auto">
            @if (session('success'))
                <div class="no-print mb-6 rounded-2xl bg-sage/10 border border-sage/30 text-sage px-4 py-3 text-sm font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="no-print mb-6 rounded-2xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>