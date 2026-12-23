/**
 * Oikaze GridView cell-edit modal runtime (M62).
 *
 * Vanilla JS, CSP-safe (eval-free, no code-from-string APIs, no inline script). Renders the
 * modal from the data-* contract emitted by Oikaze\View\GridView:
 *
 *   wrapper (.gridview): data-edit-action, data-edit-csrf
 *   cell (.oikaze-grid-edit): data-edit-attribute, data-edit-pk, data-edit-value,
 *                             data-edit-label, data-edit-input, data-edit-items (JSON)
 *
 * Save posts `id`, `{attribute}` and `_csrf` to the update endpoint. A 200
 * `{ok: true}` closes the modal and reloads the current URL (the list keeps
 * sort/filter/page because they live in the query string). 422/409 responses
 * are shown inside the modal, the record stays untouched.
 */

const KINDS = ['text', 'number', 'textarea', 'checkbox', 'radio', 'select', 'date', 'datetime'];

// The modal chrome is styled by its own stylesheet instead of Tailwind
// utility classes: JS-inserted nodes are not picked up by every Tailwind
// delivery path (the @tailwindcss/browser CDN build compiles the DOM that
// exists at page load and misses click-appended markup). Self-contained
// styles keep the modal correct in CDN-demo and compiled-asset apps alike.
const STYLE = `
.oikaze-ge-overlay{position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;background:rgba(15,23,42,.5);padding:1rem}
.oikaze-ge-panel{background:#fff;border-radius:.75rem;box-shadow:0 20px 25px -5px rgba(0,0,0,.2),0 8px 10px -6px rgba(0,0,0,.15);width:100%;max-width:28rem;padding:1.25rem;box-sizing:border-box}
.oikaze-ge-title{margin:0 0 .75rem;font-size:.875rem;font-weight:600;color:#1e293b}
.oikaze-ge-fields{display:flex;flex-direction:column;gap:.75rem}
.oikaze-ge-input{width:100%;box-sizing:border-box;border:1px solid #cbd5e1;border-radius:.5rem;padding:.5rem .75rem;font-size:.875rem;color:#0f172a;background:#fff}
.oikaze-ge-input:focus{outline:2px solid #0284c7;outline-offset:-1px}
.oikaze-ge-option{display:inline-flex;align-items:center;gap:.5rem;font-size:.875rem;color:#334155;margin-right:1rem}
.oikaze-ge-error{color:#dc2626;font-size:.8rem;margin-top:.75rem;white-space:pre-line;display:none}
.oikaze-ge-footer{display:flex;align-items:center;justify-content:flex-end;gap:.5rem;margin-top:1rem}
.oikaze-ge-btn{border-radius:.5rem;padding:.5rem 1rem;font-size:.875rem;cursor:pointer}
.oikaze-ge-btn-save{background:#0284c7;border:1px solid #0284c7;color:#fff}
.oikaze-ge-btn-save:disabled{opacity:.6;cursor:default}
.oikaze-ge-btn-cancel{background:#fff;border:1px solid #cbd5e1;color:#475569}
.oikaze-ge-btn-cancel:hover{background:#f1f5f9}
`;

function ensureStyle() {
  if (document.getElementById('oikaze-grid-edit-style')) return;
  const style = document.createElement('style');
  style.id = 'oikaze-grid-edit-style';
  style.textContent = STYLE;
  document.head.appendChild(style);
}

// ---------------------------------------------------------------------------
// pure value/field composition (unit-tested with node --test)
// ---------------------------------------------------------------------------

export function isTruthy(value) {
  return ['1', 'true', 'yes', 'on'].includes(String(value ?? '').toLowerCase());
}

/** "2026-12-23 10:00:00" → "2026-12-23T10:00" (datetime-local input value) */
export function toDatetimeLocalValue(value) {
  const v = String(value ?? '').trim();
  let m = v.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
  if (m) return `${m[1]}-${m[2]}-${m[3]}T${m[4]}:${m[5]}`;
  m = v.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (m) return `${m[1]}-${m[2]}-${m[3]}T00:00`;
  return '';
}

/** "2026-12-23 10:00:00" → "2026-12-23" (date input value) */
export function toDateValue(value) {
  const m = String(value ?? '').trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
  return m ? `${m[1]}-${m[2]}-${m[3]}` : '';
}

/**
 * Field descriptors for the modal body — the DOM builder turns them into
 * inputs. Pure so node --test can cover the matrix.
 *
 * @param {string} kind   input kind (see KINDS)
 * @param {Object|null} items  choice map {value: label} or null
 * @param {string} value  current record value (raw string)
 * @returns {Array<Object>} field descriptors
 */
