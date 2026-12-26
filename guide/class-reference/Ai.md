# Oikaze\Ai

> 自動生成: `bin/oikaze doc/class-list`

| 名前 | 種類 | 概要 |
|---|---|---|
| AiComponent | class | AI integration component: driver selection, prompt helpers and the safe DB context tool. Apps use it via the DI container |
| AiController | class | Ready-made chat endpoint (route id `ai`): |
| AiDriver | interface | The pluggable LLM backend: 'neuron' (NeuronAI) or any AiDriver class |
| ChatMessage | class | One chat message (role: system\|user\|assistant) |
| ChatWidget | class | Tailwind-styled chat widget that streams from POST /ai/chat (SSE). Rendered as raw HTML into a view: `<?= \Oikaze\Ai\ChatWidget::render() ?>` |
| DbQueryTool | class | SELECT-only DB tool with table whitelisting, meant for AI agents and Soyokaze context building. Anything other than a single SELECT statement against allowed tables is rejected |
| EchoDriver | class | Offline driver for tests and demos (no API key required): echoes the last user message back |
| NeuronDriver | class | NeuronAI-backed driver. The agent/provider is built from the AiComponent configuration; apps may subclass Agent instead and pass it through the container (`AiComponent::driver('app\\ai\\MyAgent')` when it extends Agent) |
