<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · {{ config('app.name') }}</title>
    <script>
        (() => {
            const theme = localStorage.getItem('theme');
            document.documentElement.classList.toggle('dark', theme ? theme === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches);
        })();
    </script>
    @vite('resources/css/app.css')
</head>
<body class="grid min-h-full place-items-center bg-zinc-50 px-5 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
    <main class="w-full max-w-sm">
        <div class="mb-9 text-center">
            <div class="mx-auto mb-4 grid h-12 w-12 place-items-center rounded-2xl bg-indigo-600 text-white">
                <x-heroicon-o-folder-open class="h-6 w-6" />
            </div>
            <h1 class="text-2xl font-semibold tracking-tight">Private Cloud</h1>
            <p class="mt-2 text-sm text-zinc-500">Masuk ke ruang pribadi Anda.</p>
        </div>
        <form method="POST" action="{{ route('login.store') }}" class="space-y-5 rounded-3xl border border-zinc-200 bg-white p-7 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            @csrf
            <label class="block text-sm font-medium">Email
                <input name="email" type="email" autocomplete="username" required autofocus value="{{ old('email') }}" class="mt-2 w-full rounded-xl border border-zinc-200 bg-transparent px-4 py-3 outline-none ring-indigo-500 focus:ring-2 dark:border-zinc-700">
            </label>
            <label class="block text-sm font-medium">Kata sandi
                <input name="password" type="password" autocomplete="current-password" required class="mt-2 w-full rounded-xl border border-zinc-200 bg-transparent px-4 py-3 outline-none ring-indigo-500 focus:ring-2 dark:border-zinc-700">
            </label>
            @error('email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <p class="text-sm text-zinc-500">Sesi tetap tersimpan di perangkat ini sampai Anda keluar.</p>
            <button class="w-full rounded-xl bg-indigo-600 px-4 py-3 font-medium text-white transition hover:bg-indigo-500">Masuk</button>
        </form>
    </main>
</body>
</html>
