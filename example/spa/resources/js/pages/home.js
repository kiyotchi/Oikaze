/**
 * Demo home: item list + add form (POST /api/v1/items with the boot CSRF
 * token, handled by the runtime api client + submitForm helper).
 */
window.OikazeSpaPages = window.OikazeSpaPages || {};

function esc(value) {
  return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

window.OikazeSpaPages.home = function (ctx) {
  const items = (ctx.data && ctx.data.items) || [];
  const rows = items.map(function (item) {
    return '<li class="rounded-lg border border-slate-200 bg-white p-4">'
      + '<a class="font-medium text-sky-700 underline" href="/items/' + item.id + '">' + esc(item.title) + '</a>'
      + '<p class="text-sm text-slate-500">' + esc(item.body) + '</p></li>';
  }).join('');

  return `
<div class="max-w-2xl mx-auto py-12 px-4">
  <h1 class="text-2xl font-bold mb-6">Demo items</h1>
  <ul id="item-list" class="space-y-3 mb-8">${rows}</ul>
  <form id="add-item" class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
    <input class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" name="title" placeholder="Title" required>
    <input class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" name="body" placeholder="Body">
    <button class="rounded-lg bg-sky-600 px-5 py-2.5 text-white text-sm hover:bg-sky-500">Add</button>
    <p id="add-feedback" class="text-sm text-slate-500"></p>
  </form>
</div>`;
};

// after the list renders, wire the form with submitForm
window.OikazeSpaPages.home.wire = function (ctx) {
  const form = document.getElementById('add-item');
  if (!form) {
    return;
  }
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    const api = window.OikazeSpa.api;
    const payload = window.OikazeSpa.serializeForm(new FormData(form));
    api.post('/api/v1/items', { body: payload }).then(function () {
      document.getElementById('add-feedback').textContent = 'Added — reload to see it.';
    }, function (error) {
      const message = error && error.data && error.data.errors
        ? Object.values(error.data.errors)[0][0]
        : 'failed';
      document.getElementById('add-feedback').textContent = 'Error: ' + message;
    });
  });
};
