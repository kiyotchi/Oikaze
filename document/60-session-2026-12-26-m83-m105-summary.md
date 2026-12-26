# 2026-12-26 セッション総括 — M83〜M105・v1.3.1〜v1.4.14(15 リリース)

**雛形生成器(composer インストールした環境)+ Soyokaze Web UI + 生成 crud/レイアウトの
総点検日**。v1.3.0(2026-12-24)を起点に、ユーザー報告を起点とした 23 マイルストーンを
消化した。テスト数は 758(3582 assertions)・PHPStan level 8 ゼロ。

## 1. リリース一覧(日付順)

| タグ | マイルストーン | 内容 |
|---|---|---|
| v1.4.0 | M81・M82(M98 とあわせ) | Soyokaze Web UI 配線・雛形 Docker 改訂(MariaDB 永続化・pdo_mysql Dockerfile) |
| v1.4.1 | M83 | composer サブディレクトリ配置の雛形を composer ルートの `/app` ミラーマウントへ変更(vendor 単体マウントでは autoload 相対 PSR-4 が崩れる) |
| v1.4.7 まで | M84〜M97 | `public/.htaccess`(クリーン URL)+ MariaDB `localhost:3306` 既定公開 + ポートの `.env` 変数化 + Soyokaze UI 有効化の手順化(`rbac/grant` コマンド)+ `migrate/create・--up=N・--history・<バージョン>・--down-to=`(guide 19 章新設)+ Column API の Yii2 相当完成(`comment/unsigned/null/append/after` + 型ビルダー追加)+ UI form introspection(table セレクト・out 自動判定) |
| v1.4.8〜 | M98・M99 | out 既定の相対化(`myapp/myapp` 二重配置解消)+ autowire GeneratorHub への構成置換 |
| v1.4.10 | M100 | Connection コンポーネント → `ActiveRecord::setDb` 自動配線(Yii2 db コンポーネント相当) |
| v1.4.11〜v1.4.13 | M101〜M103 | 生成 crud の main レイアウト・パンくず・タイトル(Controller::$breadcrumbs)+ 雛形アプリのブループリント風デザイン刷新(Tailwind browser CDN + Fonts + 方眼グリッド + ヘッダ Nav) |
| v1.4.14 | M104・M105 | `%SINGULAR%` 未引用バグ修正 + **`tools/skeleton-e2e.sh`(生成アプリの実機 E2E)** + CLI crud モデル解決の UI 同等化 |

※ v1.5.0 は誤先行 push により削除(同内容は v1.4.10 として出荷済)。

**誤 push v1.5.0 は削除済み(Packagist 上も解除)※ v1.4.10 内で再公開済み。**

## 2. 本日の主なバグ修正

1. 雛形 vendor パス(`.././vendor`)・二重マウント・二重ディレクトリ
2. Soyokaze UI フォーム/プレビューの 500(`Html` import 欠落)+ 403(RBAC fail-closed)
3. 生成 crud の `%SINGULAR%` 未引用(→ PHP 定数評価の 500)
4. `View::head()` の二重 `<title>`・ラベルの生キー表示(`crud.list`)
5. AR の `setDb` 未配線

## 3. 新機能一覧

- **雛形生成器**:`new` 生成物の Docker/docker-compose 完全体・`public/.htaccess`・
  MariaDB ホスト公開・ポートの `.env` 変数化
- **migrate**: `migrate/create`・`migrate --up=N/--history/--down-to=<V>`・バージョン指定 up
- **Column API(M90)**: `comment→attributeLabels 自動化` など Yii2 相当の拡張完成
- **rbac/grant・rbac/init** の 1 コマンド付与
- **Soyokaze Web UI**: model クラス名指定・controller URL 指定(subdir対応)・table セレクト
- **実機 E2E**: `tools/skeleton-e2e.sh`(生成〜compose up〜実 URL 検証)の標準化
- **アプリデザイン**: ブループリント風(Tailwind CDN + Fraunces + IBM Plex Mono)

## 4. リリース前チェック(新しい手順)

1. `composer ci`(全テスト+PHPStan+audit)
2. `bin/oikaze doc/build-guide --strict`(ガイド差分ゼロ)
3. `bash tools/skeleton-e2e.sh`(生成 → docker compose up → 実 URL 疎通)
4. タグ push(CHANGELOG 確定 PR をマージ後)

## クロスリファレンス

- `document/33-skeleton-subdir-vendor-plan.md`〜 `document/55-skeleton-e2e-plan.md`
- `document/15-roadmap.md`(各マイルストーンの完了記録)
