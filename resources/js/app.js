import 'leaflet/dist/leaflet.css';
import L from 'leaflet';
window.L = L;
window.dispatchEvent(new Event('fixcycle:leaflet-ready'));
import Alpine from 'alpinejs';
import api, {
    isLoggedIn,
    cachedUser,
    storeUser,
    clearSession,
    fetchUser,
    currency,
    currencySymbol,
    money,
} from './api';
import { staticCountries, flagEmoji } from './countries';
import {
    createMap,
    addMapPin,
    makePin,
    makeCarIcon,
    decodePolyline,
    fetchRoute,
    reverseGeocode,
    searchPlaces,
} from './map';
import createBookingTracker from './booking-tracker';

window.Fixapi = api;
window.Alpine = Alpine;

/* ---------- global helpers ---------- */

let toastTimer = null;
function toast(message) {
    let el = document.querySelector('.toast');
    if (!el) {
        el = document.createElement('div');
        el.className = 'toast';
        document.body.appendChild(el);
    }
    el.textContent = message || '';
    el.classList.remove('opacity-0');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.add('opacity-0'), 3000);
}
window.toast = toast;

function pickFormat(n) {
    if (n === null || n === undefined || Number.isNaN(Number(n))) return '0.00';
    return Number(n).toFixed(2);
}

function fmt(num) {
    if (num === null || num === undefined || num === '') return '0.00';
    const n = Number(num);
    return Number.isNaN(n) ? String(num) : n.toFixed(2);
}

function fmtMoney(num) {
    return money(num);
}

window.fmtMoney = fmtMoney;
window.money = money;
window.currency = currency;
window.currencySymbol = currencySymbol;

/* ---------- shared Alpine data ---------- */

Alpine.store('auth', {
    user: cachedUser(),
    loading: false,
    async bootstrap() {
        if (!isLoggedIn()) return;
        try {
            this.loading = true;
            this.user = this.user || {};
            const r = await fetchUser();
            if (r.ok) this.user = r.data;
        } catch (e) {
            /* session expired — api.js already redirected */
        } finally {
            this.loading = false;
        }
    },
    async logout() {
        try {
            await api.logout();
        } catch (e) {
            /* api.logout() already clears the session */
        }
        this.user = null;
        location.href = '/login';
    },
});

Alpine.data('auth', () => ({
    get user() {
        return Alpine.store('auth').user;
    },
    get isLoggedIn() {
        return isLoggedIn();
    },
    logout() {
        Alpine.store('auth').logout();
    },
}));

Alpine.store('theme', {
    primary: '#287D1B',
    accent: '#F26C00',
    logo: null,
    darkLogo: null,
    currency: currency(),
    currencySymbol: currencySymbol(),
    mode: localStorage.getItem('fixcycle_theme_mode') || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'),
    init() {
        this.apply();
        if (window.matchMedia) {
            const mq = window.matchMedia('(prefers-color-scheme: dark)');
            const onChange = (event) => {
                if (localStorage.getItem('fixcycle_theme_mode')) return;
                this.mode = event.matches ? 'dark' : 'light';
                this.apply();
            };
            if (mq.addEventListener) mq.addEventListener('change', onChange);
            else if (mq.addListener) mq.addListener(onChange);
        }
        window.addEventListener('pageshow', () => this.apply());
    },
    apply() {
        const dark = this.mode === 'dark';
        document.documentElement.classList.toggle('dark', dark);
        document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
    },
    toggle() {
        this.mode = this.mode === 'dark' ? 'light' : 'dark';
        this.apply();
        localStorage.setItem('fixcycle_theme_mode', this.mode);
    },
    syncLogos() {
        if (this.logo) {
            document.querySelectorAll('[data-logo="light"]').forEach((img) => {
                img.src = this.logo;
            });
        }
        if (this.darkLogo) {
            document.querySelectorAll('[data-logo="dark"]').forEach((img) => {
                img.src = this.darkLogo;
            });
        }
    },
    applyBrandedClass() {
        const rgb = hexToRgb(this.accent);
        if (rgb) {
            document.documentElement.style.setProperty('--accent', `${rgb.r} ${rgb.g} ${rgb.b}`);
        }
    },
    async load() {
        try {
            const r = await api.post('/api/user/configuration');
            if (!r.ok) return;
            const themeConfig =
                (r.data && (r.data.theme_cofig || r.data.theme_config)) || {};
            const color = themeConfig.primary_color_user || themeConfig.primary_color;
            if (color) {
                this.primary = color;
                const rgb = hexToRgb(color);
                if (rgb) {
                    document.documentElement.style.setProperty(
                        '--brand',
                        `${rgb.r} ${rgb.g} ${rgb.b}`
                    );
                }
                document.querySelector('meta[name="theme-color"]')?.setAttribute(
                    'content',
                    color
                );
            }
            if (themeConfig.user_app_logo) this.logo = themeConfig.user_app_logo;
            if (themeConfig.user_app_logo_dark || themeConfig.logo_dark || themeConfig.dark_logo) {
                this.darkLogo = themeConfig.user_app_logo_dark || themeConfig.logo_dark || themeConfig.dark_logo;
            }
            this.syncLogos();
            if (themeConfig.accent_color) this.accent = themeConfig.accent_color;
            if (themeConfig.currency) this.currency = themeConfig.currency;
            if (themeConfig.currency_symbol) this.currencySymbol = themeConfig.currency_symbol;
            this.applyBrandedClass();
            this.apply();
        } catch (e) {
            /* keep defaults */
            this.apply();
        }
    },
});

