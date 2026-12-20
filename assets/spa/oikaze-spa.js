/**
 * Oikaze SPA runtime (M33). Dependency-free ES2020 module: history routing,
 * a JSON API client wired to the server boot payload, a tiny store, form
 * helpers. No eval / dynamic-function construction / inline-script requirements (CSP-safe).
 *
 * Usable as a global (`window.OikazeSpa`) or as ESM exports:
 *   import { createApp, createRouter, createApiClient, createStore, boot }
 *       from '/assets/oikaze-spa-xxxx.js';
 */

const VERSION = '0.1.0';
const MOUNT_ID = 'oikaze-app';

// ---------------------------------------------------------------------------
// boot payload
// ---------------------------------------------------------------------------

/** Reads the JSON boot payload the SPA shell embeds (never executed). */
export function boot() {
  if (typeof document === 'undefined') {
    return {};
  }
  const node = document.getElementById('oikaze-boot');
  if (node === null || node.textContent === null) {
    return {};
  }
  try {
    return JSON.parse(node.textContent);
  } catch (error) {
    console.warn('[oikaze-spa] boot JSON is not parseable', error);
    return {};
  }
}

/** Replaces the content of the mount node (or any element). */
export function mount(target, html) {
  if (typeof document === 'undefined') {
    return null;
  }
  const node = typeof target === 'string'
    ? document.querySelector(target) || document.getElementById(MOUNT_ID)
    : target;
  if (node === null || node === undefined) {
    console.warn('[oikaze-spa] mount target not found');
    return null;
  }
  node.innerHTML = html;
  return node;
}

// ---------------------------------------------------------------------------
// store
// ---------------------------------------------------------------------------

/** Minimal observable store shared between routes. */
export function createStore(initial) {
  let state = initial;
  const listeners = [];

  return {
    get() {
      return state;
    },
    set(next) {
      const previous = state;
      state = next;
      listeners.forEach((listener) => listener(state, previous));
      return state;
    },
    update(fn) {
      return this.set(fn(state));
    },
    subscribe(listener) {
      listeners.push(listener);
      return () => {
        const index = listeners.indexOf(listener);
        if (index !== -1) {
          listeners.splice(index, 1);
        }
      };
    },
  };
}

// ---------------------------------------------------------------------------
// API client
// ---------------------------------------------------------------------------

/** Thrown for non-2xx API responses (carries status / parsed data / headers). */
export class ApiError extends Error {
  constructor(status, data, headers, response) {
    super('API error ' + String(status));
    this.name = 'ApiError';
    this.status = status;
    this.data = data;
    this.headers = headers;
    this.response = response || null;
  }
}

/**
 * JSON API client. CSRF token (and config) come from the boot payload by
 * default; `options.boot` overrides (handy in Node tests with no DOM).
 *
 *   const api = createApiClient();
 *   const items = await api.get('/api/items', { query: { page: 1 } });
 *   await api.post('/api/items', { body: { name: 'x' } });
 *
 * Hooks: options.onRequest(ctx) / onResponse(response, data) / onError(error).
 * A per-request timeout uses an AbortController merged with opts.signal.
 */
