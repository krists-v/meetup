import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

document.addEventListener('alpine:init', () => {
    Alpine.data('settingsTabs', (initial) => ({
        tab: initial,
        names: ['profile', 'sports', 'account', 'safety'],
        init() {
            this.fromHash();
            window.addEventListener('popstate', () => {
                const query = new URL(window.location.href).searchParams.get('tab');

                if (this.names.includes(query)) {
                    this.tab = query;
                }

                this.fromHash();
            });
        },
        fromHash() {
            const hash = window.location.hash.replace('#', '');

            if (this.names.includes(hash)) {
                this.tab = hash;
            }
        },
        open(name, event) {
            if (! this.names.includes(name)) {
                return;
            }

            this.tab = name;
            const url = new URL(window.location.href);
            url.searchParams.set('tab', name);
            url.hash = name;
            history.pushState({}, '', url);

            if (event) {
                event.preventDefault();
            }
        },
    }));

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

    if (! (form instanceof HTMLFormElement) || form.classList.contains('toast-close') || form.method.toLowerCase() !== 'post' || event.defaultPrevented) {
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

const appHeader = document.querySelector('[data-app-header]');

if (appHeader) {
    const markHeader = () => {
        const y = window.scrollY;

        if (y > 8) {
            appHeader.classList.add('is-scrolled');
        } else if (y <= 0) {
            appHeader.classList.remove('is-scrolled');
        }
    };

    markHeader();
    window.addEventListener('scroll', markHeader, { passive: true });
    window.requestAnimationFrame(() => appHeader.classList.add('is-ready'));
}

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
        this.$dispatch('located', this.query);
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
        this.$dispatch('located', this.query);
    },
    clear() {
        this.query = '';
        this.placeId = '';
        this.results = [];
        this.open = false;
        this.active = -1;
        this.session = window.crypto?.randomUUID?.() ?? this.session;
        this.$dispatch('located', '');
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

Alpine.data('gameForm', (config) => ({
    step: config.step || 1,
    schedule: config.schedule || 'fixed',
    times: config.times || ['', ''],
    title: config.title || '',
    sport: config.sport || 'football',
    sports: config.sports || {},
    levels: config.levels || {},
    when: config.when || '',
    location: config.location || '',
    spots: config.spots === null || config.spots === undefined ? '' : String(config.spots),
    level: config.level || 'all',
    setting: config.setting || 'outdoor',
    price: config.price === null || config.price === undefined ? '' : String(config.price),
    notes: config.notes || '',
    photoUrl: config.photoUrl || '',
    polling: !! config.polling,
    setWhen(kind) {
        const now = new Date();
        const pick = new Date(now);
        const pad = (n) => String(n).padStart(2, '0');
        const stamp = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;

        if (kind === 'tonight') {
            pick.setHours(19, 0, 0, 0);

            if (pick <= now) {
                pick.setDate(pick.getDate() + 1);
            }
        } else if (kind === 'tomorrow') {
            pick.setDate(pick.getDate() + 1);
            pick.setHours(18, 0, 0, 0);
        } else {
            const target = kind === 'sat' ? 6 : 0;
            let delta = (target - pick.getDay() + 7) % 7;
            pick.setDate(pick.getDate() + delta);
            pick.setHours(11, 0, 0, 0);

            if (pick <= now) {
                pick.setDate(pick.getDate() + 7);
            }
        }

        this.when = stamp(pick);
        this.schedule = 'fixed';
    },
    nudge(dir) {
        const current = this.spots === '' ? 0 : Number(this.spots);

        if (dir < 0) {
            this.spots = current <= 2 ? '' : String(current - 1);

            return;
        }

        this.spots = String(current < 2 ? 2 : current + 1);
    },
    previewPhoto(event) {
        const file = event.target.files && event.target.files[0];

        if (! file) {
            return;
        }

        this.photoUrl = URL.createObjectURL(file);
    },
    whenText() {
        if (this.schedule === 'poll') {
            return 'People are still picking a time';
        }

        if (! this.when) {
            return 'Pick a time';
        }

        const date = new Date(this.when);

        if (Number.isNaN(date.getTime())) {
            return this.when;
        }

        return new Intl.DateTimeFormat(undefined, {
            weekday: 'long',
            day: 'numeric',
            month: 'short',
            hour: '2-digit',
            minute: '2-digit',
        }).format(date);
    },
    next() {
        if (! this.stepReady()) {
            this.$root.querySelectorAll(`[data-step="${this.step}"] [data-need]`).forEach((field) => {
                field.dispatchEvent(new CustomEvent('field-attempt'));
            });

            return;
        }

        if (this.step < 4) {
            this.step += 1;
        }
    },
    stepReady() {
        if (this.step === 1) {
            return this.title.trim() !== '';
        }

        if (this.step === 2 && ! this.polling) {
            return this.location.trim() !== '';
        }

        return true;
    },
    back() {
        if (this.step > 1) {
            this.step -= 1;
        }
    },
}));

Alpine.data('noticeStack', (more) => ({
    more,
    init() {
        this.$root.querySelectorAll('[data-auto-dismiss]').forEach((item) => {
            window.setTimeout(() => {
                if (item.isConnected) {
                    this.leave(item);
                }
            }, 5000);
        });
    },
    dismiss(event) {
        const item = event.target.closest('.toast-item');

        if (! item || item.classList.contains('is-leaving') || item.classList.contains('is-closing')) {
            return;
        }

        if (item.hasAttribute('data-auto-dismiss')) {
            this.leave(item);

            return;
        }

        item.classList.add('is-closing');
        item.querySelector('[data-toast-icon]')?.setAttribute('hidden', '');
        item.querySelector('[data-toast-spin]')?.removeAttribute('hidden');

        const button = item.querySelector('button');

        if (button) {
            button.disabled = true;
        }

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const url = event.target.closest('form')?.getAttribute('action');

        fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token ?? '',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        }).finally(() => this.leave(item));
    },
    leave(item) {
        if (! item || item.classList.contains('is-leaving')) {
            return;
        }

        item.classList.add('is-leaving');

        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        window.setTimeout(() => {
            item.remove();

            const next = this.$root.querySelector('.toast-item.is-extra');

            if (next) {
                next.classList.remove('is-extra');
                this.more = Math.max(0, this.more - 1);
            }
        }, reduce ? 0 : 230);
    },
}));

Alpine.data('gameChat', (url) => ({
    timer: null,
    menuOpen: false,
    menuHtml: '',
    sheet: false,
    menuTop: 0,
    menuLeft: 0,
    init() {
        this.$nextTick(() => this.scrollThread());
        this.$refs.thread?.addEventListener('click', (event) => {
            const button = event.target.closest('[data-chat-menu]');

            if (! button || ! this.$refs.thread.contains(button)) {
                return;
            }

            const source = button.parentElement?.querySelector('template');

            if (! source) {
                return;
            }

            const rect = button.getBoundingClientRect();
            this.menuHtml = source.innerHTML;
            this.sheet = window.matchMedia('(max-width: 767px)').matches;
            this.menuTop = Math.min(rect.bottom + 6, window.innerHeight - 16);
            this.menuLeft = Math.max(8, Math.min(rect.left, window.innerWidth - 272));
            this.menuOpen = true;
        });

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
                    this.closeMenu();
                    this.scrollThread();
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
    scrollThread() {
        const thread = this.$refs.thread;

        if (thread) {
            thread.scrollTop = thread.scrollHeight;
        }
    },
    closeMenu() {
        this.menuOpen = false;
        this.menuHtml = '';
    },
    destroy() {
        window.clearInterval(this.timer);
    },
}));

Alpine.data('sportPicker', (picked) => ({
    picked: Array.isArray(picked) ? picked : [],
    isPicked(value) {
        return this.picked.includes(value);
    },
    add(value) {
        if (this.isPicked(value)) {
            return;
        }

        this.picked = [...this.picked, value];
    },
    remove(value) {
        this.picked = this.picked.filter((item) => item !== value);
        this.$root.querySelectorAll(`[data-sport="${value}"] input[type="radio"]`).forEach((radio) => {
            radio.checked = false;
            radio.dataset.wasChecked = '0';
        });
    },
    arm(event) {
        const radio = event.target.closest('label')?.querySelector('input[type="radio"]');

        if (radio) {
            radio.dataset.wasChecked = radio.checked ? '1' : '0';
        }
    },
    clearIfSame(event) {
        const radio = event.target.closest('label')?.querySelector('input[type="radio"]');

        if (! radio || radio.dataset.wasChecked !== '1') {
            return;
        }

        event.preventDefault();
        radio.checked = false;
        radio.dataset.wasChecked = '0';
    },
}));

let deferredInstall = null;

function installOnPhone() {
    const ua = window.navigator.userAgent || '';
    const touchMac = window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1;

    return /iPhone|iPad|Android/i.test(ua) || touchMac;
}

document.querySelectorAll('[data-install-menu]').forEach((item) => {
    if (! installOnPhone()) {
        item.hidden = true;
    }
});

window.addEventListener('beforeinstallprompt', (event) => {
    if (! installOnPhone()) {
        return;
    }

    event.preventDefault();
    deferredInstall = event;
    document.dispatchEvent(new CustomEvent('ejam-install-ready'));
});

Alpine.data('installBanner', () => ({
    open: false,
    kind: 'desktop',
    celebrate: false,
    canInstall: false,
    iphone: false,
    want: false,
    forced: false,
    init() {
        this.celebrate = this.$el.dataset.celebrate === '1';
        this.iphone = /iPhone/.test(window.navigator.userAgent || '');
        this.syncKind();
        document.addEventListener('ejam-install-open', () => this.request(true));
        document.addEventListener('ejam-install-ready', () => {
            this.syncKind();
            this.request(false);
        });
        this.watchToasts();

        if (this.installed() || ! installOnPhone()) {
            return;
        }

        this.countVisit();
        this.request(false);
    },
    installed() {
        return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    },
    ios() {
        const ua = window.navigator.userAgent || '';
        const touchMac = window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1;

        return /iPhone|iPad/.test(ua) || touchMac;
    },
    syncKind() {
        this.canInstall = deferredInstall !== null;

        if (this.ios()) {
            this.kind = 'ios';

            return;
        }

        this.kind = 'android';
    },
    countVisit() {
        if (window.sessionStorage.getItem('ejam.visit.counted')) {
            return;
        }

        const visits = Number(window.localStorage.getItem('ejam.visits') || 0) + 1;
        window.localStorage.setItem('ejam.visits', String(visits));
        window.sessionStorage.setItem('ejam.visit.counted', '1');
    },
    visits() {
        return Number(window.localStorage.getItem('ejam.visits') || 0);
    },
    dismissedRecently() {
        const dismissed = Number(window.localStorage.getItem('ejam.install.dismissedAt') || 0);

        return dismissed > 0 && Date.now() - dismissed < 30 * 24 * 60 * 60 * 1000;
    },
    request(force) {
        if (this.installed() || ! installOnPhone()) {
            return;
        }

        if (force) {
            this.forced = true;
        }

        if (! this.forced && ! this.celebrate && this.dismissedRecently()) {
            return;
        }

        if (! this.forced && ! this.celebrate && this.visits() < 2) {
            return;
        }

        if (! this.forced && ! this.ios() && ! deferredInstall) {
            return;
        }

        this.want = true;
        this.syncKind();
        this.reveal();
    },
    reveal() {
        if (! this.want || this.installed()) {
            return;
        }

        if (document.querySelector('.toast-item[data-auto-dismiss]')) {
            return;
        }

        this.open = true;
    },
    watchToasts() {
        const observer = new MutationObserver(() => this.reveal());
        observer.observe(document.body, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['class'],
        });
    },
    async install() {
        if (! deferredInstall) {
            return;
        }

        deferredInstall.prompt();
        const choice = await deferredInstall.userChoice;
        deferredInstall = null;
        this.canInstall = false;
        this.open = false;

        if (choice && choice.outcome === 'accepted') {
            window.localStorage.setItem('ejam.install.dismissedAt', String(Date.now()));
        }
    },
    dismiss() {
        window.localStorage.setItem('ejam.install.dismissedAt', String(Date.now()));
        this.want = false;
        this.open = false;
    },
}));

Alpine.data('venuesBoard', (venues, base) => ({
    venues,
    base,
    sport: 'all',
    selected: null,
    card: null,
    loading: false,
    failed: false,
    map: null,
    markers: [],
    fitted: false,
    init() {
        document.addEventListener('ejam-venues-map', () => this.draw());

        if (window.ejamVenuesMapLoaded) {
            this.draw();
        }
    },
    shown() {
        return this.venues.filter((venue) => this.sport === 'all' || (venue.sports || []).includes(this.sport));
    },
    setSport(sport) {
        this.sport = sport;
        this.fitted = false;
        this.draw();
    },
    draw() {
        const maps = window.google && window.google.maps;
        const box = this.$refs.map;

        if (! maps || ! box) {
            return;
        }

        if (! this.map) {
            this.map = new maps.Map(box, {
                center: { lat: 56.9496, lng: 24.1052 },
                zoom: 12,
                disableDefaultUI: true,
                zoomControl: true,
                clickableIcons: false,
                styles: [
                    { elementType: 'geometry', stylers: [{ color: '#f5f2eb' }] },
                    { elementType: 'labels.text.fill', stylers: [{ color: '#191d19' }] },
                    { elementType: 'labels.text.stroke', stylers: [{ color: '#f5f2eb' }] },
                    { featureType: 'road', elementType: 'geometry', stylers: [{ color: '#ffffff' }] },
                    { featureType: 'road', elementType: 'geometry.stroke', stylers: [{ color: '#e5e0d6' }] },
                    { featureType: 'water', elementType: 'geometry', stylers: [{ color: '#d7e4ea' }] },
                    { featureType: 'poi', stylers: [{ visibility: 'off' }] },
                    { featureType: 'transit', stylers: [{ visibility: 'off' }] },
                    { featureType: 'poi.park', elementType: 'geometry', stylers: [{ color: '#e4ead4' }, { visibility: 'on' }] },
                ],
            });
        }

        this.markers.forEach((marker) => marker.setMap(null));
        this.markers = [];
        const bounds = new maps.LatLngBounds();

        this.shown().forEach((venue) => {
            const position = { lat: Number(venue.lat), lng: Number(venue.lng) };
            const marker = new maps.Marker({
                map: this.map,
                position,
                title: venue.name,
                icon: {
                    path: maps.SymbolPath.CIRCLE,
                    scale: this.selected === venue.id ? 11 : 8,
                    fillColor: '#E95735',
                    fillOpacity: 1,
                    strokeColor: '#ffffff',
                    strokeWeight: 2,
                },
            });
            marker.addListener('click', () => this.open(venue.id));
            this.markers.push(marker);
            bounds.extend(position);
        });

        if (this.fitted || this.markers.length === 0) {
            return;
        }

        this.fitted = true;

        if (this.markers.length === 1) {
            this.map.setCenter(this.markers[0].getPosition());
            this.map.setZoom(14);

            return;
        }

        this.map.fitBounds(bounds, 48);
    },
    async open(id) {
        this.selected = id;
        this.loading = true;
        this.failed = false;
        this.card = null;
        this.draw();

        try {
            const response = await fetch(`${this.base}/${id}/details`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (! response.ok) {
                throw new Error('details');
            }

            this.card = await response.json();
        } catch (error) {
            this.failed = true;
        } finally {
            this.loading = false;
        }
    },
}));

Alpine.start();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js');
    });
}

function mountShare() {
    document.querySelectorAll('[data-native-share]').forEach((button) => {
        if (typeof navigator.share !== 'function') {
            return;
        }

        button.hidden = false;
        button.addEventListener('click', () => {
            navigator.share({
                title: button.dataset.shareTitle || '',
                text: button.dataset.shareText || '',
                url: button.dataset.shareUrl || '',
            }).catch(() => {});
        });
    });

    document.querySelectorAll('[data-copy-link]').forEach((button) => {
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copyLink || '');
            } catch (error) {
                return;
            }

            const label = button.querySelector('[data-copy-label]');
            const icon = button.querySelector('svg');
            button.classList.add('is-copied');
            button.setAttribute('aria-label', 'Copied!');

            if (label) {
                label.hidden = false;
            }

            if (icon) {
                icon.hidden = true;
            }

            window.setTimeout(() => {
                button.classList.remove('is-copied');
                button.setAttribute('aria-label', 'Copy link');

                if (label) {
                    label.hidden = true;
                }

                if (icon) {
                    icon.hidden = false;
                }
            }, 1600);
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountShare);
} else {
    mountShare();
}
