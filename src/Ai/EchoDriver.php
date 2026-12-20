<?php

declare(strict_types=1);

namespace Oikaze\Ai;

/**
 * Offline driver for tests and demos (no API key required):
 * echoes the last user message back.
 */
final class EchoDriver implements AiDriver
{
    public function complete(array $messages): string
    {
        return 'echo: ' . $this->lastUserContent($messages);
    }

    public function stream(array $messages): \Generator
    {
        $content = 'echo: ' . $this->lastUserContent($messages);

        // split into a few chunks to exercise the streaming pipeline
        $slice = max(4, (int) ceil(mb_strlen($content) / 3));
        foreach (mb_str_split($content, $slice) as $chunk) {
            yield $chunk;
        }
    }

    /**
     * @param list<ChatMessage> $messages
     */
    private function lastUserContent(array $messages): string
    {
        $content = '';
        foreach ($messages as $message) {
            if ($message instanceof ChatMessage && $message->role === 'user') {
                $content = $message->content;
            }
        }

        return $content;
    }
}
