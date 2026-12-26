# Oikaze\Spa

> 自動生成: `bin/oikaze doc/class-list`

| 名前 | 種類 | 概要 |
|---|---|---|
| ManifestResolver | class | Resolves build manifests for the SPA shell (M32). Two formats: |
| Spa | class | SPA server foundation (M32): renders the HTML shell (mount node, boot JSON, asset tags) for deep links like `/items/1` |
| SpaFallbackMiddleware | class | Deep-link fallback: answers unmatched GET (HTML) requests with the SPA shell (M32). Existing MVC routes, static templates and APIs always win — only a NotFoundException from downstream is converted: |
| SpaRuntimeAsset | class | Publishes the built-in SPA runtime JS through AssetManager (content-hash caching). The runtime itself (`oikaze-spa.js`) is a dependency-free ES module; M33 extends it with the router / API client / store |
