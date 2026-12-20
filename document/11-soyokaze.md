# 11. Soyokaze（Gii 相当のジェネレータ）

## 目的
データベースおよび仕様記述から、MVC・API・認証・マイグレーション等のコードを生成する
Web UI 付きジェネレータ。**API生成機能を統合する**のが Oikaze の差別化点。

## 位置づけ
- 名前空間 `Oikaze\Soyokaze`、UI は Tailwind（08-view-tailwind.md のレイアウト流用）
- 生成対象はアプリ側に書き出す。**既存ファイルとの衝突はスキップ or 差分リスト表示で確認させる。**

## ジェネレータ一覧
| ジェネレータ | 入力 | 出力 |
|---|---|---|
| Model | テーブル名（Schema参照）または新規カラム定義 | ActiveRecord + バリデーション rules |
| CRUD | モデル名 | Controller + views(**GridView 一覧**: 検索/ソート/ページング/edit) + SearchModel — 詳細は [17-crud-gridview.md](17-crud-gridview.md) |
| REST API | モデル名またはテーブル名 | api/Controller + ルーティング設定の追加差分 + docs(OpenAPI) |
| Controller | コントローラ名＋アクション | Controller + views — 実装済み (M13) |
| View | 既存アクション | view テンプレート — 実装済み (M13) |
| Form | AR/テーブル | FormModel + テンプレート — 実装済み (M13) |
| Auth | なし | Userモデル(UserIdentity付) + session/auth マイグレーション + login/logoutコントローラ |
| Migration | 差分スキーマ（またはモデル定義） | マイグレーションクラス |
| Queue Job | ジョブ名 | Jobクラス + queue への push 例 |

## REST API 生成（重点機能）
生成物（モデル `Post` の場合）:
```
src/api/PostController.php      # index, view, create, update, delete, search
src/api/forms/PostForm.php      # バリデーション済み入力
src/api/resources/PostResource.php  # 出力整形（attributesホワイトリスト, ラッパー）
```
- ルート: `{base}/api/v1/post` で CRUD（11と 03-routing の pluralize ルール）
- 認証: API トークン middleware を設定から ON/OFF
- ページング: `page`/`per-page` クエリパラメータ、`X-Pagination-*` ヘッダ相当を JSON に
  （`{ "items": [...], "_meta": { "total": 123, "page": 1 } }`）
- エラー一貫フォーマット: RFC 9457 (Problem Details) 準拠 `{ "title": ..., "status": 422, "errors": ... }`
- **OpenAPI (Swagger) ドキュメント自動生成**： 3.1 ドキュメントを `/api/v1/docs` に
  生成し、`docs/{name}.yaml` も書き出す。Soyokaze UI でプレビュー表示。

## 記法・出力ポリシー
- テンプレート: `templates/{generator}/{file}.php`（php ファイル内の生テンプレート、`<?= ?>`で変数置換）
- 生成済み検知：対象ファイル先頭の `// @generated Oikaze` コメントで差分再生成可能に。

## テーマUI
- 左にジェネレータ一覧、右にプレビュー（ファイル差分ハイライト）。
- プレビューのハイライトは Tailwind と簡易シンタックスハイライト（純JSで軽量に）。

## REST 生成への Serializer / ページングヘッダ統合（M29）

生成 REST コントローラ（`templates/soyokaze/api/controller.tpl`）は以下を利用する:

- `Oikaze\Web\Serializer::forRequest($request, {Resource}::class)` — 基本変換は生成
  Resource クラス（ホワイトリスト維持・既存 `_meta` と OpenAPI は不変）。クライアントは
  `?fields=` / `?exclude=` / `?expand=` / `?extra-fields=` で追加調整できる。
- index 応答に `X-Total-Count` と RFC 8288 `Link`（first/prev/next/last）を付与
  （`Controller::withPagingHeaders`）。既定出力（パラメータなし）は M6 と同一の形。

## SPA スキャフォールド生成（M34）

`soyokaze spa` / `new --spa`（M32/M33 基盤を即利用・DB 不要）:

```bash
bin/oikaze new SpaApp --namespace=SpaApp --spa              # アプリ雛形＋ SPA 雛形（spa 設定を index.php へ埋め込み）
bin/oikaze new SpaApp --namespace=SpaApp --spa=vite         # Vite 用の package.json / vite.config.js も追加
bin/oikaze soyokaze spa --out=app --namespace=App           # 既存アプリへ SPA 雛形のみ追加＋設定スニペット出力
```

生成物（vanilla preset・Node 不要）:
- `views/spa/app.php` — カスタマイズ可能なシェル（`$bootTag`/`$styleTags`/`$scriptTags` を受ける `shellView`）
- `resources/js/app.js` + `pages/{home,about,not-found}.js` — ページは `window.OikazeSpaPages` レジストリへ登録
  （ランタイム → pages → app の順でハッシュ付き配信、相対 import 不要）
- `controllers/api/HealthController.php` — GET `/api/v1/health`（REST）
- `assets/SpaAsset.php` + `css/spa.css` — AssetManager 配信バンドル + Tailwind エントリ

`apiPrefix` は app.js の health 呼び出しと設定スニペットの `pathPrefixes` 両方に反映。
`--preset=vite` は `manifestFormat: 'vite'` 用の `public/build/manifest.json` 設定をスニペットに含める。

## 実装タスク
- [ ] Soyokaze モジュール本体（認証済み開発者のみ）
- [ ] テンプレートエンジン（file + 変数置換 + 差分検出）
- [ ] Model ジェネレータ（Schema 連携、rules 生成）
- [ ] CRUD ジェネレータ
- [ ] REST API ジェネレータ（Controller/Form/Resource/OpenAPI）
- [ ] Auth ジェネレータ
- [ ] OpenAPI renderer
- [ ] Tailwind UI（一覧/プレビュー/生成ボタン）

## 受け入れ条件
- テーブルを選ぶだけで Model+CRUD が生成され、即動作する
- API ジェネレータで RESTful エンドポイント＋OpenAPIが即提供される

### `/docs` Swagger UI(M47)

生成 `DocsController`(`templates/soyokaze/api/docs.tpl`)は既定で OpenAPI YAMLを返すが、
`Accept: text/html` 付きリクエストには **Swagger UI**(CDN から swagger-ui-dist@5)のページを返し、
同 URL の YAML を読み込む。後方互換: Accept 無し/JSON は YAML のまま。

### Soyokaze Web UI の diff プレビュー(M47)

`POST /soyokaze/preview/{generator}` の dry-run エントリに **unified diff**(`hunks`)を追加
(`Oikaze\Soyokaze\FileDiff::summarize()` — LCS ベース、new/modified/unchanged 判定)。
プレビュー画面では既存ファイルの削除行/追加行を色付きで表示し、適用前に差分を確認できる
(M6 持ち越し「diff 表示」の完了)。適用フロー(`apply()`、選択 path 一覧)は従来どおり。