export function createApiClient(options = {}) {
  const settings = {
    timeoutMs: options.timeoutMs || 30000,
    baseUrl: options.baseUrl || '',
    fetchImpl: options.fetchImpl
      || (typeof fetch === 'function' ? fetch : null),
  };
  if (settings.fetchImpl === null) {
    throw new Error('createApiClient requires fetch (browser/Node18+) or options.fetchImpl');
  }

  const extraHeaders = {};
  const onRequestHooks = options.onRequest ? [options.onRequest] : [];
  const onResponseHooks = options.onResponse ? [options.onResponse] : [];
  const onErrorHooks = options.onError ? [options.onError] : [];

  function bootData() {
    if (options.boot instanceof Object) {
      return options.boot;
    }
    try {
      return boot();
    } catch (error) {
      return {};
    }
  }

  function csrfHeaderName(bootPayload) {
    const fromBoot = bootPayload && bootPayload.csrf && bootPayload.csrf.header;
    return typeof fromBoot === 'string' && fromBoot !== ''
      ? fromBoot
      : 'X-CSRF-Token';
  }

  function buildUrl(url, query, method) {
    let full = url;
    if (settings.baseUrl && url.indexOf('http://') !== 0 && url.indexOf('https://') !== 0) {
      full = settings.baseUrl.replace(/\/$/, '') + (url.charAt(0) === '/' ? url : '/' + url);
    }
    const qs = query && typeof query === 'object'
      ? new URLSearchParams(query).toString()
      : (query ? String(query) : '');
    if (qs && method !== 'GET' && method !== 'HEAD') {
      return full; // query strings on body requests stay the caller's business
    }
    return qs ? (full + (full.indexOf('?') === -1 ? '?' : '&') + qs) : full;
  }

  function mergeSignals(outer, timeoutController) {
    if (!outer || typeof AbortSignal === 'undefined' || typeof AbortSignal.any !== 'function') {
      return outer || timeoutController.signal;
    }
    return outer.aborted ? outer : AbortSignal.any([outer.signal || outer, timeoutController.signal]);
  }

  async function request(method, url, opts = {}) {
    const context = {
      method: method.toUpperCase(),
      headers: Object.assign({}, extraHeaders),
    };

    // body + headers
    let body = undefined;
    if (opts.body !== undefined && opts.body !== null) {
      if (opts.body instanceof FormData) {
        body = opts.body;
      } else if (typeof opts.body === 'string') {
        body = opts.body;
      } else {
        body = JSON.stringify(opts.body);
        context.headers['Content-Type'] = 'application/json';
      }
    }
    if (opts.query !== undefined) {
      context.query = opts.query;
    }

    // CSRF + JSON accept (same-origin by default)
    const bootPayload = bootData();
    if (context.method !== 'GET' && context.method !== 'HEAD') {
      const token = bootPayload.csrf && bootPayload.csrf.token;
      if (token) {
        context.headers[csrfHeaderName(bootPayload)] = token;
      }
    }
    context.headers['Accept'] = 'application/json';

    // caller headers win
    if (opts.headers) {
      Object.keys(opts.headers).forEach(function (name) {
        context.headers[name] = opts.headers[name];
      });
    }

    // hooks may rewrite method/url/headers
    let hookUrl = buildUrl(url, opts.query, method);
    let hookBody = body;
    onRequestHooks.forEach(function (hook) {
      const patched = hook({
        method: context.method,
        url: hookUrl,
        headers: context.headers,
        body: hookBody,
      });
      if (patched) {
        if (typeof patched.url === 'string') {
          hookUrl = patched.url;
        }
        if (patched.method) {
          context.method = String(patched.method).toUpperCase();
        }
        if (patched.headers) {
          Object.assign(context.headers, patched.headers);
        }
        if (patched.body !== undefined) {
          hookBody = patched.body;
        }
      }
    });

    const timeoutController = typeof AbortController === 'function' ? new AbortController() : null;
    let timeoutId = null;
    if (timeoutController !== null && typeof setTimeout === 'function') {
      timeoutId = setTimeout(function () {
        timeoutController.abort();
      }, settings.timeoutMs);
    }

    const init = {
      method: context.method,
      headers: context.headers,
      credentials: 'same-origin',
      body: context.method === 'GET' || context.method === 'HEAD' ? undefined : hookBody,
    };
    const signal = mergeSignals(opts.signal, timeoutController);
    if (signal && typeof AbortController === 'function') {
      init.signal = signal;
    }

    let response;
    try {
      response = await settings.fetchImpl(hookUrl, init);
    } catch (error) {
      onErrorHooks.forEach(function (hook) {
        hook(error);
      });
      throw error;
    } finally {
      if (timeoutId !== null) {
        clearTimeout(timeoutId);
      }
    }

    const headerObj = {};
    response.headers.forEach(function (value, name) {
      headerObj[name] = value;
    });

    const isJson = (headerObj['content-type'] || '').indexOf('application/json') !== -1;
    let data = null;
    const rawText = await response.text();
    if (rawText !== '') {
      if (isJson) {
        try {
          data = JSON.parse(rawText);
        } catch (error) {
          data = rawText;
        }
      } else {
        data = rawText;
      }
    }

    if (!response.ok) {
      const error = new ApiError(response.status, data, headerObj, response);
      onResponseHooks.forEach(function (hook) {
        hook(response, data);
      });
      onErrorHooks.forEach(function (hook) {
        hook(error);
      });
      throw error;
    }

    onResponseHooks.forEach(function (hook) {
      hook(response, data);
    });

    return data;
  }

  return {
    get(url, opts) {
      return request('GET', url, opts);
    },
    post(url, opts = {}) {
      return request('POST', url, opts);
    },
    put(url, opts = {}) {
      return request('PUT', url, opts);
    },
    patch(url, opts = {}) {
      return request('PATCH', url, opts);
    },
    delete(url, opts = {}) {
      return request('DELETE', url, opts);
    },
    setHeader(name, value) {
      extraHeaders[name] = value;
    },
  };
}

// ---------------------------------------------------------------------------
// form helpers
// ---------------------------------------------------------------------------

