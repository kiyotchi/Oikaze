# AI 連携(M7)

## チャット(SSE)
```php
// AiComponent に driver を設定(echo=デモ、neuron=実 LLM)
'ai' => ['driver' => 'echo'],     // OIKAZE_AI_KEY を .env に設定すると neuron
```
- `POST /ai/chat` が SSE ストリームを返す(`data: {"delta": ...}` + `data: [DONE]`)
- ビュー: `Oikaze\Ai\ChatWidget`(Tailwind・fetch リーダ・CSRF 送出)
- `AiComponent` の DB ツール(`DbQueryTool`)は SELECT 限定・テーブル許可リスト

## 詳細
`neuron-core/neuron-ai` ^4.1 と `text` completion/stream。`BearerTokenMiddleware` で Token 認証も可。
