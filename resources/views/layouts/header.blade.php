<div class="sticky top-0 z-40 -mx-5 -mt-6 bg-zinc-50/95 px-5 pb-4 pt-6 backdrop-blur dark:bg-zinc-950/95 sm:-mx-8 sm:-mt-8 sm:px-8 sm:pt-8 lg:-mx-10 lg:-mt-9 lg:px-10 lg:pt-9">
<header class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <p class="text-xs font-medium uppercase tracking-[.18em] text-zinc-400">{{ $section === 'starred' ? 'Koleksi' : 'Ruang Anda' }}</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">{{ $section === 'starred' ? 'Favorit' : ($section === 'folders' ? 'Folder' : ($folder?->name ?? 'Semua galeri')) }}</h1>
    </div>
    <div class="flex items-center gap-2">
        <div x-data="{ dark: document.documentElement.classList.contains('dark') }" x-on:app-theme-updated.window="dark = $event.detail.dark">
            <button x-on:click="toggleTheme()" class="icon-button" title="Ubah tema" aria-label="Ubah tema">
                <x-heroicon-o-sun x-show="dark" class="h-5 w-5" />
                <x-heroicon-o-moon x-show="!dark" class="h-5 w-5" />
            </button>
        </div>
        <button x-on:click="$dispatch('open-upload-modal')" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
            <x-heroicon-o-arrow-up-tray class="h-4 w-4" /> Unggah
        </button>
        <button x-on:click="$refs.newFolder.showModal()" class="icon-button" title="Folder baru" aria-label="Folder baru">
            <x-heroicon-o-folder-plus class="h-5 w-5" />
        </button>
    </div>
</header>

<nav class="mt-5 flex gap-2 overflow-x-auto lg:hidden">
    <button wire:click="setSection('gallery')" class="shrink-0 rounded-full px-3 py-2 text-sm {{ $section === 'gallery' ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' : 'bg-white text-zinc-500 dark:bg-zinc-900' }}">Galeri</button>
    <button wire:click="setSection('folders')" class="shrink-0 rounded-full px-3 py-2 text-sm {{ $section === 'folders' ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' : 'bg-white text-zinc-500 dark:bg-zinc-900' }}">Folder</button>
    <button wire:click="setSection('starred')" class="shrink-0 rounded-full px-3 py-2 text-sm {{ $section === 'starred' ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' : 'bg-white text-zinc-500 dark:bg-zinc-900' }}">Favorit</button>
    <a href="{{ route('trash') }}" wire:navigate class="shrink-0 rounded-full bg-white px-3 py-2 text-sm text-zinc-500 dark:bg-zinc-900">Sampah</a>
</nav>

<div class="mt-7 flex flex-wrap items-center justify-between gap-4">
    <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-2 overflow-x-auto text-sm text-zinc-500">
        <a href="{{ route('drive') }}" wire:navigate class="shrink-0 hover:text-indigo-600">Drive</a>
        @foreach($breadcrumbs as $crumb)
            <span class="text-zinc-300">/</span>
            <a href="{{ route('drive', $crumb->id) }}" wire:navigate class="max-w-40 truncate hover:text-indigo-600">{{ $crumb->name }}</a>
        @endforeach
    </nav>
    <div class="flex items-center gap-2">
        <label class="relative">
            <x-heroicon-o-magnifying-glass class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" />
            <input wire:model.live.debounce.300ms="search" placeholder="Cari file atau folder" class="w-56 rounded-xl border border-zinc-200 bg-white py-2.5 pl-9 pr-3 text-sm outline-none ring-indigo-500 focus:ring-2 dark:border-zinc-800 dark:bg-zinc-900">
        </label>
        @if($viewMode === 'grid')
            <div role="group" aria-label="Jumlah kolom grid" class="flex rounded-xl border border-zinc-200 p-1 dark:border-zinc-800">
                @foreach([3, 4, 5] as $columns)
                    <button wire:click="setGridColumns({{ $columns }})"
                        aria-label="{{ $columns }} kolom"
                        aria-pressed="{{ $gridColumns === $columns ? 'true' : 'false' }}"
                        title="{{ $columns }} kolom"
                        class="rounded-lg px-2 py-1.5 text-xs {{ $gridColumns === $columns ? 'bg-zinc-100 font-medium text-zinc-900 dark:bg-zinc-800 dark:text-white' : 'text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200' }}">
                        {{ $columns }}
                    </button>
                @endforeach
            </div>
        @endif
        <div class="flex rounded-xl border border-zinc-200 p-1 dark:border-zinc-800">
            <button wire:click="$set('viewMode', 'grid')" class="rounded-lg p-1.5 {{ $viewMode === 'grid' ? 'bg-zinc-100 dark:bg-zinc-800' : 'text-zinc-400' }}" title="Kotak" aria-label="Tampilan kotak">
                <x-heroicon-o-squares-2x2 class="h-4 w-4" />
            </button>
            <button wire:click="$set('viewMode', 'list')" class="rounded-lg p-1.5 {{ $viewMode === 'list' ? 'bg-zinc-100 dark:bg-zinc-800' : 'text-zinc-400' }}" title="Daftar" aria-label="Tampilan daftar">
                <x-heroicon-o-list-bullet class="h-4 w-4" />
            </button>
        </div>
    </div>
    </div>
</div>