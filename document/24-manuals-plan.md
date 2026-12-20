# 24. マニュアル整備計画(利用ガイド / スタートアップガイド / クラスリスト)— **HTML 出力版**

## 目的

Phase 1〜5(M1〜M47)で機能が揃ったため、**フレームワークを"使う人"(アプリ開発者)向けの
公式マニュアル 3 冊**を整備し、**`guide/` 配下に HTML として出力**する。
現状は `document/` 配下が設計書・計画書中心で、利用者向けは
`document/16-getting-started.md`(開発者手引き)のみ。本計画で利用者ドキュメント体系を確立する。

**出力方針(HTML)**:
- 執筆ソースは **Markdown**(差分レビュー可能・後で他フォーマットにも流用可能)→
  **`bin/oikaze doc/build-guide`** で `guide/*.html` へ静的ビルド(フレームワーク内製 CLI)。
- 生成 HTML は単一の共有 CSS(内蔵・依存なし)+ サイドバー目次 + 前後ナビゲーション付きで、
  `file://` でも `php -S` でもそのまま閲覧できる(オフライン完結)。
- クラスリストはリフレクションで **HTML 直接生成**(同一テンプレート/ナビゲーションを共有)。

対象読者と位置づけ:

| 作り物 | 読者 | 目的 | 文体 |
|---|---|---|---|
| **スタートアップガイド** | 初めて Oikaze を触る人 | `composer install` から最初のページ/CRUD/SPA が動くまで | 手順書(コピー&ペーストで進む) |
| **利用ガイド** | アプリを書く開発者 | 機能別の使い方リファレンス(タスク指向) | 解説+コード例(章立てで読む/検索する) |
| **クラスリスト** | 利用ガイドとコードを行き来する開発者 | 公開クラスの API 一覧(メソッド・プロパティ・引数) | 辞典(自動生成中心) |

配置と章構成(Markdown ソース → ビルド):

```
guide/src/
├─ startup.md                  # スタートアップガイド(1 ファイル)
├─ user-guide/
│  ├─ 00-toc.md                # 目次+全体図 → user-guide/index.html
│  ├─ 01-install-and-config.md # インストール・設定(.env / Application config)
│  ├─ 02-routing-and-controllers.md
│  ├─ 03-views-and-tailwind.md
│  ├─ 04-database-and-active-record.md
│  ├─ 05-validation-and-forms.md
│  ├─ 06-auth-and-security.md          (Session / User / RBAC / CSRF / 2FA / メンテナンス)
│  ├─ 07-cache-and-events.md
│  ├─ 08-queue-and-scheduler.md
│  ├─ 09-mail-and-notifications.md
│  ├─ 10-storage.md
│  ├─ 11-modules-and-plugins.md        (Module / Behaviors / middleware 組み合わせ)
│  ├─ 12-cli-commands.md               (bin/oikaze 全コマンド辞典)
│  ├─ 13-soyokaze-generators.md
│  ├─ 14-spa.md
│  ├─ 15-ai-integration.md
│  ├─ 16-testing.md
│  └─ 17-cookbook.md                   (実務レシピ: ログイン付き CRUD、CSV DL、SPA+API 連携 等)
└─ style-guide.md              # マニュアル執筆ルール(内部、guide には非公開でもよい)
```

生成物 `guide/` の構成は本文上部の「配置」ブロックを参照(`guide/index.html` が入り口)。

## 作成アプローチ

1. **スタートアップガイド**: 新規に執筆。`new` コマンド・`example/` の動作をベースにし、
   手順は**実機検証済みコマンド列のみ**掲載(コピペで通ること)。
2. **利用ガイド**: `document/01〜14` の設計書から「使い方」部分だけを抽出・再構成し、
   設計判断・実装メモは残さない。各章に「実行例 → API → よある質問/勘所」の順で記載。
   M40〜M47 の新機能(migrate:fresh、Notifier、Storage、DebugToolbar、SoftDeletes 等)を網羅。
