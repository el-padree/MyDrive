@props(['name'])

<dialog
    x-ref="{{ $name }}"
    role="dialog"
    aria-modal="true"
    x-on:click.self="$refs.{{ $name }}.close()"
    class="w-[min(92vw,26rem)] rounded-3xl border border-zinc-200 bg-white p-0 text-zinc-900 shadow-2xl backdrop:bg-zinc-950/40 dark:border-zinc-800 dark:bg-zinc-900 dark:text-white"
>
    {{ $slot }}
</dialog>
