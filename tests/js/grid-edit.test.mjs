/**
 * JS unit tests for the GridView cell-edit modal runtime (M62).
 * Run with: node --test tests/js/grid-edit.test.mjs
 */
import test from 'node:test';
import assert from 'node:assert/strict';

import {
  isTruthy,
  toDatetimeLocalValue,
  toDateValue,
  modalFields,
  composeValue,
  bodyEntries,
} from '../../assets/grid/grid-edit.js';

// ---------------------------------------------------------------------------
// value helpers
// ---------------------------------------------------------------------------

test('isTruthy follows the GridView boolean convention', () => {
  assert.equal(isTruthy('1'), true);
  assert.equal(isTruthy('true'), true);
  assert.equal(isTruthy('YES'), true);
  assert.equal(isTruthy('on'), true);
  assert.equal(isTruthy('0'), false);
  assert.equal(isTruthy('false'), false);
  assert.equal(isTruthy(''), false);
  assert.equal(isTruthy(null), false);
});

test('toDatetimeLocalValue normalizes DB datetime strings', () => {
  assert.equal(toDatetimeLocalValue('2026-12-23 10:30:45'), '2026-12-23T10:30');
  assert.equal(toDatetimeLocalValue('2026-12-23T10:30'), '2026-12-23T10:30');
  assert.equal(toDatetimeLocalValue('2026-12-23'), '2026-12-23T00:00');
  assert.equal(toDatetimeLocalValue(''), '');
  assert.equal(toDatetimeLocalValue('garbage'), '');
  assert.equal(toDatetimeLocalValue(null), '');
});

test('toDateValue keeps the Y-M-D part', () => {
  assert.equal(toDateValue('2026-12-23 10:30:45'), '2026-12-23');
  assert.equal(toDateValue('2026-12-23'), '2026-12-23');
  assert.equal(toDateValue('nonsense'), '');
});

// ---------------------------------------------------------------------------
// modalFields: input-kind matrix
// ---------------------------------------------------------------------------

test('modalFields builds a single checkbox for boolean columns', () => {
  const [field] = modalFields('checkbox', null, '1');
  assert.deepEqual(field, { type: 'checkbox', checked: true });

  const [off] = modalFields('checkbox', null, '0');
  assert.deepEqual(off, { type: 'checkbox', checked: false });
});

test('modalFields builds grouped checkboxes from items', () => {
  const [field] = modalFields('checkbox', { a: 'A', b: 'B' }, 'a');
  assert.equal(field.type, 'checkboxes');
  assert.deepEqual(field.options, [
    { value: 'a', label: 'A', checked: true },
    { value: 'b', label: 'B', checked: false },
  ]);
});

test('modalFields builds radio options and marks the current value', () => {
  const [field] = modalFields('radio', { draft: '下書き', published: '公開' }, 'published');
  assert.equal(field.type, 'radio');
  assert.deepEqual(field.options, [
    { value: 'draft', label: '下書き', checked: false },
    { value: 'published', label: '公開', checked: true },
  ]);
});

test('modalFields builds a select with the current selection', () => {
  const [field] = modalFields('select', { low: '低', high: '高' }, 'low');
  assert.equal(field.type, 'select');
  assert.deepEqual(field.options[0], { value: 'low', label: '低', checked: true });
});

test('modalFields builds scalars: text, number, textarea, date, datetime', () => {
  assert.deepEqual(modalFields('text', null, 'Taro'), [{ type: 'input', inputType: 'text', value: 'Taro' }]);
  assert.deepEqual(modalFields('number', null, '42'), [{ type: 'input', inputType: 'number', value: '42' }]);
  assert.deepEqual(modalFields('textarea', null, 'Body'), [{ type: 'textarea', value: 'Body' }]);
  assert.deepEqual(modalFields('date', null, '2026-12-23'), [{ type: 'input', inputType: 'date', value: '2026-12-23' }]);
  assert.deepEqual(modalFields('datetime', null, '2026-12-23 10:00:00'), [
    { type: 'input', inputType: 'datetime-local', value: '2026-12-23T10:00' },
  ]);
  // unknown kind falls back to text
  assert.deepEqual(modalFields('weird', null, 'x'), [{ type: 'input', inputType: 'text', value: 'x' }]);
});

// ---------------------------------------------------------------------------
// composeValue / bodyEntries
// ---------------------------------------------------------------------------

test('composeValue: single checkbox always posts 1 or 0', () => {
  assert.equal(composeValue('checkbox', false, ['1']), '1');
  assert.equal(composeValue('checkbox', false, []), '0');
});

test('composeValue: grouped checkbox joins with commas', () => {
  assert.equal(composeValue('checkbox', true, ['a', 'b']), 'a,b');
  assert.equal(composeValue('checkbox', true, []), '');
});

test('composeValue: radio/text use the first selection', () => {
  assert.equal(composeValue('radio', true, ['draft']), 'draft');
  assert.equal(composeValue('radio', true, []), '');
  assert.equal(composeValue('text', null, ['Hello']), 'Hello');
});

test('bodyEntries posts id, the attribute and CSRF in plain ActiveForm names', () => {
  const entries = bodyEntries(
    { pk: '7', attribute: 'status', kind: 'radio', hasItems: true, csrf: 'tok-1' },
    ['draft'],
  );
  assert.deepEqual(entries, [
    ['id', '7'],
    ['status', 'draft'],
    ['_csrf', 'tok-1'],
  ]);
});

test('bodyEntries omits CSRF when absent (server rejects the save)', () => {
  const entries = bodyEntries({ pk: '1', attribute: 'author', kind: 'text', hasItems: false, csrf: '' }, ['Taro']);
  assert.deepEqual(entries, [
    ['id', '1'],
    ['author', 'Taro'],
  ]);
});
