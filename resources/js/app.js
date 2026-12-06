import './bootstrap';

import Alpine from 'alpinejs';
import { farFromRiga, kmBetween as kmBetweenPoints, nearestCards, nextFocusZoom } from './venue-cards';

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

Alpine.data('venuesBoard', (venues, base, sportMarks = {}) => ({
    venues,
    base,
    sportMarks,
    sports: [],
    userAt: null,
    farDismissed: false,
    bounds: null,
    cardTimer: null,
    canPrev: false,
    canNext: false,
    creditLifted: false,
    gamesOnly: false,
    filtersOpen: true,
    narrow: window.matchMedia('(max-width: 800px)').matches,
    phone: window.matchMedia('(max-width: 767px)').matches,
    savedView: null,
    touchY: null,
    sheet: null,
    selected: null,
    hovered: null,
    popupId: null,
    popupX: 0,
    popupY: 0,
    detailsOpen: false,
    card: null,
    loading: false,
    failed: false,
    map: null,
    overlay: null,
    markerEntries: [],
    fitted: false,
    markerKey: null,
    center: { lat: 56.9496, lng: 24.1052 },
    init() {
        const query = window.matchMedia('(max-width: 800px)');
        const phoneQuery = window.matchMedia('(max-width: 767px)');
        const sync = () => {
            this.narrow = query.matches;
            this.phone = phoneQuery.matches;
        };
        query.addEventListener('change', sync);
        phoneQuery.addEventListener('change', sync);
        this.$watch('phone', () => this.$nextTick(() => this.placePopup()));
        this.watchLocation();
        this.$watch('bounds', () => this.$nextTick(() => this.syncArrows()));
        this.$watch('userAt', () => this.$nextTick(() => this.syncArrows()));
        this.$watch('selected', () => this.$nextTick(() => {
            this.syncArrows();
            this.syncFade();
        }));
        this.$watch('card', () => this.$nextTick(() => this.syncFade()));
        this.$watch('gamesOnly', () => this.$nextTick(() => this.syncArrows()));
        this.$watch('sports', () => this.$nextTick(() => this.syncArrows()));
        this.$nextTick(() => {
            this.syncArrows();
            this.syncFade();
        });
        window.addEventListener('resize', () => {
            this.syncArrows();
            this.syncFade();
            this.placePopup();
        });
        this.$root.classList.add('is-ready');
        document.addEventListener('ejam-venues-map', () => this.boot());

        if (window.ejamVenuesMapLoaded) {
            this.boot();
        }
    },
    panelOpen() {
        return this.narrow ? this.sheet === 'filters' : this.filtersOpen;
    },
    showFiltersButton() {
        return this.narrow ? this.sheet !== 'filters' : ! this.filtersOpen;
    },
    openFilters() {
        if (this.narrow) {
            this.sheet = 'filters';

            return;
        }

        this.filtersOpen = true;
    },
    activeFilters() {
        return this.sports.length + (this.gamesOnly ? 1 : 0);
    },
    showLabel() {
        const count = this.shown().length;

        return count === 1 ? 'Show 1 place' : `Show ${count} places`;
    },
    shown() {
        return this.venues.filter((venue) => {
            if (this.sports.length && ! (venue.sports || []).some((sport) => this.sports.includes(sport))) {
                return false;
            }

            return ! this.gamesOnly || venue.games > 0;
        });
    },
    cards() {
        return nearestCards(this.shown(), this.userAt || this.center, this.bounds, this.selected);
    },
    countLabel() {
        const count = this.shown().length;

        return count === 1 ? '1 place' : `${count} places`;
    },
    gamesLabel(count) {
        if (! count) {
            return 'No games';
        }

        return count === 1 ? '1 game' : `${count} games`;
    },
    watchLocation() {
        if (! navigator.geolocation) {
            return;
        }

        navigator.geolocation.getCurrentPosition((position) => {
            this.userAt = {
                lat: position.coords.latitude,
                lng: position.coords.longitude,
            };
        }, () => {}, { maximumAge: 60000, timeout: 8000 });
    },
    farAway() {
        return Boolean(this.userAt) && ! this.farDismissed && farFromRiga(this.userAt);
    },
    dismissFar() {
        this.farDismissed = true;
    },
    distance(venue) {
        if (! this.userAt || farFromRiga(this.userAt) || ! venue || ! Number.isFinite(venue.lat) || ! Number.isFinite(venue.lng)) {
            return '';
        }

        const km = kmBetweenPoints(this.userAt, venue);

        if (km < 1) {
            const meters = Math.round((km * 1000) / 10) * 10;

            return meters >= 10 ? `${meters} m` : '';
        }

        return `${km.toFixed(1)} km`;
    },
    sportMark(id) {
        return this.sportMarks[id] || '';
    },
    pillStyle(id) {
        const sport = this.sportMarks[id] ? id : 'other';

        return `--pill: var(--activity-${sport}); --pill-soft: var(--activity-${sport}-soft)`;
    },
    markStyle(id) {
        const sport = this.sportMarks[id] ? id : 'other';

        return `--mark: var(--activity-${sport}); --mark-soft: var(--activity-${sport}-soft)`;
    },
    telHref(phone) {
        const digits = String(phone || '').replace(/[^\d+]/g, '');

        return digits ? `tel:${digits}` : '#';
    },
    safeSite(url) {
        if (typeof url !== 'string' || url === '') {
            return '';
        }

        try {
            const parsed = new URL(url);

            return parsed.protocol === 'https:' || parsed.protocol === 'http:' ? parsed.href : '';
        } catch (error) {
            return '';
        }
    },
    siteHost(url) {
        const safe = this.safeSite(url);

        if (! safe) {
            return '';
        }

        return new URL(safe).hostname.replace(/^www\./, '');
    },
    popupLive() {
        return Boolean(this.card && this.card.id === this.popupId);
    },
    queueCards() {
        window.clearTimeout(this.cardTimer);
        this.cardTimer = window.setTimeout(() => this.readBounds(), 200);
    },
    readBounds() {
        if (! this.map || typeof this.map.getBounds !== 'function') {
            return;
        }

        const box = this.map.getBounds();

        if (! box) {
            return;
        }

        const ne = box.getNorthEast();
        const sw = box.getSouthWest();
        const next = {
            north: ne.lat(),
            east: ne.lng(),
            south: sw.lat(),
            west: sw.lng(),
        };
        const prev = this.bounds;

        if (prev && ['north', 'east', 'south', 'west'].every((key) => Math.abs(prev[key] - next[key]) < 0.00001)) {
            return;
        }

        this.bounds = next;
    },
    syncArrows() {
        const rail = this.$refs.rail;

        if (! rail) {
            return;
        }

        this.canPrev = rail.scrollLeft > 8;
        this.canNext = rail.scrollLeft + rail.clientWidth < rail.scrollWidth - 8;
    },
    syncFade() {
        const fade = this.$refs.fade;
        const wrap = this.$refs.railWrap;
        const map = this.$refs.map;

        if (! fade || ! wrap || ! map) {
            return;
        }

        const style = map.querySelector('.gm-style');

        if (style) {
            if (fade.parentElement !== style) {
                style.appendChild(fade);
            }

            if (! this.creditLifted && style.querySelector('img[alt="Google"], .gm-style-cc')) {
                this.liftGoogleCredit(style);
                this.creditLifted = true;
            }
        }

        const parent = fade.parentElement || map;
        const top = Math.max(0, Math.round(wrap.getBoundingClientRect().top - parent.getBoundingClientRect().top - 72));

        if (fade.dataset.top === String(top)) {
            return;
        }

        fade.dataset.top = String(top);
        fade.style.top = `${top}px`;
        fade.style.height = 'auto';
    },
    liftGoogleCredit(style) {
        style.querySelectorAll('img[alt="Google"], .gm-style-cc').forEach((node) => {
            let target = node;
            let layer = node;

            while (layer.parentElement && layer.parentElement !== style) {
                layer = layer.parentElement;

                if (layer.offsetHeight > 0 && layer.offsetHeight <= 96) {
                    target = layer;
                }
            }

            target.style.zIndex = '4';
        });
    },
    scrollCards(direction) {
        const rail = this.$refs.rail;

        if (! rail) {
            return;
        }

        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        rail.scrollBy({
            left: direction * rail.clientWidth,
            behavior: reduce ? 'auto' : 'smooth',
        });
    },
    toggleSport(id) {
        this.sports = this.sports.includes(id)
            ? this.sports.filter((sport) => sport !== id)
            : [...this.sports, id];
        this.refit();
    },
    toggleGames() {
        this.gamesOnly = ! this.gamesOnly;
        this.refit();
    },
    clearSports() {
        this.sports = [];
        this.refit();
    },
    reset() {
        this.sports = [];
        this.gamesOnly = false;
        this.clearSelection(false);
        this.refit();
    },
    refit() {
        this.fitted = false;
        this.drawMarkers();
        this.fit();
    },
    venueById(id) {
        return this.venues.find((venue) => venue.id === id) || null;
    },
    popupVenue() {
        return this.popupId ? this.venueById(this.popupId) : null;
    },
    popupPhoto() {
        if (! this.card || this.card.id !== this.popupId || ! this.card.photos || ! this.card.photos.length) {
            return '';
        }

        return this.card.photos[0].uri || '';
    },
    popupAuthor() {
        const photo = this.card && this.card.id === this.popupId ? this.card.photos?.[0] : null;

        return photo && photo.authors && photo.authors.length ? photo.authors[0] : null;
    },
    popupStyle() {
        return `left:${this.popupX}px;top:${this.popupY}px`;
    },
    boot() {
        const maps = window.google && window.google.maps;
        const box = this.$refs.map;

        if (! maps || ! box || this.map) {
            this.drawMarkers();

            return;
        }

        this.map = new maps.Map(box, {
            center: this.center,
            zoom: 12,
            disableDefaultUI: true,
            zoomControl: true,
            zoomControlOptions: { position: maps.ControlPosition.RIGHT_TOP },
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

        const overlay = new maps.OverlayView();
        overlay.onAdd = () => {};
        overlay.draw = () => this.placePopup();
        overlay.setMap(this.map);
        this.overlay = overlay;

        this.map.addListener('click', () => this.clearSelection());
        this.revealMap(maps);
        this.map.addListener('idle', () => {
            const center = this.map.getCenter();

            if (center) {
                this.center = { lat: center.lat(), lng: center.lng() };
            }

            const key = `${this.map.getZoom()}:${Math.round(this.center.lat * 80)}:${Math.round(this.center.lng * 80)}:${this.sports.join(',')}:${this.gamesOnly ? 1 : 0}`;

            if (key !== this.markerKey) {
                this.markerKey = key;
                this.drawMarkers();
            }

            this.placePopup();
            this.queueCards();
            this.syncFade();
        });

        this.fit();
    },
    revealMap(maps) {
        const box = this.$refs.map;

        if (! box) {
            return;
        }

        const reveal = () => box.classList.add('is-ready');

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            reveal();

            return;
        }

        maps.event.addListenerOnce(this.map, 'tilesloaded', reveal);
        window.setTimeout(reveal, 2500);
    },
    fit() {
        const maps = window.google && window.google.maps;
        const list = this.shown();

        if (! this.map || ! maps || ! list.length || this.fitted) {
            return;
        }

        this.fitted = true;

        if (list.length === 1) {
            this.map.setCenter({ lat: Number(list[0].lat), lng: Number(list[0].lng) });
            this.map.setZoom(14);

            return;
        }

        const bounds = new maps.LatLngBounds();
        list.forEach((venue) => bounds.extend({ lat: Number(venue.lat), lng: Number(venue.lng) }));
        this.map.fitBounds(bounds, { top: 64, right: 64, bottom: 150, left: 320 });
    },
    drawMarkers() {
        const maps = window.google && window.google.maps;

        if (! this.map || ! maps) {
            return;
        }

        this.markerEntries.forEach((entry) => entry.marker.setMap(null));
        this.markerEntries = [];

        this.groups().forEach((group) => {
            if (group.length > 1) {
                const marker = new maps.Marker({
                    map: this.map,
                    position: this.groupCenter(group),
                    label: { text: String(group.length), color: '#ffffff', fontWeight: '800', fontSize: '12px' },
                    icon: {
                        path: maps.SymbolPath.CIRCLE,
                        scale: 16,
                        fillColor: '#E95735',
                        fillOpacity: 1,
                        strokeColor: '#ffffff',
                        strokeWeight: 2,
                    },
                    zIndex: 2,
                });
                marker.addListener('click', () => {
                    const bounds = new maps.LatLngBounds();
                    group.forEach((venue) => bounds.extend({ lat: Number(venue.lat), lng: Number(venue.lng) }));
                    this.map.fitBounds(bounds, 80);
                });
                this.markerEntries.push({ marker, cluster: true });

                return;
            }

            const venue = group[0];
            const on = venue.id === this.selected || venue.id === this.hovered;
            const marker = new maps.Marker({
                map: this.map,
                position: { lat: Number(venue.lat), lng: Number(venue.lng) },
                title: venue.name,
                icon: this.pinIcon(on),
                zIndex: on ? 5 : 1,
            });
            marker.addListener('click', () => this.focus(venue.id));
            this.markerEntries.push({ id: venue.id, marker, cluster: false });
        });
    },
    groups() {
        const maps = window.google && window.google.maps;
        const list = this.shown();
        const zoom = this.map ? this.map.getZoom() : 12;
        const projection = this.overlay && this.overlay.getProjection ? this.overlay.getProjection() : null;

        if (! maps || ! projection || zoom >= 13) {
            return list.map((venue) => [venue]);
        }

        const points = list.map((venue) => ({
            venue,
            point: projection.fromLatLngToDivPixel(new maps.LatLng(Number(venue.lat), Number(venue.lng))),
        }));
        const used = new Set();
        const groups = [];

        points.forEach((entry) => {
            if (used.has(entry.venue.id) || ! entry.point) {
                return;
            }

            const group = [entry.venue];
            used.add(entry.venue.id);

            points.forEach((other) => {
                if (used.has(other.venue.id) || ! other.point) {
                    return;
                }

                const dx = entry.point.x - other.point.x;
                const dy = entry.point.y - other.point.y;

                if (dx * dx + dy * dy < 46 * 46) {
                    group.push(other.venue);
                    used.add(other.venue.id);
                }
            });

            groups.push(group);
        });

        return groups;
    },
    groupCenter(group) {
        const lat = group.reduce((sum, venue) => sum + Number(venue.lat), 0) / group.length;
        const lng = group.reduce((sum, venue) => sum + Number(venue.lng), 0) / group.length;

        return { lat, lng };
    },
    pinIcon(on) {
        const maps = window.google.maps;

        return {
            path: maps.SymbolPath.CIRCLE,
            scale: on ? 12 : 8,
            fillColor: on ? '#9A3412' : '#E95735',
            fillOpacity: 1,
            strokeColor: '#ffffff',
            strokeWeight: 2,
        };
    },
    paintPins() {
        this.markerEntries.forEach((entry) => {
            if (entry.cluster) {
                return;
            }

            const on = entry.id === this.selected || entry.id === this.hovered;
            entry.marker.setIcon(this.pinIcon(on));
            entry.marker.setZIndex(on ? 5 : 1);
        });
    },
    placePopup() {
        const maps = window.google && window.google.maps;
        const venue = this.popupVenue();
        const projection = this.overlay && this.overlay.getProjection ? this.overlay.getProjection() : null;

        if (! maps || ! venue || ! projection) {
            return;
        }

        const point = projection.fromLatLngToContainerPixel(new maps.LatLng(Number(venue.lat), Number(venue.lng)));

        if (! point) {
            return;
        }

        const width = 290;
        const limit = this.$refs.map ? this.$refs.map.clientWidth : 0;
        const half = width / 2;
        this.popupX = limit > width + 24
            ? Math.min(Math.max(point.x, half + 12), limit - half - 12)
            : point.x;
        this.popupY = point.y;
    },
    hover(id) {
        if (this.hovered === id) {
            return;
        }

        this.hovered = id;
        this.paintPins();
    },
    leave() {
        this.hovered = null;
        this.paintPins();
    },
    clearSelection(restore = true) {
        const view = restore ? this.savedView : null;

        this.selected = null;
        this.popupId = null;
        this.card = null;
        this.hovered = null;
        this.loading = false;
        this.failed = false;
        this.detailsOpen = false;
        this.savedView = null;
        this.paintPins();

        if (this.map && view && Number.isFinite(view.lat) && Number.isFinite(view.lng) && Number.isFinite(view.zoom)) {
            this.map.setZoom(view.zoom);
            this.map.panTo({ lat: view.lat, lng: view.lng });
        }
    },
    sheetStart(event) {
        if (! this.phone) {
            return;
        }

        this.touchY = event.changedTouches[0]?.clientY ?? null;
    },
    sheetEnd(event) {
        if (! this.phone || this.touchY === null) {
            return;
        }

        const end = event.changedTouches[0]?.clientY ?? this.touchY;
        const drop = end - this.touchY;
        this.touchY = null;

        if (drop > 56) {
            this.clearSelection();
        }
    },
    focus(id) {
        if (this.selected === id) {
            this.clearSelection();

            return;
        }

        if (this.selected === null && this.map && typeof this.map.getCenter === 'function') {
            const center = this.map.getCenter();
            const zoom = this.map.getZoom();

            if (center && Number.isFinite(zoom)) {
                this.savedView = { lat: center.lat(), lng: center.lng(), zoom };
            }
        }

        this.selected = id;
        this.popupId = id;
        this.hovered = id;
        const venue = this.venueById(id);

        if (this.map && venue) {
            const zoom = this.map.getZoom();
            const next = nextFocusZoom(zoom);

            if (next !== zoom) {
                this.map.setZoom(next);
            }

            this.map.panTo({ lat: Number(venue.lat), lng: Number(venue.lng) });
        }

        this.paintPins();
        this.placePopup();
        this.$nextTick(() => {
            const card = this.$refs.rail?.querySelector(`[data-venue="${id}"]`);
            card?.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' });
        });
        this.load(id);
    },
    async load(id) {
        if (this.selected !== id || (this.card && this.card.id === id)) {
            return;
        }

        this.loading = true;
        this.failed = false;
        this.card = null;

        try {
            const response = await fetch(`${this.base}/${id}/details`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (this.selected !== id) {
                return;
            }

            if (! response.ok) {
                throw new Error('details');
            }

            this.card = await response.json();
        } catch (error) {
            if (this.selected === id) {
                this.failed = true;
            }
        } finally {
            if (this.selected === id) {
                this.loading = false;
            }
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
