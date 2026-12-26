# 雛形アプリ(crud 含む)のデザイン刷新(ブループリント風)(M103)

作成日: 2026-12-26 / ユーザー報告: layout/main と soyokaze 生成物がデザイン性に欠ける。

## 1. 対応(テンプレートのみ・挙動変更なし)

- **layouts/main.php 刷新**: blueprint 方眼グリッド背景 + crop mark + ヘッダ
  (Fraunces ブランド + mono ナビ)+ mono パンくずパス + flash アクセントバー + footer。
  **Tailwind browser CDN 同梱**(AppAsset ビルド依存を外す・常にフルスタイル)。
  Google Fonts(Fraunces / IBM Plex Mono / Zen Kaku Gothic New)を読み込み
- **crud index**: ページヘッダ(kicker + display タイトル + CREATE ボタン)+ reveal + 行の
  ホバーシャドウ
- **crud view/create/edit**: ページヘッダ(kicker + タイトル)+ パネル

## 2. 対象外

- GridView 本体(既存クラス維持)・Soyokaze UI(M88 で刷新済み)

## 3. 検証

- スクリーンショット実見検証(sample build)/ **758 tests 全緑 + PHPStan 0**

## タスク(M103)

| ID | 内容 | 状態 |
|---|---|---|
| **M103** | 雛形 layout + crud ビューのデザイン刷新 + Tailwind browser CDN 同梱 | ✅ 完了(2026-12-26): 758 tests / PHPStan 0 |

品質基準: 全テスト緑 + PHPStan level 8 ゼロ。
