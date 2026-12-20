const {test} = require('node:test');
const assert = require('node:assert/strict');
const script = require('node:fs').readFileSync(require.resolve('../../public/fms/session-prompt.js'), 'utf8');

function page() {
    const elements = {};
    function element(id) {
        return elements[id] ??= {
            addEventListener(type, fn) { this[type] = fn; },
            querySelector: element, querySelectorAll: () => [],
            showModal() { this.open = true; }, close() { this.open = false; }, focus() {},
        };
    }
    const dialog = element('session-prompt');
    dialog.dataset = {user: '7', seconds: '300', email: 'test@example.test', login: '/login', status: '/session/status'};
    element('#resume-password').disabled = true;
    element('fms-logout').elements = {_token: {value: 'old'}};
    const document = {...element('document'), getElementById: element};
    const state = {now: 0, calls: [], element, dialog};
    require('node:vm').runInNewContext(script, {
        document, URLSearchParams, Date: {now: () => state.now},
        setTimeout(fn) { state.tick = fn; }, clearTimeout() {},
        location: {replace(url) { state.redirect = url; }},
        window: {alert() { state.alerted = true; }},
        Livewire: {hook(name, fn) { fn({succeed() {}, fail(cb) { state.fail = cb; }}); }},
        async fetch(url, options) {
            state.calls.push([url, options]);
            return {ok: true, json: async () => ({user: state.user, token: 'fresh', lifetime: 300})};
        },
    });
    document['livewire:init']();
    state.resume = async () => {
        element('form').submit({preventDefault() {}});
        await new Promise(setImmediate);
    };
    return state;
}

test('idle warning does not renew until the user chooses to continue', async () => {
    const p = page();
    p.now = 240000;
    p.tick();
    assert.equal(p.dialog.open, true);
    assert.equal(p.calls.length, 0);
    p.user = 7;
    await p.resume();
    assert.equal(p.dialog.open, false);
    assert.equal(p.redirect, undefined);
});

test('419 requires reauthentication after expiry, updates CSRF and never replays the action', async () => {
    const p = page();
    let prevented = false;
    p.fail({status: 419, preventDefault() { prevented = true; }});
    assert.ok(prevented);
    p.user = null;
    await p.resume();
    assert.equal(p.dialog.open, true);
    const field = p.element('#resume-password');
    assert.equal(field.disabled, false);
    field.value = 'test-only';
    p.user = 7;
    await p.resume();
    assert.equal(field.value, '');
    assert.equal(p.dialog.open, false);
    assert.equal(p.redirect, undefined);
    assert.equal(p.alerted, true);
    assert.deepEqual(p.calls.map(([url]) => url), ['/session/status', '/login']);
    assert.equal(p.calls[1][1].body.get('_token'), 'fresh');
    assert.equal(p.element('meta[name="csrf-token"]').content, 'fresh');
});

test('exit after expiry goes directly to login', async () => {
    const p = page();
    p.user = null;
    await p.element('[data-exit]').click();
    assert.equal(p.redirect, '/login');
});