export function modalFields(kind, items, value) {
  switch (kind) {
    case 'checkbox':
      if (items) {
        const selected = String(value ?? '').split(',').map((s) => s.trim()).filter((s) => s !== '');
        return [{ type: 'checkboxes', options: optionsOf(items, selected) }];
      }
      return [{ type: 'checkbox', checked: isTruthy(value) }];
    case 'radio':
      return [{ type: 'radio', options: optionsOf(items ?? {}, [String(value ?? '')]) }];
    case 'select':
      return [{ type: 'select', options: optionsOf(items ?? {}, [String(value ?? '')]) }];
    case 'textarea':
      return [{ type: 'textarea', value: String(value ?? '') }];
    case 'number':
      return [{ type: 'input', inputType: 'number', value: String(value ?? '') }];
    case 'date':
      return [{ type: 'input', inputType: 'date', value: toDateValue(value) }];
    case 'datetime':
      return [{ type: 'input', inputType: 'datetime-local', value: toDatetimeLocalValue(value) }];
    default:
      return [{ type: 'input', inputType: 'text', value: String(value ?? '') }];
  }
}

function optionsOf(items, selected) {
  return Object.entries(items).map(([value, label]) => ({
    value: String(value),
    label: String(label),
    checked: selected.includes(String(value)),
  }));
}

/**
 * Composes the posted attribute value from the selected values.
 * A single boolean checkbox always posts `1`/`0` (unchecked must not vanish);
 * a grouped checkbox joins with "," (scalar attribute convention).
 */
export function composeValue(kind, hasItems, selected = []) {
  if (kind === 'checkbox') {
    if (!hasItems) return selected.length > 0 && String(selected[0]) !== '' ? '1' : '0';
    return selected.map((s) => String(s)).join(',');
  }
  return selected.length > 0 ? String(selected[0]) : '';
}

/** Form body entries for the save request (plain ActiveForm-style names). */
export function bodyEntries(config, selected = []) {
  const entries = [['id', String(config.pk ?? '')]];
  entries.push([String(config.attribute ?? ''), composeValue(config.kind, config.hasItems, selected)]);
  if (config.csrf) entries.push(['_csrf', String(config.csrf)]);
  return entries;
}

// ---------------------------------------------------------------------------
// DOM assembly / events
// ---------------------------------------------------------------------------

function readCell(cell) {
  let items = null;
  if (cell.dataset.editItems) {
    try {
      items = JSON.parse(cell.dataset.editItems);
    } catch {
      items = null;
    }
  }

  return {
    attribute: cell.dataset.editAttribute,
    pk: cell.dataset.editPk,
    value: cell.dataset.editValue ?? '',
    label: cell.dataset.editLabel || cell.dataset.editAttribute,
    kind: KINDS.includes(cell.dataset.editInput) ? cell.dataset.editInput : 'text',
    items,
  };
}

function el(name, attributes = {}, text = '') {
  const node = document.createElement(name);
  for (const [key, value] of Object.entries(attributes)) {
    node.setAttribute(key, value);
  }
  if (text !== '') node.textContent = text;
  return node;
}

function buildFields(container, fields, name) {
  for (const field of fields) {
    if (field.type === 'input') {
      const input = el('input', { type: field.inputType, name, class: 'oikaze-ge-input' });
      input.value = field.value;
      container.appendChild(input);
    } else if (field.type === 'textarea') {
      const textarea = el('textarea', { name, rows: '4', class: 'oikaze-ge-input' });
      textarea.value = field.value;
      container.appendChild(textarea);
    } else if (field.type === 'checkbox') {
      const label = el('label', { class: 'oikaze-ge-option' });
      label.appendChild(el('input', { type: 'checkbox', name, value: '1' }));
      label.appendChild(document.createTextNode('有効'));
      label.querySelector('input').checked = field.checked;
      container.appendChild(label);
    } else if (field.type === 'checkboxes' || field.type === 'radio') {
      for (const option of field.options) {
        const label = el('label', { class: 'oikaze-ge-option' });
        const type = field.type === 'radio' ? 'radio' : 'checkbox';
        const input = el('input', { type, name, value: option.value });
        input.checked = option.checked;
        label.appendChild(input);
        label.appendChild(document.createTextNode(option.label));
        container.appendChild(label);
      }
    } else if (field.type === 'select') {
      const select = el('select', { name, class: 'oikaze-ge-input' });
      for (const option of field.options) {
        const node = el('option', { value: option.value }, option.label);
        if (option.checked) node.selected = true;
        select.appendChild(node);
      }
      container.appendChild(select);
    }
  }
}

