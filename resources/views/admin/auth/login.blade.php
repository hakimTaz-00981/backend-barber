<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Hafer Barber Shop</title>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-zinc-950 flex items-center justify-center p-4">

    <div class="w-full max-w-sm">
        {{-- Logo --}}
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-amber-500 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <span class="text-zinc-900 font-black text-2xl">HB</span>
            </div>
            <h1 class="text-2xl font-bold text-white">Hafer Barber Shop</h1>
            <p class="text-zinc-500 text-sm mt-1">Admin Panel</p>
        </div>

        {{-- Form Card --}}
        <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
            <h2 class="text-base font-semibold text-zinc-100 mb-5">Masuk ke Dashboard</h2>

            <form method="POST" action="{{ route('admin.login') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-zinc-400 mb-1.5">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-3.5 py-2.5 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent placeholder:text-zinc-600 transition-shadow
                                  {{ $errors->has('email') ? 'border-red-500' : '' }}"
                           placeholder="admin@haferbarber.com">
                    @error('email')
                    <p class="text-xs text-red-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-zinc-400 mb-1.5">Password</label>
                    <input type="password" name="password" required
                           class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-3.5 py-2.5 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent placeholder:text-zinc-600 transition-shadow"
                           placeholder="••••••••">
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" name="remember" id="remember" class="rounded border-zinc-600 bg-zinc-800 text-amber-500 focus:ring-amber-500">
                    <label for="remember" class="text-sm text-zinc-400">Ingat saya</label>
                </div>

                <button type="submit"
                        class="w-full bg-amber-500 hover:bg-amber-400 text-zinc-900 font-bold py-2.5 rounded-xl text-sm transition-colors mt-2">
                    Masuk
                </button>
            </form>
        </div>

        <p class="text-center text-xs text-zinc-600 mt-6">
            &copy; {{ date('Y') }} Hafer Barber Shop. Hak cipta dilindungi.
        </p>
    </div>

</body>
</html>
