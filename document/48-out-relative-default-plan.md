# 生成 out 既定の相対化(myapp/myapp 二重配置の解消)(M98)

作成日: 2026-12-26 / ユーザー報告: admin/posts で出力したが `/admin/posts` が 404。

## 1. 背景と原因

- 生成物が `myapp/myapp/controllers/Admin/PostsController.php` に配置されていた
- `defaultOut()` はアプリルートの**名前**('myapp')を返す一方、hub は out を
  **CWD 相対**として解決 → アプリ CWD(コンテナ内 /app/myapp)で生成すると二重配置
- PSR-4(`Myapp\` → `myapp/`)から外れたため 404

## 2. 対応

- `defaultOut()`: CWD == アプリルート(viewPath 親)のとき **`.`** を返す・
  アプリルートが CWD より深い場合は相対パス・整合しない環境は 'app'(従来)
- `UiController::hub()`: アプリ構成(namespace/model-namespace/controller-namespace/out)
 を GeneratorHub に渡し、out='.' でも namespace を正しく解決

## 3. 影響

- 既出の `myapp/myapp/` 二重配置分は手動移動(または再生成)
- テスト: SoyokazeUiTest 19 件・**755 tests 全緑 + PHPStan 0**

## タスク(M98)

| ID | 内容 | 状態 |
|---|---|---|
| **M98** | out 既定の相対化(`.`) + hub へ app 構成の引き渡し | ✅ 完了(2026-12-26): 755 tests / PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
