# Oikaze\Web\StaticTemplate

> 自動生成: `bin/oikaze doc/class-list`

| 名前 | 種類 | 概要 |
|---|---|---|
| ModelRecord | class | Read-only row object returned by `createModelObject()` (M17) |
| ModelTemplateRuntime | class | Runtime behind the globals `loadModelTemplate()` / `createModelObject()` (M17) |
| StaticTemplateException | class | Raised when a static template (public/*.php) is misconfigured or uses the model helper functions outside a valid template context |
| StaticTemplateHandler | class | Executes a "static template" — a plain PHP file under `public/` — as a fallback when no controller route matched (M17) |
