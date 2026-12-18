@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center justify-between gap-4 text-sm">
        <p class="text-zinc-500">
            <span>{{ $paginator->firstItem() }}</span>–<span>{{ $paginator->lastItem() }}</span>
            dari <span>{{ $paginator->total() }}</span>
        </p>
        <div class="flex items-center gap-1">
            <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled" @disabled($paginator->onFirstPage()) aria-label="{{ __('pagination.previous') }}" class="grid h-9 w-9 place-items-center rounded-lg border border-zinc-200 text-zinc-500 transition hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-40 dark:border-zinc-800 dark:hover:bg-zinc-900">
                <x-heroicon-o-chevron-left class="h-4 w-4" />
            </button>
            <span class="min-w-16 text-center text-zinc-500">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled" @disabled(! $paginator->hasMorePages()) aria-label="{{ __('pagination.next') }}" class="grid h-9 w-9 place-items-center rounded-lg border border-zinc-200 text-zinc-500 transition hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-40 dark:border-zinc-800 dark:hover:bg-zinc-900">
                <x-heroicon-o-chevron-right class="h-4 w-4" />
            </button>
        </div>
    </nav>
@endif
