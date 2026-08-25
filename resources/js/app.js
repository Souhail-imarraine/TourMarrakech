import Alpine from 'alpinejs';

/**
 * The only JavaScript the public site ships.
 *
 * Everything here is progressive enhancement: navigation, content and links all work
 * with JS disabled, which is what keeps the pages server-rendered and indexable
 * (master prompt §20).
 */

const FAVOURITES_KEY = 'marrakech:favourites';

/**
 * Guest favourites in localStorage — the first step master prompt §30 describes, before
 * accounts exist. Storage can throw in private browsing, so every access is guarded.
 */
const favourites = {
    all() {
        try {
            const raw = window.localStorage.getItem(FAVOURITES_KEY);
            return raw ? JSON.parse(raw) : [];
        } catch {
            return [];
        }
    },
    has(key) {
        return this.all().includes(key);
    },
    toggle(key) {
        const current = this.all();
        const next = current.includes(key)
            ? current.filter((item) => item !== key)
            : [...current, key];

        try {
            window.localStorage.setItem(FAVOURITES_KEY, JSON.stringify(next));
        } catch {
            // Storage unavailable; the heart simply will not persist.
        }

        window.dispatchEvent(new CustomEvent('favourites-changed', { detail: { count: next.length } }));

        return next.includes(key);
    },
};

Alpine.data('favouriteToggle', (key) => ({
    saved: false,
    init() {
        this.saved = favourites.has(key);
    },
    toggle() {
        this.saved = favourites.toggle(key);
        window.syncFavourite?.(key);
    },
}));

Alpine.data('favouritesCount', () => ({
    count: 0,
    init() {
        this.count = favourites.all().length;
        window.addEventListener('favourites-changed', (event) => {
            this.count = event.detail.count;
        });
    },
}));

/**
 * Defers work until the element is close to the viewport.
 *
 * Used by the homepage map so an interactive map never competes with LCP: nothing is
 * fetched or drawn until the user scrolls near it.
 */
Alpine.data('lazyBlock', () => ({
    ready: false,
    init() {
        if (!('IntersectionObserver' in window)) {
            this.ready = true;
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    this.ready = true;
                    observer.disconnect();
                }
            },
            { rootMargin: '400px' },
        );

        observer.observe(this.$el);
    },
}));

/** Scroll-snap rails: arrows page by one card width. */
Alpine.data('rail', () => ({
    scrollByCard(direction) {
        const rail = this.$refs.rail;
        const card = rail?.firstElementChild;

        if (!rail || !card) {
            return;
        }

        rail.scrollBy({ left: direction * (card.offsetWidth + 20), behavior: 'smooth' });
    },
}));

/**
 * Builds the map only when asked to, importing MapLibre dynamically.
 *
 * The library and its stylesheet are a few hundred kilobytes, so they are deliberately
 * kept out of the main bundle: a visitor who never scrolls to the map never downloads
 * it. Raster tiles come straight from OpenStreetMap, which needs no API key and avoids
 * the Google Maps billing master prompt §8 rules out.
 */
window.initMarrakechMap = async (element, points = []) => {
    if (!element || element.dataset.ready === 'true') {
        return;
    }

    element.dataset.ready = 'true';

    const [{ Map, Marker, Popup, NavigationControl }] = await Promise.all([
        import('maplibre-gl'),
        import('maplibre-gl/dist/maplibre-gl.css'),
    ]);

    const map = new Map({
        container: element,
        style: {
            version: 8,
            sources: {
                osm: {
                    type: 'raster',
                    tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                    tileSize: 256,
                    attribution: '&copy; OpenStreetMap contributors',
                },
            },
            layers: [{ id: 'osm', type: 'raster', source: 'osm' }],
        },
        center: [-7.9811, 31.6295],
        zoom: 12,
        cooperativeGestures: true,
    });

    map.addControl(new NavigationControl({ showCompass: false }), 'top-right');

    points.forEach((point) => {
        const popup = new Popup({ offset: 24, closeButton: false }).setHTML(
            `<a href="${point.url}" class="text-sm font-semibold">${point.title}</a>`,
        );

        new Marker({ color: '#ef7c33' }).setLngLat([point.lng, point.lat]).setPopup(popup).addTo(map);
    });
};

