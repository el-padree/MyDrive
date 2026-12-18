<div class="mx-auto min-h-screen max-w-6xl px-5 py-8 sm:px-8">
    <header class="flex items-center justify-between">
        <div><a href="{{ route('drive') }}" wire:navigate class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-indigo-600"><x-heroicon-o-arrow-left class="h-4 w-4" />Kembali ke Drive</a><h1 class="mt-4 text-3xl font-semibold tracking-tight">Sampah</h1><p class="mt-2 text-sm text-zinc-500">Item di sini tidak menghapus file sampai dihapus permanen.</p></div>
        <details class="relative" x-on:click.outside="$el.open = false">
            <summary aria-label="Aksi Sampah" class="grid h-10 w-10 cursor-pointer list-none place-items-center rounded-xl border border-zinc-200 text-zinc-500 hover:bg-zinc-100 dark:border-zinc-800 dark:hover:bg-zinc-900 [&::-webkit-details-marker]:hidden">
                <x-heroicon-o-ellipsis-vertical class="h-5 w-5" />
            </summary>
            <div role="menu" class="absolute right-0 top-full z-50 mt-1 w-56 rounded-xl border border-zinc-200 bg-white p-1 shadow-xl dark:border-zinc-700 dark:bg-zinc-900">
                <button role="menuitem" x-on:click="$dispatch('confirm-action', { componentId: window.livewireComponentId($el), title: 'Kosongkan Sampah?', message: 'Seluruh file dan folder di Sampah akan dihapus permanen dan tidak dapat dipulihkan.', action: 'emptyTrash', params: [], confirmText: 'Kosongkan Sampah' }); $el.closest('details').open = false" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-950/40">
                    <x-heroicon-o-trash class="h-4 w-4" />
                    <span>Kosongkan Sampah</span>
                </button>
            </div>
        </details>
    </header>
    <section class="mt-9">
        <h2 class="mb-3 text-sm font-semibold text-zinc-500">Folder</h2>
        <div class="divide-y divide-zinc-200 rounded-2xl border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-800">
            @forelse($folders as $folder)
                <div class="flex items-center gap-4 px-4 py-4"><x-heroicon-s-folder class="h-5 w-5 shrink-0 text-amber-500" /><span class="min-w-0 flex-1 truncate text-sm font-medium">{{ $folder->name }}</span><span class="text-xs text-zinc-500">{{ $folder->deleted_at?->diffForHumans() }}</span><x-drive.trash-actions :item="$folder" type="folder" /></div>
            @empty <p class="px-4 py-5 text-sm text-zinc-400">Tidak ada folder terhapus.</p> @endforelse
        </div>
        <div class="mt-3">{{ $folders->links('livewire.pagination') }}</div>
    </section>
    <section class="mt-9">
        <h2 class="mb-3 text-sm font-semibold text-zinc-500">File</h2>
        <div class="divide-y divide-zinc-200 rounded-2xl border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-800">
            @forelse($files as $file)
                <div class="flex items-center gap-4 px-4 py-4"><x-heroicon-o-document-text class="h-5 w-5 shrink-0 text-zinc-400" /><span class="min-w-0 flex-1 truncate text-sm font-medium">{{ $file->original_name }}</span><span class="text-xs text-zinc-500">{{ \Illuminate\Support\Number::fileSize($file->size_bytes) }} · {{ $file->deleted_at?->diffForHumans() }}</span><x-drive.trash-actions :item="$file" type="file" /></div>
            @empty <p class="px-4 py-5 text-sm text-zinc-400">Tidak ada file terhapus.</p> @endforelse
        </div>
        <div class="mt-3">{{ $files->links('livewire.pagination') }}</div>
    </section>
    <x-ui.confirmation-modal />
</div>
