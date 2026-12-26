# document/ INDEX

`document/` 配下の各文書の一覧と実装状況。AIエージェントはまずここを読み、
対象文書が「実装済み」「設計のみ」のどちらに当たるかを判別してから探索を始めること。
実装順序・マイルストーンの詳細は `15-roadmap.md`。プロジェクト全体方針はリポジトリ直下 `../CLAUDE.md`。

> 更新: 2026-12-21(文書追加・状態確認のたびに本 INDEX も更新すること)

## 常用文書

| 文書 | 内容 |
|---|---|
| `00-architecture.md` | 全体アーキテクチャ(構成思想・レイヤ) |
| `15-roadmap.md` | **マイルストーン台帳(M1〜M55 完了記録)**。着手前に必ず参照 |
| `16-getting-started.md` | 開発者手引き(`bin/oikaze new`、`example/` の動かし方) |

## 機能別設計書(対応実装あり)

M1〜M8 で実装済みのコア機能群の設計書。実装は `src/` に存在し、振る舞いの詳細は
`guide/` の利用ガイドも参照。設計書は「当時の設計」であり、実装と細部が異なる場合は実装が正。

| 文書 | 対応実装 |
|---|---|
| `01-core-and-di.md` | Di コンテナ・Component/Module |
| `02-mvc.md` | MVC・Controller/Action |
| `03-routing.md` | URL 解決(M21 UrlResolver/UrlRule) |
| `04-middleware-http.md` | PSR-15 ミドルウェア |
| `05-database.md` | Db 層(ActiveRecord/Query/Migrator) |
| `06-validation.md` | Validators |
| `07-session-auth.md` | Session・Auth・RBAC・TOTP |
| `08-view-tailwind.md` | View・Tailwind・Widget 群(Blade は `25-blade-plan.md`) |
| `09-cli-console.md` | CLI(`bin/oikaze`) |
| `10-worker-queue.md` | Queue/Worker/Scheduler |
| `11-soyokaze.md` | Soyokaze ジェネレータ |
| `12-ai-neuron.md` | NeuronAI 統合 |
| `13-error-logging-security.md` | 例外/ログ/セキュリティ(M29) |
| `14-testing.md` | テスト戦略・`Testing\TestCase` |

## プラン文書(マイルストーン単位)