3. **HTML ビルド CLI**(`bin/oikaze doc/build-guide`)を新設:
   - **Markdown 変換**: PHP 内製ミニパーサ(見出し/リスト/コードブロック/テーブル/リンク/強調/インラインコード)。
     外部依存は増やさない(Parsedown は使わない方針、足りなければ段階的に拡張)。
   - **テンプレート**: 共有 `styles.css`(内蔵で配布)+ サイドバー目次(全ページへのリンクリスト)+
     前後ナビゲーション + 「このページへのパンくず」。リンクは**相対パスで解決**(file:// 対応)。
   - Markdown 内リンクは `guide/src` 相対で書き、ビルド時に `*.md` → `*.html` へ書き換え。
   - コードブロックは `<pre><code>` エスケープのみ(シンタックスハイライトは将来課題、
     検討: highlight.js を CDN ではなく後読みオプション)。
   - 出力先 `guide/` は **git コミット対象**。再ビルド(`doc/build-guide`)で差分ゼロになること。
4. **クラスリスト**: **リフレクションによる自動生成 CLI**(`bin/oikaze doc/class-list`):
   - public クラス/メソッド/プロパティ/定数/コンストラクタ引数/PHPDoc 概要を走査し
     **HTML 直出力**(同一テンプレート/ナビゲーション共有)。
   - `@internal` / `private` は除外。trait / interface も網羅。
   - namespace ごとに 1 ファイル、クラスはアルファベット順、メソッドは見出し+シグネチャ+1 行概要。
   - `doc/build-guide` はクラスリストの再生成も委譲(1 コマンドでガイド全体が更新)。
5. **検証**:
   - スタートアップガイドのコマンド列は実機テスト(実行して通ること)。
   - ビルド後の HTML 内リンクの解決漏れはビルド時に検出(未解決リンクは警告ログ+赤字表示)。
   - コード例の CI 自動構文確認は将来課題。

## マイルストーン

| ID | テーマ | 内容 | 規模 |
|---|---|---|---|
| **M48** | HTML ビルド基盤 + スタートアップガイド | `bin/oikaze doc/build-guide`(MD→HTML 変換・テンプレート/sidebar/nav/styles.css)+ `guide/src/startup.md` 執筆+README 更新。実機検証付き | M |
| **M49** | 利用ガイドの執筆 | `guide/src/user-guide/` 18 章の Markdown 執筆(ビルド基盤は M48 済)。設計書からの抽出+新規執筆 | L |
| **M50** | クラスリスト生成 CLI | `bin/oikaze doc/class-list`(リフレクション→HTML 直出力)+ `guide/class-reference/` 生成+コミット | M |

- 推奨着手順: **M48 → M50 → M49**(ビルド基盤を固めてからクラスリストを HTML 化し、
  利用ガイド執筆中に API を引けるため誤りが減る)。
- 品質基準: すべての章に動作確認済みコード例を掲載/実コマンド列は実機確認、
  `guide/` 全体は `doc/build-guide` の再ビルドで差分ゼロ(決定論的出力)。

## 実装タスク

### M48: HTML ビルド基盤 + スタートアップガイド — **✅ 完了（2026-12-20）**: 514 tests / 2731 assertions、phpstan 0（Redis 1 件 skip）
- [x] `src/Console/DocBuildGuideCommand.php`(`bin/oikaze doc/build-guide`):
  - `guide/src/**/*.md` を走査し `guide/**/*.html` へ変換(内製 MD パーサ: 見出し/リスト/コード/表/リンク)
  - 共有テンプレート(サイドバー目次・前後ナビ・パンくず)と `styles.css` を埋め込み
  - `*.md` 相対リンクを `*.html` へ書き換え、未解決リンクは警告表示
- [x] `guide/src/startup.md` 新規執筆:
  1. 前提(PHP 8.2+/composer/Tailwind CLI)
  2. Oikaze 取得方法(現状: リポジトリ。Phase 4 以降は composer と併記)
  3. `bin/oikaze new MyApp --spa`
  4. `composer dump-autoload` → `bin/oikaze db/migrate` → `bin/oikaze serve`
  5. Soyokaze で CRUD 生成 → 画面確認
  6. SPA(`/`・ディープリンク・`/api/v1/health`)
  7. 次に読むもの(利用ガイド各章へのリンク)
- [x] `guide/index.html` ポータル生成
- [x] README.md 更新(実装状況表を更新、「現在地」→ 509→514 tests、ガイド/開発者文書のリンク分離)
- [x] 手順の実機検証(new --spa → soyokaze auth → db/migrate が通る。**副次修正: AuthGenerator の
  マイグレーション クラス名をファイル名と一致させる**(CreateAuthTables → M..._create_auth_tables。
  Migrator は basename=クラス名前提のたび、生成アプリの db/migrate が必ず失敗していた潜バグ))
＋ビルド smoke テスト

### M49: 利用ガイド(執筆) — **✅ 完了（2026-12-20）**: 19 ページ → guide/(19 ページ・未解決リンクなし)、phpstan 0（Redis 1 件 skip）
- [x] `guide/src/user-guide/` 18 章 + 00-toc 執筆(540 行・タスク指向・動作コード例)
- [x] 各章末に「関連 CLI/クラス」案内、00-toc にクラスリファレンスへのリンク
- [x] document/ は設計書のまま(README 経由で guide へ)

### M50: クラスリスト — **✅ 完了（2026-12-20）**: 522 tests / 2766 assertions、phpstan 0（Redis 1 件 skip）。**補修 3 件(指摘ベース)＋日本語説明優先化**: (1) ポータル(guide/index.html)に extraToc ページを一覧させる、(2) `class-reference/index.html` の目次テーブルが nowdoc で `$rows` リテラルを残していたのを補間に修正(全名前空間ページへのリンク掲載)、(3) **メソッド/プロパティの「何のためのものか」の説明を追加**(`DocClassDescriptions` 辞書: コア API 約 180 件の日本語説明。**解決順: 辞書 → PHPDoc 先頭段落 → 空** — 説明は常に日本語優先(辞書未整備分のみ PHPDoc フォールバック)。summary も 1 行→先頭段落に拡張)。回帰テスト付き
- [x] `src/Console/DocClassListCommand.php` 新 CLI(`doc/class-list`)+ `src/Soyokaze/DocClassList.php`(走査/描画)
- [x] リフレクション走査(public method/property/const/PHPDoc 概要。namespace グループ、ネスト名前空間も
  ディレクトリ分割 Auth/Rbac.html)。`@internal` 除外、interface/trait/enum に kind ラベル)
  → **HTML 直出力**(M48 のテンプレート/ナビゲーション共有。`GuideBuilder::writePage/addTocEntry`
  を公開 API 化)
