const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const script = fs.readFileSync(path.join(__dirname, '../../public/fms/searchable-select.js'), 'utf8');
const sandbox = { module: { exports: {} } };
vm.runInNewContext(script, sandbox);
const { normalize, createSelector } = sandbox.module.exports;

const choices = [
    { value: '1', label: 'مستشفى الأقصى', search: 'دير البلح' },
    { value: '2', label: 'مستشفى شهداء غزة' },
    { value: '3', label: '1234 — أحمد خالد' },
    { value: '4', label: 'Donor A — 500.00 لتر' },
];

function mockPicker({ value = '', required = true, options = choices } = {}) {
    const model = { current: value, calls: [], invalid: '' };
    const picker = createSelector(options, 'form.location', 'مسح الاختيار', required);
    picker.$wire = {
        $get: () => model.current,
        $set: (property, selected, live) => {
            model.calls.push([property, selected, live]);
            model.current = selected;
        },
    };
    picker.$refs = {
        input: {
            disabled: false,
            focus: () => picker.show(),
            setCustomValidity: value => { model.invalid = value; },
        },
        list: { scrollTop: 100, querySelector: () => null },
    };
    picker.$nextTick = callback => callback();
    return { model, picker };
}

const ids = picker => Array.from(picker.matches, option => option.value);

test('typing filters Arabic names immediately without a Livewire request', () => {
    const { picker, model } = mockPicker();
    picker.show();
    assert.deepEqual(ids(picker), ['1', '2', '3', '4']);
    picker.search('الاقصي');
    assert.deepEqual(ids(picker), ['1']);
    picker.search('دير البلح');
    assert.deepEqual(ids(picker), ['1']);
    assert.equal(model.calls.length, 0);
});

test('plate numbers, responsible person, case and Arabic/Persian numerals match', () => {
    const { picker } = mockPicker();
    picker.search('١٢٣٤ احمد');
    assert.deepEqual(ids(picker), ['3']);
    picker.search('۱۲۳۴ خالد');
    assert.deepEqual(ids(picker), ['3']);
    picker.search('donor a');
    assert.deepEqual(ids(picker), ['4']);
    assert.equal(normalize('أَحمَد ١٢۳'), 'احمد 123');
});

test('mouse selection sends an ID, never free search text', () => {
    const { picker, model } = mockPicker();
    picker.search('غزة');
    picker.choose('2');
    assert.deepEqual(model.calls, [['form.location', '2', true]]);
    assert.equal(picker.selectedLabel, 'مستشفى شهداء غزة');
    assert.equal(picker.open, false);
    picker.choose('fake record');
    assert.equal(model.calls.length, 1);
});

test('no matching results and Enter cannot submit invalid text', () => {
    const { picker, model } = mockPicker();
    picker.search('not present');
    assert.deepEqual(ids(picker), []);
    picker.enter();
    assert.equal(model.calls.length, 0);
    picker.syncSelection(picker.$refs.input);
    assert.notEqual(model.invalid, '');
});

test('keyboard navigation chooses a matching item with Enter', () => {
    const { picker, model } = mockPicker();
    picker.show();
    picker.move(1);
    picker.enter();
    assert.equal(model.current, '2');
    assert.equal(picker.open, false);
});

test('external alternative-source selection and reset are reflected immediately', () => {
    const { picker, model } = mockPicker({ value: '1' });
    assert.equal(picker.selectedLabel, 'مستشفى الأقصى');
    picker.syncSelection(picker.$refs.input);
    assert.equal(model.invalid, '');
    model.current = '2';
    assert.equal(picker.selectedLabel, 'مستشفى شهداء غزة');
    model.current = '';
    assert.equal(picker.selectedLabel, '');
    picker.syncSelection(picker.$refs.input);
    assert.notEqual(model.invalid, '');
});

test('closing a search without choosing retains the prior selection', () => {
    const { picker, model } = mockPicker({ value: '1' });
    picker.search('شهداء');
    picker.close();
    assert.equal(picker.selectedLabel, 'مستشفى الأقصى');
    assert.equal(model.calls.length, 0);
});

test('an optional filter can be cleared and remains valid', () => {
    const { picker, model } = mockPicker({ value: '1', required: false });
    picker.show();
    assert.equal(ids(picker)[0], '');
    picker.choose('');
    picker.syncSelection(picker.$refs.input);
    assert.equal(model.current, '');
    assert.equal(model.invalid, '');
});

test('required field can be cleared but cannot be submitted as valid', () => {
    const { picker, model } = mockPicker({ value: '1' });
    picker.show();
    picker.choose('');
    picker.syncSelection(picker.$refs.input);
    assert.equal(model.current, '');
    assert.notEqual(model.invalid, '');
});

test('empty dependent list shows no results, cannot select an old asset', () => {
    const { picker, model } = mockPicker({ options: [] });
    picker.show();
    assert.deepEqual(ids(picker), []);
    picker.choose('1');
    assert.equal(model.calls.length, 0);
});