| 文書 | マイルストーン | 状態 |
|---|---|---|
| `17-crud-gridview.md` | M9 | ✅ 完了 |
| `18-gii-parity-plan.md` | M10〜M13(Gii パリティ) | ✅ 完了 |
| `19-yii-gap-plan.md` | M18〜M31(Yii2 ギャップ) | ✅ 完了 |
| `20-spa-plan.md` | M32〜M34(SPA 支援) | ✅ 実装完了 |
| `22-release-plan.md` | M35〜M36(Composer 配布・リリース) | ✅ 完了(Packagist `oikaze/oikaze` v1.0.0 公開済み) |
| `23-dx-plan.md` | M40〜M47(DX・実運用アセット) | ✅ 完了 |
| `24-manuals-plan.md` | M48〜M50(HTML マニュアル出力) | ✅ 完了 |
| `25-blade-plan.md` | Blade 任意エンジン・M51〜M53 | ✅ 完了（2026-12-21） |
| `26-mailer-plan.md` | Symfony Mailer 同梱・M54〜M55 | ✅ 完了（2026-12-21） |
| `27-grid-edit-plan.md` | GridView セル編集モーダル(`editOnGrid`)・M62〜M63 | ✅ 完了（2026-12-23） |
| `28-helpers-plan.md` | Yii2 ヘルパー群(`Oikaze\Helpers\`)・M64〜M69 | ✅ 完了（2026-12-23・706 tests） |
| `29-security-plan.md` | セキュリティ強化(Security コンポーネント・署名 URL・API トークン・監査ログ等)・M72〜M79 | 📝 計画（2026-12-24 承認・実装未着手） |
| `30-skeleton-enhancements-plan.md` | `new` 雛形充実(README/.gitignore/docker-compose 生成 + .env 充実)・M80 | ✅ 完了（2026-12-24） |
| `31-soyokaze-ui-wiring-plan.md` | Soyokaze Web UI 雛形配線 + README/guide 13 章説明・M81 | ✅ 完了（2026-12-24 PR #19） |
| `32-skeleton-compose-plan.md` | `new` 雛形 compose 改訂(MariaDB 永続化・Dockerfile)+ vendor パス修正・M82 | ✅ 完了（2026-12-26 PR #20） |
| `33-skeleton-subdir-vendor-plan.md` | `new` 雛形(composer プロジェクト配下)の compose に vendor マウント自動注入・M83 | ✅ 完了（2026-12-26） |
| `34-skeleton-container-clean-urls-plan.md` | `new` 雛形 composer サブディレクトリ配置のコンテナ修正(ルートミラーマウント)+ `public/.htaccess`・M84 | ✅ 完了（2026-12-26） |
| `35-skeleton-db-host-port-plan.md` | `new` 雛形 MariaDB ホスト公開既定化 + ポート `.env` 変数化・M85 | ✅ 完了（2026-12-26） |
| `36-soyokaze-ui-readme-rbac-plan.md` | Soyokaze Web UI 有効化手順書き直し + `rbac/grant` コマンド + UI テンプレート修正・M86 | ✅ 完了（2026-12-26） |
| `37-migrate-cli-plan.md` | マイグレーション CLI 個別操作(migrate/create・up=N・history)+ 専用ドキュメント・M87 | ✅ 完了（2026-12-26） |

## その他

- `希望機能/` — 開発当初の要望メモ(歴史資料)。
- 番号は **21 を欠番**(使用されなかった)。

## 保留中(実装しない)

- **LowCode**(Phase 7 相当・M56〜M61 提案)。2026-12-21 時点で設計書は未作成。
  ユーザーが「計画のまま保持」を決定(2026-12-21)。**実装には着手しないこと**。
| `38-soyokaze-ui-redesign-plan.md` | Soyokaze Web UI の Tailwind 再デザイン(シェル無しフラグメント=CSS 無効が根本原因)・M88 | ✅ 完了（2026-12-26） |
| `39-ui-form-introspection-plan.md` | Soyokaze UI フォームの introspection(table セレクト・out 自動判定)・M89 | ✅ 完了（2026-12-26） |
| `40-column-yii2-api-plan.md` | マイグレーション Column API の Yii2 相当完成(comment→ラベル)・M90 | ✅ 完了（2026-12-26） |
| `41-soyokaze-preflight-model-plan.md` | Soyokaze UI 事前チェック + crud model フィールド + TemplateLoader 強化・M91 | ✅ 完了（2026-12-26） |
| `42-soyokaze-apply-result-plan.md` | Soyokaze UI apply の結果ページ(生 JSON ではなく画面)・M92 | ✅ 完了（2026-12-26） |
| `43-model-class-override-plan.md` | Soyokaze UI model 生成のクラス名指定・M93 | ✅ 完了（2026-12-26） |
| `44-crud-autoload-fallback-plan.md` | crud 等のモデル解決 require フォールバック・M94 | ✅ 完了（2026-12-26） |
| `45-crud-url-and-namespace-plan.md` | crud URL 指定 + モデル namespace 推定修正・M95 | ✅ 完了（2026-12-26） |
| `46-subdir-url-crud-plan.md` | crud URL サブディレクトリ + pluralize 冪等化・M96 | ✅ 完了（2026-12-26） |
| `47-controller-name-as-is-plan.md` | crud 明示コントローラー名を入力そのまま・M97 | ✅ 完了（2026-12-26） |
| `48-out-relative-default-plan.md` | 生成 out 既定の相対化(二重配置解消)・M98 | ✅ 完了（2026-12-26） |
| `49-out-dot-namespace-plan.md` | out='.' namespace 推定 + autowire Hub 置換・M99 | ✅ 完了（2026-12-26） |
| `50-ar-setdb-wiring-plan.md` | ActiveRecord 共有接続の自動配線・M100 | ✅ 完了（2026-12-26） |\n
| `51-crud-layout-breadcrumbs-plan.md` | 生成 crud レイアウト/パンくず/タイトル・M101 | ✅ 完了（2026-12-26） |
| `52-label-key-and-head-fix.md` | ラベルキー統一 + head() title 単一化・M102 | ✅ 完了（2026-12-26） |
| `53-blueprint-app-design-plan.md` | 雛形アプリデザイン刷新(ブループリント風)・M103 | ✅ 完了（2026-12-26） |
| `54-quote-singular-plan.md` | 生成 crud の %SINGULAR% 未引用バグ修正・M104 | ✅ 完了（2026-12-26） |
| `55-skeleton-e2e-plan.md` | 生成アプリの実機 E2E + CLI モデル解決の UI 同等化・M105 | ✅ 完了（2026-12-26） |\n
| `60-session-2026-12-26-m83-m105-summary.md` | 2026-12-26 セッション総括(M83〜M105・15 リリース)・総括 | ✅ 完了（2026-12-26） |
| `61-class-reference-md-plan.md` | クラスリファレンス Markdown 版・M106 | ✅ 完了（2026-12-26） |
| `62-class-detail-md-plan.md` | クラス単位の詳細 .md・M107 | ✅ 完了（2026-12-26） |
| `63-user-admin-plan.md` | ユーザー管理 Web UI 追加パッケージ(monorepo+subtree split)・M108〜M111 | 📅 計画のみ（2026-12-27 確定・実装着手は指示時） |