function readSelected(fieldsRoot, kind) {
  const selected = [];
  const nodes = fieldsRoot.querySelectorAll('[name]');
  nodes.forEach((node) => {
    if (node.type === 'checkbox') {
      if (node.checked) selected.push(node.value !== '' ? node.value : '1');
    } else if (node.type === 'radio') {
      if (node.checked) selected.push(node.value);
    } else {
      selected.push(node.value);
    }
  });
  if (kind === 'checkbox' && nodes.length === 1 && nodes[0].type === 'checkbox') {
    // single boolean checkbox: signal explicitly (also when unchecked)
    return nodes[0].checked ? ['1'] : [];
  }
  return selected;
}

async function parseJson(response) {
  try {
    return await response.json();
  } catch {
    return null;
  }
}

function errorMessages(data, response) {
  if (data && data.errors && typeof data.errors === 'object') {
    const messages = [];
    for (const list of Object.values(data.errors)) {
      if (Array.isArray(list)) messages.push(...list.filter((m) => typeof m === 'string'));
    }
    if (messages.length > 0) return messages;
  }
  if (data && typeof data.error === 'string' && data.error !== '') return [data.error];
  if (response && response.status === 404) return ['レコードが見つかりませんでした。'];
  if (response && response.status === 409) return ['他の更新と競合しています。再度お試しください。'];
  return ['保存に失敗しました。'];
}

export function openModal(cell) {
  const wrap = cell.closest('[data-edit-action]');
  if (!wrap) return null;
  const csrf = wrap.dataset.editCsrf || '';
  if (csrf === '') return null; // CSRF-less rendering must not offer editing

  ensureStyle();

  const base = readCell(cell);
  const config = {
    ...base,
    action: wrap.dataset.editAction,
    csrf,
    hasItems: base.items !== null,
  };

  const overlay = el('div', {
    class: 'oikaze-ge-overlay',
    role: 'dialog',
    'aria-modal': 'true',
  });
  const panel = el('div', { class: 'oikaze-ge-panel' });
  const title = el('h2', { class: 'oikaze-ge-title' }, config.label);
  const fieldsRoot = el('div', { class: 'oikaze-ge-fields' });
  buildFields(fieldsRoot, modalFields(config.kind, config.items, config.value), config.attribute);
  const error = el('p', { class: 'oikaze-ge-error', 'data-grid-edit-error': '' });

  const footer = el('div', { class: 'oikaze-ge-footer' });
  const cancel = el('button', { type: 'button', class: 'oikaze-ge-btn oikaze-ge-btn-cancel' }, 'キャンセル');
  const save = el('button', { type: 'button', class: 'oikaze-ge-btn oikaze-ge-btn-save' }, '保存');
  footer.appendChild(cancel);
  footer.appendChild(save);

  panel.appendChild(title);
  panel.appendChild(fieldsRoot);
  panel.appendChild(error);
  panel.appendChild(footer);
  overlay.appendChild(panel);
  document.body.appendChild(overlay);

  const close = () => {
    overlay.remove();
    document.removeEventListener('keydown', onKey, true);
    for (const handler of handlers) document.removeEventListener('click', handler, true);
  };
  const showError = (messages) => {
    error.textContent = messages.join('\n');
    error.style.display = '';
  };

  const onKey = (event) => {
    if (event.key === 'Escape') close();
  };

  const firstInput = fieldsRoot.querySelector('input, textarea, select');
  if (firstInput) firstInput.focus();

  const handlers = [
    (event) => {
      if (event.target === overlay) close();
    },
  ];
  document.addEventListener('keydown', onKey, true);
  for (const handler of handlers) document.addEventListener('click', handler, true);

  cancel.addEventListener('click', close);

  const submit = async () => {
    const selected = readSelected(fieldsRoot, config.kind);
    const params = new URLSearchParams();
    for (const [key, value] of bodyEntries(config, selected)) {
      params.append(key, value);
    }
    save.disabled = true;
    try {
      const response = await fetch(config.action, { method: 'POST', body: params });
      const data = await parseJson(response);
      if (response.ok && data && data.ok) {
        close();
        window.location.reload();
        return;
      }
      showError(errorMessages(data, response));
    } catch {
      showError(['保存に失敗しました。通信環境をご確認ください。']);
    } finally {
      save.disabled = false;
    }
  };
  save.addEventListener('click', submit);

  return overlay;
}

function init() {
  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    const cell = event.target.closest('.oikaze-grid-edit');
    if (cell) openModal(cell);
  });
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' && event.key !== ' ') return;
    if (!(event.target instanceof Element)) return;
    const cell = event.target.closest('.oikaze-grid-edit');
    if (cell) {
      event.preventDefault();
      openModal(cell);
    }
  });
}

const api = { openModal, modalFields, composeValue, bodyEntries, isTruthy, toDatetimeLocalValue, toDateValue };

if (typeof window !== 'undefined') window.OikazeGridEdit = api;
if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
}