/** FormData (or a form element) → plain object (multi values become arrays). */
export function serializeForm(form) {
  const data = typeof FormData === 'function' && form instanceof FormData
    ? form
    : new FormData(form);

  const result = {};
  data.forEach(function (value, key) {
    if (Object.prototype.hasOwnProperty.call(result, key)) {
      const current = result[key];
      result[key] = Array.isArray(current) ? current.concat([value]) : [current, value];
    } else {
      result[key] = value;
    }
  });

  return result;
}

/**
 * Submits a form through the API client with CSRF handled automatically.
 * Resolves `{ ok: true, data }` or (on ApiError) `{ ok: false, error, errors }`
 * where `errors` is the validation payload (ApiError.data).
 */
export async function submitForm(form, options = {}) {
  const api = options.api || (typeof window !== 'undefined' && window.OikazeSpa
    ? window.OikazeSpa.api
    : createApiClient({ boot: options.boot }));
  const method = (options.method || 'POST').toUpperCase();
  const body = options.body !== undefined
    ? options.body
    : serializeForm(typeof FormData === 'function' && form instanceof FormData
      ? form
      : new FormData(form));

  return api[method.toLowerCase()](options.url, { body: body }).then(
    function (data) {
      return { ok: true, data: data };
    },
    function (error) {
      if (error instanceof ApiError) {
        return { ok: false, error: error, errors: error.data };
      }
      throw error;
    },
  );
}

// ---------------------------------------------------------------------------
// router
// ---------------------------------------------------------------------------

/**
 * Matches a path against route patterns. Exported for tests.
 * Patterns: static segments, `:param`, trailing `*` wildcard. First match wins.
 *
 * @returns {{route: object|null, params: object, path: string}}
 */
