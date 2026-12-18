<div x-data="galleryLightbox(@js($lightboxItems))" x-on:refresh-explorer.window="$wire.$refresh()">
    <div class="mx-auto flex min-h-screen max-w-[1600px]">
        @include('layouts.sidebar')
        <main class="min-w-0 flex-1 px-5 py-6 sm:px-8 lg:px-10 lg:py-9">
            @include('layouts.header')

            @if($selectedFiles || $selectedFolders)
                <div class="mt-5 flex items-center gap-3 rounded-xl bg-indigo-50 px-4 py-3 text-sm dark:bg-indigo-950/40">
                    <span>{{ count($selectedFiles) + count($selectedFolders) }} dipilih</span>
                    <details class="relative ml-auto" x-on:click.outside="$el.open = false">
                        <summary aria-label="Aksi pilihan" class="grid h-9 w-9 cursor-pointer list-none place-items-center rounded-lg text-zinc-500 transition hover:bg-indigo-100 dark:hover:bg-zinc-800 [&::-webkit-details-marker]:hidden">
                            <x-heroicon-o-ellipsis-vertical class="h-5 w-5" />
                        </summary>
                        <div role="menu" class="absolute right-0 top-full z-50 mt-1 w-52 rounded-xl border border-zinc-200 bg-white p-1 shadow-xl dark:border-zinc-700 dark:bg-zinc-900">
                            <button role="menuitem" x-on:click="$dispatch('confirm-action', { componentId: window.livewireComponentId($el), title: 'Pindahkan pilihan?', message: 'File dan folder yang dipilih akan dipindahkan ke Sampah.', action: 'deleteSelected', params: [], confirmText: 'Pindahkan ke Sampah' }); $el.closest('details').open = false" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-950/40">
                                <x-heroicon-o-trash class="h-4 w-4" />
                                <span>Pindahkan ke Sampah</span>
                            </button>
                        </div>
                    </details>
                </div>
            @endif

            @if($folders->isNotEmpty())
                <section class="mt-8">
                    <h2 class="mb-3 text-sm font-semibold text-zinc-500">Folder</h2>
                    <div class="{{ $viewMode === 'grid' ? 'grid '.$gridColumnsClass : 'divide-y divide-zinc-200 rounded-2xl border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-800' }}">
                        @foreach($folders as $item)
                            <article class="{{ $viewMode === 'grid' ? 'group relative aspect-square rounded-2xl border border-zinc-200 bg-white transition hover:border-indigo-200 hover:shadow-sm dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-indigo-900' : 'relative flex items-center gap-3 bg-white dark:bg-zinc-900' }}">
                                <a href="{{ route('drive', $item->id) }}" wire:navigate class="{{ $viewMode === 'grid' ? 'flex h-full flex-col items-center justify-center gap-3 p-4 pt-12 text-center' : 'flex min-w-0 flex-1 items-center gap-3 px-4 py-3' }}">
                                    <span class="{{ $viewMode === 'grid' ? 'grid h-20 w-20 place-items-center rounded-2xl text-amber-600 dark:text-amber-300 sm:h-24 sm:w-24 xl:h-28 xl:w-28' : 'grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-300' }}">
                                        <x-heroicon-s-folder class="{{ $viewMode === 'grid' ? 'h-full w-full' : 'h-5 w-5' }}" />
                                    </span>
                                    <span class="min-w-0"><span class="block truncate text-sm font-medium">{{ $item->name }}</span><span class="text-xs text-zinc-500">Folder</span></span>
                                </a>
                                <input type="checkbox" wire:model="selectedFolders" value="{{ $item->id }}" aria-label="Pilih {{ $item->name }}" class="{{ $viewMode === 'grid' ? 'absolute left-3 top-3 rounded border-zinc-300' : 'rounded border-zinc-300' }}">
                                <div class="{{ $viewMode === 'grid' ? 'absolute right-2 top-2' : 'mr-3' }}">
                                    <x-drive.item-actions :item="$item" type="folder" />
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="mt-9">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-zinc-500">{{ $section === 'starred' ? 'Item favorit' : 'File' }}</h2>
                    <span class="text-xs text-zinc-400">{{ $files->total() }} item</span>
                </div>
                @if($files->isEmpty() && $folders->isEmpty())
                    <div class="grid min-h-64 place-items-center rounded-3xl border border-dashed border-zinc-300 text-center dark:border-zinc-800">
                        <div><div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-zinc-100 text-zinc-400 dark:bg-zinc-900"><x-heroicon-o-photo class="h-7 w-7" /></div><p class="mt-4 font-medium">Belum ada file di sini</p><p class="mt-1 text-sm text-zinc-500">Unggah foto atau buat folder untuk memulai.</p></div>
                    </div>
                @else
                    @php($lightboxFileIds = array_column($lightboxItems, 'id'))
                    <div class="{{ $viewMode === 'grid' ? 'grid '.$gridColumnsClass : 'divide-y divide-zinc-200 rounded-2xl border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-800' }}">
                        @foreach($files as $file)
                            @php($lightboxIndex = array_search($file->id, $lightboxFileIds, true))
                            <article class="{{ $viewMode === 'grid' ? 'group relative rounded-2xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900' : 'group relative flex items-center gap-4 px-4 py-3' }}">
                                <div class="{{ $viewMode === 'grid' ? 'relative aspect-square overflow-hidden rounded-t-2xl bg-zinc-100 dark:bg-zinc-900' : 'h-12 w-12 shrink-0 overflow-hidden rounded-xl bg-zinc-100 dark:bg-zinc-900' }}">
                                    @if($file->thumbnail_path)
                                        <button @if($lightboxIndex !== false) x-on:click="open({{ $lightboxIndex }})" @endif class="h-full w-full">
                                            <img src="{{ route('files.thumbnail', $file) }}" alt="" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">
                                        </button>
                                    @elseif($file->media_type === 'video')
                                        <button x-on:click="open({{ $lightboxIndex }})" class="grid h-full w-full place-items-center text-indigo-500" aria-label="Putar video"><x-heroicon-s-play class="h-9 w-9" /></button>
                                    @else
                                        <div class="grid h-full w-full place-items-center text-zinc-400"><x-heroicon-o-document-text class="h-8 w-8" /></div>
                                    @endif
                                    @if($viewMode === 'grid')
                                        <input type="checkbox" wire:model="selectedFiles" value="{{ $file->id }}" aria-label="Pilih {{ $file->original_name }}" class="absolute left-3 top-3 rounded border-white/60 bg-white/80">
                                    @endif
                                </div>
                                <div class="{{ $viewMode === 'grid' ? 'p-3' : 'min-w-0 flex-1' }}">
                                    <div class="flex items-center gap-2">
                                        @if($viewMode === 'list') <input type="checkbox" wire:model="selectedFiles" value="{{ $file->id }}" aria-label="Pilih {{ $file->original_name }}" class="rounded border-zinc-300"> @endif
                                        <p class="min-w-0 flex-1 truncate text-sm font-medium" title="{{ $file->original_name }}">{{ $file->original_name }}</p>
                                        <x-drive.item-actions :item="$file" type="file" />
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-zinc-500">
                                        <span>{{ \Illuminate\Support\Number::fileSize($file->size_bytes) }}</span>
                                        @if($viewMode === 'list') <span>· {{ $file->created_at->format('d M Y') }}</span> @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <div class="mt-6">{{ $files->links('livewire.pagination') }}</div>
                @endif
            </section>
        </main>
    </div>

    <x-ui.modal name="newFolder">
        <form method="dialog" class="space-y-5 p-6" x-on:submit.prevent="$wire.createFolder().then(() => $refs.newFolder.close())">
            <div><h2 class="text-lg font-semibold">Folder baru</h2><p class="mt-1 text-sm text-zinc-500">Buat folder di lokasi saat ini.</p></div>
            <input wire:model="newFolderName" placeholder="Nama folder" maxlength="255" class="w-full rounded-xl border border-zinc-200 bg-transparent px-4 py-3 outline-none ring-indigo-500 focus:ring-2 dark:border-zinc-700">
            @error('newFolderName') <p class="text-sm text-red-500">{{ $message }}</p> @enderror
            <div class="flex justify-end gap-2"><button type="button" x-on:click="$refs.newFolder.close()" class="rounded-xl px-4 py-2 text-sm text-zinc-500">Batal</button><button class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white">Buat</button></div>
        </form>
    </x-ui.modal>
    <x-ui.modal name="renameFolder">
        <form method="dialog" class="space-y-5 p-6" x-on:submit.prevent="$wire.renameFolder($wire.renameFolderId).then(() => $refs.renameFolder.close())">
            <div><h2 class="text-lg font-semibold">Ubah nama folder</h2></div>
            <input wire:model="renameFolderName" maxlength="255" class="w-full rounded-xl border border-zinc-200 bg-transparent px-4 py-3 outline-none ring-indigo-500 focus:ring-2 dark:border-zinc-700">
            @error('renameFolderName') <p class="text-sm text-red-500">{{ $message }}</p> @enderror
            <div class="flex justify-end gap-2"><button type="button" x-on:click="$refs.renameFolder.close()" class="rounded-xl px-4 py-2 text-sm text-zinc-500">Batal</button><button class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white">Simpan</button></div>
        </form>
    </x-ui.modal>
    <x-ui.modal name="renameFile">
        <form method="dialog" class="space-y-5 p-6" x-on:submit.prevent="$wire.renameFile().then(() => $refs.renameFile.close())">
            <div><h2 class="text-lg font-semibold">Ubah nama file</h2></div>
            <input wire:model="renameFileName" maxlength="255" class="w-full rounded-xl border border-zinc-200 bg-transparent px-4 py-3 outline-none ring-indigo-500 focus:ring-2 dark:border-zinc-700">
            @error('renameFileName') <p class="text-sm text-red-500">{{ $message }}</p> @enderror
            <div class="flex justify-end gap-2"><button type="button" x-on:click="$refs.renameFile.close()" class="rounded-xl px-4 py-2 text-sm text-zinc-500">Batal</button><button class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white">Simpan</button></div>
        </form>
    </x-ui.modal>
    <x-ui.modal name="moveItem">
        <form method="dialog" class="space-y-5 p-6" x-on:submit.prevent="$wire.saveMove().then(() => $refs.moveItem.close())">
            <div><h2 class="text-lg font-semibold">Pindahkan item</h2><p class="mt-1 text-sm text-zinc-500">Pilih folder tujuan atau Drive untuk memindahkan ke root.</p></div>
            <select wire:model="moveDestinationFolderId" class="w-full rounded-xl border border-zinc-200 bg-transparent px-4 py-3 text-sm dark:border-zinc-700">
                <option value="">Drive (root)</option>
                @foreach($allFolders as $destination)
                    <option value="{{ $destination->id }}">{{ $destination->name }} · #{{ $destination->id }}</option>
                @endforeach
            </select>
            <div class="flex justify-end gap-2"><button type="button" x-on:click="$refs.moveItem.close()" class="rounded-xl px-4 py-2 text-sm text-zinc-500">Batal</button><button class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white">Pindahkan</button></div>
        </form>
    </x-ui.modal>

    <livewire:upload-modal :folder-id="$folderId" />
    <livewire:share-modal />
    <x-ui.confirmation-modal />

    <div x-cloak x-show="active !== null" x-transition.opacity x-on:click.self="close()" x-on:keydown.window="onKey($event)" x-on:wheel.prevent="onWheel($event)" class="fixed inset-0 z-50 grid bg-black/95 text-white" role="dialog" aria-modal="true">
        <button x-on:click="close()" class="absolute right-5 top-5 z-20 rounded-full bg-white/10 p-3 hover:bg-white/20" aria-label="Tutup"><x-heroicon-o-x-mark class="h-6 w-6" /></button>
        <button x-on:click="previous()" class="absolute left-3 top-1/2 z-20 -translate-y-1/2 rounded-full bg-white/10 p-3 hover:bg-white/20 sm:left-8" aria-label="Sebelumnya"><x-heroicon-o-chevron-left class="h-7 w-7" /></button>
        <button x-on:click="next()" class="absolute right-3 top-1/2 z-20 -translate-y-1/2 rounded-full bg-white/10 p-3 hover:bg-white/20 sm:right-8" aria-label="Berikutnya"><x-heroicon-o-chevron-right class="h-7 w-7" /></button>
        <div class="grid min-h-0 grid-rows-[1fr_auto]">
            <div class="relative grid min-h-0 place-items-center overflow-hidden px-16 py-16"
                 x-on:mousedown="startPan($event)" x-on:mousemove="pan($event)" x-on:mouseup="stopPan()" x-on:mouseleave="stopPan()"
                 x-on:touchstart="startTouch($event)" x-on:touchmove.prevent="pan($event)" x-on:touchend="endTouch()"
                 x-on:dblclick="onDoubleClick()">
                <template x-if="current()?.type === 'image'">
                    <img :src="current().src" :alt="current().name" draggable="false" class="max-h-full max-w-full select-none object-contain transition-transform duration-100" :style="`transform: translate(${panX}px,${panY}px) scale(${zoom}); cursor:${zoom > 1 ? 'grab' : 'zoom-in'}`">
                </template>
                <template x-if="current()?.type === 'video'">
                    <video :src="current().src" controls autoplay class="max-h-full max-w-full"></video>
                </template>
            </div>
            <footer class="flex flex-wrap items-center justify-between gap-4 border-t border-white/10 px-6 py-4 sm:px-10">
                <div class="min-w-0"><p class="truncate text-sm font-medium" x-text="current()?.name"></p><p class="mt-1 text-xs text-white/60"><span x-text="current()?.width ? `${current().width} × ${current().height} · ` : ''"></span><span x-text="current()?.size ? formatBytes(current().size) : ''"></span><span x-text="current()?.date ? ` · ${current().date}` : ''"></span></p></div>
                <div class="flex items-center gap-2">
                    <button x-on:click="zoomOut()" class="rounded-lg bg-white/10 p-2" aria-label="Perkecil"><x-heroicon-o-minus class="h-4 w-4" /></button>
                    <button x-on:click="resetZoom()" class="rounded-lg bg-white/10 px-3 py-2 text-xs">Reset</button>
                    <button x-on:click="zoomIn()" class="rounded-lg bg-white/10 p-2" aria-label="Perbesar"><x-heroicon-o-plus class="h-4 w-4" /></button>
                    <a :href="current()?.download" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-medium"><x-heroicon-o-arrow-down-tray class="h-4 w-4" />Unduh</a>
                    <button x-on:click="$dispatch('open-share-modal', { fileId: current()?.id })" class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-3 py-2 text-xs"><x-heroicon-o-share class="h-4 w-4" />Bagikan</button>
                </div>
            </footer>
        </div>
    </div>
</div>
