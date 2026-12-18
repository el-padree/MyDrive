<div
    data-confirmation-modal
    x-data="{
        open: false,
        title: '',
        message: '',
        action: null,
        params: [],
        confirmText: 'Lanjutkan',
        componentId: null,
        init() {
            this.componentId = window.livewireComponentId(this.$el);
        },
        show(details) {
            if (details.componentId !== this.componentId) {
                return;
            }

            this.title = details.title;
            this.message = details.message;
            this.action = details.action;
            this.params = details.params ?? [];
            this.confirmText = details.confirmText ?? 'Lanjutkan';
            this.open = true;
            this.$nextTick(() => this.$refs.dialog.focus());
        },
        cancel() {
            this.open = false;
            this.action = null;
            this.params = [];
        },
        async confirm() {
            const action = this.action;

            if (action) {
                await $wire.call(action, ...this.params);
            }

            this.cancel();
        }
    }"
    x-on:confirm-action.window="show($event.detail)"
    x-on:keydown.escape.window="if (open) cancel()"
>
    <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-[100] grid place-items-center bg-zinc-950/50 p-4" x-on:click.self="cancel()">
        <section x-ref="dialog" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="confirmation-title" class="w-full max-w-md rounded-3xl border border-zinc-200 bg-white p-6 shadow-2xl outline-none dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-start gap-4">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-red-50 text-red-600 dark:bg-red-950/40 dark:text-red-400">
                    <x-heroicon-o-exclamation-triangle class="h-5 w-5" />
                </span>
                <div>
                    <h2 id="confirmation-title" class="text-lg font-semibold" x-text="title"></h2>
                    <p class="mt-2 text-sm text-zinc-500" x-text="message"></p>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" x-on:click="cancel()" class="rounded-xl px-4 py-2 text-sm text-zinc-500 hover:bg-zinc-100 dark:hover:bg-zinc-800">Batal</button>
                <button type="button" x-on:click="confirm()" class="rounded-xl bg-red-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-red-500" x-text="confirmText"></button>
            </div>
        </section>
    </div>
</div>
