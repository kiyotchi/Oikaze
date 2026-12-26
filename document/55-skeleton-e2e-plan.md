# 生成アプリの実機 E2E + CLI モデル解決の UI 同等化(M105)

作成日: 2026-12-26 / ユーザー指摘: 「リリース前に確認方法ってないんですか」(生成物の
実機検証が省かれていた)。

## 1. 対応

### tools/skeleton-e2e.sh(新規)
現行ワーキングツリーを composer path リポジトリ(**symlink: false**)で実プロジェクトに
インストール → `new myapp` → `docker compose up -d --build` → 実 URL 検証:

1. `/` 200(ホーム)・`/site/info` 200(JSON)
2. DB テーブル作成 → CLI で model/crud 生成(`--controller=admin/items`)
3. `/admin/items` 200 + レイアウト(ヘッダ)+パンくずパス出力
4. `/admin/items/view/1` 200 + `Undefined constant` 等の致命文言なし(過日のリグレッション)
5. コンテナ内 migrate / rbac init + grant

### CLI(SoyokazeCommand)
- `soyokaze crud` のモデル解決を UI(hub)同等に: `--table` 命名規約解決・短い
  `--model`・out='.'/namespace 推定・M94 require フォールバック
- `--controller=` を CrudGenerator へ渡す(M96/M97 相当の URL 指定を CLI にも)

## タスク(M105)

| ID | 内容 | 状態 |
|---|---|---|
| **M105** | skeleton-e2e + CLI モデル解決の UI 同等化 | ✅ 完了(2026-12-26): 758 tests / 3582 assertions・PHPStan 0・実機 E2E ALL-PASS |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ + 実機 E2E ALL-PASS。
