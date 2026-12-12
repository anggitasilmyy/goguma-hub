<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Tim — Goguma Hub Order</title>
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
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-cream text-roast min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-3xl bg-white border border-roast/10 p-6 sm:p-8 shadow-sm">
        <div class="flex items-center gap-3 mb-6">
            <span class="w-10 h-10 rounded-2xl bg-goguma text-white font-bold flex items-center justify-center">GH</span>
            <div>
                <h1 class="text-xl font-extrabold">Login Tim Goguma Hub</h1>
                <p class="text-xs text-roast/65">Akses khusus Staf & Pemilik</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider mb-1.5">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="staf@gogumahub.id" class="w-full rounded-xl border border-roast/20 bg-cream px-3.5 py-2.5 text-sm" required autofocus>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider mb-1.5">Password</label>
                <input type="password" name="password" class="w-full rounded-xl border border-roast/20 bg-cream px-3.5 py-2.5 text-sm" required>
            </div>

            <label class="flex items-center gap-2 text-xs text-roast/75">
                <input type="checkbox" name="remember" value="1">
                <span>Ingat sesi login</span>
            </label>

            <button type="submit" class="w-full rounded-xl bg-goguma hover:bg-gogumaDark text-white py-3 text-sm font-bold transition">
                Masuk
            </button>
        </form>

        <div class="mt-6 pt-4 border-t border-roast/10 flex items-center justify-between text-xs text-roast/65">
            <a href="{{ url('/') }}" class="hover:text-goguma">← Kembali ke Katalog</a>
            <span>Staf & Pemilik</span>
        </div>
    </div>
</body>
</html>