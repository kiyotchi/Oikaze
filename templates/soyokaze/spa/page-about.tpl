/**
 * SPA page module: registers into the shared page registry (loaded before
 * the app entry so the entry can reference these functions).
 */
window.OikazeSpaPages = window.OikazeSpaPages || {};

window.OikazeSpaPages.about = function () {
  return `
<div class="max-w-2xl mx-auto py-12 px-4">
  <h1 class="text-2xl font-bold mb-4">About</h1>
  <p class="text-slate-600 mb-6">Oikaze SPA runtime demo: router, API client and boot data with no build step.</p>
  <a class="text-sky-600 underline" href="/">Back to Home</a>
</div>`;
};
