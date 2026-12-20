# 12. AI 連携（NeuronAI 統合層）

## 目的
NeuronAI をフレームワークに統合し、アプリ側と Soyokaze（ジェネレータ）の双方から
AI 機能を使いやすくする。

## 依存方針
- `neuron-core/neuron-ai`（PHP 8.2+ 対応。packagist 上の現行パッケージ名）を composer で直接取り込む。
  （設計当初の記載 `neuron-ai/neuron-ai` は現行 packagist では存在しない。）
- Oikaze 側では **薄い統合層**（ファサード＋DI設定）だけ提供し、Agent/Tool 定義はアプリ側に委ねる。

## 統合層
```php
namespace Oikaze\Ai;

class AiComponent extends \Oikaze\Base\Component {
    public string $provider = 'anthropic';     // NeuronAIの対応Provider
    public string $apiKey;                     // 設定から注入
    public string $model = 'claude-sonnet-5-5';
    public function agent(string $className): \NeuronAI\AgentInterface; // DIで解決
    public function chat(array $messages, array $tools = []): string;
}
```

## 提供機能
### 1) アプリ開発者向け
- `AiComponent` を DI で注入、`NeuronAI\Agent` を `Oikaze\Ai\AgentResolver` 経由で構築。
- Agent 内から DB にアクセスする Tool のヘルパー:
  `Oikaze\Ai\Tools\DbQueryTool`（ActiveRecord 対応、SELECTのみデフォルト制限）
- Chat 機能の UI 部品: `Oikaze\Ai\View\ChatWidget`（Tailwind で、SSE ストリーミング対応）

### 2) Soyokaze 向け（AI ジェネレータ）
- 自然言語仕様 → Model/FormModel 生成の補助（ジェネレータに入力補助として統合）
- OpenAPI 生成後の説明文補完
- 既存コードの review 的コメント（任意・開発時のみ）

### 3) APIとしてのAIエンドポイント
- `Oikaze\Ai\Middleware\AiAuthMiddleware`（07のAPIトークン認証を流用）
- ストリーミングレスポンス対応（PSR-7 StreamInterface + SSE）

## セキュリティ
- API キーは設定ファイルに直書きせず、`.env` やシークレット管理から注入する設計。
- Tool 経由 DB アクセスはホワイトリスト制（SELECTのみを既定に、DMLは明示許可制）。

## PHP バージョン注意
- NeuronAI は PHP 8.2+ を要求するため、本フレームワークの PHP 最小バージョンは 8.2 に固定する
  （ローカル開発環境が 8.1 の場合はアップグレード必須）。

## 実装タスク
- [ ] AiComponent + 設定の注入（provider/model/apiKey）
- [ ] AgentResolver（DI 統合、依存注入の Agent クラス記法）
- [ ] DbQueryTool（安全な SELECT ヘルパー、ホワイトリスト）
- [ ] ChatWidget（Tailwind + SSE ストリーミング）
- [ ] AI API エンドポイント（トークン認証含む）
- [ ] Soyokaze 統合（仕様→Model補助、OpenAPI補完）

## 受け入れ条件
- 設定と Agent クラスだけでエンドポイント経由で chat が動く
- Tool 経由の DB 参照が制限つきで動く
- ChatWidget が Tailwind UI でストリーミング表示される
