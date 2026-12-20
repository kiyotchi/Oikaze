<?php

declare(strict_types=1);

namespace Oikaze\Ai;

/**
 * One chat message (role: system|user|assistant).
 */
final class ChatMessage
{
    public function __construct(
        public readonly string $role,
        public readonly string $content,
    ) {
    }

    public static function system(string $content): self
    {
        return new self('system', $content);
    }

    public static function user(string $content): self
    {
        return new self('user', $content);
    }

    public static function assistant(string $content): self
    {
        return new self('assistant', $content);
    }

    /**
     * @param array<string, string> $data {role, content}
     */
    public static function fromArray(array $data): self
    {
        return new self(
            in_array($data['role'] ?? '', ['system', 'user', 'assistant'], true) ? (string) $data['role'] : 'user',
            (string) ($data['content'] ?? ''),
        );
    }
}
