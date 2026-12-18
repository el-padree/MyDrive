@props(['item', 'type'])

@php
    $isFolder = $type === 'folder';
    $starMethod = $isFolder ? 'toggleStarFolder' : 'toggleStarFile';
    $shareMethod = $isFolder ? 'openShareForFolder' : 'openShareForFile';
    $renameMethod = $isFolder ? 'beginRenameFolder' : 'beginRenameFile';
    $renameRef = $isFolder ? 'renameFolder' : 'renameFile';
    $moveMethod = $isFolder ? 'beginMoveFolder' : 'beginMoveFile';
    $deleteMethod = $isFolder ? 'deleteFolder' : 'deleteFile';
    $deleteTitle = $isFolder ? 'Hapus folder?' : 'Hapus file?';
    $deleteConfirmation = $isFolder
        ? 'Pindahkan folder dan isinya ke Sampah?'
        : 'Pindahkan file ke Sampah?';
@endphp

<details class="relative text-left" x-on:click.outside="$el.open = false">
    <summary aria-label="Aksi {{ $isFolder ? 'folder' : 'file' }}" class="grid h-9 w-9 cursor-pointer list-none place-items-center rounded-lg text-zinc-500 transition hover:bg-zinc-100 dark:hover:bg-zinc-800 [&::-webkit-details-marker]:hidden">
        <x-heroicon-o-ellipsis-vertical class="h-5 w-5" />
    </summary>
    <div role="menu" class="absolute right-0 top-full z-50 mt-1 w-48 rounded-xl border border-zinc-200 bg-white p-1 shadow-xl dark:border-zinc-700 dark:bg-zinc-900">
        <button role="menuitem" wire:click="{{ $starMethod }}({{ $item->id }})" x-on:click="$el.closest('details').open = false" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
            @if($item->is_starred)
                <x-heroicon-s-star class="h-4 w-4 text-amber-500" />
                <span>Hapus dari favorit</span>
            @else
                <x-heroicon-o-star class="h-4 w-4 text-zinc-500" />
                <span>Tambahkan ke favorit</span>
            @endif
        </button>
        <button role="menuitem" wire:click="{{ $shareMethod }}({{ $item->id }})" x-on:click="$el.closest('details').open = false" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
            <x-heroicon-o-share class="h-4 w-4 text-zinc-500" />
            <span>Bagikan</span>
        </button>
        <a role="menuitem" href="{{ $isFolder ? route('folders.download', $item) : route('files.download', $item) }}" x-on:click="$el.closest('details').open = false" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
            <x-heroicon-o-arrow-down-tray class="h-4 w-4 text-zinc-500" />
            <span>{{ $isFolder ? 'Unduh ZIP' : 'Unduh' }}</span>
        </a>
        <button role="menuitem" x-on:click="$wire.{{ $renameMethod }}({{ $item->id }}).then(() => $refs.{{ $renameRef }}.showModal()); $el.closest('details').open = false" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
            <x-heroicon-o-pencil-square class="h-4 w-4 text-zinc-500" />
            <span>Ubah nama</span>
        </button>
        <button role="menuitem" x-on:click="$wire.{{ $moveMethod }}({{ $item->id }}).then(() => $refs.moveItem.showModal()); $el.closest('details').open = false" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
            <x-heroicon-o-arrows-right-left class="h-4 w-4 text-zinc-500" />
            <span>Pindahkan</span>
        </button>
        <button role="menuitem" x-on:click="$dispatch('confirm-action', { componentId: window.livewireComponentId($el), title: '{{ $deleteTitle }}', message: '{{ $deleteConfirmation }}', action: '{{ $deleteMethod }}', params: [{{ $item->id }}], confirmText: 'Pindahkan ke Sampah' }); $el.closest('details').open = false" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-950/40">
            <x-heroicon-o-trash class="h-4 w-4" />
            <span>Pindahkan ke Sampah</span>
        </button>
    </div>
</details>
