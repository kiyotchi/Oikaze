/**
 * Demo SPA entry (vanilla preset). Order in the shell: runtime → pages → app.
 */
const runtime = window.OikazeSpa;
const pages = window.OikazeSpaPages || {};
const api = runtime.api;

const app = runtime.createApp({
  api: api,
  routes: [
    {
      path: '/',
      name: 'home',
      loader: async (ctx) => api.get('/api/v1/items'),
      render: pages.home,
      wire: window.OikazeSpaPages.home ? window.OikazeSpaPages.home.wire : null,
    },
    {
      path: '/items/:id',
      name: 'item.show',
      loader: async (ctx) => api.get('/api/v1/items/' + ctx.params.id),
      render: pages.item,
    },
    { path: '*', name: 'not-found', render: pages.notFound },
  ],
});

app.start();
