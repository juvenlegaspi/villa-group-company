import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import vm from 'node:vm';

const source = readFileSync(new URL('../../public/js/vsli-live-map.js', import.meta.url), 'utf8');

function display() {
    const sync = { textContent: '' };
    const mapElement = { classList: { add() {}, remove() {} }, innerHTML: '' };
    const intervals = new Map();
    const timeouts = new Map();
    const listeners = new Map();
    const layers = new Set();
    let timerId = 0;
    let nextResponse = () => Promise.resolve({ ok: true, json: async () => ({ tracks: [] }) });
    let expired = false;
    const map = {
        setView() { return this; },
        on() {}, hasLayer: layer => layers.has(layer), removeLayer: layer => layers.delete(layer),
        fitBounds() {}, invalidateSize() {},
    };
    const window = {
        L: {
            map: () => map,
            tileLayer: () => ({ addTo() {} }),
            layerGroup: () => ({ clearLayers() {}, addTo() { layers.add(this); return this; } }),
        },
        setInterval: (callback, delay) => intervals.set(delay, callback),
        setTimeout: (callback, delay) => { const id = ++timerId; timeouts.set(id, { callback, delay }); return id; },
        clearTimeout: id => timeouts.delete(id),
        addEventListener: (event, callback) => listeners.set(event, callback),
    };
    const document = {
        hidden: false,
        getElementById: id => ({ 'executive-fleet-map': mapElement, 'dashboard-live-sync': sync }[id] ?? null),
        querySelectorAll: () => [], addEventListener() {},
    };
    vm.runInNewContext(source, { window, document, AbortController, Intl, URL, fetch: (...args) => nextResponse(...args) });
    window.initializeVsliLiveMap({
        tracks: [], liveFleetUrl: '/shipping/tv-map/feed', weatherUrl: null,
        onSessionExpired: () => { expired = true; },
    });
    return {
        poll: intervals.get(15000), sync, listeners,
        respond: response => { nextResponse = response; },
        expireTimeout: () => [...timeouts.values()].filter(timer => timer.delay === 12000).forEach(timer => timer.callback()),
        expired: () => expired,
    };
}

test('a hung feed times out, releases the poll lock and reconnects', async () => {
    const tv = display();
    tv.respond(() => new Promise(() => {}));
    const hanging = tv.poll();
    tv.expireTimeout();
    await hanging;
    assert.match(tv.sync.textContent, /Connection interrupted/);
    tv.respond(async () => ({ ok: true, json: async () => ({ tracks: [] }) }));
    await tv.poll();
    assert.match(tv.sync.textContent, /Live - synced/);
    tv.listeners.get('offline')();
    assert.match(tv.sync.textContent, /Offline.*Last sync/);
    await tv.listeners.get('online')();
    assert.match(tv.sync.textContent, /Live - synced/);
});

test('an expired session asks the dedicated display to sign in again', async () => {
    const tv = display();
    tv.respond(async () => ({ ok: false, status: 401 }));
    await tv.poll();
    assert.equal(tv.expired(), true);
    assert.match(tv.sync.textContent, /Connection interrupted/);
});
