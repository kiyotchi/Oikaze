# 00. アーキテクチャ全体構成

## 目的
Oikaze フレームワーク全体のレイヤー構成と依存方向を定義する。

## レイヤー構成（下の層ほど基盤）

```
┌─────────────────────────────────────────────┐
│ Soyokaze (ジェネレータ) / Ai (NeuronAI統合)  │  最上位（ツール層）
├─────────────────────────────────────────────┤
│ Web (App/Router/Middleware/View) │ Console  │  実行環境層
├─────────────────────────────────────────────┤
│ Auth / Queue / Validators / Assets          │  機能コンポーネント層
├─────────────────────────────────────────────┤
│ Db (ActiveRecord/QueryBuilder)              │  データ層
├─────────────────────────────────────────────┤
│ Events / Log / Cache / Validators           │  横断コンポーネント
├─────────────────────────────────────────────┤
│ Di (PSR-11) / Base (Component/Module)       │  カーネル層
└─────────────────────────────────────────────┘
```

## 依存規律
- 上位層が下位層に依存してよい。逆方向禁止（Db が Web を知らない等）。
- 横断コンポーネント同士の直接依存は避け、イベント（PSR-14）で疎結合に。
- すべてのオブジェクトは DI コンテナ（PSR-11）で生成する構成を推奨。
  Yii2 風に `Yii::createObject()` 相当は `Oikaze\Di\Container::create()` で提供。

## composer.json（開始版・想定）

```json
{
  "name": "oikaze/oikaze",
  "description": "A Yii2-like PHP framework with Tailwind, middleware, and AI integration",
  "require": {
    "php": ">=8.2",
    "psr/log": "^3",
    "psr/container": "^2",
    "psr/simple-cache": "^3",
    "psr/cache": "^3",
    "psr/event-dispatcher": "^1",
    "psr/http-message": "^2",
    "psr/http-factory": "^1",
    "psr/http-server-handler": "^1",
    "psr/http-server-middleware": "^1",
    "nyholm/psr7": "^1.8",
    "neuron-ai/neuron-ai": "^2"
  },
  "autoload": { "psr-4": { "Oikaze\\": "src/" } },
  "suggest": {
    "ext-pcntl": "CLI worker の graceful shutdown に使用",
    "ext-pdo_mysql": "MySQL / MariaDB"
  }
}
```

## 設定システム
- **`.env` が一次設定源**（`config/` フォルダは使わない）:
  - `Oikaze\Support\Env::load($path)` が phpdotenv 相当のサブセットを内蔵
    （`export`、'一重引用符'はリテラル、"二重引用符"はエスケープ＋`${VAR}`展開、
    `#`コメント、既定で不変＝実環境が優先）
  - `Web\Application` コンストラクタは既定で CWD の `.env` をロード
    （`'envPath' => false` で停止、パス指定で変更）
  - CLI（`bin/oikaze`・`Console\Application`）も CWD の `.env` をロード
  - DB 接続は `OIKAZE_DB_DSN` / `OIKAZE_DB_USER` / `OIKAZE_DB_PASS`
  - 旧 `config/console.php` は最後のフォールバックとして残存（`--config=` で明示指定も可）
- アプリレベルの静的設定（名前空間・layout・components 定義）はエントリポイントの
  配列設定で DI コンテナに渡す（Yii2 型 `['class' => ..., 'prop' => ...]` 記法）

## 関連文書
- [01-core-and-di.md](01-core-and-di.md)
- [15-roadmap.md](15-roadmap.md)
