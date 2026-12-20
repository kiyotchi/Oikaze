# Cookbook(実務レシピ)

## ログイン付き CRUD アプリを 3 分で
```bash
bin/oikaze new Blog --spa && cd Blog && composer dump-autoload
echo "OIKAZE_DB_DSN=sqlite:app.sqlite" >> .env
bin/oikaze soyokaze auth          # users マイグレーション+Auth+ビュー
bin/oikaze db/migrate
bin/oikaze soyokaze crud --model=App\\models\\User
bin/oikaze serve
```

## REST API + Swagger UI
```bash
bin/oikaze soyokaze model --table=users && bin/oikaze soyokaze api --model=App\\models\\User
# GET /api/v1/docs が YAML、Accept: text/html で Swagger UI(M47)
```

## SPA + 保護付き API(CSRF)
SPA 側は boot の `csrf.header`(`X-CSRF-Token`)を使って `api.post()` に自動付与される
(ランタイムの `api` クライアント)。サーバー側は `/api/` を CsrfMiddleware の except から外して自己検証。
(example/spa の demo を参照)

## 非同期処理+通知
```php
$notifier->sendQueued($user, new WeeklyDigestNotification);   // キュー投入
```
`bin/oikaze queue/listen`(または scheduler)でワーカーが処理。

## 手書きビューだけ Blade 化する
既存 CRUD(Soyokaze 生成・生 PHP)はそのままに、新規の手書きビューだけ Blade にする:

```bash
composer require illuminate/view
```

```php
// コントローラー: blade にするメソッドだけ renderBlade()、CRUD は既存 render() のまま
return $this->renderBlade('landing', ['posts' => $posts]);
```
`views/{controllerId}/landing.blade.php` と `views/layouts/main.blade.php`(blade)を置けば、
CRUD 由来の生 PHP ビュー+PHP レイアウトと共存できる(layout はエンジンごとに探索)。
詳しくは [ビューと Tailwind](03-views-and-tailwind.md) の Blade セクション。

## よく使うデバッグ
- Debug Toolbar: `OIKAZE_DEBUG=true` なら自動(M42)。HTML はフッター、JSON は X-Debug-* ヘッダ。
- `bin/oikaze route/list --json` — 実際に解決されるルート一覧
- ログ: `Log`(M28 マルチターゲット)に `category` キーでフィルタ(sql など)+ターゲット別 levels/except。
