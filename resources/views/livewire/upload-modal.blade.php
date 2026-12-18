<div x-data="{ dragging: false }" x-on:open-upload-modal.window="$wire.open = true" x-on:keydown.escape.window="$wire.open = false">
    <div x-cloak x-show="$wire.open" x-transition.opacity class="fixed inset-0 z-[60] grid place-items-center bg-zinc-950/50 p-4" x-on:click.self="$wire.open = false">
        <section class="w-full max-w-xl rounded-3xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-start justify-between"><div><h2 class="text-lg font-semibold">Unggah file</h2><p class="mt-1 text-sm text-zinc-500">Pilih hingga 50 file, masing-masing maksimal 500 MB.</p></div><button x-on:click="$wire.open = false" class="rounded-lg p-2 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800" aria-label="Tutup"><x-heroicon-o-x-mark class="h-5 w-5" /></button></div>
            <div x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false" x-on:drop.prevent="dragging = false; $wire.uploadMultiple('uploads', [...$event.dataTransfer.files])" x-on:livewire-upload-progress="document.getElementById('upload-progress').style.width = $event.detail.progress + '%'"
                 class="mt-6 grid min-h-48 place-items-center rounded-2xl border border-dashed p-6 text-center transition" :class="dragging ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-950/30' : 'border-zinc-300 dark:border-zinc-700'">
                <div><div class="mx-auto grid h-12 w-12 place-items-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/50"><x-heroicon-o-arrow-up-tray class="h-6 w-6" /></div>
                    <p class="mt-3 text-sm font-medium">Tarik dan lepas file di sini</p><p class="mt-1 text-xs text-zinc-500">atau pilih dari perangkat Anda</p>
                    <label class="mt-4 inline-flex cursor-pointer rounded-xl border border-zinc-200 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Pilih file<input type="file" multiple wire:model="uploads" class="sr-only"></label>
                </div>
            </div>
            <div wire:loading wire:target="uploads" class="mt-4"><div class="h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800"><div id="upload-progress" class="h-full w-0 rounded-full bg-indigo-600 transition-all"></div></div><p class="mt-2 text-xs text-zinc-500">Mengunggah file sementara…</p></div>
            @error('uploads.*') <p class="mt-3 text-sm text-red-600">{{ $message }}</p> @enderror
            @if(count($uploads)) <p class="mt-3 text-sm text-zinc-500">{{ count($uploads) }} file siap diunggah.</p> @endif
            <div class="mt-6 flex justify-end gap-2"><button x-on:click="$wire.open = false" class="rounded-xl px-4 py-2 text-sm text-zinc-500">Batal</button><button wire:click="save" wire:loading.attr="disabled" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white disabled:opacity-50">Simpan</button></div>
        </section>
    </div>
</div>
