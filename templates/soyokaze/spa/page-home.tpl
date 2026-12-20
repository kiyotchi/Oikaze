/**
 * SPA page module: registers into the shared page registry (loaded before
 * the app entry so the entry can reference these functions).
 */
window.OikazeSpaPages = window.OikazeSpaPages || {};

window.OikazeSpaPages.home = function (ctx) {
  const ok = Boolean(ctx.data && ctx.data.ok);
  const time = ctx.data && ctx.data.time ? String(ctx.data.time) : '';
  const badge = ok
    ? '<span class="rounded-full bg-emerald-100 text-emerald-700 px-3 py-1 text-xs font-medium">API connected</span>'
    : '<span class="rounded-full bg-amber-100 text-amber-700 px-3 py-1 text-xs font-medium">API unreachable</span>';
  const safeTime = time.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

  return `
<div class="max-w-2xl mx-auto py-12 px-4">
  <h1 class="text-2xl font-bold mb-4">Home</h1>
  <p class="text-slate-600 mb-6">${badge} <code class="text-xs">${safeTime}</code></p>
  <p class="mb-6">
    <a class="text-sky-600 underline" href="/about">About</a>
    <a class="text-sky-600 underline" href="/nowhere">Broken link (404 demo)</a>
  </p>
</div>`;
};
