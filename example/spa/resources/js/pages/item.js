/**
 * Demo item detail page (/items/:id).
 */
window.OikazeSpaPages = window.OikazeSpaPages || {};

window.OikazeSpaPages.item = function (ctx) {
  const item = ctx.data || {};
  return `
<div class="max-w-2xl mx-auto py-12 px-4">
  <h1 class="text-2xl font-bold mb-6">${esc(item.title || ('Item #' + (ctx.params && ctx.params.id)))}</h1>
  <p class="text-slate-600 mb-8">${esc(item.body || '')}</p>
  <a class="text-sky-600 underline" href="/">Back</a>
</div>`;
};

function esc(value) {
  return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}
