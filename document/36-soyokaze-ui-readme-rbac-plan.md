# Soyokaze Web UI 有効化の README 手順化 + rbac/grant コマンド + UI テンプレート修正(M86)

作成日: 2026-12-26 / 承認: 2026-12-26(ユーザー報告により着手)
基準状態: main(M85 未マージ時は M85 スタック)

## 1. 背景(ユーザー報告 2026-12-26)

1. **README の Web UI 有効化手順がたどれない**: 「RBAC 付与が必要」とだけ書かれ、
   AuthManager 配線・テーブル作成・権限付与の具体的方法が無い。
   実機確認では .env に加え `index.php` に `AuthManager`(DbAuthManager)登録・
   `rbac/init`・権限付与(SQL 手打ち)が必要だった。
2. **UI フォームが 500**: 実機で `/soyokaze/form/model` が `Class "Html" not found`。
   `form.tpl`・`preview.tpl` に `use \Oikaze\Web\Html;` が無い(index.tpl にはある)。
   一覧ページのみがテストされており、form/preview が HTTP で検証されていなかった。

## 2. 対応

### Fixed: UI テンプレートの Html import 欠落

- `templates/soyokaze/ui/form.tpl` / `preview.tpl` 冒頭に `use \Oikaze\Web\Html;` を追加
- `tests/Functional/SoyokazeUiTest` に `GET /soyokaze/form/model` → 200・プレビュー
  action への POST URL を含むテストを追加(回帰防止)

### Added: `rbac/grant` コマンド

```
rbac/grant soyokaze --role=guest   # guest ロールに付与。不足するロール/権限は自動作成
rbac/grant soyokaze --user=1       # ユーザー ID に直接 assign
```

- `bin/oikaze` に登録・I18N(cli: rbacGrantUsage / rbacGrantedRole / rbacGrantedUser)
- 使用ミス(引数/フラグ不足・`--role` と `--user` の同時指定)は exit 2
- `tests/Unit/RbacAccessTest` にコマンドテスト(自動作成・冪等・ユーザー付与・使用ミス)

### 雛形: AuthManager を既定配線

`front-controller.tpl` の components に `AuthManager::class => DbAuthManager` を追加
(Connection から autowire)。README で手順をステップ化:

```
1. .env: OIKAZE_DEBUG=true + OIKAZE_ENABLE_UI=true
2. rbac/init + rbac/grant soyokaze --role=guest
3. http://localhost:8080/soyokaze
4. 生成後 composer dump-autoload
```

- README(guide 13 章も同様)は「有効化手順」節として書き直し、403 の切り分け項目も追記

## タスク(M86)

| ID | 内容 | 状態 |
|---|---|---|
| **M86** | Soyokaze UI form/preview テンプレート修正 + `rbac/grant` コマンド + 雛形 AuthManager 既定配線 + README/guide 手順書き直し | ✅ 完了(2026-12-26): 735 tests / 3484 assertions・PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
