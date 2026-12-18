<aside class="sticky top-0 hidden h-screen w-64 shrink-0 self-start border-r border-zinc-200/80 px-5 py-7 dark:border-zinc-800 lg:flex lg:flex-col">
    <a href="{{ route('drive') }}" wire:navigate class="mb-10 flex items-center gap-3 px-2">
        <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-600 text-white">
            <x-heroicon-o-folder-open class="h-5 w-5" />
        </span>
        <span class="text-xl font-semibold tracking-tight">My Drive</span>
    </a>
    <nav class="space-y-1 text-sm">
        <button wire:click="setSection('gallery')" class="nav-link {{ $section === 'gallery' ? 'nav-active' : '' }}">
            <x-heroicon-o-squares-2x2 class="h-5 w-5" /> Semua galeri
        </button>
        <button wire:click="setSection('folders')" class="nav-link {{ $section === 'folders' ? 'nav-active' : '' }}">
            <x-heroicon-o-folder class="h-5 w-5" /> Folder
        </button>
        <button wire:click="setSection('starred')" class="nav-link {{ $section === 'starred' ? 'nav-active' : '' }}">
            <x-heroicon-o-star class="h-5 w-5" /> Favorit
        </button>
        <a href="{{ route('trash') }}" wire:navigate class="nav-link">
            <x-heroicon-o-trash class="h-5 w-5" /> Sampah
        </a>
    </nav>
    <div class="mt-10 border-t border-zinc-200 pt-6 dark:border-zinc-800">
        <div class="flex items-center justify-between text-xs font-medium text-zinc-500">
            <span>Penyimpanan</span>
            <span>{{ $storageTotal > 0 ? number_format($storageUsed / $storageTotal * 100, 0) : 0 }}%</span>
        </div>
        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
            <div class="h-full rounded-full bg-indigo-500" style="width: {{ $storageTotal > 0 ? min(100, $storageUsed / $storageTotal * 100) : 0 }}%"></div>
        </div>
        <p class="mt-2 text-xs leading-5 text-zinc-500">
            Terpakai {{ \Illuminate\Support\Number::fileSize($storageUsed) }} dari {{ \Illuminate\Support\Number::fileSize($storageTotal) }} · {{ \Illuminate\Support\Number::fileSize($storageFree) }} bebas
        </p>
    </div>
    <div class="mt-auto flex items-center justify-between border-t border-zinc-200 pt-5 dark:border-zinc-800">
        <div class="min-w-0">
            <p class="truncate text-sm font-medium">{{ auth()->user()->name }}</p>
            <p class="truncate text-xs text-zinc-500">{{ auth()->user()->email }}</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button title="Keluar" aria-label="Keluar" class="rounded-lg p-2 text-zinc-500 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                <x-heroicon-o-arrow-left-on-rectangle class="h-5 w-5" />
            </button>
        </form>
    </div>
</aside>