- [x] `guide/class-reference/` 生成+コミット(26 名前空間)、README からリンク、`doc/build-guide` からも委譲
- [x] テスト `GuideBuilderTest` 5 件(MD 変換サブセット・fence エスケープ・ページ/ポータル/styles・
  決定論的再ビルド・CLI `--strict` 未解決リンク検出)

### 終了条件
- [ ] 3 冊が README から到達可能(`guide/index.html` が入り口)
- [ ] スタートアップガイドのコマンド列が実機で通る
- [ ] `doc/build-guide` 再ビルドで `guide/` 全体が一貫して生成される(差分ゼロ)
- [ ] HTML が `file://` と `php -S` の両方で閲覧可能
- [ ] 既存テスト・PHPStan level 8 に影響なし

## リスクと対応

| リスク | 対応 |
|---|---|
| 内製 MD パーサの機能不足(表/複雑構文) | 掲載構文をスタイルガイドで限定(見出し/表/コード/リスト/リンクのみ)。複雑な図は HTML 直書き埋め込み許容 |
| 利用ガイドが設計書の複製になり肥大化 | 「使い方のみ」を掲載基準に章テンプレート化、設計判断は document/ に残置 |
| クラスリストの生成結果が巨大化 | namespace 単位ファイル分割・`@internal` 除外・メソッドは 1 行概要まで |
| 生成 HTML とソース MD のズレ | guide/ 全体をコミットし、再ビルド差分ゼロを品質基準に(手編集禁止・build で更新) |
| コード例の陳腐化 | 例は最小化し、可能な範囲で `example/` から引用。将来課題: 例の CI 検証 |
| リリース(Phase 4)との整合 | composer 配布開始時にスタートアップガイドの取得手順を 1 箇所更新するだけで済む構成(手順は分節化) |

## 将来拡張(スコープ外メモ)

- コード例の CI 自動検証(例ディレクトリ化+php -l/実行テスト)
- 多言語化(en 版の並行展開)
- シンタックスハイライト(後読み CDN or ビルド時)
- サイト内検索(`doc/build-guide --index` で簡易検索 JSON 生成)
- `doc/build-guide --watch`
