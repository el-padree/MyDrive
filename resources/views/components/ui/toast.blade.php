<div
    x-data="{ message: '' }"
    x-on:toast.window="message = $event.detail.message; setTimeout(() => message = '', 2600)"
    x-cloak
    x-show="message"
    x-transition
    role="status"
    aria-live="polite"
    class="fixed bottom-6 left-1/2 z-[100] -translate-x-1/2 rounded-full bg-zinc-900 px-5 py-3 text-sm text-white shadow-xl dark:bg-white dark:text-zinc-900"
    x-text="message"
></div>