function hexToRgb(hex) {
    const m = String(hex || '').replace('#', '').match(/^([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i);
    if (!m) return null;
    return { r: parseInt(m[1], 16), g: parseInt(m[2], 16), b: parseInt(m[3], 16) };
}

Alpine.data('appShell', () => ({
    nav: [
        { label: 'Home', path: '/app', icon: 'home' },
        { label: 'Requests', path: '/app/requests', icon: 'bookings' },
        { label: 'Engage', path: '/app/engagements', icon: 'star' },
        { label: 'Bookings', path: '/app/bookings', icon: 'bookings' },
        { label: 'Wallet', path: '/app/wallet', icon: 'wallet' },
        { label: 'Profile', path: '/app/profile', icon: 'profile' },
    ],
    open: false,
    isActive(path) {
        const current = location.pathname.replace(/\/+$/, '') || '/';
        const target = path.replace(/\/+$/, '') || '/';
        if (current === target) return true;
        return target !== '/app' && current.startsWith(target + '/');
    },
}));

/* ---------- auth pages ---------- */

Alpine.data('loginScreen', () => ({
    email: '',
    password: '',
    showPassword: false,
    loading: false,
    error: '',
    notice: new URLSearchParams(location.search).get('registered')
        ? 'Account created. Sign in to continue.'
        : (new URLSearchParams(location.search).get('deleted')
            ? 'Account deletion scheduled. Sign in within 30 days to cancel the deletion.'
            : ''),
    async submit() {
        this.error = '';
        if (!this.email || !this.password) {
            this.error = 'Enter your email and password.';
            return;
        }
        this.loading = true;
        try {
            const r = await api.loginWithEmail(this.email.trim(), this.password);
            if (!r.ok) {
                this.error = r.message || 'Login failed';
                return;
            }
            if (r.data && r.data.account_deletion_cancelled) {
                toast('Welcome back — account deletion cancelled.');
            }
            await Alpine.store('auth').bootstrap();
            location.href = '/app';
        } catch (e) {
            this.error = e.message || 'Something went wrong';
        } finally {
            this.loading = false;
        }
    },
}));

Alpine.data('otpScreen', () => ({
    userName: '',
    type: 1,
    for: 'PHONE',
    otp: '',
    loading: false,
    sending: false,
    error: '',
    sent: false,
    async send() {
        this.error = '';
        this.sending = true;
        try {
            const r = await api.post('/api/user/otp', {
                type: this.type,
                for: this.for,
                user_name: this.userName,
            });
            if (!r.ok) {
                this.error = r.message || 'Could not send OTP';
                return;
            }
            this.sent = true;
        } catch (e) {
            this.error = e.message || 'Could not send OTP';
        } finally {
            this.sending = false;
        }
    },
    async verify() {
        this.error = '';
        this.loading = true;
        try {
            const r = await api.post('/api/user/login/otp', {
                user_name: this.userName,
                otp: this.otp,
                type: this.type,
                for: this.for,
            });
            if (!r.ok) {
                this.error = r.message || 'Invalid code';
                return;
            }
            await Alpine.store('auth').bootstrap();
            location.href = '/app';
        } catch (e) {
            this.error = e.message || 'Something went wrong';
        } finally {
            this.loading = false;
        }
    },
    switchFor(value) {
        this.for = value;
        this.type = value === 'PHONE' ? 1 : 1;
        this.sent = false;
        this.error = '';
    },
}));

Alpine.data('signupScreen', () => ({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    password: '',
    showPassword: false,
    country: null,
    countryQuery: '',
    countriesOpen: false,
    countriesLoading: true,
    countries: [],
    loading: false,
    error: '',
    async init() {
        await this.loadCountries();
    },
    async loadCountries() {
        this.countriesLoading = true;
        try {
            const r = await api.post('/api/user/countryList', {});
            const list = r.ok && Array.isArray(r.data) ? r.data : [];
            this.countries = list.map((c) => {
                const iso = c.country_code || c.isoCode || c.iso_code || '';
                const dial = c.phonecode ? '+' + String(c.phonecode).replace(/[^\d]/g, '') : '';
                return {
                    id: c.id,
                    name: c.name || c.countryName || iso || 'Country',
                    iso,
                    dial,
                    flag: flagEmoji(iso),
                    currency: c.currency || null,
                    min: c.minNumPhone || null,
                    max: c.maxNumPhone || null,
                };
            });
        } catch (e) {
            this.countries = [];
        } finally {
            if (!this.countries.length) this.countries = staticCountries();
            this.countriesLoading = false;
        }
    },
    get filteredCountries() {
        const q = (this.countryQuery || '').trim().toLowerCase();
        if (!q) return this.countries;
        return this.countries.filter(
            (c) =>
                c.name.toLowerCase().includes(q) ||
                (c.iso || '').toLowerCase().includes(q) ||
                (c.dial || '').includes(q)
        );
    },
    selectCountry(c) {
        this.country = c;
        this.countryQuery = '';
        this.countriesOpen = false;
        this.error = '';
    },
    toggleCountries() {
        this.countriesOpen = !this.countriesOpen;
        if (this.countriesOpen) {
            this.$nextTick(() => this.$refs.countrySearch && this.$refs.countrySearch.focus());
        }
    },
    async submit() {
        this.error = '';
        if (!this.country) {
            this.error = 'Please select your country to continue.';
            return;
        }
        if (!this.country.id && !this.country.iso) {
            this.error = 'We could not load a valid country. Refresh the page and try again.';
            return;
        }
        if (!this.phone || !this.password || !this.email) {
            this.error = 'Enter your phone number, email and password.';
            return;
        }
        this.loading = true;
        try {
            const dial = this.country.dial || '';
            const dialDigits = dial.replace(/[^\d]/g, '');
            const raw = String(this.phone).replace(/[\s()-]/g, '');
            let local = raw;
            if (raw.startsWith('+' + dialDigits)) {
                /* user already typed the full international number */
                local = raw.slice(1 + dialDigits.length);
            } else if (raw.startsWith('00' + dialDigits)) {
                local = raw.slice(2 + dialDigits.length);
            } else {
                local = local.replace(/^\+/, '').replace(/^0+/, '');
            }
            const phone = dial + local;
            const first_name =
                this.first_name.trim() ||
                (this.email.includes('@') ? this.email.split('@')[0] : 'Customer');
            const r = await api.post('/api/user/signup', {
                first_name,
                last_name: this.last_name.trim(),
                country_id: this.country.id || null,
                country_code: this.country.iso || null,
                email: this.email.trim(),
                phone,
                password: this.password,
                requested_from: 'web',
            });
            if (!r.ok) {
                this.error = r.message || 'Signup failed';
                return;
            }
            if (r.data && (r.data.access_token || r.data.token)) {
                localStorage.setItem('fixcycle_token', r.data.access_token || r.data.token);
                await Alpine.store('auth').bootstrap();
                location.href = '/app';
            } else {
                location.href = '/login?registered=1';
            }
        } catch (e) {
            this.error = e.message || 'Something went wrong';
        } finally {
            this.loading = false;
        }
    },
}));

/* ---------- shared session helpers ---------- */

const SEGMENT_KEY = 'fixcycle_segment';

function segmentStore() {
    try {
        return JSON.parse(localStorage.getItem(SEGMENT_KEY) || 'null');
    } catch (e) {
        return null;
    }
}

function saveSegment(seg) {
    localStorage.setItem(SEGMENT_KEY, JSON.stringify(seg || null));
}

const STATUS_TEXT = {
    1000: 'Looking for driver',
    1001: 'Searching for driver',
    1012: 'Searching for driver',
    1002: 'Driver assigned',
    1003: 'Driver arriving',
    1004: 'Trip started',
    1005: 'Ride completed',
    1006: 'Completed',
    1007: 'Completed',
    1008: 'Cancelled',
    1019: 'Searching for driver',
};

function statusText(s) {
    return STATUS_TEXT[s] || 'Booking status ' + (s || '—');
}

function dropPayload(drops) {
    const arr = (drops || [])
        .filter((d) => d && d.lat)
        .map((d) => ({
            drop_address: d.label || d.address || '',
            drop_location: d.label || d.address || '',
            drop_latitude: String(d.lat),
            drop_longitude: String(d.lng),
        }));
    return arr.length ? JSON.stringify(arr) : '';
}

/* ---------- home screen (services for current area) ---------- */

Alpine.data('homeScreen', () => ({
    locating: true,
    coords: null,
    address: '',
    segments: [],
    loading: true,
    error: '',
    searching: false,
    searchTerm: '',
    results: [],
    activeSegment: segmentStore(),
    async init() {
        this.activeSegment = segmentStore();
        await this.locate();
        await this.loadSegments();
    },
    locate() {
        this.locating = true;
        this.error = '';
        return new Promise((resolve) => {
            if (!navigator.geolocation) {
                this.locating = false;
                return resolve();
            }
            navigator.geolocation.getCurrentPosition(
                async (pos) => {
                    this.coords = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                    try {
                        const a = await reverseGeocode({
                            lat: pos.coords.latitude,
                            lng: pos.coords.longitude,
                        });
                        if (a) this.address = a;
                    } catch (e) {}
                    this.locating = false;
                    resolve();
                },
                () => {
                    this.locating = false;
                    resolve();
                },
                { enableHighAccuracy: true, timeout: 12000 }
            );
        });
    },
    async loadSegments() {
        this.loading = true;
        this.error = '';
        this.segments = [];
        try {
            if (!this.coords) {
                this.error = 'Location unavailable. Search for an area to continue.';
                return;
            }
            const r = await api.post('/api/user/country-area-segments', {
                latitude: String(this.coords.lat),
                longitude: String(this.coords.lng),
            });
            if (!r.ok) {
                this.error = r.message || 'No services available in this area yet.';
                return;
            }
            this.segments = (Array.isArray(r.data) ? r.data : []).map((s) => ({
                segment_id: s.segment_id,
                slag: s.slag || '',
                name: s.name || s.slag || 'Service',
                icon: s.segment_icon || '',
                gradient_1: s.segment_background_gradient_1 || '#FFF0D9',
                gradient_2: s.segment_background_gradient_2 || '#FFFCEF',
            }));
            if (this.segments.length && this.activeSegment) {
                this.activeSegment = this.segments.find(
                    (s) => Number(s.segment_id) === Number(this.activeSegment.segment_id)
                ) || this.segments[0];
            }
        } catch (e) {
            this.error = e.message || 'Could not load services.';
        } finally {
            this.loading = false;
        }
    },
    choose(seg) {
        saveSegment({ segment_id: seg.segment_id, name: seg.name, slag: seg.slag });
        location.href = '/app/booking/new?segment=' + seg.segment_id;
    },
    async search() {
        const q = (this.searchTerm || '').trim();
        if (!q) return;
        this.searching = true;
        try {
            this.results = await searchPlaces(q);
        } catch (e) {
            this.results = [];
        } finally {
            this.searching = false;
        }
    },
    async usePlace(p) {
        this.results = [];
        this.searchTerm = p.label;
        this.coords = { lat: p.latlng.lat, lng: p.latlng.lng };
        this.address = p.label;
        await this.loadSegments();
    },
    retry() {
        this.init();
    },
    async retryLocation() {
        this.loading = true;
        await this.locate();
        await this.loadSegments();
    },
}));

/* ---------- booking flow: pickup → vehicle → estimate → pay → confirm ---------- */

Alpine.data('bookingFlow', () => ({
    segment: null,
    locating: true,
    coords: null,
    pickup: '',
    drop: '',
    searching: false,
    term: '',
    results: [],
    dropRows: [{ label: '', lat: null, lng: null }],
    serviceTypes: [],
    activeService: null,
    activeCategory: null,
    activeVehicle: null,
    carsLoading: true,
    carsError: '',
    estimate: null,
    estimating: false,
    checkout: null,
    paymentMethods: [
        { id: 1, slug: 'CASH', label: 'Cash' },
        { id: 3, slug: 'WALLET', label: 'Wallet' },
    ],
    paymentOption: [],
    payment_method_id: 1,
    payment_option_id: null,
    processing: false,
    error: '',
    previewMap: null,
    previewPickup: null,
    previewStops: [],
    previewLine: null,
    previewKey: '',
    previewInfo: '',
    async init() {
        let seg = segmentStore();
        const urlSeg = new URLSearchParams(location.search).get('segment');
        if (urlSeg && (!seg || Number(seg.segment_id) !== Number(urlSeg))) {
            seg = {
                segment_id: Number(urlSeg),
                name: (seg && seg.name) || 'Service',
                slag: (seg && seg.slag) || '',
            };
            saveSegment(seg);
        }
        if (!seg) {
            this.error = 'Please choose a service from the home screen first.';
            return;
        }
        this.segment = seg;
        await this.locate();
        await this.loadConfig();
        await this.loadCars();
    },
    async loadConfig() {
        try {
            const r = await api.post('/api/user/configuration');
            if (r.ok && r.data && Array.isArray(r.data.paymentOption)) {
                this.paymentOption = r.data.paymentOption.map((o) => ({
                    id: o.id,
                    name: o.name || o.slug || o,
                    slug: o.slug || '',
                }));
            }
            const pm = r.data && r.data.payment_method;
            if (pm && pm.id) {
                this.paymentMethods = [{ id: pm.id, slug: pm.name, label: pm.name || 'Cash' }];
                if (pm.only_cash !== true) {
                    this.paymentMethods.push({ id: 3, slug: 'WALLET', label: 'Wallet' });
                    this.paymentMethods.push({ id: 4, slug: 'ONLINE', label: 'Online' });
                }
            }
        } catch (e) {
            /* keep defaults */
        }
    },
    locate() {
        this.locating = true;
        return new Promise((resolve) => {
            if (!navigator.geolocation) {
                this.locating = false;
                return resolve();
            }
            navigator.geolocation.getCurrentPosition(
                async (pos) => {
                    this.coords = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                    try {
                        const a = await reverseGeocode({
                            lat: pos.coords.latitude,
                            lng: pos.coords.longitude,
                        });
                        if (a) this.pickup = a;
                    } catch (e) {}
                    this.locating = false;
                    resolve();
                    this.$nextTick(() => this.syncPreview());
                },
                () => {
                    this.locating = false;
                    resolve();
                },
                { enableHighAccuracy: true, timeout: 12000 }
            );
        });
    },
    async loadCars() {
        this.carsLoading = true;
        this.carsError = '';
        this.serviceTypes = [];
        try {
            const r = await api.post('/api/user/cars', {
                latitude: String(this.coords.lat),
                longitude: String(this.coords.lng),
                segment_id: this.segment.segment_id,
            });
            if (!r.ok) {
                this.carsError = r.message || 'Could not load available services.';
                return;
            }
            this.areaId = r.data && r.data.id ? r.data.id : null;
            const raw = (r.data && r.data.service_types) || [];
            this.serviceTypes = raw.map((s) => {
                let vehicles = [];
                if (Array.isArray(s.vehicles)) {
                    vehicles = s.vehicles.map((v) => ({
                        id: v.id,
                        name: v.vehicleTypeName || v.name || 'Vehicle',
                        description: v.vehicleTypeDescription || '',
                        image: v.vehicleTypeImage || '',
                        ride_now: v.ride_now,
                        ride_later: v.ride_later,
                    }));
                } else if (Array.isArray(s.arr_category)) {
                    vehicles = s.arr_category.map((c) => ({
                        category: true,
                        category_id: c.category_id,
                        name: c.name || c.category_name || 'Category',
                        description: c.category_description || '',
                        image: c.category_image || '',
                        vehicles: Array.isArray(c.vehicles) ? c.vehicles : [],
                    }));
                }
                return {
                    id: s.id,
                    type: s.type,
                    serviceName: s.locale_service_name || s.serviceName || 'Service',
                    sequence: s.sequence || 0,
                    vehicles,
                };
            });
            if (this.serviceTypes.length) {
                this.activeService = this.serviceTypes[0];
                this.pickService(this.activeService);
            }
        } catch (e) {
            this.carsError = e.message || 'Could not load available services.';
        } finally {
            this.carsLoading = false;
        }
    },
    pickService(s) {
        this.activeService = s;
        this.activeCategory = null;
        this.activeVehicle = null;
        if (s && s.category) return;
        const ls = s && s.vehicles;
        if (Array.isArray(ls) && ls.length) this.activeVehicle = ls[0];
    },
    pickCategory(c) {
        this.activeCategory = c;
        this.activeVehicle = null;
        if (Array.isArray(c.vehicles) && c.vehicles.length) this.activeVehicle = c.vehicles[0];
    },
    addDrop() {
        if (this.dropRows.length >= 4) return;
        this.dropRows.push({ label: '', lat: null, lng: null });
        this.$nextTick(() => this.syncPreview());
    },
    removeDrop(i) {
        if (this.dropRows.length > 1) this.dropRows.splice(i, 1);
        this.$nextTick(() => this.syncPreview());
    },
    async searchFor(index) {
        const q = (this.term || '').trim();
        if (!q) return;
        this.searching = true;
        try {
            this.results = await searchPlaces(q);
        } catch (e) {
            this.results = [];
        } finally {
            this.searching = false;
        }
    },
    applyResult(p, index) {
        this.results = [];
        this.term = p.label;
        const row = this.dropRows[index];
        if (row) {
            row.label = p.label;
            row.lat = p.latlng.lat;
            row.lng = p.latlng.lng;
        } else {
            this.drop = p.label;
        }
        this.syncPreview();
    },
    setMainDrop(p) {
        this.results = [];
        this.term = p.label;
        this.drop = p.label;
        this.syncPreview();
    },
    async syncPreview() {
        const el = this.$refs.previewMap;
        if (!el || !this.coords) return;
        if (!this.previewMap) {
            this.previewMap = createMap(el, { center: this.coords, zoom: 14 });
            setTimeout(() => this.previewMap && this.previewMap.invalidateSize(), 80);
        }
        const pickup = { lat: this.coords.lat, lng: this.coords.lng };
        if (!this.previewPickup) {
            this.previewPickup = L.marker([pickup.lat, pickup.lng], { icon: makePin('#287D1B') }).addTo(this.previewMap);
        } else {
            this.previewPickup.setLatLng([pickup.lat, pickup.lng]);
        }

        const hasPoint = (v) => v !== null && v !== undefined && v !== '';
        const stops = this.dropRows
            .filter((r) => hasPoint(r.lat) && hasPoint(r.lng))
            .map((r) => ({ lat: Number(r.lat), lng: Number(r.lng) }))
            .filter((p) => Number.isFinite(p.lat) && Number.isFinite(p.lng));

        (this.previewStops || []).forEach((m) => this.previewMap.removeLayer(m));
        this.previewStops = stops.map((s) =>
            L.marker([s.lat, s.lng], { icon: makePin('#E8562A') }).addTo(this.previewMap)
        );

        const points = [pickup, ...stops];
        const key = points.map((p) => `${p.lat.toFixed(4)},${p.lng.toFixed(4)}`).join('|');
        if (points.length > 1 && key !== this.previewKey) {
            this.previewKey = key;
            this.previewInfo = 'Calculating route…';
            const route = await fetchRoute(points);
            if (route && key === this.previewKey) {
                const km = (route.distance / 1000).toFixed(1);
                const min = Math.max(1, Math.round(route.duration / 60));
                this.previewInfo = `About ${km} km · ${min} min drive`;
                if (!this.previewLine) {
                    this.previewLine = L.polyline(route.coordinates, { color: '#287D1B', weight: 5, opacity: 0.85 }).addTo(this.previewMap);
                } else {
                    this.previewLine.setLatLngs(route.coordinates);
                }
            } else if (!route) {
                this.previewInfo = 'Route preview unavailable';
            }
        } else if (points.length <= 1) {
            this.previewKey = '';
            this.previewInfo = '';
            if (this.previewLine) {
                this.previewMap.removeLayer(this.previewLine);
                this.previewLine = null;
            }
        }

        const markers = [this.previewPickup, ...(this.previewStops || [])].filter(Boolean);
        if (markers.length === 1) {
            this.previewMap.setView(markers[0].getLatLng(), 15);
        } else if (markers.length > 1) {
            this.previewMap.fitBounds(L.featureGroup(markers).getBounds().pad(0.25));
        }
    },
    currency() {
        return Alpine.store('theme').currency || currency();
    },
    money(value) {
        return money(value);
    },
    async estimateBooking() {
        this.error = '';
        if (!this.activeVehicle || !this.activeVehicle.id || !this.coords) return;
        this.estimating = true;
        this.estimate = null;
        this.checkout = null;
        try {
            let estimateDistance = null;
            let estimateTime = null;
            const stops = this.dropRows
                .filter((row) => row.lat !== null && row.lng !== null && row.lat !== '')
                .map((row) => ({ lat: Number(row.lat), lng: Number(row.lng) }))
                .filter((p) => Number.isFinite(p.lat) && Number.isFinite(p.lng));
            if (stops.length) {
                const route = await fetchRoute([{ lat: this.coords.lat, lng: this.coords.lng }, ...stops]);
                if (route) {
                    estimateDistance = Math.round(route.distance);
                    estimateTime = Math.round(route.duration);
                }
            }
            const payload = {
                booking_type: 1,
                segment_id: this.segment.segment_id,
                area: this.areaId,
                service_type: this.activeService.id,
                vehicle_type: this.activeVehicle.id,
                pickup_latitude: String(this.coords.lat),
                pickup_longitude: String(this.coords.lng),
                pick_up_location: this.pickup,
                total_drop_location: this.dropRows.length,
                drop_location: dropPayload(this.dropRows),
            };
            if (estimateDistance !== null && estimateTime !== null) {
                payload.estimate_distance = estimateDistance;
                payload.estimate_time = estimateTime;
            }
            const r = await api.post('/api/user/checkout', payload);
            if (!r.ok) {
                throw new Error(r.message || 'Could not calculate the estimate.');
            }
            const co = r.data && (r.data.booking_checkouts || r.data.checkout);
            this.checkout = co;
            this.estimate = {
                id: co && co.id,
                bill: co && (co.estimate_bill || co.estimate),
                fares: r.data && (r.data.fare || r.data.fare_breakup || null),
            };
        } catch (e) {
            this.error = e.message || 'Could not calculate the estimate.';
        } finally {
            this.estimating = false;
        }
    },
    async setPayment() {
        this.error = '';
        this.processing = true;
        try {
            const payload = { checkout: this.checkout.id, payment_method_id: this.payment_method_id };
            if (Number(this.payment_method_id) === 4 && this.payment_option_id) {
                payload.payment_option_id = this.payment_option_id;
            }
            const r = await api.post('/api/user/checkout-payment', payload);
            if (!r.ok) throw new Error(r.message || 'Could not finish the booking.');
        } catch (e) {
            throw e;
        } finally {
            this.processing = false;
        }
    },
    async confirm() {
        this.error = '';
        this.processing = true;
        try {
            await this.setPayment();
            const c = await api.post('/api/user/confirm', {
                segment_id: this.segment.segment_id,
                checkout: this.checkout.id,
            });
            if (!c.ok) throw new Error(c.message || 'Could not confirm the booking.');
            const d = c.data || {};
            if (d.url) {
                window.location.href = d.url;
                return;
            }
            const id = d.id || d.booking_id;
            if (id) {
                location.href = '/app/booking/active/' + id;
            } else {
                location.href = '/app/bookings';
            }
        } catch (e) {
            this.error = e.message || 'Could not confirm the booking.';
        } finally {
            this.processing = false;
        }
    },
}));

/* ---------- active booking / tracking ---------- */

Alpine.data('activeBooking', () => ({
    bookingId: null,
    booking: null,
    loading: true,
    error: '',
    reasons: [],
    showCancel: false,
    reason_id: null,
    cancelling: false,
    tracker: null,
    statusText(s) {
        return statusText(s);
    },
    map: null,
    mapTarget: null,
    mapDriver: null,
    mapLine: null,
    mapFitted: false,
    routeKey: '',
    routeLoading: false,
    async init() {
        this.bookingId = window.bookingId || null;
        if (!this.bookingId) {
            this.error = 'No booking selected.';
            this.loading = false;
            return;
        }
        try {
            await this.loadReasons();
        } catch (e) {}
        const onOk = (res) => {
            if (!res) return;
            if (!res.ok) {
                this.error = res.message || 'Live updates are unavailable right now.';
                this.loading = false;
                return;
            }
            this.error = '';
            this.booking = res.data || {};
            this.loading = false;
            this.$nextTick(() => this.syncMap());
            if (this.isDone() && this.tracker) this.tracker.stop();
        };
        this.tracker = createBookingTracker({
            bookingId: this.bookingId,
            onPoll: onOk,
            onError: () => {},
        });
        this.tracker.start();
    },
    isDone() {
        const s = this.booking && this.booking.booking_status;
        return [1005, 1006, 1007, 1008].includes(Number(s));
    },
    targetLatLng() {
        const m = this.booking && this.booking.stil_marker;
        if (!m) return null;
        const lat = parseFloat(m.marker_lat);
        const lng = parseFloat(m.marker_long);
        if (!Number.isFinite(lat) || !Number.isFinite(lng) || (lat === 0 && lng === 0)) return null;
        return { lat, lng };
    },
    driverLatLng() {
        const m = this.booking && this.booking.movable_marker_type;
        if (!m) return null;
        const lat = parseFloat(m.driver_marker_lat);
        const lng = parseFloat(m.driver_marker_long);
        if (!Number.isFinite(lat) || !Number.isFinite(lng) || (lat === 0 && lng === 0)) return null;
        return { lat, lng };
    },
    driverBearing() {
        return (this.booking && this.booking.movable_marker_type && this.booking.movable_marker_type.driver_marker_bearing) || 0;
    },
    liveEta() {
        const u = this.booking && this.booking.location_updates;
        return u ? u.eta || '' : '';
    },
    liveDistance() {
        const u = this.booking && this.booking.location_updates;
        return u ? u.distance || '' : '';
    },
    liveDriverName() {
        const u = this.booking && this.booking.location_updates;
        return u ? u.driver_full_name || '' : '';
    },
    liveVehicle() {
        const u = this.booking && this.booking.location_updates;
        if (!u) return '';
        return [u.vehicle, u.vehicle_color].filter(Boolean).join(' · ');
    },
    liveVehicleNumber() {
        const u = this.booking && this.booking.location_updates;
        return u ? u.vehicle_number || '' : '';
    },
    headingTo() {
        const l = this.booking && this.booking.location;
        if (!l) return '';
        return [l.location_headline, l.location_text].filter(Boolean).join(': ');
    },
    async syncMap() {
        const el = this.$refs.map;
        const target = this.targetLatLng();
        const driver = this.driverLatLng();
        if (!el || (!target && !driver)) return;

        if (!this.map) {
            this.map = createMap(el, {
                center: target || driver,
                zoom: 15,
            });
            setTimeout(() => this.map && this.map.invalidateSize(), 80);
        }

        if (target) {
            const color = /drop/i.test((this.booking.stil_marker || {}).marker_type || '') ? '#E8562A' : '#287D1B';
            const icon = makePin(color);
            if (!this.mapTarget) {
                this.mapTarget = L.marker([target.lat, target.lng], { icon }).addTo(this.map);
            } else {
                this.mapTarget.setLatLng([target.lat, target.lng]).setIcon(icon);
            }
        }

        if (driver) {
            const icon = makeCarIcon(this.driverBearing());
            if (!this.mapDriver) {
                this.mapDriver = L.marker([driver.lat, driver.lng], { icon, zIndexOffset: 500 }).addTo(this.map);
            } else {
                this.mapDriver.setLatLng([driver.lat, driver.lng]).setIcon(icon);
            }
        }

        let points = decodePolyline(this.booking.polydata && this.booking.polydata.polyline);
        if (!points.length && driver && target && !this.routeLoading) {
            const key = [driver.lat, driver.lng, target.lat, target.lng].map((n) => n.toFixed(4)).join(',');
            if (key !== this.routeKey) {
                this.routeKey = key;
                this.routeLoading = true;
                const route = await fetchRoute(driver, target);
                this.routeLoading = false;
                if (route && route.coordinates.length) points = route.coordinates;
            }
        }
        if (points.length) {
            if (!this.mapLine) {
                this.mapLine = L.polyline(points, { color: '#287D1B', weight: 5, opacity: 0.85 }).addTo(this.map);
            } else {
                this.mapLine.setLatLngs(points);
            }
        }

        if (!this.mapFitted) {
            const markers = [this.mapTarget, this.mapDriver].filter(Boolean);
            if (markers.length === 1) {
                this.map.setView(markers[0].getLatLng(), 15);
            } else if (markers.length > 1) {
                this.map.fitBounds(L.featureGroup(markers).getBounds().pad(0.25));
            }
            this.mapFitted = true;
        }
    },
    async loadReasons() {
        const r = await api.post('/api/user/cancel-reasons');
        if (r.ok) {
            this.reasons = (Array.isArray(r.data) ? r.data : []).map((x) => ({
                id: x.id,
                reason: x.reason || x.name || 'Other',
            }));
        }
    },
    async cancel() {
        if (!this.reason_id) {
            this.error = 'Please choose a reason.';
            return;
        }
        this.cancelling = true;
        this.error = '';
        try {
            const r = await api.post('/api/user/booking/cancel', {
                booking_id: this.bookingId,
                cancel_reason_id: this.reason_id,
            });
            if (!r.ok) throw new Error(r.message || 'Could not cancel the booking.');
            this.showCancel = false;
            toast('Booking cancelled');
            this.tracker && this.tracker.stop();
            location.href = '/app/bookings';
        } catch (e) {
            this.error = e.message || 'Could not cancel the booking.';
        } finally {
            this.cancelling = false;
        }
    },
}));

/* ---------- bookings list ---------- */

Alpine.data('bookingsScreen', () => ({
    segment: null,
    needsService: false,
    tab: 'ACTIVE',
    items: [],
    loading: true,
    error: '',
    async init() {
        this.segment = segmentStore();
        if (!this.segment) {
            this.needsService = true;
            this.loading = false;
            return;
        }
        await this.load();
    },
    async load() {
        this.loading = true;
        this.error = '';
        this.items = [];
        try {
            const r = await api.post('/api/user/booking/history', {
                segment_id: this.segment.segment_id,
                request_type: this.tab,
            });
            if (!r.ok) {
                // The legacy API reports "no rows" as a failure result
                // (e.g. "Data not found"). Treat that as an empty list so
                // the friendly empty state shows instead of a red error.
                this.items = [];
                return;
            }
            this.items = (Array.isArray(r.data) ? r.data : []).map((b) => ({
                id: b.booking_id,
                ref: b.merchant_booking_id,
                title: b.highlighted_text || b.service_name || 'Booking',
                subtitle: b.highlighted_small_text || b.small_text || '',
                status: statusText(b.booking_status),
                estimate: b.estimate_bill,
                currency: b.currency || currency(),
                money: money(b.estimate_bill),
                is_in_drive: b.is_in_drive,
            }));
        } catch (e) {
            this.error = e.message || 'Could not load bookings.';
        } finally {
            this.loading = false;
        }
    },
    switchTab(t) {
        this.tab = t;
        this.load();
    },
}));

/* ---------- booking detail ---------- */

Alpine.data('bookingDetail', () => ({
    bookingId: null,
    booking: null,
    loading: true,
    error: '',
    statusText(s) {
        return statusText(s);
    },
    async init() {
        this.bookingId = window.bookingId || null;
        if (!this.bookingId) {
            this.error = 'No booking selected.';
            this.loading = false;
            return;
        }
        try {
            const r = await api.post('/api/user/booking/tracking', {
                booking_id: this.bookingId,
            });
            if (!r.ok) throw new Error(r.message || 'Could not load the booking.');
            this.booking = r.data && (r.data.booking || r.data);
        } catch (e) {
            this.error = e.message || 'Could not load the booking.';
        } finally {
            this.loading = false;
        }
    },
    money(value) {
        return money(value);
    },
}));

/* ---------- wallet ---------- */

Alpine.data('walletScreen', () => ({
    amount: '',
    options: [],
    payment_option_id: null,
    transactions: [],
    txLoading: true,
    adding: false,
    error: '',
    get topupAvailable() {
        return Array.isArray(this.options) && this.options.length > 0;
    },
    async init() {
        try {
            await Alpine.store('auth').bootstrap();
            const cfgRes = await api.post('/api/user/configuration');
            if (cfgRes.ok && Array.isArray(cfgRes.data) === false) {
                const opts = cfgRes.data && cfgRes.data.paymentOption;
                if (Array.isArray(opts)) {
                    this.options = opts.map((o) => ({
                        id: o.id,
                        slug: o.slug || o.name || o,
                        name: o.name || o.slug || o,
                    }));
                }
                if (this.options.length) this.payment_option_id = this.options[0].id;
            }
        } catch (e) {}
        await this.loadTransactions();
    },
    balance() {
        const u = Alpine.store('auth').user;
        if (!u || u.wallet_balance === null || u.wallet_balance === undefined) return '—';
        return money(u.wallet_balance);
    },
    money(value) {
        return money(value);
    },
    async loadTransactions() {
        this.txLoading = true;
        this.transactions = [];
        try {
            const r = await api.post('/api/user/wallet/transaction', { filter: 3 });
            const payload = r.ok && r.data
                ? (Array.isArray(r.data) ? r.data : r.data.recent_transactoin)
                : [];
            const list = Array.isArray(payload) ? payload : [];
            this.transactions = list.map((t) => {
                let amount = t.amount !== null && t.amount !== undefined ? t.amount : t.wallet_amount;
                if (typeof amount === 'string') amount = amount.replace(/,/g, '');
                return {
                    amount,
                    label:
                        t.transaction_name ||
                        t.label_description ||
                        t.description ||
                        t.transaction_description ||
                        'Wallet',
                    date: t.date || t.created_at || t.transaction_date || '',
                    type: String(t.type || t.transaction_type || '').toLowerCase(),
                };
            });
        } catch (e) {
            /* keep empty */
        } finally {
            this.txLoading = false;
        }
    },
    async add() {
        this.error = '';
        if (!this.topupAvailable) {
            this.error = 'Online top-ups are not available yet.';
            return;
        }
        const amt = Number(this.amount);
        if (!amt || amt <= 0) {
            this.error = 'Enter a valid amount.';
            return;
        }
        this.adding = true;
        try {
            const payload = { amount: Number(amt.toFixed(2)) };
            if (this.payment_option_id) payload.payment_option_id = this.payment_option_id;
            const r = await api.post('/api/user/wallet/addMoney', payload);
            if (!r.ok) throw new Error(r.message || 'Could not add money.');
            toast('Money added to wallet');
            this.amount = '';
            await Alpine.store('auth').bootstrap();
            await this.loadTransactions();
        } catch (e) {
            this.error = e.message || 'Could not add money.';
        } finally {
            this.adding = false;
        }
    },
}));

/* ---------- profile ---------- */

Alpine.data('profileScreen', () => ({
    user: null,
    loading: true,
    error: '',
    async init() {
        this.loading = true;
        try {
            const r = await api.fetchUser();
            if (r.ok) this.user = r.data;
            else this.error = r.message || 'Could not load profile.';
        } catch (e) {
            this.error = e.message || 'Could not load profile.';
        } finally {
            this.loading = false;
        }
    },
    initials() {
        const u = this.user || {};
        return ((u.first_name || '') + ' ' + (u.last_name || '')).trim().slice(0, 2).toUpperCase() || 'U';
    },
    money(value) {
        return money(value);
    },
    logout() {
        api.logout().then(() => {
            location.href = '/login';
        });
    },

    /* ---------- edit profile ---------- */
    editing: false,
    saving: false,
    editError: '',
    form: { first_name: '', last_name: '', email: '', phone: '' },
    startEdit() {
        const u = this.user || {};
        const code = String(u.phone_code || '').replace('+', '');
        const local = String(u.UserPhone || '').replace(/[^0-9]/g, '');
        this.form = {
            first_name: u.first_name || '',
            last_name: u.last_name || '',
            email: u.email || '',
            phone: code ? '+' + code + local : local,
        };
        this.editError = '';
        this.editing = true;
    },
    async saveEdit() {
        this.editError = '';
        if (!this.form.first_name.trim()) {
            this.editError = 'First name is required.';
            return;
        }
        const digits = this.form.phone.replace(/[^0-9]/g, '');
        if (!digits) {
            this.editError = 'Phone number is required.';
            return;
        }
        this.saving = true;
        try {
            const code = String((this.user && this.user.phone_code) || '').replace('+', '');
            const r = await api.post('/api/user/edit-profile', {
                first_name: this.form.first_name.trim(),
                last_name: this.form.last_name.trim(),
                email: this.form.email.trim(),
                phone: (code ? '+' + code : '') + digits,
            });
            if (!r.ok) {
                this.editError = r.message || 'Could not save profile.';
                return;
            }
            this.user = r.data;
            this.editing = false;
            toast('Profile updated');
        } catch (e) {
            this.editError = e.message || 'Could not save profile.';
        } finally {
            this.saving = false;
        }
    },

    /* ---------- delete account ---------- */
    deleteModal: false,
    deletePassword: '',
    deleteReason: '',
    deleting: false,
    deleteError: '',
    deletionScheduled: false,
    deletionDate: '',
    async requestDeletion() {
        this.deleteError = '';
        if (!this.deletePassword) {
            this.deleteError = 'Enter your password to confirm.';
            return;
        }
        this.deleting = true;
        try {
            const r = await api.post('/api/user/account/delete-request', {
                password: this.deletePassword,
                account_cancel_reason: this.deleteReason.trim(),
            });
            if (!r.ok) {
                this.deleteError = r.message || 'Could not delete account.';
                return;
            }
            this.deletionDate = (r.data && r.data.deletion_date) || '';
            this.deletionScheduled = true;
            this.deleteModal = false;
            this.deletePassword = '';
            this.deleteReason = '';
        } catch (e) {
            this.deleteError = e.message || 'Could not delete account.';
        } finally {
            this.deleting = false;
        }
    },
    finishDeletion() {
        /* tokens were already revoked server-side by delete-request */
        api.clearSession();
        location.href = '/login?deleted=1';
    },
}));

/* ---------- web bid requests (Step 3) ---------- */

Alpine.data('webRequestsScreen', () => ({
    items: [], loading: true, error: '',
    async init() {
        this.loading = true; this.error = '';
        try {
            const r = await api.post('/api/user/web/requests', {});
            if (!r.ok) { this.error = r.message || 'Could not load requests.'; return; }
            this.items = Array.isArray(r.data) ? r.data : [];
        } catch (e) { this.error = e.message || 'Could not load requests.'; }
        finally { this.loading = false; }
    },
}));

Alpine.data('webRequestForm', () => ({
    saving: false, error: '', photos: [],
    form: { category:'', description:'', pickup_location:'', pickup_latitude:'', pickup_longitude:'', drop_location:'', drop_latitude:'', drop_longitude:'', later_booking_date:'', later_booking_time:'', budget:'', urgency:'' },
    async init() {
        if (this.$el?.dataset?.mode === 'edit' && window.requestId) {
            try {
                const r = await api.post('/api/user/web/requests/' + window.requestId, {});
                if (r.ok && r.data) {
                    const d = r.data; this.form.category = d.meta?.category || ''; this.form.description = d.description || '';
                    this.form.pickup_location = d.pickup_location || ''; this.form.drop_location = d.drop_location || '';
                    this.form.later_booking_date = d.later_booking_date || ''; this.form.later_booking_time = d.later_booking_time || '';
                    this.form.budget = d.budget || ''; this.form.urgency = d.meta?.urgency || '';
                }
            } catch (e) {}
        }
    },
    setPhotos(e) { this.photos = Array.from(e.target.files || []); },
    locate() {
        if (!navigator.geolocation) return;
        navigator.geolocation.getCurrentPosition(async (pos) => {
            this.form.pickup_latitude = String(pos.coords.latitude); this.form.pickup_longitude = String(pos.coords.longitude);
            try { const a = await reverseGeocode({lat:pos.coords.latitude,lng:pos.coords.longitude}); if (a) this.form.pickup_location = a; } catch (e) {}
        });
    },
    async submit() {
        this.saving = true; this.error = '';
        try {
            const fd = new FormData();
            Object.entries(this.form).forEach(([k,v]) => { if (v !== null && v !== undefined && v !== '') fd.append(k, v); });
            this.photos.forEach(p => fd.append('photos[]', p));
            const isEdit = this.$el?.dataset?.mode === 'edit' && window.requestId;
            const path = isEdit ? '/api/user/web/requests/' + window.requestId + '/update' : '/api/user/web/requests/create';
            const headers = { Accept: 'application/json' }; const t = localStorage.getItem('fixcycle_token'); if (t) headers.Authorization = 'Bearer ' + t;
            const res = await fetch(path, { method: 'POST', headers, body: fd }); const body = await res.json().catch(() => ({}));
            if (String(body.result) !== '1') throw new Error(body.message || 'Could not save request.');
            const id = body.data?.id || window.requestId; location.href = '/app/requests/' + id;
        } catch (e) { this.error = e.message || 'Could not save request.'; }
        finally { this.saving = false; }
    },
}));

Alpine.data('webRequestDetail', () => ({
    request: null, bids: [], loading: true, error: '', acting: false, poll: null,
    async init() { await this.load(); this.poll = setInterval(() => this.load(true), 12000); window.addEventListener('beforeunload', () => this.poll && clearInterval(this.poll)); },
    canEdit() { return this.request && Number(this.request.status) === 1001 && !this.request.driver_id; },
    canChoose() { return this.canEdit(); },
    canConfirm() { return !!(this.request && this.request.can_confirm); },
    async load(silent=false) { if (!silent) this.loading = true; this.error = ''; try {
        const r = await api.post('/api/user/web/requests/' + window.requestId, {}); if (!r.ok) throw new Error(r.message||'Could not load request.');
        this.request = r.data; this.bids = Array.isArray(r.data?.bids) ? r.data.bids : [];
    } catch (e) { if (!silent) this.error = e.message || 'Could not load request.'; } finally { this.loading = false; } },
    async cancelRequest() { if (!confirm('Cancel this request?')) return; this.acting = true; try { const r = await api.post('/api/user/web/requests/' + window.requestId + '/cancel', {}); if (!r.ok) throw new Error(r.message); await this.load(); } catch(e){ this.error=e.message||'Could not cancel.'; } finally { this.acting=false; } },
    async chooseBid(bidId) { if (!confirm('Select this provider?')) return; this.acting = true; try { const r = await api.post('/api/user/web/requests/' + window.requestId + '/bids/' + bidId + '/choose', {}); if (!r.ok) throw new Error(r.message); await this.load(); toast('Provider selected'); } catch(e){ this.error=e.message||'Could not select bid.'; } finally { this.acting=false; } },
    async confirmJob() { if (!confirm('Confirm this job was completed?')) return; this.acting = true; try { const r = await api.post('/api/user/web/requests/' + window.requestId + '/confirm', {}); if (!r.ok) throw new Error(r.message); await this.load(); toast('Job confirmed'); } catch(e){ this.error=e.message||'Could not confirm job.'; } finally { this.acting=false; } },
}));

/* ---------- direct engagements ---------- */

Alpine.data('webEngagementsScreen', () => ({
    items: [], notifications: [], unread: 0, loading: true, error: '',
    async init() {
        await this.load();
    },
    async load() {
        this.loading = true;
        this.error = '';
        try {
            const [list, notices] = await Promise.all([
                api.post('/api/user/web/engagements', {}),
                api.post('/api/user/web/engagements/notifications', {}),
            ]);
            if (!list.ok) throw new Error(list.message || 'Could not load engagements.');
            this.items = Array.isArray(list.data) ? list.data : [];
            if (notices.ok) {
                this.notifications = Array.isArray(notices.data?.items) ? notices.data.items : [];
                this.unread = Number(notices.data?.unread || 0);
            }
        } catch (e) {
            this.error = e.message || 'Could not load engagements.';
        } finally {
            this.loading = false;
        }
    },
}));

Alpine.data('webEngagementForm', () => ({
    saving: false, error: '', photos: [], map: null, marker: null,
    form: {
        provider_id: window.engagementProvider?.id || null,
        service_offering_id: '', service_type_id: '', segment_id: '',
        description: '', job_location: '', job_latitude: '', job_longitude: '',
        later_booking_date: '', later_booking_time: '', shortlist: [],
    },
    async init() {
        const ctx = window.engagementContext || {};
        const provider = window.engagementProvider || {};
        this.form.segment_id = ctx.segment_id || '';
        this.form.service_type_id = ctx.service_type_id || '';
        this.form.job_location = ctx.address || '';
        this.form.job_latitude = ctx.lat || '';
        this.form.job_longitude = ctx.lng || '';
        this.loadShortlist();
        await this.$nextTick();
        this.initMap();
    },
    loadShortlist() {
        try {
            const raw = JSON.parse(localStorage.getItem('fixcycle_shortlist') || '[]');
            this.form.shortlist = Array.isArray(raw)
                ? raw.map((item) => (typeof item === 'object' ? item?.id : item)).filter(Boolean)
                : [];
        } catch (e) {
            this.form.shortlist = [];
        }
    },
    initMap() {
        if (!this.$refs.map || !window.createMap) return;
        const lat = Number(this.form.job_latitude) || 6.5244;
        const lng = Number(this.form.job_longitude) || 3.3792;
        this.map = window.createMap(this.$refs.map, {
            center: [lat, lng],
            zoom: this.form.job_latitude && this.form.job_longitude ? 15 : 12,
            onClick: (e) => this.setPin(e.latlng.lat, e.latlng.lng, true),
        });
        if (this.form.job_latitude && this.form.job_longitude) {
            this.marker = addMapPin(this.map, [lat, lng], '#287D1B', 'Job location');
        }
    },
    setPin(lat, lng, reverse = false) {
        this.form.job_latitude = Number(lat).toFixed(6);
        this.form.job_longitude = Number(lng).toFixed(6);
        if (this.marker) this.marker.setLatLng([lat, lng]);
        else this.marker = addMapPin(this.map, [lat, lng], '#287D1B', 'Job location');
        this.map.setView([lat, lng], Math.max(this.map.getZoom(), 14));
        if (reverse && !this.form.job_location && window.reverseGeocode) {
            window.reverseGeocode({ lat, lng }).then((address) => {
                if (address) this.form.job_location = address;
            }).catch(() => {});
        }
    },
    locate() {
        if (!navigator.geolocation) return;
        navigator.geolocation.getCurrentPosition(
            (pos) => this.setPin(pos.coords.latitude, pos.coords.longitude, true),
            () => { this.error = 'Location permission is required to set the exact job location.'; },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    },
    setPhotos(e) {
        this.photos = Array.from(e.target.files || []);
    },
    async submit() {
        this.saving = true;
        this.error = '';
        try {
            this.loadShortlist();
            const fd = new FormData();
            Object.entries(this.form).forEach(([key, value]) => {
                if (key === 'shortlist') {
                    value.forEach((id) => fd.append('shortlist[]', id));
                    return;
                }
                if (value !== null && value !== undefined && value !== '') fd.append(key, value);
            });
            this.photos.forEach((photo) => fd.append('photos[]', photo));
            const headers = { Accept: 'application/json' };
            const token = localStorage.getItem('fixcycle_token');
            if (token) headers.Authorization = 'Bearer ' + token;
            const res = await fetch('/api/user/web/engagements/create', { method: 'POST', headers, body: fd });
            const body = await res.json().catch(() => ({}));
            if (String(body.result) !== '1') throw new Error(body.message || 'Could not create engagement.');
            location.href = '/app/engagements/' + body.data?.id;
        } catch (e) {
            this.error = e.message || 'Could not create engagement.';
        } finally {
            this.saving = false;
        }
    },
}));

Alpine.data('webEngagementDetail', () => ({
    engagement: null, contact: null, notifications: [], loading: true, acting: false, error: '', poll: null,
    rating: 0, ratingReason: '', ratingTags: [], savingRating: false,
    noShowReason: '', savingReport: false,
    webRatingTags: window.webRatingTags || [], webNoShowQuickReasons: window.webNoShowQuickReasons || [],
    async init() {
        await this.load();
        this.poll = setInterval(() => this.load(true), 12000);
        window.addEventListener('beforeunload', () => this.poll && clearInterval(this.poll));
    },
    async load(silent = false) {
        if (!silent) this.loading = true;
        this.error = '';
        try {
            const [detail, notices] = await Promise.all([
                api.post('/api/user/web/engagements/' + window.engagementId, {}),
                api.post('/api/user/web/engagements/notifications', {}),
            ]);
            if (!detail.ok) throw new Error(detail.message || 'Could not load engagement.');
            this.engagement = detail.data;
            if (notices.ok) this.notifications = Array.isArray(notices.data?.items) ? notices.data.items : [];
        } catch (e) {
            if (!silent) this.error = e.message || 'Could not load engagement.';
        } finally {
            this.loading = false;
        }
    },
    async revealContact() {
        this.acting = true;
        this.error = '';
        try {
            const r = await api.post('/api/user/web/engagements/' + window.engagementId + '/contact', {});
            if (!r.ok) throw new Error(r.message || 'Could not reveal contact.');
            this.contact = r.data;
        } catch (e) {
            this.error = e.message || 'Could not reveal contact.';
        } finally {
            this.acting = false;
        }
    },
    async cancelEngagement() {
        if (!confirm('Cancel this engagement?')) return;
        this.acting = true;
        try {
            const r = await api.post('/api/user/web/engagements/' + window.engagementId + '/cancel', {});
            if (!r.ok) throw new Error(r.message || 'Could not cancel engagement.');
            await this.load();
            toast('Engagement cancelled');
        } catch (e) {
            this.error = e.message || 'Could not cancel engagement.';
        } finally {
            this.acting = false;
        }
    },
    toggleRatingTag(tag) {
        this.ratingTags = this.ratingTags.includes(tag)
            ? this.ratingTags.filter((item) => item !== tag)
            : [...this.ratingTags, tag];
    },
    async submitRating() {
        if (!this.rating) {
            this.error = 'Choose a star rating first.';
            return;
        }
        this.savingRating = true;
        this.error = '';
        try {
            const r = await api.post('/api/user/web/engagements/' + window.engagementId + '/rate', {
                rating: Number(this.rating),
                reason: this.ratingReason,
                tags: this.ratingTags,
            });
            if (!r.ok) throw new Error(r.message || 'Could not submit rating.');
            this.rating = 0;
            this.ratingReason = '';
            this.ratingTags = [];
            await this.load();
            toast('Rating submitted');
        } catch (e) {
            this.error = e.message || 'Could not submit rating.';
        } finally {
            this.savingRating = false;
        }
    },
    async reportNoShow() {
        if (!confirm('Report that the provider did not arrive?')) return;
        this.savingReport = true;
        this.error = '';
        try {
            const r = await api.post('/api/user/web/engagements/' + window.engagementId + '/no-show', { reason: this.noShowReason });
            if (!r.ok) throw new Error(r.message || 'Could not submit no-show report.');
            this.noShowReason = '';
            await this.load();
            toast('No-show report submitted');
        } catch (e) {
            this.error = e.message || 'Could not submit no-show report.';
        } finally {
            this.savingReport = false;
        }
    },
    async confirmJob() {
        if (!confirm('Confirm this job was completed?')) return;
        this.acting = true;
        try {
            const r = await api.post('/api/user/web/engagements/' + window.engagementId + '/confirm', {});
            if (!r.ok) throw new Error(r.message || 'Could not confirm completion.');
            await this.load();
            toast('Job confirmed');
        } catch (e) {
            this.error = e.message || 'Could not confirm completion.';
        } finally {
            this.acting = false;
        }
    },
}));

Alpine.data('webProviderEngagement', () => ({
    eta: '', note: '', error: '', busy: false,
    respond(action) {
        if (action === 'accept' && !Number(this.eta)) {
            this.error = 'Provide the ETA in minutes.';
            return;
        }
        this.$refs.respondAction.value = action;
        this.$refs.respondEta.value = this.eta;
        this.$refs.respondNote.value = this.note || '';
        this.$refs.respondForm.submit();
    },
    async updateStatus(action) {
        this.error = '';
        if (action === 'arrived') {
            const ok = await this.captureLocation();
            if (!ok) return;
        }
        this.$refs.statusAction.value = action;
        this.$refs.statusNote.value = this.note || '';
        this.$refs.statusForm.submit();
    },
    captureLocation() {
        if (!navigator.geolocation) {
            this.error = 'Location permission is required to confirm arrival.';
            return Promise.resolve(false);
        }
        return new Promise((resolve) => {
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.$refs.statusLat.value = Number(pos.coords.latitude).toFixed(6);
                    this.$refs.statusLng.value = Number(pos.coords.longitude).toFixed(6);
                    this.$refs.statusAccuracy.value = Number(pos.coords.accuracy || 0).toFixed(1);
                    resolve(true);
                },
                () => {
                    this.error = 'Location permission is required to confirm arrival.';
                    resolve(false);
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });
    },
}));

/* ---------- support / faq ---------- */

Alpine.data('supportScreen', () => ({
    faqs: [],
    faqTypes: [],
    activeType: null,
    loading: true,
    page: null,
    slug: window.supportSlug || null,
    pages: [],
    async init() {
        this.loading = true;
        try {
            if (this.slug) {
                const p = await api.post('/api/user/cms/pages', { slug: this.slug });
                if (p.ok) this.page = p.data;
            }
            const f = await api.post('/api/user/faq');
            if (f.ok) {
                this.faqs = Array.isArray(f.data) ? f.data : f.data?.faqs || [];
                this.faqTypes = Array.isArray(f.data)
                    ? []
                    : f.data?.faq_type || [];
            }
            const cfg = await api.post('/api/user/configuration');
            if (cfg.ok && cfg.data && Array.isArray(cfg.data.cms_pages)) {
                this.pages = cfg.data.cms_pages;
            }
        } catch (e) {
            /* ignore */
        } finally {
            this.loading = false;
        }
    },
}));

window.createBookingTracker = createBookingTracker;
window.searchPlaces = searchPlaces;
window.reverseGeocode = reverseGeocode;
window.createMap = createMap;
window.makePin = makePin;
window.fmt = fmt;
window.pickFormat = pickFormat;
window.webUser = () => ({ user: cachedUser(), isLoggedIn: isLoggedIn() });

Alpine.start();

if ('serviceWorker' in navigator && location.protocol === 'https:') {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}
if (location.pathname === '/app' || location.pathname.startsWith('/app/')) {
    Alpine.store('theme').load?.();
}

/* ---------- scroll reveal (landing sections) ---------- */
function initScrollReveal() {
    const targets = Array.from(document.querySelectorAll('.reveal'));
    if (!targets.length) return;
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || !('IntersectionObserver' in window)) {
        targets.forEach((el) => el.classList.add('is-visible'));
        return;
    }
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                entry.target.classList.toggle('is-visible', entry.isIntersecting);
            });
        },
        { threshold: 0.16, rootMargin: '0px 0px -6% 0px' }
    );
    targets.forEach((el) => observer.observe(el));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initScrollReveal);
} else {
    initScrollReveal();
}