window.formatBytes = (bytes) => {
    if (!bytes) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    const index = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
    return `${(bytes / (1024 ** index)).toFixed(index > 1 ? 1 : 0)} ${units[index]}`;
};

window.livewireComponentId = (element) => {
    while (element && !element.hasAttribute('wire:id')) {
        element = element.parentElement;
    }

    return element ? element.getAttribute('wire:id') : null;
};

document.addEventListener('livewire:navigated', () => {
    const preference = localStorage.getItem('theme');
    const dark = preference ? preference === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
    document.documentElement.classList.toggle('dark', dark);
    window.dispatchEvent(new CustomEvent('app-theme-updated', { detail: { dark } }));
});

window.galleryLightbox = (items) => ({
    items,
    active: null,
    zoom: 1,
    panX: 0,
    panY: 0,
    dragging: false,
    pointerX: 0,
    pointerY: 0,
    touchMoved: false,
    lastTap: 0,
    lastTouchTap: 0,
    current() {
        return this.active === null ? null : this.items[this.active];
    },
    open(index) {
        this.active = index;
        this.resetZoom();
        document.body.classList.add('overflow-hidden');
    },
    close() {
        this.active = null;
        this.resetZoom();
        document.body.classList.remove('overflow-hidden');
    },
    next() {
        if (this.active !== null && this.items.length) {
            this.active = (this.active + 1) % this.items.length;
            this.resetZoom();
        }
    },
    previous() {
        if (this.active !== null && this.items.length) {
            this.active = (this.active - 1 + this.items.length) % this.items.length;
            this.resetZoom();
        }
    },
    setZoom(value) {
        this.zoom = Math.max(1, Math.min(5, value));
        if (this.zoom === 1) {
            this.panX = 0;
            this.panY = 0;
        }
    },
    zoomIn() {
        this.setZoom(this.zoom + 0.25);
    },
    zoomOut() {
        this.setZoom(this.zoom - 0.25);
    },
    resetZoom() {
        this.zoom = 1;
        this.panX = 0;
        this.panY = 0;
    },
    toggleZoom() {
        this.zoom === 1 ? this.setZoom(2) : this.resetZoom();
    },
    onDoubleClick() {
        if (Date.now() - this.lastTouchTap > 500) this.toggleZoom();
    },
    startTouch(event) {
        this.touchMoved = false;
        this.startPan(event);
    },
    endTouch() {
        this.stopPan();
        if (this.touchMoved) return;
        const now = Date.now();
        if (now - this.lastTap < 320) {
            this.toggleZoom();
            this.lastTap = 0;
            this.lastTouchTap = now;
        } else {
            this.lastTap = now;
        }
    },
    onWheel(event) {
        if (this.active !== null && this.current()?.type === 'image') {
            this.setZoom(this.zoom + (event.deltaY < 0 ? 0.15 : -0.15));
        }
    },
    startPan(event) {
        if (this.zoom <= 1) return;
        this.dragging = true;
        const pointer = event.touches?.[0] ?? event;
        this.pointerX = pointer.clientX - this.panX;
        this.pointerY = pointer.clientY - this.panY;
    },
    pan(event) {
        if (!this.dragging) return;
        this.touchMoved = true;
        const pointer = event.touches?.[0] ?? event;
        this.panX = pointer.clientX - this.pointerX;
        this.panY = pointer.clientY - this.pointerY;
    },
    stopPan() {
        this.dragging = false;
    },
    onKey(event) {
        if (this.active === null) return;
        if (event.key === 'Escape') this.close();
        if (event.key === 'ArrowRight') this.next();
        if (event.key === 'ArrowLeft') this.previous();
        if (event.key === '+') this.zoomIn();
        if (event.key === '-') this.zoomOut();
    },
    toggleTheme() {
        const dark = !document.documentElement.classList.contains('dark');
        document.documentElement.classList.toggle('dark', dark);
        localStorage.setItem('theme', dark ? 'dark' : 'light');
        window.dispatchEvent(new CustomEvent('app-theme-updated', { detail: { dark } }));
    },
});
