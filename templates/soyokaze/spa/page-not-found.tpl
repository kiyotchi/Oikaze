/**
 * SPA page module: registers into the shared page registry (loaded before
 * the app entry so the entry can reference these functions).
 */
window.OikazeSpaPages = window.OikazeSpaPages || {};

window.OikazeSpaPages.notFound = function (ctx) {
  const path = ctx && ctx.path ? String(ctx.path) : '';
  const safePath = path.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

  return `
<div class="max-w-2xl mx-auto py-12 px-4">
  <h1 class="text-2xl font-bold mb-4">404</h1>
  <p class="text-slate-600 mb-6">No route for <code>${safePath}</code></p>
  <a class="text-sky-600 underline" href="/">Back to Home</a>
</div>`;
};
