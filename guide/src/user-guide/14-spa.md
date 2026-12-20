# SPA(M32〜M34)

## サーバー基盤
`'spa' => [...]` で SPA シェルが有効になり、未解決 GET(HTML) を `<div id="oikaze-app">` + boot JSON で
答える(ディープリンク対応)。`/api/*`・POST・静的ファイル・`Accept: application/json` は吸われない。

```php
'spa' => [
    'title' => 'My App',
    'manifest' => __DIR__ . '/public/build/manifest.json',   // or 'devServer' => 'http://localhost:5173'
    'cspNonce' => $nonce,
],
```

## ランタイム(M33)
`assets/spa/oikaze-spa.js`(ES module・依存なし・eval なし・CSP 安全):

```js
const { createApp } = window.OikazeSpa; // or import { createApp } from '/assets/oikaze-spa-xxxx.js';

createApp({
  mount: '#oikaze-app',
  routes: [
    { path: '/', name: 'home', render: () => `<h1>${boot().user?.name}</h1>` },
    { path: '/items/:id', name: 'item.show',
      loader: (ctx) => window.OikazeSpa.api.get('/api/v1/items/' + ctx.params.id),
      render: (ctx) => `<h1>${ctx.data.title}</h1>` },
    { path: '*', name: '404', render: () => '<h1>404</h1>' },
  ],
  beforeEach(to) { /* false=中止 / 文字列=リダイレクト */ },
}).start();
```

## API クライアント
`createApiClient()` — boot の CSRF トークン自動付与(`csrf.header`)、JSON/FormData、非 2xx は `ApiError`。
`createStore/serializeForm/submitForm` も同梱。React/Vue との共存は render 内でマウントし
クリーンアップ関数を戻り値にする(08 章参照の runtime docs)。

## 雛形一式
`bin/oikaze new MyApp --spa`(vanilla/vite preset)。
