# crud のコントローラー名は入力をそのまま(M97)

作成日: 2026-12-26 / ユーザー指摘: 「命名制約としてわざわざ複数形にする必要はない」。

## 1. 対応

- 明示指定時は入力をそのまま採用: `post` → `PostController` + `/post`、
  'admin/posts' → admin/ 配下 `PostsController` + `/admin/posts`
- 空欄時(テーブル名から自動決定)は従来どおり plural 化を維持(既存アプリの後退なし)
- SearchModel/ラベルの `$singular` は常にテーブル由来(明示指定に影響されない)
- (M96 の pluralize 冪等化は Inflector API として維持)

## 2. テスト

- `makanai` 指定: `MakanaiController` + `/makanai`(従来 `MakanaisController`)
- `admin/message` 指定: `Admin/MessageController` + `/admin/message`・view `admin/message/`
- **753 tests 全緑 + PHPStan 0**

## タスク(M97)

| ID | 内容 | 状態 |
|---|---|---|
| **M97** | 明示コントローラー名の入力そのまま(plural 化廃止) | ✅ 完了(2026-12-26): 753 tests / PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
