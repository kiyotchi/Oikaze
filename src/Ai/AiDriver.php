<?php

declare(strict_types=1);

namespace Oikaze\Ai;

/**
 * The pluggable LLM backend: 'neuron' (NeuronAI) or any AiDriver class.
 */
interface AiDriver
{
    /**
     * Blocking completion.
     *
     * @param list<ChatMessage> $messages
     */
    public function complete(array $messages): string;

    /**
     * Streaming completion: yields text chunks.
     *
     * @param list<ChatMessage> $messages
     * @return \Generator<int, string>
     */
    public function stream(array $messages): \Generator;
}
