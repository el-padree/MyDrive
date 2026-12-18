@props(['item', 'type'])

@php($isFolder = $type === 'folder')

<details class="relative text-left" x-on:click.outside="$el.open = false">
    <summary aria-label="Aksi item di Sampah" class="grid h-9 w-9 cursor-pointer list-none place-items-center rounded-lg text-zinc-500 transition hover:bg-zinc-100 dark:hover:bg-zinc-800 [&::-webkit-details-marker]:hidden">
        <x-heroicon-o-ellipsis-vertical class="h-5 w-5" />
    </summary>
    <div role="menu" class="absolute right-0 top-full z-50 mt-1 w-52 rounded-xl border border-zinc-200 bg-white p-1 shadow-xl dark:border-zinc-700 dark:bg-zinc-900">
        <button role="menuitem" wire:click="{{ $isFolder ? 'restoreFolder' : 'restoreFile' }}({{ $item->id }})" x-on:click="$el.closest('details').open = false" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
            <x-heroicon-o-arrow-path class="h-4 w-4 text-zinc-500" />
            <span>Pulihkan</span>
        </button>
        <button role="menuitem" x-on:click="$dispatch('confirm-action', { componentId: window.livewireComponentId($el), title: 'Hapus permanen?', message: '{{ $isFolder ? 'Folder dan seluruh isinya' : 'File ini' }} akan dihapus permanen dan tidak dapat dipulihkan.', action: '{{ $isFolder ? 'permanentlyDeleteFolder' : 'permanentlyDeleteFile' }}', params: [{{ $item->id }}], confirmText: 'Hapus permanen' }); $el.closest('details').open = false" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-950/40">
            <x-heroicon-o-trash class="h-4 w-4" />
            <span>Hapus permanen</span>
        </button>
    </div>
</details>