export function matchRoute(routes, path, basePath = '') {
  const clean = stripBase(String(path).split('?')[0], basePath).replace(/\/+$/, '') || '/';
  const segments = clean === '/' ? [] : clean.replace(/^\//, '').split('/');

  for (let i = 0; i < routes.length; i++) {
    const route = routes[i];
    const params = matchPattern(route.path, segments);
    if (params !== null) {
      return { route: route, params: params, path: clean };
    }
  }

  return { route: null, params: {}, path: clean };
}

function stripBase(path, basePath) {
  const base = (basePath || '').replace(/\/+$/, '');
  if (base !== '/' && base !== '' && (path === base || path.indexOf(base + '/') === 0)) {
    return path.slice(base.length) || '/';
  }
  return path;
}

function matchPattern(pattern, segments) {
  if (pattern === '*') {
    return {};
  }
  const patternSegments = String(pattern)
    .split('/')
    .filter(function (part) {
      return part !== '';
    });

  if (patternSegments.length === 0) {
    return segments.length === 0 ? {} : null; // '/'
  }

  const trailingWildcard = patternSegments[patternSegments.length - 1] === '*';
  if (trailingWildcard) {
    patternSegments.pop();
  }

  if (segments.length < patternSegments.length) {
    return null;
  }

  const params = {};
  for (let i = 0; i < patternSegments.length; i++) {
    const patternPart = patternSegments[i];
    const segment = segments[i];
    if (patternPart.charAt(0) === ':') {
      params[patternPart.slice(1)] = decodeURIComponent(segment);
      continue;
    }
    if (patternPart !== segment) {
      return null;
    }
  }

  if (trailingWildcard) {
    params['*'] = segments.slice(patternSegments.length).map(function (part) {
      return decodeURIComponent(part);
    }).join('/');
    return params;
  }
  if (segments.length !== patternSegments.length) {
    return null;
  }

  return params;
}

/** URLSearchParams-style query parsing returned as a plain object. */
export function parseQuery(search) {
  const result = {};
  const params = new URLSearchParams(search);
  params.forEach(function (value, key) {
    if (Object.prototype.hasOwnProperty.call(result, key)) {
      const current = result[key];
      result[key] = Array.isArray(current) ? current.concat([value]) : [current, value];
    } else {
      result[key] = value;
    }
  });
  return result;
}

/**
 * History-API router.
 *
 *   const router = createRouter({
 *     routes: [{ path: '/items/:id', name: 'item.show', loader: async (ctx) =>
 *         api.get('/api/items/' + ctx.params.id), render: (ctx) => '<h1>…</h1>' }],
 *     beforeEach(to) { return false; },        // abort, or return a redirect path
 *     afterEach(to, from) {}, scrollRestoration: true,
 *   });
 *   router.start();
 */
export function createRouter(options = {}) {
  const routes = options.routes || [];
  const bootPayload = options.boot instanceof Object ? options.boot : boot();
  const basePath = options.basePath !== undefined
    ? options.basePath
    : (bootPayload.basePath || '');
  const defaultTarget = options.mount || ('#' + (bootPayload.config && bootPayload.config.mountId
    ? bootPayload.config.mountId
    : MOUNT_ID));
  const scrollRestoration = options.scrollRestoration === true;
  const runtimeApi = options.api || null;

  let current = null;
  let inFlightController = null;
  let cleanup = null;
  let popstateBound = false;
  let clickBound = false;
  const hasHistory = typeof history !== 'undefined' && typeof history.pushState === 'function';

  function resolve(path) {
    const match = matchRoute(routes, path, basePath);
    return {
      route: match.route,
      params: match.params,
      path: match.path,
      query: parseQuery(typeof location !== 'undefined' ? location.search : path.split('?')[1] || ''),
      name: match.route ? match.route.name : null,
    };
  }

  function fullUrl(path) {
    return (basePath || '') + path;
  }

  function historyStateFor(navigation) {
    return navigation && navigation.state !== undefined
      ? navigation.state
      : { oikaze: true, url: navigation ? navigation.path : null, scroll: 0 };
  }

  function dispatchWindowEvent(name, detail) {
    if (typeof CustomEvent === 'function' && typeof window !== 'undefined') {
      window.dispatchEvent(new CustomEvent(name, { detail: detail }));
    }
  }

  function go(path, opts = {}) {
    const history = opts.history; // test seam when no global history exists
    const usePush = hasHistory || history !== undefined;

    // resolve + guards
    let target = resolve(path);

    if (options.beforeEach) {
      const guard = options.beforeEach(target, current);
      if (guard === false) {
        return false;
      }
      if (typeof guard === 'string' && guard !== path) {
        return go(guard, opts); // redirect (guard depth is app's responsibility)
      }
    }

    // cancel an in-flight loader
    if (inFlightController !== null) {
      inFlightController.abort();
      inFlightController = null;
    }

    dispatchWindowEvent('oikaze:route:start', target);

    const historyRef = history || (hasHistory ? window.history : null);
    if (usePush && historyRef) {
      const method = opts.replace ? 'replaceState' : 'pushState';
      historyRef[method].call(
        historyRef,
        historyStateFor(opts),
        '',
        fullUrl(target.path), // browser-only paths; test seam passes plain paths
      );
      if (opts.replace !== true && scrollRestoration) {
        rememberScroll(current);
      }
    }

    // popstate re-navigation keeps current as source of truth
    return render(target, opts);
  }

  function rememberScroll(entry) {
    if (!hasHistory || !window.history || !entry) {
      return;
    }
    const state = Object.assign({}, historyStateFor({ path: entry.path }), {
      scroll: typeof window.scrollY === 'number' ? window.scrollY : 0,
    });
    try {
      window.history.replaceState(state, '', fullUrl(entry.path));
    } catch (error) {
      /* opaque origins etc. */
    }
  }

  async function render(target, opts = {}) {
    const previous = current;
    current = target;

    if (typeof cleanup === 'function') {
      const fn = cleanup;
      cleanup = null;
      fn();
    }

    try {
      // loader with an AbortController wired to route changes
      let data;
      const loader = target.route ? target.route.loader : null;
      if (typeof loader === 'function') {
        inFlightController = typeof AbortController === 'function' ? new AbortController() : null;
        data = await loader({
          params: target.params,
          query: target.query,
          path: target.path,
          api: runtimeApi,
          boot: bootPayload,
          signal: inFlightController ? inFlightController.signal : undefined,
        });
        inFlightController = null;
      }

      // document title helper
      if (target.route && target.route.title !== undefined && typeof document !== 'undefined') {
        document.title = typeof target.route.title === 'function'
          ? target.route.title(target)
          : target.route.title;
      }

      const renderFn = target.route ? target.route.render : options.notFound ? options.notFound : null;
      let result = null;
      if (typeof renderFn === 'function') {
        result = renderFn({
          el: defaultTarget,
          params: target.params,
          query: target.query,
          data: data,
          path: target.path,
          api: runtimeApi,
          navigate: function (nextPath, nextOpts) {
            return go(nextPath, nextOpts || {});
          },
          boot: bootPayload,
        });
      }
      // string results mount into the default target; functions are cleanups
      if (typeof result === 'string' && result !== '') {
        mount(defaultTarget, result);
      }
      if (typeof result === 'function') {
        cleanup = result;
      }
      if (target.route && typeof target.route.wire === 'function') {
        target.route.wire({
          params: target.params,
          query: target.query,
          data: data,
          api: runtimeApi,
          boot: bootPayload,
        });
      }

      if (scrollRestoration && typeof window !== 'undefined' && historyStateFor({ path: target.path }).scroll) {
        // restored on popstate below; pushes start at top
        window.scrollTo(0, 0);
      }

      if (options.afterEach) {
        options.afterEach(target, previous);
      }
      dispatchWindowEvent('oikaze:route:end', current);
      return true;
    } catch (error) {
      current = previous;
      dispatchWindowEvent('oikaze:route:error', { target: target, error: error });
      if (options.onError) {
        options.onError(error, target);
      } else {
        throw error;
      }
      return false;
    }
  }

  function handlePopstate(historyRef) {
    // location already reflects the new URL when the event fires
    const path = typeof location !== 'undefined' ? location.pathname + location.search : '/';
    go(path, { replace: true, source: 'popstate', history: historyRef });
  }

  function handleLinkClick(domEvent) {
    if (domEvent.defaultPrevented || domEvent.button !== 0) {
      return;
    }
    if (domEvent.metaKey || domEvent.ctrlKey || domEvent.shiftKey || domEvent.altKey) {
      return;
    }
    const anchor = domEvent.target && domEvent.target.closest
      ? domEvent.target.closest('a[href]')
      : null;
    if (anchor === null) {
      return;
    }
    if (anchor.hasAttribute('download') || anchor.hasAttribute('target')
      || anchor.hasAttribute('data-spa-reload')) {
      return;
    }
    // cross-origin links stay native
    const href = anchor.getAttribute('href') || '';
    if (href.indexOf('//') === 0 || /^(https?:)?\/\//.test(href)) {
      if (typeof location === 'undefined' || href.indexOf(location.origin) !== 0) {
        return;
      }
    }
    if (href.charAt(0) !== '/') {
      return; // relative/hash links stay native
    }
    domEvent.preventDefault();
    go(href);
  }

  const router = {
    routes: routes,
    basePath: basePath,

    start() {
      if (typeof window !== 'undefined' && typeof location !== 'undefined') {
        if (!popstateBound && typeof window.addEventListener === 'function') {
          window.addEventListener('popstate', handlePopstate);
          popstateBound = true;
        }
        if (!clickBound && typeof document !== 'undefined' && typeof document.addEventListener === 'function') {
          go(location.pathname + location.search, { replace: true, source: 'start' });
          document.addEventListener('click', handleLinkClick);
          clickBound = true;
          return true;
        }
      }
      // non-browser: render the current path directly (test envs)
      return render(resolve(typeof location !== 'undefined'
        ? location.pathname + location.search
        : '/'));
    },

    navigate(path, opts = {}) {
      return go(path, opts);
    },
    back() {
      if (hasHistory) {
        history.back();
        return true;
      }
      return false;
    },
    current() {
      return current;
    },
    resolve: resolve,
    /** Test seam: run a navigation through an injected history object. */
    _goWithHistory(history, path, opts = {}) {
      return go(path, Object.assign({}, opts, { history: history }));
    },
    /** Test seam: optionally inject a history object for the popstate path. */
    _handlePopstate: handlePopstate,
    _handleLinkClick: handleLinkClick,
  };

  return router;
}

/** App facade: { start, navigate, back, current, router }. */
export function createApp(options = {}) {
  const api = options.api || createApiClient({});
  const router = createRouter(Object.assign({}, options, { api: api }));

  const app = {
    api: api,
    router: router,
    start() {
      return router.start();
    },
    navigate(path, opts) {
      return router.navigate(path, opts);
    },
    back() {
      return router.back();
    },
    current() {
      return router.current();
    },
  };

  return app;
}

// ---------------------------------------------------------------------------
// global export (CSP-safe: plain object property assignment, no eval)
// ---------------------------------------------------------------------------

const runtimeVersion = VERSION;

const OikazeSpa = {
  version: runtimeVersion,
  mountId: MOUNT_ID,
  boot: boot,
  mount: mount,
  createApp: createApp,
  createRouter: createRouter,
  createApiClient: createApiClient,
  createStore: createStore,
  ApiError: ApiError,
  serializeForm: serializeForm,
  submitForm: submitForm,
  matchRoute: matchRoute,
  parseQuery: parseQuery,
};

if (typeof window !== 'undefined' && typeof window.OikazeSpa === 'undefined') {
  window.OikazeSpa = OikazeSpa;
  // a default client is handy for small apps; router/boot share it
  window.OikazeSpa.api = createApiClient({});
}

export default OikazeSpa;
