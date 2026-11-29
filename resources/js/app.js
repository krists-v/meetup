import './bootstrap';

import Alpine from 'alpinejs';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

window.Alpine = Alpine;

document.addEventListener('alpine:init', () => {
    Alpine.data('filterSheet', () => ({
        open: false,
        scrollY: 0,
        show() {
            if (this.open) {
                return;
            }

            this.scrollY = window.scrollY;
            document.body.style.top = `-${this.scrollY}px`;
            this.open = true;
            this.$refs.dialog.hidden = false;
            this.$refs.backdrop.hidden = false;
            document.body.classList.add('filters-open');
            this.$nextTick(() => {
                this.$refs.close?.focus();
                window.dispatchEvent(new Event('resize'));
            });
        },
        close() {
            if (! this.open) {
                return;
            }

            const scrollY = this.scrollY;

            this.open = false;
            this.$refs.dialog.hidden = true;
            this.$refs.backdrop.hidden = true;
            document.body.classList.remove('filters-open');
            document.body.style.top = '';
            window.scrollTo(0, scrollY);
            this.$refs.trigger?.focus();
        },
        trap(event) {
            if (! this.open || event.key !== 'Tab') {
                return;
            }

            const dialog = this.$refs.dialog;
            const focusable = [...dialog.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled])')]
                .filter((node) => node.getClientRects().length > 0);

            if (focusable.length === 0) {
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (! event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    }));

    Alpine.data('motionIndicator', () => ({
        init() {
            const place = () => {
                const active = this.$root.querySelector('[data-active="1"]');
                const indicator = this.$refs.indicator;

                if (! active || ! indicator) {
                    return;
                }

                const key = `varza-indicator:${this.$root.dataset.indicator || 'nav'}`;
                let previous = null;

                try {
                    previous = sessionStorage.getItem(key);
                } catch (error) {
                    previous = null;
                }

                const x = `${active.offsetLeft}px`;
                const y = `${active.offsetTop}px`;
                const bar = this.$root.dataset.indicatorMode === 'bar';

                indicator.style.width = `${active.offsetWidth}px`;

                if (! bar) {
                    indicator.style.height = `${active.offsetHeight}px`;
                }

                const next = bar ? `translateX(${x})` : `translate(${x}, ${y})`;

                const stored = previous && previous !== `${x},${y}`;

                if (stored) {
                    const [px, py] = previous.split(',');
                    indicator.hidden = false;
                    indicator.style.transition = 'none';
                    indicator.style.transform = bar ? `translateX(${px})` : `translate(${px}, ${py})`;
                    void indicator.offsetWidth;
                    indicator.style.removeProperty('transition');
                    indicator.style.transform = next;
                } else {
                    indicator.style.transform = next;
                    indicator.hidden = false;
                }

                try {
                    sessionStorage.setItem(key, `${x},${y}`);
                } catch (error) {
                    // The indicator still sits on the active item.
                }
            };

            this.$nextTick(place);
            window.addEventListener('resize', place);
        },
    }));
});

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (! (form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post' || event.defaultPrevented) {
        return;
    }

    if (form.dataset.pending === '1') {
        event.preventDefault();

        return;
    }

    const submitter = event.submitter;
    let hidden = null;

    if (submitter instanceof HTMLButtonElement && submitter.name) {
        hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = submitter.name;
        hidden.value = submitter.value;
        form.append(hidden);
    }

    form.dataset.pending = '1';

    window.setTimeout(() => {
        if (event.defaultPrevented) {
            delete form.dataset.pending;
            hidden?.remove();

            return;
        }

        form.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => {
            button.disabled = true;
        });

        if (submitter instanceof HTMLButtonElement) {
            submitter.textContent = '';
            const spin = document.createElement('span');
            spin.className = 'motion-spin';
            spin.setAttribute('aria-hidden', 'true');
            submitter.append(spin, document.createTextNode('Saving…'));
        }
    }, 0);
});

Alpine.data('placeSearch', (initial = {}) => ({
    query: initial.location ?? '',
    placeId: initial.placeId ?? '',
    session: window.crypto?.randomUUID?.() ?? `00000000-0000-4000-8000-${Date.now().toString(16).padStart(12, '0').slice(-12)}`,
    results: [],
    open: false,
    active: -1,
    timer: null,
    onInput() {
        this.placeId = '';
        this.active = -1;
        window.clearTimeout(this.timer);

        if (this.query.trim().length < 3) {
            this.results = [];
            this.open = false;

            return;
        }

        this.timer = window.setTimeout(() => this.search(), 300);
    },
    async search() {
        const query = this.query.trim();

        if (query.length < 3) {
            return;
        }

        try {
            const url = new URL('/places/search', window.location.origin);
            url.searchParams.set('q', query);
            url.searchParams.set('session', this.session);
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (! response.ok) {
                this.results = [];
                this.open = false;

                return;
            }

            const places = await response.json();
            this.results = Array.isArray(places) ? places : [];
            this.open = this.results.length > 0;
            this.active = this.results.length > 0 ? 0 : -1;
        } catch (error) {
            this.results = [];
            this.open = false;
        }
    },
    pick(place) {
        const address = place.address ? `, ${place.address}` : '';
        this.query = `${place.name}${address}`;
        this.placeId = place.id;
        this.open = false;
        this.results = [];
        this.active = -1;
    },
    clear() {
        this.query = '';
        this.placeId = '';
        this.results = [];
        this.open = false;
        this.active = -1;
        this.session = window.crypto?.randomUUID?.() ?? this.session;
    },
    onKeydown(event) {
        if (! this.open) {
            return;
        }

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            this.active = Math.min(this.active + 1, this.results.length - 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            this.active = Math.max(this.active - 1, 0);
        } else if (event.key === 'Enter' && this.active >= 0) {
            event.preventDefault();
            this.pick(this.results[this.active]);
        } else if (event.key === 'Escape') {
            this.open = false;
        }
    },
}));

Alpine.data('gameChat', (url) => ({
    timer: null,
    init() {
        const pull = () => {
            if (document.hidden || ! this.$refs.thread) {
                return;
            }

            fetch(url, {
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            }).then((response) => (response.ok ? response.text() : '')).then((html) => {
                if (html && this.$refs.thread) {
                    this.$refs.thread.innerHTML = html;
                }
            }).catch(() => {});
        };

        this.timer = window.setInterval(pull, 12000);
        document.addEventListener('visibilitychange', () => {
            if (! document.hidden) {
                pull();
            }
        });
    },
    destroy() {
        window.clearInterval(this.timer);
    },
}));

Alpine.start();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js');
    });
}

function mountMaps() {
    document.querySelectorAll('[data-map]').forEach((el) => {
        if (el.dataset.ready === '1') {
            return;
        }

        const lat = Number(el.dataset.lat);
        const lng = Number(el.dataset.lng);

        if (! Number.isFinite(lat) || ! Number.isFinite(lng)) {
            return;
        }

        el.dataset.ready = '1';

        const narrow = window.matchMedia('(max-width: 767px)').matches;
        const map = L.map(el, {
            scrollWheelZoom: false,
            dragging: ! narrow,
            zoomControl: ! narrow,
        }).setView([lat, lng], 15);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(map);

        L.marker([lat, lng], {
            icon: L.divIcon({
                className: 'osm-pin',
                iconSize: [18, 18],
                iconAnchor: [9, 9],
            }),
        }).addTo(map);
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountMaps);
} else {
    mountMaps();
}
