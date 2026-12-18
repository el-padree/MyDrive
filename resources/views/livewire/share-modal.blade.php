<div x-data x-on:open-share-modal.window="$wire.showShareModal($event.detail.fileId ?? null, $event.detail.folderId ?? null)" x-on:keydown.escape.window="if (!$event.target.closest('[data-confirmation-modal]')) $wire.close()">
    <div x-cloak x-show="$wire.open" x-transition.opacity class="fixed inset-0 z-[70] grid place-items-center bg-zinc-950/50 p-4" x-on:click.self="$wire.close()">
        <section class="w-full max-w-lg rounded-3xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-start justify-between"><div><h2 class="text-lg font-semibold">Bagikan secara privat</h2><p class="mt-1 text-sm text-zinc-500">Link hanya membuka item yang dipilih dan turunannya.</p></div><button wire:click="close" class="rounded-lg p-2 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800" aria-label="Tutup"><x-heroicon-o-x-mark class="h-5 w-5" /></button></div>
            <form wire:submit="createLink" class="mt-5 space-y-4">
                <label class="block text-sm font-medium">Password (opsional)<input wire:model="password" type="password" minlength="8" placeholder="Minimal 8 karakter" class="mt-2 w-full rounded-xl border border-zinc-200 bg-transparent px-4 py-3 text-sm outline-none ring-indigo-500 focus:ring-2 dark:border-zinc-700"></label>
                @error('password') <p class="text-sm text-red-500">{{ $message }}</p> @enderror
                <label class="block text-sm font-medium">Kedaluwarsa (opsional)<input wire:model="expiresAt" type="datetime-local" class="mt-2 w-full rounded-xl border border-zinc-200 bg-transparent px-4 py-3 text-sm outline-none ring-indigo-500 focus:ring-2 dark:border-zinc-700"></label>
                @error('expiresAt') <p class="text-sm text-red-500">{{ $message }}</p> @enderror
                <button class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-medium text-white">Buat link</button>
            </form>
            <div class="mt-6 space-y-2">
                @forelse($links as $link)
                    @php($shareUrl = route('shares.show', $link->token))
                    <div class="flex items-center gap-2 rounded-xl bg-zinc-50 p-3 dark:bg-zinc-800">
                        <input readonly value="{{ $shareUrl }}" class="min-w-0 flex-1 bg-transparent text-xs text-zinc-500">
                        <button x-on:click="navigator.clipboard.writeText(@js($shareUrl))" class="rounded-lg bg-white px-2.5 py-1.5 text-xs font-medium dark:bg-zinc-700">Salin</button>
                        <button x-on:click="$dispatch('confirm-action', { componentId: window.livewireComponentId($el), title: 'Cabut link?', message: 'Link ini tidak bisa lagi digunakan untuk membuka item yang dibagikan.', action: 'revoke', params: [{{ $link->id }}], confirmText: 'Cabut link' })" class="text-xs text-red-600">Cabut</button>
                    </div>
                @empty
                    <p class="text-center text-xs text-zinc-400">Belum ada link untuk item ini.</p>
                @endforelse
            </div>
        </section>
    </div>
    <x-ui.confirmation-modal />
</div>
