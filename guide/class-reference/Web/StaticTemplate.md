# Oikaze\Web\StaticTemplate

> 自動生成: \`bin/oikaze doc/class-list\`(クラス詳細は各リンク先 / まとめ読みは HTML 版)

| 名前 | 種類 | 概要 |
|---|---|---|
| [ModelRecord](./StaticTemplate/ModelRecord.md) | class | Read-only row object returned by `createModelObject()` (M17) |
| [ModelTemplateRuntime](./StaticTemplate/ModelTemplateRuntime.md) | class | Runtime behind the globals `loadModelTemplate()` / `createModelObject()` (M17) |
| [StaticTemplateException](./StaticTemplate/StaticTemplateException.md) | class | Raised when a static template (public/*.php) is misconfigured or uses the model helper functions outside a valid template context |
| [StaticTemplateHandler](./StaticTemplate/StaticTemplateHandler.md) | class | Executes a "static template" — a plain PHP file under `public/` — as a fallback when no controller route matched (M17) |
