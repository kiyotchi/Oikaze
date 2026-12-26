# ユーザー管理 Web UI 追加パッケージ(M108〜M111)

作成日: 2026-12-27 / ユーザー提案・方針確定: ユーザー管理とその拡張を Web UI で行えるようにする。
**標準機能ではなく追加ライブラリ**として提供する。実装着手はユーザーの指示時のみ
(LowCode M56〜M61 と同様、計画を先に確定させておく運用)。

## 1. 位置づけ・分界

| レイヤー | 提供 | 形態 |
|---|---|---|
| コア(`oikaze/oikaze`) | 認証の**機構**のみ: `Auth\User`・`IdentityInterface/IdentityTrait`・RBAC エンジン(`AuthManager`/`DbAuthManager`)・`Totp`・`PasswordResetService`/`EmailVerificationService`・認証系ミドルウェア群 | 現状維持・変更なし(足りない public API はパッケージ側の要請として具体的に議論してから追加) |
| コア `src/Soyokaze/` | `soyokaze auth` の**雛形生成**のみ(現行どおり) | 変更なし |
| 追加パッケージ | ユーザー管理 Web UI(+その拡張)。`composer require` で導入 | 新設 |

## 2. リポジトリ運用: monorepo + subtree split(2026-12-27 確定)

- **開発・管理は同じ Oikaze リポジトリ**。`packages/user-admin/` に専用 `composer.json` を置く
  (コアの API 変更と管理 UI を 1 PR・1 CI で検証できる。品質ゲートも同一パイプライン)。
- **配布だけパッケージとして独立**。Composer の VCS リポジトリはリポジトリルートの
  composer.json を読むため、subtree split を使う:
  - GitHub Actions で `packages/user-admin` を mirror リポジトリ
    `kiyotchi/oikaze-user-admin` へ自動 push。コアのタグ push を起点にパッケージ側タグを生成。
  - 公開までの暫定導入: 利用側 `composer.json` に
    `"repositories": [{"type": "vcs", "url": "https://github.com/kiyotchi/Oikaze"}]` +
    `"kiyotchi/oikaze-user-admin": "dev-main"`。
- バージョンは**独立番号**(コア `v1.x` とパッケージ `vX.Y` は別物)。CHANGELOG も別ファイル
  (`packages/user-admin/CHANGELOG.md`)。
- コアの `suggest` に `kiyotchi/oikaze-user-admin` を載せて存在案内のみ(install は完全 opt-in)。

## 3. パッケージ構成(`packages/user-admin/`)

```
packages/user-admin/
  composer.json          # name: kiyotchi/oikaze-user-admin / require: kiyotchi/oikaze ^1.4
  CHANGELOG.md
  src/
    Module.php           # Oikaze\Base\Module 継承・config  modules => ['user-admin' => ...] で有効化
    Controller/          # 管理 UI コントローラ群
    views/               # Tailwind(Tailwind v4 前提)・アプリ側は View::theme で上書き可能
    Migration/           # 拡張層固有のテーブル(監査ログ等)は拡張側マイグレーションで
  tests/                 # パッケージ単独で走る PHPUnit
```

## 4. 統合は既存の拡張点だけで組む

- **Module**(既存): `modules => ['user-admin' => UserAdmin\Module::class]` 1 行で有効化。
- **保護は既定ハード**: `AccessControl` + `$user->can('user-admin')` をデフォルト必須、未権限は 401/403。
  CSRF・RateLimiter・SecurityHeaders はコアのミドルウェアを流用。
- **ビュー上書き**: コア `Web\View::theme` でアプリ側がテンプレ差し替え(パッケージ view はフォールバック)。
- **拡張は PSR-14 イベント**: ユーザー作成/更新/削除でイベント発火し、アプリ側がフック
  (メール通知・外部連携)。カスタムフィールドは拡張層の責務(JSON プロファイル列 or 拡張側マイグレーション)。
- **Soyokaze 連携**: Soyokaze Web UI に「user-admin モジュールを有効化」の導線のみ置く。
  ユーザー基盤の生成は既存 `soyokaze auth` を使う。

## 5. マイルストーン

番号はロードマップ台帳の連番に振り直し(方針議論時の仮称 M110〜M113 → **M108〜M111**)。

| ID | テーマ | 状態 |
|---|---|---|
| **M108** | ユーザー管理 UI(一覧/作成/編集/削除=ソフト無効化/パスワード強制設定/セッション失効) | ⏸ 未着手 |
| **M109** | RBAC 管理 UI(`DbAuthManager` のロール/パーミッション/割当 CRUD) | ⏸ 未着手 |
| **M110** | 拡張ポイント(カスタムフィールド=JSON プロファイル/2FA リセット・再送/監査ログ=ログイン履歴) | ⏸ 未着手 |
| **M111** | 切り出し(subtree split・Packagist 公開・コア `suggest` 追記) | ⏸ 未着手 |

## 6. 品質・セキュリティ制約

- 全ファイル冒頭 `declare(strict_types=1)`。**全テスト緑 + PHPStan level 8 ゼロ**
  (パッケージ tests も `composer ci` 相当で必須、CI はパッケージ単独テスト job を追加)。
- 2026-12 監査で確立した規則を引き継ぎ:
  - 管理 UI は既定で認証+権限必須(401)、CSRF 必須。
  - セルフ操作(自分のパスワード変更等)は current-password 必須。
  - 機能の有効化は「コード+配線が揃って初めて有効」(黙示的無効化禁止、CLI/Web で明示)。
- 完了時: ロードマップ表へ「✅ 完了(日付・テスト数)」、ガイド新章(利用ガイド or 追加パッケージ章)、
  `CHANGELOG.md`(コア)と `packages/user-admin/CHANGELOG.md`(パッケージ)を更新。

## 7. 進め方

1. 実装着手はユーザーの指示時(M108 から順に)。
2. 着手時、コア側の必要フック有無を先に検証(現時点で Module/AccessControl/theme/RBAC の
   public API は足りている見込み。足りない場合は本文書を更新して議論する)。
3. 作業は `feat/user-admin` ブランチ → `gh` で PR → マージはユーザー。
