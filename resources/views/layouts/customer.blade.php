<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Goguma Hub Order') — Pre-Order Batch</title>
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
</head>
<body class="bg-cream text-roast antialiased min-h-screen flex flex-col">
    <header class="sticky top-0 z-30 bg-cream/95 backdrop-blur border-b border-roast/10">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 shrink-0">
                <span class="w-9 h-9 shrink-0 rounded-xl bg-goguma text-white font-bold flex items-center justify-center shadow-sm">GH</span>
                <div>
                    <p class="font-bold text-base leading-tight tracking-tight whitespace-nowrap">Goguma Hub</p>
                    <p class="hidden sm:block text-xs text-roast/65 whitespace-nowrap">Pre-Order Batch</p>
                </div>
            </a>

            <nav class="flex items-center gap-3 sm:gap-5 text-sm font-medium whitespace-nowrap">
                <a href="{{ url('/') }}" class="hidden sm:inline hover:text-goguma transition">Katalog</a>
                @if (Route::has('customer.tracking'))
                    <a href="{{ route('customer.tracking') }}" class="hover:text-goguma transition"><span class="sm:hidden">Lacak</span><span class="hidden sm:inline">Lacak Pesanan</span></a>
                @endif
                @if (Route::has('customer.checkout'))
                <a href="{{ route('customer.checkout') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-goguma hover:bg-gogumaDark text-white h-9 px-3.5 text-sm font-semibold transition">
                    <span>Keranjang</span>
                    @php
                        $cartItemsCount = collect(session('goguma_cart.items', []))->sum('quantity');
                    @endphp
                    <span class="rounded-full bg-white/20 px-2 py-0.5 text-xs">{{ $cartItemsCount }}</span>
                </a>
                @endif
                <a href="{{ route('login') }}" class="hidden sm:inline-block text-xs text-roast/70 hover:text-goguma">Portal Tim</a>
            </nav>
        </div>
    </header>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 py-6 sm:py-8">
        @if (session('success'))
            <div class="mb-6 rounded-2xl bg-sage/10 border border-sage/30 text-sage px-4 py-3 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-2xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-roast/10 bg-latte/60 mt-12">
        <div class="max-w-6xl mx-auto px-4 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-roast/70">
            <p>© {{ date('Y') }} Goguma Hub Order. Sistem Pre-Order Batch.</p>
            <a href="{{ route('login') }}" class="underline hover:text-goguma">Login Staf & Pemilik</a>
        </div>
    </footer>
</body>
</html>