/**
 * The full /map page.
 *
 * Points are fetched from the cached JSON endpoint after mount rather than embedded in
 * the HTML, so the page is small and the map never blocks first paint. Filtering itself
 * happens server-side via the URL, which keeps every filtered view shareable.
 */
Alpine.data('mapPage', (endpoint, centre) => ({
    points: [],
    loading: true,
    map: null,
    markers: new Map(),

    async init() {
        const [{ Map: MapLibreMap, Marker, Popup, NavigationControl }] = await Promise.all([
            import('maplibre-gl'),
            import('maplibre-gl/dist/maplibre-gl.css'),
        ]);

        this.map = new MapLibreMap({
            container: this.$refs.map,
            style: {
                version: 8,
                sources: {
                    osm: {
                        type: 'raster',
                        tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                        tileSize: 256,
                        attribution: '&copy; OpenStreetMap contributors',
                    },
                },
                layers: [{ id: 'osm', type: 'raster', source: 'osm' }],
            },
            center: [centre.lng, centre.lat],
            zoom: centre.zoom,
            cooperativeGestures: true,
        });

        this.map.addControl(new NavigationControl({ showCompass: false }), 'top-right');

        try {
            const response = await fetch(endpoint, { headers: { Accept: 'application/json' } });
            const data = await response.json();
            this.points = data.points ?? [];
        } catch {
            this.points = [];
        } finally {
            this.loading = false;
        }

        const bounds = [];

        this.points.forEach((point) => {
            const popup = new Popup({ offset: 24, closeButton: false }).setHTML(
                `<a href="${point.url}" class="text-sm font-semibold">${point.title}</a>`,
            );

            const marker = new Marker({ color: point.colour })
                .setLngLat([point.lng, point.lat])
                .setPopup(popup)
                .addTo(this.map);

            this.markers.set(point.url, marker);
            bounds.push([point.lng, point.lat]);
        });

        // Frame the results rather than leaving the user at a fixed city-wide zoom.
        if (bounds.length > 1) {
            const lngs = bounds.map((b) => b[0]);
            const lats = bounds.map((b) => b[1]);

            this.map.fitBounds(
                [
                    [Math.min(...lngs), Math.min(...lats)],
                    [Math.max(...lngs), Math.max(...lats)],
                ],
                { padding: 60, maxZoom: 15 },
            );
        }
    },

    /** Hovering a sidebar row opens the matching pin. */
    highlight(point) {
        const marker = this.markers.get(point.url);

        if (marker && !marker.getPopup().isOpen()) {
            marker.togglePopup();
        }
    },
}));

/**
 * The /saved page.
 *
 * Sends the localStorage keys to the server and swaps in the rendered cards, so saved
 * items look exactly like they do on every other page.
 */
Alpine.data('savedPage', (endpoint) => ({
    loading: true,
    html: '',

    async init() {
        // An empty key list is fine: the server renders the "nothing saved yet" state,
        // so the empty case needs no separate branch here.
        await this.fetchItems(endpoint, favourites.all().join(','));
    },

    async fetchItems(url, keys) {
        try {
            const response = await fetch(`${url}?keys=${encodeURIComponent(keys)}`, {
                headers: { Accept: 'text/html' },
            });
            this.html = await response.text();
        } catch {
            this.html = '<p class="text-sm text-ink-500">We could not load your saved list. Please refresh.</p>';
        } finally {
            this.loading = false;
        }
    },
}));

/**
 * Carries the browser's saved list into the register/login request.
 *
 * The server merges it into the account rather than replacing it, so signing in never
 * discards what someone saved as a guest.
 */
Alpine.data('guestFavouritesField', () => ({
    init() {
        this.$refs.guestFavourites.value = favourites.all().join(',');
    },
}));

/**
 * Mirrors a favourite to the signed-in account.
 *
 * localStorage stays the source of truth for the UI either way — that is what lets the
 * heart work with no account and with no branching in the template. When somebody is
 * signed in the same action is sent to the server so the list survives a new device.
 */
window.syncFavourite = async (key) => {
    if (!document.body.dataset.authenticated) {
        return;
    }

    try {
        await fetch('/favourites/toggle', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                Accept: 'application/json',
            },
            body: JSON.stringify({ key }),
        });
    } catch {
        // A failed sync leaves localStorage intact, so nothing visible is lost.
    }
};

window.Alpine = Alpine;
Alpine.start();
