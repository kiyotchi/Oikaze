/**
 * SPA entry (vanilla preset — no build step). The runtime loads first and
 * registers `window.OikazeSpa`; page modules register into
 * `window.OikazeSpaPages` before this entry runs (script order is
 * runtime → pages → app in the shell).
 */
const runtime = window.OikazeSpa;
const pages = window.OikazeSpaPages || {};
const boot = runtime.boot();
const api = runtime.api;

const app = runtime.createApp({
  // route paths are client-side; the API prefix comes from the server config
  api: api,
  routes: [
    {
      path: '/',
      name: 'home',
      loader: async (ctx) => {
        try {
          const health = await api.get('%API_PREFIX%/health');
          return {
            ok: Boolean(health && health.ok),
            time: health && health.time ? health.time : null,
          };
        } catch (error) {
          return { ok: false, time: null };
        }
      },
      render: pages.home,
    },
    { path: '/about', name: 'about', render: pages.about },
    { path: '*', name: 'not-found', render: pages.notFound },
  ],
  // beforeEach(to) { return false; /* or '/login' */ },
  // afterEach(to, from) {},
});

app.start();
