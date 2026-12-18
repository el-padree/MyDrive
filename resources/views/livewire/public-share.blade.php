<main class="mx-auto min-h-screen max-w-5xl px-5 py-10 sm:px-8">
    <a href="{{ route('login') }}" class="text-sm font-semibold tracking-tight">Private Cloud</a>
    @if(!$authorized)
        <section class="mx-auto mt-20 max-w-md rounded-3xl border border-zinc-200 bg-white p-7 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="grid h-12 w-12 place-items-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/40"><x-heroicon-o-lock-closed class="h-6 w-6" /></div>
            <h1 class="mt-5 text-xl font-semibold">Link ini dilindungi password</h1>
            <p class="mt-2 text-sm text-zinc-500">Masukkan password yang diberikan pemilik.</p>
            <form wire:submit="unlock" class="mt-6 space-y-3"><input wire:model="password" type="password" required autofocus class="w-full rounded-xl border border-zinc-200 bg-transparent px-4 py-3 outline-none ring-indigo-500 focus:ring-2 dark:border-zinc-700">@error('password') <p class="text-sm text-red-600">{{ $message }}</p> @enderror<button class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-medium text-white">Buka link</button></form>
        </section>
    @else
        <header class="mt-12 border-b border-zinc-200 pb-6 dark:border-zinc-800">
            <p class="text-xs font-medium uppercase tracking-[.18em] text-zinc-400">Dibagikan secara privat</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight">{{ $link->file?->original_name ?? $link->folder?->name }}</h1>
            @if($link->expires_at) <p class="mt-2 text-sm text-zinc-500">Link berlaku sampai {{ $link->expires_at->format('d M Y H:i') }}</p> @endif
        </header>
        <section class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @forelse($files as $file)
                <article class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
                    <a href="{{ route('shares.files.show', [$token, $file]) }}" class="grid aspect-square place-items-center bg-zinc-100 dark:bg-zinc-950">
                        @if($file->thumbnail_path) <img src="{{ route('shares.files.thumbnail', [$token, $file]) }}" alt="" loading="lazy" class="h-full w-full object-cover">
                        @elseif($file->media_type === 'video') <x-heroicon-s-play class="h-9 w-9 text-indigo-500" />
                        @else <x-heroicon-o-document-text class="h-8 w-8 text-zinc-400" /> @endif
                    </a>
                    <div class="p-3"><p class="truncate text-sm font-medium">{{ $file->original_name }}</p><div class="mt-2 flex items-center justify-between text-xs text-zinc-500"><span>{{ \Illuminate\Support\Number::fileSize($file->size_bytes) }}</span><a href="{{ route('shares.files.download', [$token, $file]) }}" class="inline-flex items-center gap-1 font-medium text-indigo-600"><x-heroicon-o-arrow-down-tray class="h-4 w-4" />Unduh</a></div></div>
                </article>
            @empty <p class="col-span-full rounded-2xl border border-dashed border-zinc-300 p-10 text-center text-sm text-zinc-500 dark:border-zinc-800">Folder ini tidak memiliki file.</p> @endforelse
        </section>
        <div class="mt-6">{{ $files->links('livewire.pagination') }}</div>
    @endif
</main>
