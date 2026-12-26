# crud URL のサブディレクトリ(admin/posts)+ 複数形冪等化(M96)

作成日: 2026-12-26 / ユーザー報告: ① `admin/posts` 等のサブディレクトリ URL が想定されていない
② controller 名に `posts` と入れると `PostsesController` になる(冗長 plural)。

## 1. 対応

### Inflector::pluralize 冪等化
単一 `s` 終端かつ singularize が変化する語は既に複数形として不変返却
(`us`/`ss` 終端の address/status/bus は従来どおり)。`postses` 事故を解消。

### UrlResolver のネスト解決
`resolveNestedController()`: 先頭 k 個をディレクトリ、次をコントローラーとみなし
実在する最も深い区分を解決(`/admin/messages` → `controllers/admin/MessagesController`)。
残りセグメントは従来どおり action/引数。flat ルート優先のまま(後退なし)。

### CrudGenerator のサブディレクトリ出力
`admin/message` 指定 → コントローラー `controllers/Admin/MessagesController.php`
(namespace `...\controllers\Admin`)+ view `views/admin/messages/` + ROUTE
`/admin/messages`(URL は kebab のまま)。`controllersOutputPath()`/
`controllerNamespaceFor()` を public 公開。generator 自体のクラス/namespace も
サブディレクトリを namespace segment として Pascal 化して統一。

## 2. テスト

`SoyokazeUiTest::testUiCrudSubdirController`(ファイル配置・namespace・ROUTE・view 配置)。
**754 tests 全緑 + PHPStan 0**

## タスク(M96)

| ID | 内容 | 状態 |
|---|---|---|
| **M96** | UrlResolver ネスト + crud サブディレクトリ出力 + pluralize 冪等化 | ✅ 完了(2026-12-26): 754 tests / PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
