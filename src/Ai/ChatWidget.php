<?php

declare(strict_types=1);

namespace Oikaze\Ai;

/**
 * Tailwind-styled chat widget that streams from POST /ai/chat (SSE).
 * Rendered as raw HTML into a view: `<?= \Oikaze\Ai\ChatWidget::render() ?>`.
 */
final class ChatWidget
{
    /**
     * @param array<string, string> $options
     *        endpoint (default /ai/chat), title, placeholder
     */
    public static function render(array $options = []): string
    {
        $endpoint = (string) ($options['endpoint'] ?? '/ai/chat');
        $title = (string) ($options['title'] ?? 'AI チャット');
        $placeholder = (string) ($options['placeholder'] ?? 'メッセージを入力…');
        $tokenNameOptions = (string) ($options['csrf'] ?? '');

        $esc = static fn (string $s): string => htmlspecialchars($s, \ENT_QUOTES, 'UTF-8');

        $csrfLine = $tokenNameOptions !== ''
            ? '<input type="hidden" name="_csrf" value="' . $esc($tokenNameOptions) . '">'
            : '';

        return <<<HTML
<div id="oikaze-chat" class="mx-auto flex w-full max-w-xl flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4" data-endpoint="{$esc($endpoint)}">
    <p class="text-sm font-bold text-slate-700">{$esc($title)}</p>
    {$csrfLine}
    <div id="oikaze-chat-log" class="flex h-64 flex-col gap-2 overflow-y-auto p-1">
        <div class="self-start max-w-[80%] rounded-lg bg-slate-100 px-3 py-2 text-sm">
            こんにちは！メッセージをどうぞ。
        </div>
    </div>
    <form id="oikaze-chat-form" class="flex gap-2">
        <input id="oikaze-chat-input" type="text" placeholder="{$esc($placeholder)}"
               class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
        <button type="submit" class="rounded-lg bg-sky-600 px-4 py-2 text-sm text-white hover:bg-sky-500">送信</button>
    </form>
    <script>
    (function () {
        const root = document.getElementById('oikaze-chat');
        const endpoint = root.dataset.endpoint;
        const log = document.getElementById('oikaze-chat-log');
        const input = document.getElementById('oikaze-chat-input');
        const form = root.querySelector('form');

        function bubble(cls) {
            const div = document.createElement('div');
            div.className = cls + ' max-w-[80%] rounded-lg px-3 py-2 text-sm whitespace-pre-wrap';
            log.appendChild(div);
            log.scrollTop = log.scrollHeight;

            return div;
        }

        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            const text = input.value.trim();
            if (text === '') {
                return;
            }
            input.value = '';

            bubble('self-start bg-sky-50 text-slate-800').textContent = text;
            const answer = bubble('self-start bg-slate-100 text-slate-800');

            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-Token': (root.querySelector('input[name=_csrf]') || {}).value || ''},
                body: JSON.stringify({
                    input: text,
                    messages: Array.from(log.children).slice(-5)
                        .filter(function (el) { return el.dataset.role; })
                        .map(function (el) { return {role: el.dataset.role, content: el.textContent}; }),
                }),
            });

            if (!response.ok || !response.body) {
                answer.textContent = 'エラーが発生しました (' + response.status + ')';
                return;
            }

            const reader = response.body.getReader();
            const decoder = new TextDecoder();
            let buffer = '';

            while (true) {
                const {value, done} = await reader.read();
                if (done) {
                    break;
                }
                buffer += decoder.decode(value, {stream: true});
                const events = buffer.split('\\n\\n');
                buffer = events.pop() || '';

                for (const event of events) {
                    const line = event.trim();
                    if (!line.startsWith('data: ')) {
                        continue;
                    }
                    const payload = line.slice(6);
                    if (payload === '[DONE]') {
                        continue;
                    }
                    try {
                        answer.textContent += JSON.parse(payload).delta || '';
                    } catch (e) {
                        // incomplete JSON, waits for the next chunk
                    }
                    log.scrollTop = log.scrollHeight;
                }
            }
            answer.dataset.role = 'assistant';
        });
    })();
    </script>
</div>
HTML;
    }
}
