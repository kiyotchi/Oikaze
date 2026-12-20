# Oikaze
このプロジェクトはPHPフレームワークを自作するプロジェクトです。
Yii2の機能性をそのまま実装したい方針。

- MVC
- URLからコントローラーを自動推測
- BootstrapではなくTailwindベース
- Giiに相当する機能を作成（名前を Soyokaze）
- AIとの連携を考えて NeuronAIライブラリを同梱したい
- DBセッションでの認証構造もいれたい
- APIを作る機能をGiiに相当する機能の中に組み込みたい
- Laravelのようなmiddleware機能を実装したい
- なるべくPSRにそった形
- コマンドラインの実装についてもPSF標準にしたい
- CLI実行用のworkerを実装しておきたい

---

# 実装方針（全体）

詳細な機能別設計は `document/` 配下の各 md ファイルを参照。実装順序は `document/15-roadmap.md`。

## 技術選定

- **PHP**: 最小バージョン 8.2、メイン開発ターゲットは 8.5。全ファイル `declare(strict_types=1)`。
- **パッケージ**: `oikaze/oikaze` 単一パッケージで開始（`src/` 内をサブディレクトリで機能分割）。将来的に分離したくなったら composer packages へ切り出せる構成にしておく。
- **PSR 準拠**（「なるべくPSRに沿った形」の具体化）:
  - PSR-4: オートロード（`Oikaze\` → `src/`）
  - PSR-3: Logger
  - PSR-6/16: Cache（6を標準、16は簡易アダプタ）
  - PSR-7 + PSR-17: HTTP メッセージ（Nyholm PSR-7 を採用）
  - PSR-11: DI Container
  - PSR-14: EventDispatcher
  - PSR-15: Middleware ＋ Request Handler
- **CLI**: 標準的な FIG/Symfony流の Console 実装を自前で構築（Symfony Console は参考にするが依存にしない方針。実装が重いと判断した依存的導入も可とする）。
- **CSS**: Tailwind CSS v4 ベース。Bootstrap 相当の部品は持たず、View に Tailwind のクラスプリセットを出せる程度に留める。
- **AI**: NeuronAI（`neuron-core/neuron-ai`、PHP 8.2+）を同梱。

## 方針・思想

- 挙動と命名は Yii2 を踏襲する（Component/Module/ActiveRecord/UrlManager/AssetBundle 等）。
- ただし内部実装は DI コンテナ（PSR-11）経由で統一し、Service Locator を最小限に抑える。
- Middleware は Laravel 風の簡便さで書ける PSR-15 として提供する（`Oikaze\` 独自基底クラス＋PSR-15直接実装の両方を許容）。

## ディレクトリ構成（想定）

```
Oikaze/
├─ composer.json
├─ CLAUDE.md           # 全体方針
├─ document/           # 機能別設計・実装方針（md）
├─ src/                # Oikaze\ 配下
│  ├─ Base/            # Component, Module基底, Exception群
│  ├─ Di/              # PSR-11 コンテナ
│  ├─ Events/          # PSR-14
│  ├─ Log/             # PSR-3
│  ├─ Cache/           # PSR-6/16
│  ├─ Web/             # Application, Request/Response, Router, Middleware, Session
│  ├─ Auth/            # Identity, User, RBAC
│  ├─ Db/              # Connection, QueryBuilder, ActiveRecord, Schema, Migration
│  ├─ Validators/
│  ├─ View/            # View engine, Widget
│  ├─ Assets/          # AssetBundle（Tailwind前提）
│  ├─ Console/         # CLI Application, Command
│  ├─ Queue/           # Queue + Worker
│  ├─ Soyokaze/        # コードジェネレータ（Gii相当）＋API生成
│  └─ Ai/              # NeuronAI 統合層
├─ runtime/            # cache/log/session 実体（.gitignore）
├─ templates/          # Soyokaze / 生成器用テンプレート
└─ tests/
```
